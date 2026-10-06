<?php
declare(strict_types=1);
require_once __DIR__.'/content.php';
require_once __DIR__.'/admin_email.php';
function et_content_monitor_meta(PDO $db): array {
 $meta=[];foreach($db->query("SELECT setting_key,setting_value FROM app_settings WHERE setting_key LIKE 'content_monitor_%'") as $row){$value=json_decode($row['setting_value'],true);if(is_array($value))$meta[(int)substr($row['setting_key'],16)]=$value;}return $meta;
}
function et_content_fingerprint(array $item): string {
 $fields=[];foreach(['category','audience','title','excerpt','body','source_name','source_url','external_url','media_type','media_url','media_caption','destination_type'] as $field)$fields[]=(string)($item[$field]??'');return hash('sha256',json_encode($fields));
}
function et_content_is_reviewed(array $item,array $meta): bool {return !empty($meta['reviewed_at']) && hash_equals((string)($meta['fingerprint']??''),et_content_fingerprint($item));}
function et_content_save_monitor(PDO $db,int $id,array $item,bool $reviewed,int $userId,array $old): void {
 $meta=$old;unset($meta['source_logo']);
 if($reviewed){$meta['reviewed_at']=et_utc_now();$meta['reviewed_by']=$userId;$meta['fingerprint']=et_content_fingerprint($item);}
 et_email_save($db,'content_monitor_'.$id,json_encode($meta,JSON_THROW_ON_ERROR));
}
function et_content_source_html(array $item,array $meta): string {
 $url=(string)($item['source_url']??'');if(!$url || !et_is_safe_public_url($url))return '';
 $name=trim((string)($item['source_name']??'')) ?: (string)parse_url($url,PHP_URL_HOST);
 $escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
 return '<a class="announcement-source-chip" href="'.$escape($url).'" target="_blank" rel="noopener noreferrer">'.'<span><small>Source</small><strong>'.$escape($name).'</strong></span><span aria-hidden="true">&#8599;</span></a>';
}
