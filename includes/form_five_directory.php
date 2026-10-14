<?php
declare(strict_types=1);
require_once __DIR__.'/form_five.php';

/** Only school URLs are indexed; candidate records are fetched on demand. */
function f5_directory_key(array $cycle): string {
    return hash('sha256', json_encode([$cycle['url'], (int)$cycle['exam_year'], (int)$cycle['intake_year'], $cycle['verified_at'] ?? ''], JSON_THROW_ON_ERROR));
}
function f5_directory_file(array $cycle): string {
    return dirname(__DIR__).'/storage/form-five-directory-'.f5_directory_key($cycle).'.json';
}
function f5_directory_read(array $cycle, ?string $file=null): array {
    $file ??= f5_directory_file($cycle);
    if (!is_file($file) || filesize($file)>8*1024*1024) throw new RuntimeException('DIRECTORY_NOT_READY');
    $data=json_decode(file_get_contents($file) ?: '',true);
    if (!is_array($data) || ($data['key']??'')!==f5_directory_key($cycle) || empty($data['complete']) || !is_array($data['schools']??null)) throw new RuntimeException('DIRECTORY_NOT_READY');
    if (($data['built_at']??0)<time()-7*86400) throw new RuntimeException('DIRECTORY_STALE');
    return $data;
}
function f5_directory_write(string $file,array $data): void {
    $temporary=$file.'.'.bin2hex(random_bytes(6)).'.tmp';
    try {
        $json=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        if (file_put_contents($temporary,$json,LOCK_EX)!==strlen($json)) throw new RuntimeException('DIRECTORY_STORAGE');
        @chmod($temporary,0600);
        if (!rename($temporary,$file)) throw new RuntimeException('DIRECTORY_STORAGE');
    } finally { if(is_file($temporary)) unlink($temporary); }
}
/** Resumable bounded traversal. Caller holds the job lock; a partial index is never served. */
function f5_directory_batch(array $cycle,string $file,int $budget=20,?callable $fetch=null,?callable $pause=null): array {
    if (!f5_source_valid($cycle['url'])) throw new InvalidArgumentException('INVALID_SELECTION');
    $key=f5_directory_key($cycle); $work=$file.'.work';
    $state=is_file($work)?json_decode(file_get_contents($work)?:'',true):null;
    if (!is_array($state) || ($state['key']??'')!==$key) $state=['key'=>$key,'queue'=>[['url'=>$cycle['url'],'depth'=>0]],'schools'=>[],'processed'=>0];
    $root=dirname($cycle['url']).'/';
    for($i=0;$i<max(1,min(100,$budget)) && $state['queue'];$i++) {
        $task=$state['queue'][0]; $url=$task['url']; $depth=$task['depth'];
        if (!str_starts_with($url,$root) || !f5_url($url,$cycle['url']) || !in_array($depth,[0,1,2],true)) throw new RuntimeException('DIRECTORY_FORMAT');
        if ($pause) $pause();
        $response=f5_fetch($url,$fetch);
        $entries=f5_links($response['html'],$url,$depth===2);
        foreach($entries as $entry) {
            if (!str_starts_with($entry['url'],$root)) throw new RuntimeException('DIRECTORY_FORMAT');
            if($depth===2) {
                $existing=$state['schools'][$entry['id']]??null;
                if($existing && $existing['url']!==$entry['url']) throw new RuntimeException('DIRECTORY_AMBIGUOUS');
                $state['schools'][$entry['id']]=$entry;
            } else $state['queue'][]=['url'=>$entry['url'],'depth'=>$depth+1];
        }
        array_shift($state['queue']); $state['processed']++;
        if(count($state['queue'])>2000 || count($state['schools'])>30000) throw new RuntimeException('DIRECTORY_FORMAT');
        f5_directory_write($work,$state);
    }
    if(!$state['queue']) {
        if(!$state['schools']) throw new RuntimeException('DIRECTORY_FORMAT');
        f5_directory_write($file,['key'=>$key,'complete'=>true,'built_at'=>time(),'schools'=>$state['schools']]);
        if(is_file($work)) unlink($work);
    }
    return ['complete'=>!$state['queue'],'processed'=>$state['processed'],'remaining'=>count($state['queue']),'schools'=>count($state['schools'])];
}
function f5_candidate_index(string $input,int $year): string {
    $input=strtoupper(trim($input));
    if(!preg_match('/^([SP][0-9]{4})[.\/]([0-9]{4})(?:[.\/]([0-9]{4}))?$/D',$input,$m) || (isset($m[3]) && (int)$m[3]!==$year)) throw new InvalidArgumentException('INVALID_CANDIDATE');
    return $m[1].'.'.$m[2].'.'.$year;
}
function f5_candidate_selection(array $cycle,string $input,?string $file=null,?callable $fetch=null): array {
    $candidate=f5_candidate_index($input,(int)$cycle['exam_year']);
    $directory=f5_directory_read($cycle,$file);
    $code=substr($candidate,0,5); $school=$directory['schools'][$code]??null;
    if(!$school) throw new RuntimeException('CANDIDATE_NOT_FOUND');
    $root=dirname($cycle['url']).'/';
    if(!is_array($school) || ($school['id']??'')!==$code || !is_string($school['url']??null) || !str_starts_with($school['url'],$root) || !f5_url($school['url'],$cycle['url'])) throw new RuntimeException('DIRECTORY_NOT_READY');
    $response=f5_fetch($school['url'],$fetch);
    $rows=f5_records($response['html'],$school['url'],$code,(int)$cycle['exam_year']);
    foreach($rows as $row) if($row['candidate']===$candidate) return ['record'=>$row,'school'=>$school,'fetched_at'=>$response['fetched_at']??time()];
    throw new RuntimeException('CANDIDATE_NOT_FOUND');
}
