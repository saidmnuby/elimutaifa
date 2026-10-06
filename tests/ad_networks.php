<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/ad_networks.php';
function ad_check(bool $ok,string $message): void { if(!$ok) throw new RuntimeException($message); }
$db=et_open_database(':memory:');
$input=['name'=>'Google display','provider'=>'adsense','slot'=>'bottom','status'=>'draft','publisher'=>'ca-pub-1234567890123456','unit_code'=>'1234567890','targets'=>['home'],'priority'=>'50'];
$unit=et_ad_validate($input); $unit['id']=str_repeat('a',24);
et_email_save($db,'ad_unit_'.$unit['id'],json_encode($unit));
ad_check(et_ad_public_units($db,'home')===[],'Draft unit exposed publicly');
try {et_ad_validate(array_replace($input,['status'=>'published'])); throw new RuntimeException('Unready provider published');} catch(InvalidArgumentException){}
$unit=et_ad_validate(array_replace($input,['status'=>'published','consent_ready'=>'1'])); $unit['id']=str_repeat('a',24); et_email_save($db,'ad_unit_'.$unit['id'],json_encode($unit));
$entries=et_ad_public_units($db,'home'); ad_check(count($entries)===1 && $entries[0]['provider']==='adsense','Published unit missing');
ad_check(et_ad_public_units($db,'privacy')===[],'Page targeting ignored');
ad_check(hash_equals(et_ad_token($db,$unit['id'],'home',$entries[0]['expires']),$entries[0]['token']),'Event token invalid');
ad_check(!hash_equals(et_ad_token($db,$unit['id'],'privacy',$entries[0]['expires']),$entries[0]['token']),'Event token not page bound');
$_SERVER['HTTP_USER_AGENT']='Fixture browser'; $_SERVER['REMOTE_ADDR']='127.0.0.1';
et_ad_record($db,$unit['id'],'mounted'); et_ad_record($db,$unit['id'],'mounted'); et_ad_record($db,$unit['id'],'failed');
$stats=et_ad_stats($db)[$unit['id']]; ad_check($stats['mounted']===1 && $stats['failed']===1,'Delivery signals not deduplicated');
$_SERVER['HTTP_DNT']='1'; et_ad_record($db,$unit['id'],'loaded'); ad_check(!isset(et_ad_stats($db)[$unit['id']]['loaded']),'Do Not Track ignored'); unset($_SERVER['HTTP_DNT']);
$native=array_replace($input,['provider'=>'adsterra','publisher'=>'','unit_code'=>str_repeat('b',32),'script_url'=>'https://example.com/'.str_repeat('b',32).'/invoke.js']); et_ad_validate($native);
$banner=et_ad_validate(array_replace($native,['ad_format'=>'728x90','status'=>'published','consent_ready'=>'1']));
ad_check($banner['ad_format']==='728x90','Banner size not preserved');
$banner['id']=str_repeat('d',24); et_email_save($db,'ad_unit_'.$banner['id'],json_encode($banner));
$bannerEntries=array_filter(et_ad_public_units($db,'home'),static fn($entry)=>$entry['network_id']===$banner['id']);
ad_check(reset($bannerEntries)['ad_format']==='728x90','Banner size missing from API');
ad_check(et_ad_validate($native)['ad_format']==='native','Legacy Native Banner default changed');
foreach (['top','bottom','left','right','square'] as $slot) {
    $targets=in_array($slot,['left','right'],true)?['announcements']:($slot==='square'?['csee-schools']:['home']);
    $formats=in_array($slot,['left','right'],true)?['native','160x300','160x600']:($slot==='square'?['native','300x250']:array_keys(ET_ADSTERRA_FORMATS));
    foreach($formats as $format) ad_check(et_ad_validate(array_replace($native,['slot'=>$slot,'targets'=>$targets,'ad_format'=>$format]))['ad_format']===$format,'Compatible slot/size rejected');
}
foreach (['left','right','square'] as $slot) {
    try { et_ad_validate(array_replace($native,['slot'=>$slot,'targets'=>$slot==='square'?['csee-schools']:['announcements'],'ad_format'=>'728x90'])); throw new RuntimeException('Oversized side/square format accepted'); } catch(InvalidArgumentException) {}
}
try { et_ad_validate(array_replace($native,['ad_format'=>'1x999999'])); throw new RuntimeException('Unapproved dimensions accepted'); } catch(InvalidArgumentException) {}
foreach(['javascript:alert(1)','https://localhost/'.str_repeat('b',32).'/invoke.js','https://example.com/other/invoke.js'] as $url) {
    try {et_ad_validate(array_replace($native,['script_url'=>$url])); throw new RuntimeException('Unsafe/mismatched network URL accepted');} catch(InvalidArgumentException){}
}
echo "PASS: provider IDs, ready gate, targeting, signed events, signal deduplication, DNT and unsafe URLs.\n";

$auto=et_ad_validate(array_replace($input,['provider'=>'adsense_auto','unit_code'=>'','slot'=>'','status'=>'published','consent_ready'=>'1','targets'=>['home','announcements']]));
ad_check($auto['slot']==='auto' && $auto['unit_code']==='','Auto ads required a display slot');
$auto['id']=str_repeat('c',24); et_email_save($db,'ad_unit_'.$auto['id'],json_encode($auto));
ad_check(count(et_ad_public_units($db,'announcements'))===1,'Auto ads targeting failed');
ad_check(et_ad_public_units($db,'csee')===[],'Auto ads appeared on a search page');
foreach([['csee'],['all'],['privacy'],['results'],['form-one']] as $targets) {
    $validated=et_ad_validate(array_replace($auto,['targets'=>$targets]));
    ad_check($validated['targets']===$targets,'Auto ads rejected public pages');
}
try {et_ad_validate(array_replace($auto,['targets'=>['admin']]));throw new RuntimeException('Auto ads accepted admin pages');}catch(InvalidArgumentException){}
try {et_ad_validate(array_replace($auto,['publisher'=>'bad']));throw new RuntimeException('Invalid Auto ads publisher accepted');}catch(InvalidArgumentException){}
$auto['ends_at']=gmdate('Y-m-d H:i:s',time()-60); et_email_save($db,'ad_unit_'.$auto['id'],json_encode($auto));
ad_check(et_ad_public_units($db,'announcements')===[],'Expired Auto ads delivered');
echo "PASS: Auto ads publisher, no numeric slot, public page targeting and schedule.\n";

$auto['status']='deleted';et_email_save($db,'ad_unit_'.$auto['id'],json_encode($auto));
ad_check(!isset(et_ad_units($db)[$auto['id']]),'Deleted unit still listed');
$q=$db->prepare('SELECT setting_value FROM app_settings WHERE setting_key=?');$q->execute(['ad_unit_'.$auto['id']]);
ad_check(json_decode($q->fetchColumn(),true)['status']==='deleted','Deleted unit was not retained in database');
echo "PASS: removed network ad remains in database and is excluded from active listings.\n";
