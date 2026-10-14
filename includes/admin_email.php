<?php
declare(strict_types=1);
require_once __DIR__ . '/admin_db.php';
require_once __DIR__ . '/two_factor.php';

function et_email_setting(PDO $db, string $key): ?string {
    $q = $db->prepare('SELECT setting_value FROM app_settings WHERE setting_key=?'); $q->execute([$key]);
    $value = $q->fetchColumn(); return $value === false ? null : (string)$value;
}
function et_email_save(PDO $db, string $key, string $value): void {
    $db->prepare(et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO UPDATE SET setting_value=excluded.setting_value,updated_at=excluded.updated_at'))
        ->execute([$key,$value,et_utc_now()]);
}
function et_email_address(string $email): string {
    $email = trim($email);
    if ($email !== '' && (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/',$email))) throw new InvalidArgumentException('Enter a valid email address.');
    return $email;
}
function et_email_verified_address(PDO $db,int $id): string {
    $email=et_email_setting($db,'admin_email_address_'.$id)??'';
    $verified=json_decode(et_email_setting($db,'admin_email_verified_'.$id)??'{}',true)?:[];
    return $email!=='' && ($verified['email']??'')===$email && !empty($verified['at']) ? et_email_address($email) : '';
}
/** System email permission is independent of address verification. */
function et_email_system_access(PDO $db,int $id): bool {
    $q=$db->prepare('SELECT role,is_active FROM admin_users WHERE id=? AND deleted_at IS NULL');
    $q->execute([$id]); $account=$q->fetch();
    if (!$account || $account['role']!=='owner' || !(int)$account['is_active']) return false;
    $saved=et_email_setting($db,'admin_email_system_access_'.$id);
    return $saved===null ? $account['role']==='owner' : $saved==='1';
}
function et_email_system_address(PDO $db,int $id): string {
    return et_email_system_access($db,$id) ? et_email_verified_address($db,$id) : '';
}
/** Contribution access is separate from owners-only system reports. */
function et_contribution_access(PDO $db,int $id): bool {
    $q=$db->prepare('SELECT role,is_active,deleted_at FROM admin_users WHERE id=?'); $q->execute([$id]);
    $account=$q->fetch();
    if (!$account || !(int)$account['is_active'] || $account['deleted_at']!==null) return false;
    if ($account['role']==='owner') return true;
    return $account['role']==='admin' && et_email_setting($db,'contribution_access_'.$id)!=='0';
}
function et_contribution_set_access(PDO $db,int $actor,int $target,string $access): void {
    if (!et_email_main_owner($db,$actor)) throw new RuntimeException('Only the main owner can change message access.');
    $q=$db->prepare("SELECT id FROM admin_users WHERE id=? AND role='admin' AND deleted_at IS NULL"); $q->execute([$target]);
    if (!in_array($access,['0','1'],true) || !$q->fetch()) throw new InvalidArgumentException('Choose an admin and valid message access.');
    et_email_save($db,'contribution_access_'.$target,$access);
}
function et_email_set_account_address(PDO $db,int $id,string $email): void {
    $email=et_email_address($email);
    if ((et_email_setting($db,'admin_email_address_'.$id)??'')!==$email) {
        $db->prepare('DELETE FROM app_settings WHERE setting_key IN (?,?)')->execute(['admin_email_verified_'.$id,'admin_email_verification_'.$id]);
    }
    et_email_save($db,'admin_email_address_'.$id,$email);
}
/** Pinned main owner: never transfer sender access when an account is disabled. */
function et_email_main_owner(PDO $db,int $userId): bool {
    $mainId=(int)(et_email_setting($db,'admin_email_main_owner_id') ?? '0');
    if ($mainId<=0 || $mainId!==$userId) return false;
    $q=$db->prepare("SELECT COUNT(*) FROM admin_users WHERE id=? AND role='owner' AND is_active=1 AND deleted_at IS NULL");
    $q->execute([$userId]); return (int)$q->fetchColumn()===1;
}
function et_email_require_main_owner(PDO $db,int $userId): void {
    if (!et_email_main_owner($db,$userId)) throw new RuntimeException('Only the main owner can change system email settings.');
}
function et_email_config(?PDO $db = null): array {
    $saved = et_email_setting($db ?? et_db(),'admin_email_sender');
    if ($saved !== null) {
        $config = json_decode($saved,true,512,JSON_THROW_ON_ERROR);
        $bytes = base64_decode($config['secret'],true);
        if ($bytes === false || strlen($bytes)<29) throw new RuntimeException('Email settings could not be read.');
        $secret = openssl_decrypt(substr($bytes,28),'aes-256-gcm',et_mfa_key(),OPENSSL_RAW_DATA,substr($bytes,0,12),substr($bytes,12,16),'email:sender');
        if ($secret === false) throw new RuntimeException('Email settings could not be read.');
        $config['password'] = $secret; unset($config['secret']);
        return $config;
    }
    $path = dirname(__DIR__) . '/storage/email.php';
    $config = is_file($path) ? require $path : [];
    if (!is_array($config)) throw new RuntimeException('Invalid email configuration.');
    return $config + ['provider'=>'gmail','host'=>'smtp.gmail.com','port'=>587,'username'=>'','password'=>'','from_email'=>'','from_name'=>'ElimuTaifa','encryption'=>'tls'];
}
function et_email_ready(): bool {
    $config = et_email_config();
    $autoload = dirname(__DIR__).'/vendor/autoload.php';
    if (is_file($autoload)) require_once $autoload;
    return $config['password'] !== '' && et_email_address($config['from_email']) !== '' && (($config['provider'] ?? 'gmail')==='brevo' ? function_exists('curl_init') : class_exists(\PHPMailer\PHPMailer\PHPMailer::class) && $config['username'] !== '');
}
/** Only replace a working sender after the provider accepts a test message. */
function et_email_setup(PDO $db, int $ownerId, string $provider, string $sender, string $secret, string $recipient, ?callable $send = null, ?string $expected = null): void {
    et_email_require_main_owner($db,$ownerId);
    if (!in_array($provider,['gmail','brevo','routeafrica'],true)) throw new InvalidArgumentException('Choose Gmail, Brevo or Route Africa SMTP.');
    $sender=et_email_address($sender); $recipient=et_email_address($recipient);
    if ($sender==='' || $recipient==='') throw new InvalidArgumentException('Enter the sender email and your account email.');
    if ($provider==='routeafrica' && !str_ends_with(strtolower($sender),'@elimutaifa.co.tz')) throw new InvalidArgumentException('Use an elimutaifa.co.tz mailbox for Route Africa SMTP.');
    $oldRaw=et_email_setting($db,'admin_email_sender');
    if ($expected!==null && !hash_equals(hash('sha256',$oldRaw ?? ''),$expected)) throw new RuntimeException('Email settings changed. Reload the page and try again.');
    if (trim($secret)==='') {
        $current=et_email_config($db);
        if (($current['provider'] ?? 'gmail')!==$provider || strcasecmp($current['from_email'],$sender)!==0) throw new InvalidArgumentException('Enter the code or API key for this sender.');
        $secret=$current['password'];
    }
    if ($provider==='gmail') {
        $secret=preg_replace('/\s+/','',$secret);
        if (!preg_match('/^[a-zA-Z0-9]{16}$/D',$secret)) throw new InvalidArgumentException('Enter the 16-character Google App Password, not your normal Gmail password.');
    } elseif ($provider==='brevo') {
        if (strlen(trim($secret))<20 || strlen($secret)>512 || preg_match('/[\r\n]/',$secret)) throw new InvalidArgumentException('Enter a valid Brevo API key.');
    } elseif ($secret==='' || strlen($secret)>512 || preg_match('/[\x00\r\n]/',$secret)) throw new InvalidArgumentException('Enter your email mailbox password.');
    $config=['provider'=>$provider,'from_email'=>$sender,'from_name'=>'ElimuTaifa','username'=>$sender,'password'=>$secret,'host'=>'smtp.gmail.com','port'=>587,'encryption'=>'tls'];
    // Fixed cPanel endpoint: never accept a posted host that could receive the saved password.
    if ($provider==='routeafrica') $config=array_replace($config,['host'=>'mail.elimutaifa.co.tz','port'=>465,'encryption'=>'ssl']);
    $item=['to'=>$recipient,'subject'=>'ElimuTaifa: email setup test','body'=>'This is an ElimuTaifa system sender test. Verify your notification email in Account before receiving notifications.'];
    try { ($send ?? 'et_email_transport_send')($item,$config); }
    catch (Throwable) { throw new RuntimeException(match ($provider) {
        'gmail'=>'Gmail test failed. Check the email and App Password, then try again.',
        'routeafrica'=>'SMTP test failed. Check the mailbox password and cPanel mail settings, then try again.',
        default=>'Brevo test failed. Check the API key and verified sender email, then try again.',
    }); }
    $iv=random_bytes(12); $encrypted=openssl_encrypt($secret,'aes-256-gcm',et_mfa_key(),OPENSSL_RAW_DATA,$iv,$tag,'email:sender');
    if ($encrypted===false) throw new RuntimeException('Email settings could not be saved.');
    unset($config['password']); $config['secret']=base64_encode($iv.$tag.$encrypted); $config['verified_at']=et_utc_now();
    $db->beginTransaction();
    try {
        $new=json_encode($config,JSON_THROW_ON_ERROR);
        if ($oldRaw===null) $db->prepare('INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?)')->execute(['admin_email_sender',$new,et_utc_now()]);
        else {
            $q=$db->prepare('UPDATE app_settings SET setting_value=?,updated_at=? WHERE setting_key=? AND setting_value=?'); $q->execute([$new,et_utc_now(),'admin_email_sender',$oldRaw]);
            if ($q->rowCount()!==1) throw new RuntimeException('Email settings changed. Reload the page and try again.');
        }
        et_email_set_account_address($db,$ownerId,$recipient);
        et_email_save($db,'admin_email_enabled','1'); $db->commit();
    } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
}
/** Queue after the completed sign-in, including 2FA. Never block account access. */
function et_admin_email_event(string $event, array $subject, ?PDO $db = null): void {
    try {
        $db ??= et_db();
        if (et_email_setting($db,'admin_email_enabled') !== '1') return;
        if (!in_array($event,['login','created'],true)) throw new InvalidArgumentException('Invalid notification event.');
        $preferences=json_decode(et_email_setting($db,'notification_preferences') ?? '{}',true) ?: [];
        if (isset($preferences[$event]) && !$preferences[$event]) return;
        $q = $db->prepare("SELECT id FROM admin_users WHERE is_active=1 AND deleted_at IS NULL "); $q->execute();
        $recipients = [];
        foreach ($q->fetchAll() as $user) {
            $email = et_email_system_address($db,(int)$user['id']);
            if ($email !== '') $recipients[strtolower($email)] = $email;
        }
        $time = (new DateTimeImmutable('now',new DateTimeZone('Africa/Dar_es_Salaam')))->format('Y-m-d H:i:s') . ' EAT';
        $title = $event === 'login' ? 'Admin signed in' : 'Admin account created';
        $body = "ElimuTaifa notification\n\n" . $title . "\nName: " . $subject['display_name'] . "\nUsername: " . $subject['username'] . "\nRole: " . $subject['role'] . "\nTime: " . $time . "\n\nIf this was unexpected, contact the owner and review the admin audit log.\nPasswords and sign-in codes are never included in these messages.";
        foreach ($recipients as $recipient) {
            $key = 'admin_email_outbox_' . bin2hex(random_bytes(16));
            et_email_save($db,$key,json_encode(['status'=>'pending','event'=>$event,'to'=>$recipient,'subject'=>'ElimuTaifa: '.$title,'body'=>$body,'created_at'=>et_utc_now(),'attempts'=>0],JSON_THROW_ON_ERROR));
            et_email_schedule_request($db, $key);
        }
    } catch (Throwable) {
        error_log('ElimuTaifa: could not queue an admin email notification.');
        if (function_exists('et_record_system_event')) et_record_system_event('admin_email_queue_failed','An admin notification could not be queued.','warning');
    }
}
function et_email_smtp_send(array $item): void {
    if (!et_email_ready()) throw new RuntimeException('Email sender is not configured.');
    et_email_transport_send($item,et_email_config());
}
function et_email_transport_send(array $item, array $config): void {
    require_once __DIR__.'/email_template.php';
    if (($config['provider'] ?? 'gmail')==='brevo') {
        $curl=curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','api-key: '.$config['password']],CURLOPT_POSTFIELDS=>json_encode(['sender'=>['email'=>et_email_address($config['from_email']),'name'=>$config['from_name']],'to'=>[['email'=>et_email_address($item['to'])]],'subject'=>$item['subject'],'htmlContent'=>et_email_brevo_content($item)['htmlContent'],'textContent'=>$item['body']],JSON_THROW_ON_ERROR)]);
        $response=curl_exec($curl); $status=curl_getinfo($curl,CURLINFO_HTTP_CODE); curl_close($curl);
        if ($status!==201 || !is_string($response) || empty(json_decode($response,true)['messageId'])) throw new RuntimeException('The email provider did not accept the message.');
        return;
    }
    if (!in_array($config['encryption'],['tls','ssl'],true)) throw new RuntimeException('Encrypted SMTP is required.');
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP(); $mail->Host = $config['host']; $mail->Port = (int)$config['port'];
    $mail->SMTPAuth = true; $mail->Username = $config['username']; $mail->Password = $config['password'];
    $mail->SMTPSecure = $config['encryption']; $mail->Timeout = 15; $mail->SMTPDebug = 0; $mail->CharSet = 'UTF-8';
    $mail->setFrom(et_email_address($config['from_email']),$config['from_name']);
    $mail->addAddress(et_email_address($item['to'])); $mail->Subject = $item['subject'];
    et_email_apply_branding($mail,$item);
    $mail->send();
}
function et_email_queue_test(PDO $db, int $userId): void {
    if (et_email_setting($db,'admin_email_enabled') !== '1' || !et_email_ready()) throw new RuntimeException('Connect the sender and enable notifications first.');
    $address = et_email_system_address($db,$userId);
    if ($address === '') throw new RuntimeException('Save your recipient email first.');
    et_email_save($db,'admin_email_outbox_'.bin2hex(random_bytes(16)),json_encode(['status'=>'pending','event'=>'test','to'=>$address,'subject'=>'ElimuTaifa: email test','body'=>'This is a test of ElimuTaifa admin email notifications.','created_at'=>et_utc_now(),'attempts'=>0],JSON_THROW_ON_ERROR));
}
/** Opt-in shared-host delivery; only process keys queued by this request. */
function et_email_schedule_request(PDO $db, string $key): void {
    if (PHP_SAPI === 'cli') return;
    $file = dirname(__DIR__) . '/storage/email-delivery.php';
    $config = is_file($file) ? require $file : [];
    if (!is_array($config) || ($config['mode'] ?? '') !== 'request') return;
    static $keys = [], $registered = false;
    $keys[$key] = $key;
    if ($registered) return;
    $registered = true;
    register_shutdown_function(static function () use ($db, &$keys): void {
        // Release session locks before network I/O; failure cannot undo login/submission.
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        try { et_email_process($db, null, array_values($keys)); }
        catch (Throwable) { error_log('ElimuTaifa: request email delivery could not run.'); }
    });
}
/** Atomic claiming prevents duplicate delivery by a cron worker and web request. */
function et_email_process(PDO $db, ?callable $send = null, ?array $keys = null): array {
    if (et_email_setting($db,'admin_email_enabled') !== '1') return ['sent'=>0,'failed'=>0];
    if (!$send && !et_email_ready()) throw new RuntimeException('Configure the sender before running the email worker.');
    $send ??= 'et_email_smtp_send'; $counts = ['sent'=>0,'failed'=>0];
    $cutoff = gmdate('Y-m-d H:i:s',time()-14*86400);
    $db->prepare("DELETE FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%' AND updated_at < ? AND (setting_value LIKE '{\"status\":\"sent\",%' OR setting_value LIKE '{\"status\":\"failed\",%' OR setting_value LIKE '{\"status\":\"cancelled\",%')")->execute([$cutoff]);
    $sql = "SELECT setting_key,setting_value FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%' AND setting_value LIKE '{\"status\":\"pending\",%'";
    if ($keys !== null) {
        if ($keys === []) return $counts;
        $sql .= ' AND setting_key IN (' . implode(',', array_fill(0, count($keys), '?')) . ')';
    }
    $query = $db->prepare($sql . ' ORDER BY updated_at,setting_key LIMIT 20');
    $query->execute($keys ?? []);
    $rows = $query->fetchAll();
    $processed = 0;
    foreach ($rows as $row) {
        if (et_email_setting($db,'admin_email_enabled') !== '1') break;
        $item = json_decode($row['setting_value'],true,512,JSON_THROW_ON_ERROR);
        if ($item['status'] !== 'pending' || ++$processed > 20) continue;
        $item['status'] = 'processing'; $item['attempts']++; $item['last_attempt_at'] = et_utc_now();
        $claimed = json_encode($item,JSON_THROW_ON_ERROR);
        $q = $db->prepare('UPDATE app_settings SET setting_value=?,updated_at=? WHERE setting_key=? AND setting_value=?');
        $q->execute([$claimed,et_utc_now(),$row['setting_key'],$row['setting_value']]);
        if ($q->rowCount() !== 1) continue;
        // Re-check recipients after account access or address changes.
        $active = [];
        foreach ($db->query('SELECT id FROM admin_users WHERE is_active=1 AND deleted_at IS NULL')->fetchAll() as $user) {
            $active[] = strtolower(et_email_system_address($db,(int)$user['id']));
        }
        if (($item['event']??'')==='contribution_thanks') {
            require_once __DIR__.'/contribution_email.php';
            $allowed=et_contribution_email_recipient($db,$item);
        } elseif (in_array($item['event']??'',['public_subscription_confirm','public_release'],true)) {
            require_once __DIR__.'/public_alerts.php';
            $allowed=et_public_alert_recipient($db,$item);
        } elseif (($item['event']??'')==='staff_email') {
            $allowed=et_contribution_access($db,(int)($item['sender_id']??0)) && filter_var($item['to']??'',FILTER_VALIDATE_EMAIL)!==false;
        } elseif (($item['event']??'')==='contribution_received') {
            $recipient=(int)($item['recipient_id']??0);
            $allowed=et_contribution_access($db,$recipient) && et_email_verified_address($db,$recipient)===($item['to']??'');
        } else { $allowed=in_array(strtolower($item['to']),$active,true); }
        if (!$allowed) { $item['status']='cancelled'; }
        else {
            try { $send($item); $item['status']='sent'; $item['sent_at']=et_utc_now(); $counts['sent']++; }
            catch (Throwable) { $item['status']='failed'; $item['error']='Delivery failed. Check email settings and provider status.'; $counts['failed']++; }
        }
        et_email_save($db,$row['setting_key'],json_encode($item,JSON_THROW_ON_ERROR));
        if(($item['event']??'')==='staff_email'){
            try{require_once __DIR__.'/message_audit.php';et_message_audit($db,$row['setting_key'],(int)$item['sender_id'],'email',(string)$item['to'],(string)$item['subject'],(string)$item['status']);}
            catch(Throwable){error_log('ElimuTaifa message delivery audit could not be saved.');}
        }
    }
    return $counts;
}
