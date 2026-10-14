<?php
declare(strict_types=1);

function tw_config(): array {
    static $config;
    if ($config===null) {
        $path=__DIR__.'/../storage/config.php';
        $config=is_file($path) ? require $path : [];
        if (!is_array($config)) throw new RuntimeException('Invalid configuration');
    }
    return $config;
}
function tw_setting(string $key, string $default=''): string {
    $env=getenv('TECHWARETZ_'.strtoupper($key));
    return $env!==false ? $env : (string)(tw_config()[$key] ?? $default);
}
function tw_db(): PDO {
    static $db;
    if ($db instanceof PDO) return $db;
    $dsn=tw_setting('db_dsn','sqlite:'.__DIR__.'/../storage/techwaretz.sqlite');
    $db=new PDO($dsn,tw_setting('db_user'),tw_setting('db_password'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $sqlite=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
    if ($sqlite) {$db->exec('PRAGMA foreign_keys=ON');$db->exec('PRAGMA busy_timeout=5000');}
    $id=$sqlite?'INTEGER PRIMARY KEY AUTOINCREMENT':'BIGINT PRIMARY KEY AUTO_INCREMENT';
    $db->exec("CREATE TABLE IF NOT EXISTS tw_users (id $id, name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at VARCHAR(30) NOT NULL)");
    $db->exec("CREATE TABLE IF NOT EXISTS tw_orders (id $id, reference VARCHAR(40) NOT NULL UNIQUE, token_hash VARCHAR(64) NOT NULL UNIQUE, user_id BIGINT NULL, created_at VARCHAR(30) NOT NULL, updated_at VARCHAR(30) NOT NULL, status VARCHAR(20) NOT NULL, consent_version VARCHAR(30) NOT NULL, details_json TEXT NOT NULL)");
    $db->exec("CREATE TABLE IF NOT EXISTS tw_jobs (id $id, order_id BIGINT NOT NULL, channel VARCHAR(20) NOT NULL, state VARCHAR(20) NOT NULL, attempts INTEGER NOT NULL DEFAULT 0, retry_at BIGINT NOT NULL DEFAULT 0, last_error VARCHAR(160) NOT NULL DEFAULT '', UNIQUE(order_id,channel))");
    $db->exec('CREATE TABLE IF NOT EXISTS tw_limits (bucket VARCHAR(64) PRIMARY KEY, attempts INTEGER NOT NULL, since_at BIGINT NOT NULL)');
    $db->exec('CREATE TABLE IF NOT EXISTS tw_email_verification (user_id BIGINT PRIMARY KEY, code_hash VARCHAR(255) NULL, expires_at BIGINT NOT NULL DEFAULT 0, attempts INTEGER NOT NULL DEFAULT 0, verified_at VARCHAR(30) NULL)');
    $db->exec('CREATE TABLE IF NOT EXISTS tw_google_identities (google_sub VARCHAR(255) PRIMARY KEY, user_id BIGINT NOT NULL UNIQUE, created_at VARCHAR(30) NOT NULL)');
    return $db;
}
function tw_session(): void {
    if (session_status()===PHP_SESSION_ACTIVE) return;
    session_name('techwaretz_customer');
    // Lax permits Google's top-level GET callback; all mutations still require CSRF.
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','path'=>'/']);
    session_start();
    if (isset($_SESSION['user_active']) && time()-(int)$_SESSION['user_active']>3600) unset($_SESSION['user_id']);
    if (isset($_SESSION['user_id'])) $_SESSION['user_active']=time();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function tw_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $q=tw_db()->prepare('SELECT id,name,email FROM tw_users WHERE id=?');$q->execute([$_SESSION['user_id']]);
    $user=$q->fetch();if(!$user)return null;
    $q=tw_db()->prepare('SELECT verified_at FROM tw_email_verification WHERE user_id=?');$q->execute([$user['id']]);
    $user['email_verified']=(bool)$q->fetchColumn();return $user;
}
function tw_password_matches(string $password, ?array $user): bool {
    $stored = is_string($user['password_hash'] ?? null) ? $user['password_hash'] : '';
    $enabled = (password_get_info($stored)['algoName'] ?? 'unknown') !== 'unknown';
    // Google-only accounts use an invalid-hash marker, never a generated/shared password.
    $valid = password_verify($password, $enabled ? $stored : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
    return $user !== null && $enabled && $valid;
}
function tw_limit(string $purpose,int $maximum,int $seconds,string $identity=''): bool {
    $db=tw_db();$bucket=hash('sha256',$purpose.'|'.($_SERVER['REMOTE_ADDR'] ?? 'cli').'|'.$identity);
    $db->beginTransaction();
    try {
        // Insert-ignore then atomic increment avoids lost updates across concurrent requests.
        $sql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'?'INSERT OR IGNORE':'INSERT IGNORE';
        $db->prepare("$sql INTO tw_limits(bucket,attempts,since_at) VALUES(?,0,?)")->execute([$bucket,time()]);
        $db->prepare('UPDATE tw_limits SET attempts=0,since_at=? WHERE bucket=? AND since_at<?')->execute([time(),$bucket,time()-$seconds]);
        $db->prepare('UPDATE tw_limits SET attempts=attempts+1 WHERE bucket=?')->execute([$bucket]);
        $q=$db->prepare('SELECT attempts FROM tw_limits WHERE bucket=?');$q->execute([$bucket]);$count=(int)$q->fetchColumn();$db->commit();return $count<=$maximum;
    } catch(Throwable $e) {if($db->inTransaction())$db->rollBack();throw $e;}
}
function tw_statuses(): array {return ['received'=>'Received','reviewing'=>'Under review','building'=>'Building','approval'=>'Awaiting approval','completed'=>'Completed'];}
function tw_order_record(array $row): array {
    return ['id'=>(int)$row['id'],'reference'=>$row['reference'],'createdAt'=>$row['created_at'],'updatedAt'=>$row['updated_at'],'status'=>$row['status'],'data'=>json_decode($row['details_json'],true,512,JSON_THROW_ON_ERROR)];
}
function tw_save_order(array $data,?int $userId=null): array {
    $db=tw_db();$token=bin2hex(random_bytes(32));$now=gmdate('c');
    $reference='TW-'.(new DateTimeImmutable('now',new DateTimeZone('Africa/Dar_es_Salaam')))->format('ymd').'-'.strtoupper(bin2hex(random_bytes(5)));
    $db->beginTransaction();
    try {
        $q=$db->prepare('INSERT INTO tw_orders(reference,token_hash,user_id,created_at,updated_at,status,consent_version,details_json) VALUES(?,?,?,?,?,?,?,?)');
        $q->execute([$reference,hash('sha256',$token),$userId,$now,$now,'received','2026-10-10-v2',json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
        $id=(int)$db->lastInsertId();
        foreach(['email','sheets'] as $channel)$db->prepare("INSERT INTO tw_jobs(order_id,channel,state) VALUES(?,?,'pending')")->execute([$id,$channel]);
        $db->commit();return ['id'=>$id,'reference'=>$reference,'token'=>$token];
    } catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function tw_update_status(int $id,string $status): void {
    if(!isset(tw_statuses()[$status]))throw new InvalidArgumentException('Invalid status');
    $db=tw_db();$db->beginTransaction();
    try {
        $db->prepare('UPDATE tw_orders SET status=?,updated_at=? WHERE id=?')->execute([$status,gmdate('c'),$id]);
        // Keep the external order row current; the worker upserts by reference.
        $db->prepare("UPDATE tw_jobs SET state='pending',retry_at=0,last_error='' WHERE order_id=? AND channel='sheets' AND state<>'processing'")->execute([$id]);
        $db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
