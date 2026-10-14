<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/includes/backend.php';
$db=tw_db();$count=0;$db->beginTransaction();
try {
    foreach(glob(__DIR__.'/storage/*.json') ?: [] as $path){
        $hash=basename($path,'.json');if(!preg_match('/^[a-f0-9]{64}$/D',$hash))continue;
        $record=json_decode((string)file_get_contents($path),true);
        if(!is_array($record)||!isset($record['reference'],$record['createdAt'],$record['data']))continue;
        $q=$db->prepare('SELECT id FROM tw_orders WHERE token_hash=?');$q->execute([$hash]);if($q->fetch())continue;
        $db->prepare('INSERT INTO tw_orders(reference,token_hash,user_id,created_at,updated_at,status,consent_version,details_json) VALUES(?,?,NULL,?,?,?,?,?)')->execute([$record['reference'],$hash,$record['createdAt'],$record['updatedAt'] ?? $record['createdAt'],$record['status'],'legacy',json_encode($record['data'],JSON_THROW_ON_ERROR)]);$count++;
    }
    $db->commit();echo "Legacy requests imported: $count. No messages queued; source files preserved.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();fwrite(STDERR,"Import failed; transaction rolled back.\n");exit(1);}
