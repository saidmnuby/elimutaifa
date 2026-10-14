<?php
declare(strict_types=1);
$stage=__DIR__.'/techwaretz-google-passwordless-20261012';
$target='C:/xampp/htdocs/techwaretz';
foreach(['index.html','templates.html','pricing.html','ai.html'] as $page){
    $path=$stage.'/'.$page;$html=(string)file_get_contents($path);
    $html=str_replace('href="request.php" data-i="contact"','href="contact.html" data-i="contact"',$html);
    $html=str_replace('<small data-i="contactNote">Contact details are being configured.</small>','',$html);
    file_put_contents($path,$html);
}
$path=$stage.'/account.php';$html=(string)file_get_contents($path);
$html=str_replace('I agree to the service and privacy terms.','I agree to the service terms and Privacy Policy.',$html);file_put_contents($path,$html);
$files=[
 'includes/google-auth.php','includes/google-completion.php','includes/email-templates.php','auth.php','google-auth.php','account.php','assets/account.js','assets/account.css',
 'README.md','SETUP.md','tests/google-auth.php','tests/google-completion.php','tests/google-completion-http.php','tests/google-completion-fixture-router.php',
 'tests/google-passwordless-ui.cjs','index.html','pricing.html','templates.html','ai.html','request.php','assets/app.js','assets/request.js','privacy.html','assets/privacy.css','assets/privacy.js',
 'contact.html','assets/navigation.css','assets/navigation.js',
];
$manifest=[];
foreach($files as $file){
    if(!is_file($stage.'/'.$file))throw new RuntimeException('Staged source absent: '.$file);
    $exists=is_file($target.'/'.$file);
    $manifest[]=['path'=>str_replace('/','\\',$file),'existed'=>$exists,'originalHash'=>$exists?strtoupper(hash_file('sha256',$target.'/'.$file)):null,'stagedHash'=>strtoupper(hash_file('sha256',$stage.'/'.$file))];
}
file_put_contents($stage.'/apply-manifest.json',json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
echo 'Prepared '.count($files)." reviewed code/documentation files and snapshot hashes. No private configuration or runtime data read.\n";
