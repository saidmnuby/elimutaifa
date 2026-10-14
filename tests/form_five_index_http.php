<?php
/** Explicit local integration check: creates only disposable guest search sessions. */
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit;
$base='http://localhost/elimutaifa/selection/form-five/';
$cookie=tempnam(sys_get_temp_dir(),'et-f5-http-');
function fh_check(bool $ok,string $label):void { if(!$ok) throw new RuntimeException($label); }
function fh_request(string $url,?array $post=null,bool $session=true):array {
    global $cookie;
    $handle=curl_init($url);
    $settings=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>25];
    if($session) $settings += [CURLOPT_COOKIEFILE=>$cookie,CURLOPT_COOKIEJAR=>$cookie];
    if($post!==null) $settings += [CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($post)];
    curl_setopt_array($handle,$settings); $response=curl_exec($handle);
    if($response===false) throw new RuntimeException('Local HTTP unavailable');
    $status=curl_getinfo($handle,CURLINFO_RESPONSE_CODE); $size=curl_getinfo($handle,CURLINFO_HEADER_SIZE); curl_close($handle);
    return ['status'=>$status,'headers'=>substr($response,0,$size),'body'=>substr($response,$size)];
}
try {
    $page=fh_request($base); fh_check($page['status']===200,'Landing HTTP status');
    fh_check(str_contains($page['body'],'id="f5-index-panel" hidden'),'School search is not default');
    $dom=new DOMDocument(); @$dom->loadHTML($page['body']); $xpath=new DOMXPath($dom);
    $options=$xpath->query('//select[@id="f5-index-cycle"]/option'); fh_check($options->length>0,'No published cycle');
    $option=$options->item(0); foreach($options as $entry) if($entry->hasAttribute('selected')) $option=$entry;
    $cycle=$option->getAttribute('value');
    $post=fh_request($base,['action'=>'candidate','cycle'=>$cycle,'candidate'=>'S0000/0000']);
    fh_check($post['status']===303,'Missing POST redirect');
    fh_check(preg_match('/^Location: \.\/\?search=([a-f0-9]{32})\s*$/mi',$post['headers'],$match)===1,'Candidate exposed in redirect');
    $url=$base.'?search='.$match[1]; $result=fh_request($url);
    if(in_array('--pending',$argv,true)) {
        fh_check($result['status']===503 && str_contains($result['body'],'Index search ya cycle hii inaandaliwa'),'Partial directory served or misleading message');
    } else {
        fh_check($result['status']===404,'Missing synthetic candidate should return 404 with completed directory');
        fh_check(str_contains($result['body'],'Namba hiyo haijapatikana'),'Missing candidate confused with source failure');
    }
    $expired=fh_request($url,null,false); fh_check($expired['status']===400 && str_contains($expired['body'],'Search imeisha'),'Search token usable outside its session');
    $guard=fh_request($base.'?action=candidate&candidate=S0000%2F0000'); fh_check($guard['status']===400,'Candidate accepted from URL');
    if(in_array('--live-sample',$argv,true)) {
        require_once dirname(__DIR__).'/includes/form_five_directory.php';
        $cycles=f5_cycles(); $info=$cycles[$cycle]; $directory=f5_directory_read($info); $sample=null;
        foreach(array_slice($directory['schools'],0,3) as $school) {
            try { $response=f5_fetch($school['url']); $rows=f5_records($response['html'],$school['url'],$school['id'],(int)$info['exam_year']); $sample=$rows[0]; break; }
            catch(RuntimeException $e) { if(!in_array($e->getMessage(),['SOURCE_UNAVAILABLE','SOURCE_FORMAT'],true)) throw $e; }
        }
        fh_check($sample!==null,'Official sample unavailable');
        $post=fh_request($base,['action'=>'candidate','cycle'=>$cycle,'candidate'=>$sample['candidate']]);
        fh_check($post['status']===303 && preg_match('/^Location: \.\/\?search=([a-f0-9]{32})\s*$/mi',$post['headers'],$match)===1,'Live sample redirect');
        $result=fh_request($base.'?search='.$match[1]);
        fh_check($result['status']===200 && substr_count($result['body'],'<tr data-selection-student=')===1,'Live index search did not isolate one student');
        fh_check(str_contains($result['body'],htmlspecialchars($sample['candidate'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')),'Live full-index mismatch');
        echo "PASS: official sample matched through localhost HTTP, one student rendered (identifiers redacted).\n";
    }
    echo "PASS: local landing default, POST/303 privacy, session isolation, directory-state response and GET guard.\n";
} finally { if(is_file($cookie)) unlink($cookie); }
