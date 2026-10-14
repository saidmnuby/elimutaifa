<?php
declare(strict_types=1);
require_once __DIR__.'/backend.php';

function tw_email_ready(): bool {return tw_setting('smtp_host')!=='' && tw_setting('mail_from')!=='' && tw_setting('notify_email')!=='' && (tw_setting('smtp_user')==='' || tw_setting('smtp_password')!=='');}
function tw_sheets_ready(): bool {return tw_setting('google_service_account_file')!=='' && tw_setting('google_sheet_id')!=='';}
function tw_mailer(): PHPMailer\PHPMailer\PHPMailer {
    require_once __DIR__.'/../lib/phpmailer/Exception.php';
    require_once __DIR__.'/../lib/phpmailer/SMTP.php';
    require_once __DIR__.'/../lib/phpmailer/PHPMailer.php';
    $mail=new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();$mail->Host=tw_setting('smtp_host');$mail->Port=(int)tw_setting('smtp_port','587');
    $encryption=tw_setting('smtp_encryption','tls');if(!in_array($encryption,['tls','ssl'],true))throw new RuntimeException('TLS required');
    $mail->SMTPSecure=$encryption;$mail->SMTPAuth=tw_setting('smtp_user')!=='';$mail->Username=tw_setting('smtp_user');$mail->Password=tw_setting('smtp_password');
    $mail->Timeout=12;$mail->CharSet='UTF-8';$mail->setFrom(tw_setting('mail_from'),'TechwareTz');$mail->isHTML(false);return $mail;
}
function tw_send_email(array $order): void {
    $mail=tw_mailer();$mail->addAddress(tw_setting('notify_email'));
    $mail->Subject='New TechwareTz order — '.$order['reference'];
    $lines=['New project order',$order['reference'],'Received: '.(new DateTimeImmutable($order['createdAt']))->setTimezone(new DateTimeZone('Africa/Dar_es_Salaam'))->format('d M Y H:i').' EAT',''];
    foreach($order['data'] as $key=>$value)$lines[]=ucfirst($key).': '.$value;
    $lines[]='';$lines[]='Review this request in the protected TechwareTz request desk.';
    $mail->Body=implode("\n",$lines);$mail->isHTML(false);
    // Stable Message-ID helps diagnose/reconcile an uncertain SMTP acknowledgement.
    $domain=substr(strrchr(tw_setting('mail_from'),'@') ?: '@techwaretz.local',1);
    $mail->MessageID='<order-'.strtolower($order['reference']).'@'.$domain.'>';
    $mail->send();
}
function tw_google_http(string $url,?array $body=null,string $token='',bool $form=false,string $method='POST'): array {
    $host=parse_url($url,PHP_URL_HOST);
    if(!in_array($host,['oauth2.googleapis.com','sheets.googleapis.com'],true) || parse_url($url,PHP_URL_SCHEME)!=='https')throw new RuntimeException('Host rejected');
    $curl=curl_init($url);$headers=[];
    if($token!=='')$headers[]='Authorization: Bearer '.$token;
    if($body!==null)$headers[]='Content-Type: '.($form?'application/x-www-form-urlencoded':'application/json');
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_HTTPHEADER=>$headers,CURLOPT_CUSTOMREQUEST=>$method]);
    if($body!==null)curl_setopt($curl,CURLOPT_POSTFIELDS,$form?http_build_query($body):json_encode($body,JSON_THROW_ON_ERROR));
    $response=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
    if($response===false||$status<200||$status>=300)throw new RuntimeException('Google request failed');
    return json_decode($response,true,512,JSON_THROW_ON_ERROR);
}
function tw_google_token(): string {
    static $token=null;if($token!==null)return $token;
    $file=tw_setting('google_service_account_file');
    if(!is_file($file))throw new RuntimeException('Service account unavailable');
    $key=json_decode((string)file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
    if(($key['type'] ?? '')!=='service_account'||empty($key['private_key'])||empty($key['client_email']))throw new RuntimeException('Invalid service account');
    $encode=static fn(string $v):string=>rtrim(strtr(base64_encode($v),'+/','-_'),'=');
    $now=time();$header=$encode(json_encode(['alg'=>'RS256','typ'=>'JWT'],JSON_THROW_ON_ERROR));
    $payload=$encode(json_encode(['iss'=>$key['client_email'],'scope'=>'https://www.googleapis.com/auth/spreadsheets','aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+3600],JSON_THROW_ON_ERROR));
    $unsigned=$header.'.'.$payload;
    if(!openssl_sign($unsigned,$signature,$key['private_key'],OPENSSL_ALGO_SHA256))throw new RuntimeException('Signing failed');
    $reply=tw_google_http('https://oauth2.googleapis.com/token',['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$unsigned.'.'.$encode($signature)],'',true);
    if(empty($reply['access_token']))throw new RuntimeException('Token unavailable');return $token=(string)$reply['access_token'];
}
function tw_sheet_headers(): array {return ['Reference','Received (EAT)','Status','Customer name','Email','Phone / WhatsApp','Plan','Website type','Style','Website name','Colours','Content readiness','Budget / timeline','Reference website','Project details'];}
function tw_sheet_row(array $order): array {
    $d=$order['data'];return [$order['reference'],(new DateTimeImmutable($order['createdAt']))->setTimezone(new DateTimeZone('Africa/Dar_es_Salaam'))->format('Y-m-d H:i:s'),$order['status'],$d['name'],$d['email'],$d['phone'],$d['plan'],$d['type'],$d['style'],$d['siteName'],$d['colours'],$d['readiness'],$d['budget'],$d['reference'],$d['details']];
}
function tw_sync_sheet(array $order): void {
    $id=tw_setting('google_sheet_id');if(!preg_match('/^[a-zA-Z0-9_-]+$/D',$id))throw new RuntimeException('Invalid spreadsheet ID');
    $tab="'".str_replace("'","''",tw_setting('google_sheet_tab','Orders'))."'";
    $base='https://sheets.googleapis.com/v4/spreadsheets/'.rawurlencode($id).'/values/';$token=tw_google_token();
    $rows=tw_google_http($base.rawurlencode($tab.'!A:A'),null,$token,false,'GET')['values'] ?? [];
    $found=null;foreach($rows as $index=>$row)if(($row[0] ?? '')===$order['reference']){$found=$index+1;break;}
    if($found!==null) {
        $response=tw_google_http($base.rawurlencode($tab.'!A'.$found.':O'.$found).'?valueInputOption=RAW',['values'=>[tw_sheet_row($order)]],$token,false,'PUT');
        if((int)($response['updatedRows'] ?? 0)!==1)throw new RuntimeException('Sheet update unconfirmed');
    } else {
        if(!$rows)tw_google_http($base.rawurlencode($tab.'!A1:O1').'?valueInputOption=RAW',['values'=>[tw_sheet_headers()]],$token,false,'PUT');
        $response=tw_google_http($base.rawurlencode($tab.'!A:O').':append?valueInputOption=RAW&insertDataOption=INSERT_ROWS',['values'=>[tw_sheet_row($order)]],$token);
        if((int)($response['updates']['updatedRows'] ?? 0)!==1)throw new RuntimeException('Sheet append unconfirmed');
    }
}
function tw_dispatch_jobs(int $limit=10,?callable $transport=null): array {
    $db=tw_db();$result=['sent'=>0,'failed'=>0,'unconfigured'=>0];
    // One worker across processes: prevents competing Sheets append operations.
    $lock=fopen(__DIR__.'/../storage/notifications.lock','c+');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))return $result;
    try {
        $db->prepare("UPDATE tw_jobs SET state='pending' WHERE state='processing' AND retry_at<?")->execute([time()]);
        $channels=$transport!==null?['email','sheets']:array_values(array_filter(['email','sheets'],fn($channel)=>$channel==='email'?tw_email_ready():tw_sheets_ready()));
        $missing=array_diff(['email','sheets'],$channels);
        foreach($missing as $channel){$q=$db->prepare("SELECT COUNT(*) FROM tw_jobs WHERE state='pending' AND channel=?");$q->execute([$channel]);$result['unconfigured']+=(int)$q->fetchColumn();}
        if(!$channels)return $result;
        $quoted=implode(',',array_map(fn($channel)=>$db->quote($channel),$channels));
        $jobs=$db->query("SELECT * FROM tw_jobs WHERE state='pending' AND channel IN ($quoted) AND retry_at<=".time().' ORDER BY id LIMIT '.max(1,min(100,$limit)))->fetchAll();
        foreach($jobs as $job){
            $channel=$job['channel'];
            if($transport===null && !(($channel==='email'&&tw_email_ready())||($channel==='sheets'&&tw_sheets_ready()))){$result['unconfigured']++;continue;}
            $q=$db->prepare('SELECT * FROM tw_orders WHERE id=?');$q->execute([$job['order_id']]);$row=$q->fetch();if(!$row)continue;
            $db->prepare("UPDATE tw_jobs SET state='processing',attempts=attempts+1,retry_at=? WHERE id=?")->execute([time()+300,$job['id']]);
            try {
                $order=tw_order_record($row);
                if($transport!==null)$transport($channel,$order);elseif($channel==='email')tw_send_email($order);else tw_sync_sheet($order);
                $db->prepare("UPDATE tw_jobs SET state='sent',last_error='' WHERE id=?")->execute([$job['id']]);$result['sent']++;
            }catch(Throwable $e){
                // Never persist provider responses, addresses, tokens or credentials in diagnostics.
                $delay=min(3600,60*(2**min(6,(int)$job['attempts'])));
                $db->prepare("UPDATE tw_jobs SET state='pending',retry_at=?,last_error=? WHERE id=?")->execute([time()+$delay,'Delivery failed; check protected configuration.',$job['id']]);$result['failed']++;
            }
        }
    } finally {flock($lock,LOCK_UN);fclose($lock);}
    return $result;
}
