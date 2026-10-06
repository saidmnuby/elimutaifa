<?php
declare(strict_types=1);
require_once __DIR__.'/placements.php';
require_once __DIR__.'/admin_email.php';
require_once __DIR__.'/monitoring.php';

const ET_ADSTERRA_FORMATS = ['native'=>'Native Banner','728x90'=>'728 x 90','320x50'=>'320 x 50','300x250'=>'300 x 250','160x300'=>'160 x 300','160x600'=>'160 x 600','468x60'=>'468 x 60'];

function et_ad_units(PDO $db): array {
    $units=[];
    foreach($db->query("SELECT setting_key,setting_value FROM app_settings WHERE setting_key LIKE 'ad_unit_%'") as $row) {
        $unit=json_decode($row['setting_value'],true);
        if(is_array($unit) && ($unit['status']??'')!=='deleted' && preg_match('/^[a-f0-9]{24}$/D',(string)($unit['id'] ?? ''))) $units[$unit['id']]=$unit;
    }
    return $units;
}
function et_ad_validate(array $input): array {
    $unit=[];
    foreach(['name','provider','slot','status','publisher','unit_code','script_url','starts_at','ends_at'] as $key) $unit[$key]=trim((string)($input[$key] ?? ''));
    if(mb_strlen($unit['name'])<3 || mb_strlen($unit['name'])>140) throw new InvalidArgumentException('Use 3 to 140 characters for the name.');
    if(!in_array($unit['provider'],['adsense','adsense_auto','adsterra'],true)) throw new InvalidArgumentException('Choose a supported provider.');
    if($unit['provider']==='adsense_auto') { $unit['slot']='auto'; $unit['unit_code']=''; $unit['script_url']=''; }
    if(!in_array($unit['slot'],['top','bottom','left','right','square','auto'],true)) throw new InvalidArgumentException('Choose above, below, left or right content.');
    if(!in_array($unit['status'],['draft','published','archived'],true)) throw new InvalidArgumentException('Choose a valid status.');
    $unit['targets']=array_values(array_unique(is_array($input['targets'] ?? null) ? $input['targets'] : []));
    if(!$unit['targets']) throw new InvalidArgumentException('Choose at least one display page.');
    foreach($unit['targets'] as $target) if(!is_string($target) || !isset(et_placement_targets()[$target])) throw new InvalidArgumentException('Invalid display page.');
    if(in_array($unit['slot'],['left','right'],true) && $unit['targets']!==['announcements']) throw new InvalidArgumentException('Left and right positions require Announcements as the only display page.');
    if($unit['slot']==='square') foreach($unit['targets'] as $target) if(!in_array($target,['schools','results','levels'],true) && !et_square_placement_page($target)) throw new InvalidArgumentException('Square ads require school or selection pages only.');
    if($unit['provider']!=='adsense_auto' && $unit['slot']==='auto') throw new InvalidArgumentException('Automatic placement is only for AdSense Auto ads.');
    $unit['targets']=et_placement_unique_targets($unit['targets']);
    $unit['priority']=filter_var($input['priority'] ?? 0,FILTER_VALIDATE_INT);
    if($unit['priority']===false || $unit['priority']<0 || $unit['priority']>100) throw new InvalidArgumentException('Priority must be 0 to 100.');
    if(in_array($unit['provider'],['adsense','adsense_auto'],true)) {
        if(!preg_match('/^ca-pub-[0-9]{16}$/D',$unit['publisher']) || ($unit['provider']==='adsense' && !preg_match('/^[0-9]{5,20}$/D',$unit['unit_code']))) throw new InvalidArgumentException($unit['provider']==='adsense_auto'?'Enter a valid AdSense publisher ID (ca-pub- followed by 16 digits).':'Enter the publisher ID and numeric ad slot from your AdSense display ad code.');
        $unit['script_url']='';
    } else {
        $unit['ad_format'] = (string)($input['ad_format'] ?? 'native');
        if (!isset(ET_ADSTERRA_FORMATS[$unit['ad_format']])) throw new InvalidArgumentException('Choose a supported Adsterra format matching the provider code.');
        if (in_array($unit['slot'], ['left','right'], true) && !in_array($unit['ad_format'], ['native','160x300','160x600'], true)) throw new InvalidArgumentException('Side positions need a 160-pixel-wide banner or Native Banner.');
        if ($unit['slot']==='square' && !in_array($unit['ad_format'], ['native','300x250'], true)) throw new InvalidArgumentException('Square positions need 300 x 250 or Native Banner.');
        if ($unit['ad_format'] !== 'native' && $unit['slot'] === 'auto') throw new InvalidArgumentException('Choose a display position.');
        if(!preg_match('/^[a-f0-9]{32}$/D',$unit['unit_code']) || !et_is_safe_public_url($unit['script_url'])) throw new InvalidArgumentException('Enter the Native Banner key and HTTPS invoke.js URL supplied by Adsterra.');
        $url=parse_url($unit['script_url']);
        $host=strtolower((string)($url['host'] ?? ''));
        if(!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/D',$host) || filter_var($host,FILTER_VALIDATE_IP) || preg_match('/\.(?:local|internal|localhost)$/D',$host) || isset($url['user']) || isset($url['pass']) || isset($url['port'])) throw new InvalidArgumentException('Use the public HTTPS script domain supplied by Adsterra.');
        if(($url['scheme'] ?? '')!=='https' || isset($url['query']) || isset($url['fragment']) || ($url['path'] ?? '')!=='/'.$unit['unit_code'].'/invoke.js') throw new InvalidArgumentException('Use the exact HTTPS Native Banner URL ending in /your-key/invoke.js.');
        $unit['publisher']='';
    }
    $unit['consent_ready']=isset($input['consent_ready']);
    if($unit['status']==='published' && !$unit['consent_ready']) throw new InvalidArgumentException('Complete provider approval and required consent setup before publishing.');
    foreach(['starts_at','ends_at'] as $key) {
        $raw=$unit[$key]; $unit[$key]=$raw===''?null:et_local_datetime_to_utc($raw);
        if($raw!=='' && (!$unit[$key] || et_utc_datetime_to_local($unit[$key])!==$raw)) throw new InvalidArgumentException('Choose a valid schedule.');
    }
    if($unit['starts_at'] && $unit['ends_at'] && $unit['ends_at']<=$unit['starts_at']) throw new InvalidArgumentException('End time must follow start time.');
    return $unit;
}
function et_ad_token(PDO $db,string $id,string $page,int $expires): string {
    return hash_hmac('sha256',$id.'|'.$page.'|'.$expires,et_monitoring_secret($db));
}
function et_ad_public_units(PDO $db,string $page): array {
    $items=[]; $now=et_utc_now();
    foreach(et_ad_units($db) as $unit) {
        if($unit['status']!=='published' || empty($unit['consent_ready']) || ($unit['starts_at'] && $unit['starts_at']>$now) || ($unit['ends_at'] && $unit['ends_at']<=$now) || !et_placement_matches($unit['targets'],$page)) continue;
        if(in_array($unit['slot'],['left','right'],true) && $page!=='announcements') continue;
        if($unit['slot']==='square' && !et_square_placement_page($page)) continue;
        $expires=time()+3600;
        $items[]=['id'=>'network-'.$unit['id'],'network_id'=>$unit['id'],'provider'=>$unit['provider'],'title'=>$unit['name'],'slot'=>$unit['slot'],'priority'=>$unit['priority'],'publisher'=>$unit['publisher'],'unit_code'=>$unit['unit_code'],'script_url'=>$unit['script_url'],'ad_format'=>$unit['ad_format']??'native','expires'=>$expires,'token'=>et_ad_token($db,$unit['id'],$page,$expires)];
    }
    return $items;
}
/** These are local delivery signals, never billable ad impressions or earnings. */
function et_ad_record(PDO $db,string $id,string $event): void {
    if(!et_monitoring_enabled() || ($_SERVER['HTTP_DNT'] ?? '')==='1' || preg_match('/bot|crawler|spider/i',$_SERVER['HTTP_USER_AGENT'] ?? '')) return;
    $day=(new DateTimeImmutable('now',new DateTimeZone('Africa/Dar_es_Salaam')))->format('Y-m-d');
    $visitor=hash_hmac('sha256',($_SERVER['REMOTE_ADDR'] ?? '').'|'.($_SERVER['HTTP_USER_AGENT'] ?? '').'|'.$day,et_monitoring_secret($db));
    $key='ad_event_'.hash('sha256',$id.'|'.$event.'|'.$visitor.'|'.gmdate('Y-m-d-H'));
    $db->beginTransaction();
    try {
        $q=$db->prepare(et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO NOTHING'));
        $q->execute([$key,'1',et_utc_now()]);
        if($q->rowCount()===1) {
            $q=$db->prepare(et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO UPDATE SET setting_value=app_settings.setting_value+1,updated_at=excluded.updated_at'));
            $q->execute(['ad_stat_'.$day.'_'.$id.'_'.$event,'1',et_utc_now()]);
        }
        $db->commit();
    } catch(Throwable $e) { if($db->inTransaction()) $db->rollBack(); throw $e; }
    if(random_int(1,20)===1) {
        $db->prepare("DELETE FROM app_settings WHERE setting_key LIKE 'ad_event_%' AND updated_at<?")->execute([gmdate('Y-m-d H:i:s',time()-86400)]);
        $db->prepare("DELETE FROM app_settings WHERE setting_key LIKE 'ad_stat_%' AND updated_at<?")->execute([gmdate('Y-m-d H:i:s',time()-60*86400)]);
    }
}
function et_ad_stats(PDO $db): array {
    $stats=[];
    $q=$db->prepare("SELECT setting_key,setting_value FROM app_settings WHERE setting_key LIKE 'ad_stat_%' AND updated_at>=?");
    $q->execute([gmdate('Y-m-d H:i:s',time()-7*86400)]);
    foreach($q as $row) if(preg_match('/^ad_stat_[0-9-]+_([a-f0-9]{24})_(mounted|loaded|failed)$/D',$row['setting_key'],$m)) $stats[$m[1]][$m[2]]=($stats[$m[1]][$m[2]] ?? 0)+(int)$row['setting_value'];
    return $stats;
}

/** Public page positions already reserved by another published placement. */
function et_ad_reserved_pages(PDO $db, int $directId=0, string $networkId=''): array {
    $reserved=[];
    $coverage=et_placement_target_coverage();
    $rows=$db->query("SELECT id,slot,targets,ends_at FROM placement_items WHERE status='published'")->fetchAll();
    foreach($rows as $row) {
        if((int)$row['id']===$directId || ($row['ends_at'] && $row['ends_at']<=et_utc_now())) continue;
        foreach(json_decode($row['targets'],true)?:[] as $target) foreach($coverage[$target]??[] as $page) $reserved[$row['slot']][$page]=true;
    }
    foreach(et_ad_units($db) as $id=>$unit) {
        if($id===$networkId || $unit['status']!=='published' || ($unit['ends_at'] && $unit['ends_at']<=et_utc_now())) continue;
        foreach($unit['targets'] as $target) foreach($coverage[$target]??[] as $page) $reserved[$unit['slot']][$page]=true;
    }
    return array_map(static fn($pages)=>array_keys($pages),$reserved);
}

function et_ad_target_reserved(array $reserved, string $slot, array $targets): bool {
    if ($slot !== 'square') return false;
    $coverage=et_placement_target_coverage();
    foreach($targets as $target) if(array_intersect($coverage[$target]??[], $reserved[$slot]??[])) return true;
    return false;
}
