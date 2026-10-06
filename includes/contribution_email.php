<?php
declare(strict_types=1);
require_once __DIR__.'/admin_email.php';
function et_contribution_greeting(string $role): string {
    $role=trim(preg_replace('/[\r\n]+/',' ', $role));
    $roles=['mwanafunzi'=>'Student','student'=>'Student','mzazi'=>'Parent','parent'=>'Parent','mwalimu'=>'Teacher','teacher'=>'Teacher','shule'=>'School','school'=>'School','shirika'=>'Organisation','organisation'=>'Organisation','organization'=>'Organisation'];
    $role=$roles[mb_strtolower($role)]??$role;
    if ($role==='') return 'Dear,';
    return 'Dear '.mb_strtoupper(mb_substr($role,0,1)).mb_substr($role,1).',';
}
/** A generic acknowledgement contains no submitted message or system information. */
function et_contribution_thank_you(PDO $db,int $id,string $contact,?callable $ready=null): bool {
    if (!filter_var($contact,FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/',$contact)) return false;
    if (et_email_setting($db,'admin_email_enabled')!=='1' || !($ready??'et_email_ready')()) return false;
    $key='admin_email_outbox_'.substr(hash('sha256','contribution-thanks|'.gmdate('Y-m-d').'|'.strtolower($contact)),0,32);
    $q=$db->prepare('SELECT sender_role,contact FROM submissions WHERE id=?'); $q->execute([$id]);
    $submission=$q->fetch();
    if (!$submission || $submission['contact']!==$contact) return false;
    $greeting=et_contribution_greeting((string)$submission['sender_role']);
    $body=$greeting."\n\nThank you for contributing to ElimuTaifa. Your ideas help us improve access to education information.\n\nStay connected for the latest education updates.\n\nFollow ElimuTaifa:\nWhatsApp Channel: https://whatsapp.com/channel/0029VbDeDTQAzNbpq2EF6F2l\nFacebook: https://www.facebook.com/profile.php?id=61594187877283\nInstagram: https://www.instagram.com/elimutaifa\nYouTube: https://www.youtube.com/@elimutaifa\nTikTok: https://www.tiktok.com/@elimutaifa\n\nElimuTaifa\nPrepare for success";
    $item=['status'=>'pending','event'=>'contribution_thanks','submission_id'=>$id,'to'=>$contact,'subject'=>'ElimuTaifa: Thank you for contributing','body'=>$body,'created_at'=>et_utc_now(),'attempts'=>0];
    $q=$db->prepare(et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO NOTHING'));
    $q->execute([$key,json_encode($item,JSON_THROW_ON_ERROR),et_utc_now()]);
    $queued = $q->rowCount()===1;
    // Also drain an existing pending acknowledgement after a same-day resubmission.
    et_email_schedule_request($db, $key);
    return $queued;
}
function et_contribution_email_recipient(PDO $db,array $item): bool {
    $q=$db->prepare('SELECT contact FROM submissions WHERE id=?'); $q->execute([(int)($item['submission_id']??0)]);
    $contact=$q->fetchColumn();
    return is_string($contact) && filter_var($contact,FILTER_VALIDATE_EMAIL)!==false && $contact===($item['to']??'');
}
