<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once dirname(__DIR__).'/includes/form_five_directory.php';
$options=getopt('',['cycle:','budget:','refresh']);
$cycles=f5_cycles(); $key=(string)($options['cycle']??array_key_first($cycles));
if(!isset($cycles[$key])) { fwrite(STDERR,"Published cycle not found.\n"); exit(1); }
$cycle=$cycles[$key]; $file=f5_directory_file($cycle);
$lock=fopen($file.'.lock','c+');
if(!$lock || !flock($lock,LOCK_EX|LOCK_NB)) { fwrite(STDERR,"Directory build already running.\n"); exit(1); }
try {
    if(!isset($options['refresh']) && !is_file($file.'.work')) {
        try { $data=f5_directory_read($cycle); if($data['built_at']>time()-86400) { echo 'READY: '.count($data['schools'])." schools.\n"; exit; } }
        catch(RuntimeException $e) { if(!in_array($e->getMessage(),['DIRECTORY_STALE','DIRECTORY_NOT_READY'],true)) throw $e; }
    }
    $nextRequest=0.0;
    $pace=static function() use (&$nextRequest):void {
        $delay=$nextRequest-microtime(true);
        if($delay>0) usleep((int)ceil($delay*1000000));
        $nextRequest=microtime(true)+2.2;
    };
    $fetch=static function(string $url) use ($pace):array {
        for($attempt=0;$attempt<3;$attempt++) {
            if($attempt>0) $pace();
            $response=grf_fetch_result($url,false,true);
            if(($response['status']??0)===200) { f5_track_cache_url($url); return $response; }
            if(in_array($response['status']??0,[400,404,429],true)) return $response;
        }
        return $response;
    };
    $status=f5_directory_batch($cycle,$file,(int)($options['budget']??20),$fetch,$pace);
    echo json_encode($status,JSON_THROW_ON_ERROR)."\n";
} catch(Throwable $e) {
    $code=$e->getMessage();
    fwrite(STDERR,'BUILD FAILED: '.(in_array($code,['SOURCE_UNAVAILABLE','SOURCE_FORMAT','RATE_LIMIT','DIRECTORY_FORMAT','DIRECTORY_AMBIGUOUS','DIRECTORY_STORAGE'],true)?$code:'DIRECTORY_ERROR').". Saved progress can be resumed.\n");
    exit(1);
} finally { flock($lock,LOCK_UN); fclose($lock); }
