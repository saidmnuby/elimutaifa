<?php
declare(strict_types=1);
$targets=['C:/xampp/htdocs/techwaretz','C:/xampp/htdocs/elimutaifa/tmp/techwaretz-google-passwordless-20261012'];
$changes=[
 'README.md'=>[
  'SMTP accepted a Google-link OTP for delivery. Entering that code and completing the real account link still requires the account owner\'s action; real subsequent login is not yet verified.'=>
  'The account owner received the Google-link OTP and completed it successfully. The browser confirmed a signed-in customer session, a verified email, a consumed linking challenge and no visible authentication form. A separate real sign-out/sign-in repeat was not performed; returning-subject login is covered by isolated tests.'
 ],
 'SETUP.md'=>[
  'SMTP imekubali OTP ya kuunganisha kwa delivery; kupokelewa inbox na kukamilisha muunganisho kunasubiri hatua ya mmiliki kwenye ukurasa. Login halisi ya kurudia baada ya kuunganisha bado haijathibitishwa.'=>
  'Mmiliki amepokea OTP ya kuunganisha na kuikamilisha kwa mafanikio. Browser imethibitisha session ya mteja aliyeingia, email iliyothibitishwa, pending challenge iliyotumika na fomu ya login iliyofichwa. Jaribio tofauti la kutoka na kuingia tena halijafanywa; returning Google-sub login imekaguliwa kwenye isolated tests.'
 ],
];
$writes=[];
foreach($targets as $root)foreach($changes as $file=>$replacements){
 $path=$root.'/'.$file;$content=(string)file_get_contents($path);
 foreach($replacements as $old=>$new){if(substr_count($content,$old)!==1)throw new RuntimeException('Expected verification paragraph changed.');$content=str_replace($old,$new,$content);}
 $writes[$path]=$content;
}
foreach($writes as $path=>$content)if(file_put_contents($path,$content)===false)throw new RuntimeException('Could not save verification notes.');
echo "Google link and verified customer session recorded. No private account fields or configuration accessed.\n";
