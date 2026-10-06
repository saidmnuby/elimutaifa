<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/vendor/autoload.php';
require_once dirname(__DIR__).'/includes/email_template.php';
$item=['subject'=>'ElimuTaifa: Admin account created','body'=>"ElimuTaifa notification\n\nAdmin account created\nName: Example <script>alert(1)</script>\nUsername: example-admin\nRole: admin\n\nPasswords and sign-in codes are never included."];
$mail=new \PHPMailer\PHPMailer\PHPMailer(true);
$mail->setFrom('sender@example.com','ElimuTaifa'); $mail->addAddress('recipient@example.com');
$mail->Subject=$item['subject']; et_email_apply_branding($mail,$item);
if (!$mail->preSend()) throw new RuntimeException('MIME generation failed');
$mime=$mail->getSentMIMEMessage();
if (!str_contains($mime,'Content-ID: <elimutaifa-logo>') || !str_contains($mime,'multipart/alternative') || !str_contains($mime,'Content-Type: image/png')) throw new RuntimeException('Missing embedded logo or plain-text alternative');
if (str_contains($mail->Body,'<script>') || !str_contains($mail->Body,'&lt;script&gt;') || $mail->AltBody!==$item['body']) throw new RuntimeException('Unsafe body or changed plain text');
putenv('ELIMUTAIFA_EMAIL_LOGO_URL');
$brevo=et_email_brevo_content($item);
if (str_contains($brevo['htmlContent'],'cid:') || $brevo['textContent']!==$item['body']) throw new RuntimeException('Invalid Brevo body');
putenv('ELIMUTAIFA_EMAIL_LOGO_URL=https://example.com/logo.png');
if (!str_contains(et_email_brevo_content($item)['htmlContent'],'https://example.com/logo.png')) throw new RuntimeException('Missing configured Brevo logo');
putenv('ELIMUTAIFA_EMAIL_LOGO_URL');
echo "PASS: embedded Gmail logo, MIME alternatives, escaped content and Brevo branding fallback. No email sent.\n";

$item['event']='contribution_thanks';
$mail=new \PHPMailer\PHPMailer\PHPMailer(true);
$mail->setFrom('sender@example.com','ElimuTaifa'); $mail->addAddress('recipient@example.com');
$mail->Subject='ElimuTaifa: Asante'; et_email_apply_branding($mail,$item); $mail->preSend();
$mime=$mail->getSentMIMEMessage();
foreach(['whatsapp','facebook','instagram','youtube','tiktok'] as $name) {
    if (!str_contains($mime,'Content-ID: <elimutaifa-social-'.$name.'>') || !str_contains($mail->Body,'cid:elimutaifa-social-'.$name)) throw new RuntimeException('Social icon was not embedded: '.$name);
}
echo "PASS: five PNG social icons embedded in contribution email. No live email sent.\n";

$otp=['event'=>'email_verification','username'=>'Example_<User>','verification_code'=>'000123'];
$html=et_email_html($otp);
if (!str_contains($html,'Example_&lt;User&gt; | ElimuTaifa') || substr_count($html,'000123')!==1 || !str_contains($html,'font-size:36px')) throw new RuntimeException('OTP heading or code box incorrect');
$recovery=['event'=>'recovery_codes','username'=>'Example_User','recovery_codes'=>array_fill(0,10,'AAAAA-BBBBB-CCCCC-DDDDD')];
$html=et_email_html($recovery);
if (substr_count($html,'AAAAA-BBBBB-CCCCC-DDDDD')!==10 || !str_contains($html,'Example_User | ElimuTaifa') || !str_contains($html,'Each code works once.')) throw new RuntimeException('Recovery card incorrect');
echo "PASS: escaped account headings, prominent OTP and ten recovery code rows.\n";
