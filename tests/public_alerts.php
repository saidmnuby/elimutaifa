<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/public_alerts.php';
require_once dirname(__DIR__).'/includes/email_template.php';
require_once dirname(__DIR__).'/includes/education_messages.php';
require_once dirname(__DIR__).'/includes/exam_landing.php';
function public_check(bool $ok,string $message): void {if(!$ok) throw new RuntimeException($message);}
$db=et_open_database(':memory:');
foreach(['form_one_cycles','form_five_cycles'] as $table) $db->exec('CREATE TABLE '.$table.'(id INTEGER PRIMARY KEY,cycle_key TEXT,intake_year INTEGER,exam_year INTEGER,round_label TEXT,source_url TEXT,status TEXT,verified_at TEXT)');
$originalBase=getenv('ELIMUTAIFA_PUBLIC_BASE_URL');putenv('ELIMUTAIFA_PUBLIC_BASE_URL=https://example.com');
try {
 et_email_save($db,'admin_email_enabled','1');
 $existing=et_exam_legacy_cycle('csee',2025);$existing['verified_at']=et_utc_now();et_email_save($db,et_exam_key('csee',2025),json_encode($existing));
 public_check(et_public_subscribe($db,'Visitor@example.com',static fn()=>true)==='pending','Subscription not pending');
 public_check(et_public_subscribe($db,'visitor@example.com',static fn()=>true)==='pending','Same-day confirmation not reused');
 public_check((int)$db->query("SELECT COUNT(*) FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%'")->fetchColumn()===1,'Repeated confirmation email queued');
 public_check(et_public_alert_run($db)===0,'Unconfirmed subscriber received updates');
 $confirm=json_decode($db->query("SELECT setting_value FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%'")->fetchColumn(),true);
 public_check(et_public_alert_recipient($db,$confirm),'Pending confirmation rejected');
 public_check(str_contains(et_email_html($confirm),'href="https://example.com/contribution/alerts.php?'),'Confirmation button missing');
 parse_str((string)parse_url($confirm['action_url'],PHP_URL_QUERY),$params);
 $bad=false;try{et_public_subscription_action($db,$params['subscriber'],str_repeat('0',64),'confirm');}catch(InvalidArgumentException){$bad=true;}public_check($bad,'Invalid token accepted');
 $sent=[];et_email_process($db,static function($mail)use(&$sent){$sent[]=$mail;});public_check(count($sent)===1,'Confirmation transport blocked');
 et_public_subscription_action($db,$params['subscriber'],$params['token'],'confirm');
 public_check(et_public_alert_run($db)===0,'Existing cycle advertised as new');
 foreach(ET_EXAM_LEVELS as $level) { $cycle=et_exam_legacy_cycle($level,2026);$cycle['verified_at']=et_utc_now();et_email_save($db,et_exam_key($level,2026),json_encode($cycle)); }
 $unverified=et_exam_legacy_cycle('ftna',2025);et_email_save($db,et_exam_key('ftna',2025),json_encode($unverified));
 $draft=et_exam_legacy_cycle('psle',2024);$draft['status']='draft';$draft['verified_at']=et_utc_now();et_email_save($db,et_exam_key('psle',2024),json_encode($draft));
 foreach(['form_one_cycles'=>'https://selection.tamisemi.go.tz/allocations/2025/first/index.html','form_five_cycles'=>'https://selform.tamisemi.go.tz/content/selection-and-allocation/2026/first/index.html'] as $table=>$source) $db->prepare('INSERT INTO '.$table.' VALUES(1,?,?,?,?,?,?,?)')->execute(['2026-first',2026,2025,'First',$source,'published',et_utc_now()]);
 public_check(et_public_alert_run($db)===7,'All seven levels not queued, or draft/unverified included');
 public_check(et_public_alert_run($db)===0,'Release notifications duplicated');
 $olderGuide=et_exam_legacy_cycle('csee',2023);et_email_save($db,et_exam_key('csee',2023),json_encode($olderGuide));
 $recentGuide=et_exam_legacy_cycle('csee',2024);et_email_save($db,et_exam_key('csee',2024),json_encode($recentGuide));
 $guides=et_education_message_choices($db);
 public_check(!isset($guides['results|csee|2023'],$guides['results|csee|2023|school']),'Older than three-year window offered');
 public_check(isset($guides['results|csee|2024'],$guides['results|csee|2025'],$guides['results|csee|2026']),'Three recent published years omitted');
 $removeGuide=$db->prepare('DELETE FROM app_settings WHERE setting_key=?');foreach([2023,2024] as $fixtureYear)$removeGuide->execute([et_exam_key('csee',$fixtureYear)]);
 public_check(isset($guides['results|csee|2026'],$guides['selection|form-one|2026-first'],$guides['selection|form-five|2026-first']),'Guide options omitted available services');
 public_check(!isset($guides['results|psle|2024']),'Draft cycle offered as email guide');
 public_check($guides['results|csee|2026']['action_url']==='https://example.com/results/csee/?year=2026','Guide year link incorrect');
 public_check(isset($guides['results|csee|2026'],$guides['results|psle|2026'],$guides['selection|form-one|2026-first']),'Combined card school button omitted');
 public_check($guides['results|csee|2026']['action_url']==='https://example.com/results/csee/?year=2026','Secondary school guide went to index search');
 public_check(str_ends_with($guides['results|psle|2026']['action_url'],'?year=2026'),'Primary school guide missed the location form');
 public_check(str_contains($guides['results|psle|2026']['body'],'halmashauri/wilaya') && str_contains($guides['results|psle|2026']['body'],'Index search') && str_contains($guides['results|psle|2026']['body'],'School search'),'Combined card omitted clearly labelled index or school instructions');
 public_check(!isset($guides['selection|form-five|2026-first|index']),'Form Five index search invented');
 public_check(str_contains(et_exam_render_years('<form action="schools/" method="post"><select name="finalexamYear"></select></form>','psle',$db,2026),'id="school-search"'),'Primary landing anchor missing');
 public_check(str_contains($guides['selection|form-five|2026-first']['body'],'orodha ya shule') && !str_contains($guides['selection|form-five|2026-first']['body'],'Weka namba ya'),'Form Five guide claims unsupported index search');
 public_check(str_contains(et_email_html(['event'=>'staff_email']+$guides['results|csee|2026']),'Fungua ukurasa wa Matokeo CSEE 2026'),'Email guide button missing');
 $combinedHtml=et_email_html(['event'=>'staff_email']+$guides['results|csee|2026']);
 public_check(substr_count($combinedHtml,'<a href=')===1 && str_contains($combinedHtml,'School search') && str_contains($combinedHtml,'Index search'),'Single card omitted school instructions/button');
 public_check(!isset($guides['results|csee|2026|school']) && !isset($guides['selection|form-five|2026-first']['school_action_url']),'Duplicate cards or unsupported second method offered');
 $landing=et_exam_render_years('<select name="examYear"></select>','csee',$db,2026);
 public_check(str_contains($landing,'value="2026" selected'),'Guide landing did not preselect published year');
 public_check(!str_contains(et_exam_render_years('<select name="examYear"></select>','csee',$db,2099),' selected'),'Unavailable year preselected');
 $releaseItems=[];$firstReleaseKey='';foreach($db->query("SELECT setting_key,setting_value FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%'") as $row){$mail=json_decode($row['setting_value'],true);if(($mail['event']??'')==='public_release'){$releaseItems[]=$mail;if($firstReleaseKey==='')$firstReleaseKey=$row['setting_key'];}}
 public_check(count($releaseItems)===7 && et_public_alert_recipient($db,$releaseItems[0]),'Verified public recipient rejected');
 $first=$releaseItems[0];$releaseLevel=explode('-',$first['release_id'])[1];
 if(str_starts_with($first['release_id'],'results-')) {
  $key=et_exam_key($releaseLevel,2026);$cycle=json_decode(et_email_setting($db,$key),true);$cycle['status']='suspended';et_email_save($db,$key,json_encode($cycle));
  public_check(!et_public_alert_recipient($db,$first),'Suspended cycle delivered');$cycle['status']='published';et_email_save($db,$key,json_encode($cycle));
 }
 $html=et_email_html($first);public_check(str_contains($html,'Acha kupata taarifa') && str_contains($html,'TAARIFA ZA ELIMUTAIFA'),'Update branding/unsubscribe missing');
 $delivered=count($sent);et_email_process($db,static function($mail)use(&$sent){$sent[]=$mail;},[$firstReleaseKey]);public_check(count($sent)===$delivered+1,'Public visitor update incorrectly requires an admin account');
 parse_str((string)parse_url($first['unsubscribe_url'],PHP_URL_QUERY),$unsubscribe);
 et_public_subscription_action($db,$unsubscribe['subscriber'],$unsubscribe['token'],'unsubscribe');
 et_public_subscription_action($db,$unsubscribe['subscriber'],$unsubscribe['token'],'unsubscribe');
 public_check(!str_contains(et_email_setting($db,$unsubscribe['subscriber']),'visitor@example.com'),'Unsubscribed email retained in subscription');
 $before=count($sent);et_email_process($db,static function($mail)use(&$sent){$sent[]=$mail;});public_check(count($sent)===$before,'Unsubscribed visitor received pending updates');
 public_check(et_public_alert_run($db)===0,'Unsubscribed visitor requeued');
 public_check(et_public_subscribe($db,'second@example.com',static fn()=>true)==='pending','Second subscriber not queued');
 $secondKey=et_public_subscriber_key('second@example.com');$expired=json_decode(et_email_setting($db,$secondKey),true);$expired['expires_at']=time()-1;et_email_save($db,$secondKey,json_encode($expired));
 foreach($db->query("SELECT setting_value FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%'") as $row){$mail=json_decode($row['setting_value'],true);if(($mail['subscriber_key']??'')===$secondKey) public_check(!et_public_alert_recipient($db,$mail),'Expired confirmation delivered');}
 // Durable marker survives outbox cleanup and prevents another notification.
 et_public_subscribe($db,'visitor@example.com',static fn()=>true);
 foreach($db->query("SELECT setting_value FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%'") as $row){$mail=json_decode($row['setting_value'],true);if(($mail['event']??'')==='public_subscription_confirm' && ($mail['subscriber_key']??'')===$params['subscriber'] && et_public_alert_recipient($db,$mail)){$new=$mail;}}
 parse_str((string)parse_url($new['action_url'],PHP_URL_QUERY),$again);et_public_subscription_action($db,$again['subscriber'],$again['token'],'confirm');
 $late=et_exam_legacy_cycle('acsee',2025);$late['verified_at']=et_utc_now();et_email_save($db,et_exam_key('acsee',2025),json_encode($late));
 public_check(et_public_alert_run($db)===1,'New confirmed subscriber missed later publication');
 $db->exec("DELETE FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%'");public_check(et_public_alert_run($db)===0,'Cleanup caused duplicate release');
 et_email_save($db,'admin_email_enabled','0');public_check(et_public_alert_run($db)===0,'Paused sender queued');
 $before=(int)$db->query("SELECT COUNT(*) FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%'")->fetchColumn();
 public_check(et_public_subscribe_contributor($db,'automatic@example.com',static fn()=>[])==='active','Contribution did not activate automatically while sender paused');
 public_check(et_public_subscribe_contributor($db,'automatic@example.com',static fn()=>[])==='active','Repeat contribution changed active subscription');
 public_check((int)$db->query("SELECT COUNT(*) FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%'")->fetchColumn()===$before,'Automatic contribution generated a confirmation email');
 $automaticKey=et_public_subscriber_key('automatic@example.com');$automatic=json_decode(et_email_setting($db,$automaticKey),true);
 public_check(empty($automatic['confirmation_hash']) && $automatic['enrollment']==='contribution','Automatic enrollment retained confirmation requirement');
 et_public_subscription_action($db,$automaticKey,$automatic['unsubscribe_token'],'unsubscribe');
 public_check(et_public_subscribe_contributor($db,'automatic@example.com',static fn()=>[])==='unsubscribed','Another contribution undid unsubscribe');
 foreach(['http://evil.example','https://user:pass@example.com','https://example.com/?token=bad'] as $badBase) {putenv('ELIMUTAIFA_PUBLIC_BASE_URL='.$badBase);$bad=false;try{et_public_alerts_base();}catch(RuntimeException){$bad=true;}public_check($bad,'Unsafe public base URL accepted');}
} finally {if($originalBase===false)putenv('ELIMUTAIFA_PUBLIC_BASE_URL');else putenv('ELIMUTAIFA_PUBLIC_BASE_URL='.$originalBase);}
echo "PASS: opt-in, confirmation, expiry, seven levels, publication gating, unsubscribe, offline catch-up and durable deduplication. No live email sent.\n";
