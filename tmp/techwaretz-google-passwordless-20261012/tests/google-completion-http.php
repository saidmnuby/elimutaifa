<?php
declare(strict_types=1);

// CLI-only isolated HTTP integration suite. It copies code by an explicit list,
// writes synthetic configuration, and mocks Google/SMTP before exercising routes.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
final class TwCompletionFixtureStopped extends RuntimeException {}
$source=dirname(__DIR__);
$runtime=rtrim(sys_get_temp_dir(),'/\\').DIRECTORY_SEPARATOR.'tw-google-completion-'.bin2hex(random_bytes(10));
$server=null; $checks=0; $browserMode=in_array('--serve-ui',$argv,true);
function completion_check(bool $ok,string $label): void { global $checks; if(!$ok)throw new RuntimeException($label); $checks++; }
function completion_request(string $path,array &$cookies,?array $body=null,string $csrf='',bool $fixture=false): array {
    global $base,$fixtureToken;
    $headers=['Content-Type: application/json'];
    if($cookies) $headers[]='Cookie: '.implode('; ',array_map(static fn(string $key,string $value):string=>$key.'='.$value,array_keys($cookies),array_values($cookies)));
    if($csrf!=='')$headers[]='X-CSRF-Token: '.$csrf;
    if($fixture)$headers[]='X-Fixture-Token: '.$fixtureToken;
    $received=[];$curl=curl_init($base.ltrim($path,'/'));
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>8,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_HTTPHEADER=>$headers,
        CURLOPT_HEADERFUNCTION=>static function($handle,string $line)use(&$received):int{$received[]=$line;return strlen($line);}]);
    if($body!==null){curl_setopt($curl,CURLOPT_POST,true);curl_setopt($curl,CURLOPT_POSTFIELDS,json_encode($body,JSON_THROW_ON_ERROR));}
    $reply=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
    if($reply===false)throw new RuntimeException('Synthetic loopback HTTP request failed');
    $location='';
    foreach($received as $header){if(preg_match('/^Set-Cookie:\s*([^=; ]+)=([^;]*)/i',$header,$match))$cookies[$match[1]]=$match[2];if(str_starts_with(strtolower($header),'location:'))$location=trim(substr($header,9));}
    return ['status'=>$status,'body'=>$reply,'json'=>json_decode($reply,true),'location'=>$location];
}
function completion_seed(string $kind='link'): array {
    $cookies=[];$seed=completion_request('_fixture',$cookies,['action'=>'seed','scenario'=>$kind],'',true);
    completion_check($seed['status']===200,'Fixture seeds synthetic pending state');
    $auth=completion_request('auth.php',$cookies);
    completion_check($auth['status']===200 && is_string($auth['json']['csrf']??null),'GET auth supplies fresh CSRF');
    return ['cookies'=>$cookies,'csrf'=>$auth['json']['csrf'],'seed'=>$seed['json'],'auth'=>$auth];
}
function completion_state(array &$case): array { return completion_request('_fixture',$case['cookies'],['action'=>'status'],'',true)['json']; }
function completion_action(array &$case,string $action,array $extra=[],?string $csrf=null): array {
    $reply=completion_request('auth.php',$case['cookies'],['action'=>$action]+$extra,$csrf??$case['csrf']);
    if(is_string($reply['json']['csrf']??null))$case['csrf']=$reply['json']['csrf'];
    return $reply;
}
function completion_code(): string {global $runtime; $capture=json_decode((string)file_get_contents($runtime.'/private/otp.json'),true,8,JSON_THROW_ON_ERROR); return $capture['code'];}
function completion_oauth(array &$case,string $profile,string $mode='login',bool $consent=false): array {
    $start=completion_request('google-auth.php?action=start',$case['cookies'],['mode'=>$mode,'consent'=>$consent,'next'=>'order'],$case['csrf']);
    completion_check($start['status']===200 && is_string($start['json']['url']??null),'Actual start endpoint issues synthetic OAuth state');
    parse_str((string)parse_url($start['json']['url'],PHP_URL_QUERY),$query);
    return completion_request('google-auth.php?'.http_build_query(['state'=>$query['state'],'code'=>$profile,'iss'=>'https://accounts.google.com']),$case['cookies']);
}
function completion_cleanup(string $path): void {
    $resolved=realpath($path);$parent=realpath(sys_get_temp_dir());
    if($resolved===false)return;
    if($parent===false || !str_starts_with(strtolower($resolved),strtolower(rtrim($parent,'/\\').DIRECTORY_SEPARATOR)) || !preg_match('/^tw-google-completion-[a-f0-9]{20}$/D',basename($resolved))) throw new RuntimeException('Refusing cleanup outside generated fixture directory');
    $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($iterator as $entry){if($entry->isDir()&&!$entry->isLink())rmdir($entry->getPathname());else unlink($entry->getPathname());}rmdir($resolved);
}
try {
    mkdir($runtime,0700,true);
    foreach(['app','app/includes','app/storage','app/assets','sessions','private'] as $directory)mkdir($runtime.'/'.$directory,0700,true);
    $files=['auth.php','google-auth.php','orders.php','account.php','request.php','privacy.html','contact.html','includes/backend.php','includes/google-auth.php','includes/google-completion.php','includes/verification.php','includes/notifications.php','includes/email-templates.php','assets/account.js','assets/account.css','assets/style.css','assets/privacy.js','assets/privacy.css','assets/navigation.js','assets/navigation.css'];
    foreach($files as $file){if(!is_file($source.'/'.$file))throw new RuntimeException('Required fixture source is absent');copy($source.'/'.$file,$runtime.'/app/'.$file);}
    if(is_file($source.'/assets/logo.png'))copy($source.'/assets/logo.png',$runtime.'/app/assets/logo.png');
    file_put_contents($runtime.'/app/storage/config.php',"<?php return [];\n");
    $helper=(string)file_get_contents($runtime.'/app/includes/google-auth.php');
    $helper=str_replace('function tw_google_login_http(', 'function tw_google_disabled_real_http(', $helper,$providerReplaced);
    file_put_contents($runtime.'/app/includes/google-auth.php',$helper);
    $completion=(string)file_get_contents($runtime.'/app/includes/google-completion.php');
    $completion=preg_replace('/(function tw_google_issue_link_otp\([^\n]+\): void \{)/','$1'."\n    \$transport ??= 'fixture_capture_otp';",$completion,1,$otpReplaced);
    completion_check($providerReplaced===1 && $otpReplaced===1,'Fixture isolates exactly the provider and email transports');
    file_put_contents($runtime.'/app/includes/google-completion.php',$completion);
    copy(__DIR__.'/google-completion-fixture-router.php',$runtime.'/router.php');
    $socket=stream_socket_server('tcp://127.0.0.1:0',$error,$reason);if($socket===false)throw new RuntimeException('Cannot reserve isolated fixture port');
    $address=stream_socket_get_name($socket,false);fclose($socket);$port=(int)substr(strrchr($address,':'),1);$base='http://127.0.0.1:'.$port.'/';
    $fixtureToken=bin2hex(random_bytes(32));
    $environment=[
        'TECHWARETZ_DB_DSN'=>'sqlite:'.$runtime.'/private/fixture.sqlite','TECHWARETZ_DB_USER'=>'','TECHWARETZ_DB_PASSWORD'=>'',
        'TECHWARETZ_GOOGLE_OAUTH_CLIENT_ID'=>'synthetic-http.apps.googleusercontent.com','TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET'=>'synthetic-fixture-secret','TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI'=>$base.'google-auth.php',
        'TECHWARETZ_SMTP_HOST'=>'','TECHWARETZ_SMTP_USER'=>'','TECHWARETZ_SMTP_PASSWORD'=>'','TECHWARETZ_MAIL_FROM'=>'','TECHWARETZ_NOTIFY_EMAIL'=>'',
        'TECHWARETZ_GOOGLE_SERVICE_ACCOUNT_FILE'=>'','TECHWARETZ_GOOGLE_SHEET_ID'=>'','TW_GOOGLE_COMPLETION_TOKEN'=>$fixtureToken,'TW_GOOGLE_COMPLETION_FIXTURE'=>'1','TW_GOOGLE_COMPLETION_UI'=>$browserMode?'1':'0',
    ];
    $envFile="<?php\n";foreach($environment as $key=>$value){putenv($key.'='.$value);$envFile.='putenv('.var_export($key.'='.$value,true).");\n";}file_put_contents($runtime.'/environment.php',$envFile);
    $log=$runtime.'/private/server.log';
    $server=proc_open([PHP_BINARY,'-d','display_errors=0','-S','127.0.0.1:'.$port,'-t',$runtime.'/app',$runtime.'/router.php'],[0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']],$pipes,$runtime,null,['bypass_shell'=>true,'create_no_window'=>true]);
    if(!is_resource($server))throw new RuntimeException('Could not launch isolated PHP server');
    $ready=false;for($i=0;$i<50;$i++){ $probe=@fsockopen('127.0.0.1',$port,$e,$s,.1);if(is_resource($probe)){fclose($probe);$ready=true;break;}usleep(100000); }
    completion_check($ready,'Isolated PHP HTTP server starts');
    if($browserMode){echo "Synthetic UI fixtures (no real account or transport):\n".$base."preview-link\n".$base."preview-register\nSend a newline to stop and remove private fixtures.\n";fgets(STDIN);throw new TwCompletionFixtureStopped();}

    $case=completion_seed('none');
    completion_check($case['auth']['json']['user']===null && $case['auth']['json']['google_pending']===null,'No pending proof means no user');
    foreach(['send_google_link_otp','verify_google_link_otp','complete_google_signup'] as $action){$reply=completion_action($case,$action,['code'=>'123456','consent'=>true]);completion_check($reply['status']===410,'Completion action '.$action.' requires valid pending proof (HTTP '.$reply['status'].')');}
    $case=completion_seed();
    completion_check($case['auth']['json']['user']===null && ($case['auth']['json']['google_pending']['kind']??'')==='link','Link challenge never grants an early session');
    completion_check(array_keys($case['auth']['json']['google_pending'])===['kind','email_hint'],'Pending response reveals only safe presentation fields');
    completion_check(!str_contains($case['auth']['body'],'fixture-passwordless-local') && !str_contains($case['auth']['body'],'code_hash'),'GET excludes subject and OTP proof');
    completion_check(completion_request('orders.php',$case['cookies'])['status']===401,'Pending Google proof cannot read any orders');
    foreach(['send_google_link_otp','verify_google_link_otp','complete_google_signup','cancel_google_pending'] as $action){$reply=completion_action($case,$action,['code'=>'123456','consent'=>true],'wrong-csrf');completion_check($reply['status']===403,'Every Google completion mutation checks CSRF');}
    completion_check(completion_state($case)['snapshot']===$case['seed']['snapshot'],'CSRF failures change no user, identity, OTP or ownership');
    $send=completion_action($case,'send_google_link_otp');completion_check($send['status']===200 && $send['json']['user']===null,'OTP issuance uses mock email without authenticating');
    $code=completion_code();completion_check(!str_contains($send['body'],$code),'OTP value is absent from API output');
    $wrong=$code==='000000'?'000001':'000000';$failed=completion_action($case,'verify_google_link_otp',['code'=>$wrong]);completion_check($failed['status']===422 && ($failed['json']['user']??null)===null,'Wrong OTP cannot link or authenticate');
    $oldCsrf=$case['csrf'];$oldCookie=$case['cookies']['techwaretz_customer'];
    $verified=completion_action($case,'verify_google_link_otp',['code'=>$code]);
    completion_check($verified['status']===200 && (int)($verified['json']['user']['id']??0)===1 && $verified['json']['google_pending']===null,'Correct OTP connects existing account without a password');
    completion_check($case['csrf']!==$oldCsrf && $case['cookies']['techwaretz_customer']!==$oldCookie,'Successful proof rotates session identifier and CSRF');
    $state=completion_state($case);completion_check($state['identity_count']===1 && !$state['pending_stored'],'Link proof is consumed and one stable identity saved');
    completion_check($state['passwords']===$case['seed']['passwords'] && $state['ownership']===$case['seed']['ownership'],'Connection preserves local passwords and all order ownership');
    $orders=completion_request('orders.php',$case['cookies']);completion_check(count($orders['json']['orders']??[])===1 && $orders['json']['orders'][0]['reference']==='TW-FIXTURE-TARGET','Authenticated account sees only its own project');
    completion_check(completion_action($case,'verify_google_link_otp',['code'=>$code])['status']===410,'Consumed OTP cannot be replayed');
    completion_action($case,'logout');$callback=completion_oauth($case,'fixture-local');
    completion_check($callback['status']===303 && str_contains($callback['location'],'next=order'),'Subsequent Google login completes and preserves order continuation');
    $auth=completion_request('auth.php',$case['cookies']);completion_check((int)($auth['json']['user']['id']??0)===1 && $auth['json']['google_pending']===null,'Subsequent subject login requests no local password or OTP');

    // Use the other synthetic account for independent failures after first link.
    foreach(['expired','future','malformed'] as $kind){$case=completion_seed($kind);completion_check($case['auth']['json']['user']===null && $case['auth']['json']['google_pending']===null,'Invalid pending proof is discarded before UI access');}
    $case=completion_seed();$send=completion_action($case,'send_google_link_otp');completion_check($send['status']===200,'New pending flow issues a new isolated code');$code=completion_code();completion_request('_fixture',$case['cookies'],['action'=>'expire_otp'],'',true);
    completion_check(completion_action($case,'verify_google_link_otp',['code'=>$code])['status']===422,'Expired OTP cannot authenticate');
    $case=completion_seed();completion_action($case,'send_google_link_otp');$code=completion_code();
    $cancel=completion_action($case,'cancel_google_pending');completion_check($cancel['status']===200 && $cancel['json']['google_pending']===null && $cancel['json']['user']===null,'Cancel erases pending proof and remains signed out');
    completion_check(completion_action($case,'verify_google_link_otp',['code'=>$code])['status']===410,'Canceled proof cannot be redeemed');
    $freshCookies=[];$fresh=completion_request('auth.php',$freshCookies);completion_check($fresh['json']['google_pending']===null && $fresh['json']['user']===null,'Another browser session cannot inherit pending proof');

    $case=completion_seed('register');$before=$case['seed'];
    completion_check($case['auth']['json']['google_pending']['kind']==='register' && $case['auth']['json']['user']===null,'New Google profile waits for consent without a user session');
    foreach([[],['consent'=>false],['consent'=>'true'],['consent'=>1]] as $extra){$reply=completion_action($case,'complete_google_signup',$extra);completion_check($reply['status']===422 && completion_state($case)['user_count']===$before['user_count'],'Missing or nonboolean signup consent creates no account');}
    completion_check(completion_request('orders.php',$case['cookies'])['status']===401,'Pending signup cannot access orders');
    $signup=completion_action($case,'complete_google_signup',['consent'=>true]);completion_check($signup['status']===201 && (int)($signup['json']['user']['id']??0)===3 && $signup['json']['google_pending']===null,'Explicit consent creates Google-only account with no password fields');
    $verificationDb=new PDO('sqlite:'.$runtime.'/private/fixture.sqlite');
    $newUser=$verificationDb->query('SELECT password_hash FROM tw_users WHERE id=3')->fetchColumn();
    $verificationDb=null;completion_check($newUser==='!google-only','Google signup stores a disabled local-password sentinel');
    completion_check(completion_action($case,'complete_google_signup',['consent'=>true])['status']===410,'Signup proof is single-use');
    $newOrders=completion_request('orders.php',$case['cookies']);completion_check(($newOrders['json']['orders']??null)===[],'New account receives no unrelated or guest projects');
    completion_action($case,'logout');$callback=completion_oauth($case,'fixture-new');completion_check($callback['status']===303 && str_contains($callback['location'],'next=order'),'Google-only account signs in directly after creation');
    $newAuth=completion_request('auth.php',$case['cookies']);completion_check((int)($newAuth['json']['user']['id']??0)===3,'Returning Google-only login requires no TechwareTz password');
    $none=completion_seed('none');$callback=completion_oauth($none,'fixture-other');completion_check($callback['status']===303 && str_contains($callback['location'],'next=order'),'Real callback detects existing-email link and preserves next');
    $pending=completion_request('auth.php',$none['cookies']);completion_check(($pending['json']['google_pending']['kind']??'')==='link' && $pending['json']['user']===null,'Real callback sets a passwordless link challenge');
    $none=completion_seed('none');$callback=completion_oauth($none,'fixture-fresh');completion_check($callback['status']===303 && str_contains($callback['location'],'google_error=signup_required') && str_contains($callback['location'],'next=order'),'Unknown Google login offers voluntary signup instead of forcing policy consent');
    $pending=completion_request('auth.php',$none['cookies']);completion_check($pending['json']['google_pending']===null && $pending['json']['user']===null,'Unknown Google login does not turn into a registration flow');
    $none['csrf']=$pending['json']['csrf'];
    $blocked=completion_request('google-auth.php?action=start',$none['cookies'],['mode'=>'register','consent'=>false,'next'=>'order'],$none['csrf']);
    completion_check($blocked['status']===422,'Google signup requires consent before OAuth begins');
    $callback=completion_oauth($none,'fixture-fresh','register',true);
    $registered=completion_request('auth.php',$none['cookies']);
    completion_check($callback['status']===303 && (int)($registered['json']['user']['id']??0)>0 && $registered['json']['google_pending']===null,'Prior consent completes Google signup directly without a local password');
    completion_check(count(array_filter(get_included_files(),static fn(string $file):bool=>str_ends_with(str_replace('\\','/',$file),'/storage/config.php') && !str_starts_with(str_replace('\\','/',$file),str_replace('\\','/',$runtime))))===0,'Harness reads no actual private configuration');
    echo 'PASS: '.$checks." isolated passwordless Google HTTP checks; synthetic SQLite, sessions and transports only. No real account, mail or Google request.\n";
} catch(TwCompletionFixtureStopped $stopped) {
    // Leave through finally so the local server and synthetic files are removed.
} catch(Throwable $error) { fwrite(STDERR,'FAIL: '.$error->getMessage()."\n"); $exitCode=1; }
finally {
    if(is_resource($server)){proc_terminate($server);foreach($pipes??[] as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($server);}
    $verificationDb=null;completion_cleanup($runtime);
}
exit($exitCode??0);
