<?php
declare(strict_types=1);

function et_email_logo_path(): string {
    return dirname(__DIR__).'/assets/img/brand/email-logo.png';
}

/** Fluid, table-based security cards work without remote fonts or scripts. */
function et_email_security_html(array $item,string $logoSrc): string {
    $e=static fn(string $v): string=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $recovery=($item['event']??'')==='recovery_codes';
    $title=$recovery?'Your recovery codes':'Verify your email';
    $username=trim((string)($item['username']??''));
    $heading=$username!==''?$username.' | ElimuTaifa':'ElimuTaifa';
    $logo=$logoSrc!==''?'<img src="'.$e($logoSrc).'" width="48" height="48" alt="ElimuTaifa" style="display:block;margin:0 auto 12px;border:0">':'';
    $content='';
    if ($recovery) {
        $content='<p style="margin:0 0 20px;color:#526274;font-size:15px;line-height:1.6">Save these codes somewhere private. Use one if you cannot access your authenticator.</p><table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #cbded3;border-radius:12px;background:#f3faf6">';
        foreach($item['recovery_codes'] as $index=>$code) $content.='<tr><td style="width:28px;padding:12px 4px 12px 10px;color:#64748b;font-size:11px;border-bottom:1px solid #e1eee6">'.($index+1).'</td><td align="center" style="padding:12px 8px 12px 0;color:#031b4e;font-family:Consolas,Menlo,monospace;font-size:14px;font-weight:bold;white-space:nowrap;border-bottom:1px solid #e1eee6">'.$e($code).'</td></tr>';
        $content.='</table><p style="margin:18px 0 0;color:#526274;font-size:13px;line-height:1.7"><strong>Each code works once.</strong> Your password is still required. Creating a new set invalidates these codes.</p><p style="margin:12px 0 0;color:#526274;font-size:13px;line-height:1.7">Anyone with access to your inbox can read these codes. Keep this email private.</p>';
    } else {
        $content='<p style="margin:0 0 22px;color:#526274;font-size:15px;line-height:1.7">Enter this code in <strong>Account</strong> to confirm your email address.</p><table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #a7d9bb;border-radius:12px;background:#eef9f2"><tr><td align="center" style="padding:22px 8px"><p style="margin:0 0 10px;color:#526274;font-size:11px;font-weight:bold;letter-spacing:1px">YOUR VERIFICATION CODE</p><p style="margin:0;color:#031b4e;font-family:Consolas,Menlo,monospace;font-size:36px;font-weight:bold;letter-spacing:5px;line-height:1.4;white-space:nowrap">'.$e((string)$item['verification_code']).'</p></td></tr></table><p style="margin:16px 0 0;color:#058249;font-size:13px;font-weight:bold">Valid for 10 minutes</p><p style="margin:18px 0 0;color:#526274;font-size:13px;line-height:1.7">Keep this code private. Do not share it with anyone.</p>';
    }
    $footer=$recovery?'If your phone is lost or compromised, contact the owner for authenticator recovery.':'If you did not request this code, you can ignore this email.';
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.$e($title).'</title></head><body style="margin:0;background:#f2f5f8;font-family:Arial,Helvetica,sans-serif"><table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:20px 10px"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;table-layout:fixed;background:#fff;border:1px solid #e2e8f0;border-radius:16px"><tr><td align="center" style="padding:24px 16px;background:#031b4e;border-radius:16px 16px 0 0">'.$logo.'<p style="margin:0;color:#fff;font-size:15px;font-weight:bold;line-height:1.6;overflow-wrap:anywhere;word-break:break-word">'.$e($heading).'</p><p style="margin:6px 0 0;color:#b6ebcb;font-size:12px">Prepare for success</p></td></tr><tr><td align="center" style="padding:26px 16px"><p style="margin:0 0 10px;color:#058249;font-size:10px;font-weight:bold;letter-spacing:1px">'.($recovery?'ACCOUNT RECOVERY':'EMAIL VERIFICATION').'</p><h1 style="margin:0 0 16px;color:#031b4e;font-size:25px;line-height:1.3">'.$e($title).'</h1>'.$content.'</td></tr><tr><td align="center" style="padding:18px 16px;border-top:1px solid #e2e8f0"><p style="margin:0;color:#64748b;font-size:12px;line-height:1.7">'.$e($footer).'</p></td></tr></table></td></tr></table></body></html>';
}
function et_email_verification_html(string $code,string $logoSrc,string $username=''): string {
    return et_email_security_html(['event'=>'email_verification','verification_code'=>$code,'username'=>$username],$logoSrc);
}

/** Escape all message values; email bodies contain plain text, never supplied HTML. */
function et_email_html(array $item, string $logoSrc = '', array $socialIcons = []): string {
    if (($item['event']??'')==='email_verification' && preg_match('/^[0-9]{6}$/D',(string)($item['verification_code']??''))) {
        return et_email_verification_html((string)$item['verification_code'],$logoSrc,(string)($item['username']??''));
    }
    if (($item['event']??'')==='recovery_codes' && is_array($item['recovery_codes']??null) && count($item['recovery_codes'])===10) {
        $valid=true;
        foreach($item['recovery_codes'] as $code) if (!is_string($code) || !preg_match('/^[A-F0-9]{5}(?:-[A-F0-9]{5}){3}$/D',$code)) $valid=false;
        if ($valid) return et_email_security_html($item,$logoSrc);
    }
    $escape=static fn(string $value): string=>htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $title=preg_replace('/^ElimuTaifa:\s*/i','',(string)($item['subject']??'System notification'));
    $body=trim(str_replace(["\r\n","\r"],"\n",(string)($item['body']??'')));
    $body=preg_replace('/^ElimuTaifa notification\s*\n+/','',$body);
    $paragraphs='';
    foreach (preg_split('/\n\s*\n/',$body) as $block) {
        $paragraphs.='<p style="margin:0 0 18px;line-height:1.65;color:#334155;font-size:15px;overflow-wrap:anywhere">'.nl2br($escape($block),false).'</p>';
    }
    $contribution=($item['event']??'')==='contribution_thanks';
    $publicUpdate=in_array($item['event']??'',['public_subscription_confirm','public_release'],true) || !empty($item['guide']);
    if($publicUpdate) {
        foreach(['action_url'=>($item['event']==='public_subscription_confirm'?'Thibitisha email':(!empty($item['guide'])?(string)($item['action_label']??'Fungua ukurasa'):'Angalia taarifa')),'unsubscribe_url'=>'Acha kupata taarifa'] as $field=>$label) {
            $url=(string)($item[$field]??'');$parsed=parse_url($url);
            if(filter_var($url,FILTER_VALIDATE_URL) && !isset($parsed['user']) && !isset($parsed['pass']) && (($parsed['scheme']??'')==='https' || (($parsed['scheme']??'')==='http' && in_array($parsed['host']??'',['localhost','127.0.0.1'],true)))) {
                $paragraphs.='<p><a href="'.$escape($url).'" style="display:inline-block;padding:13px 18px;background:#058249;color:#fff;border-radius:8px;font-weight:bold;text-decoration:none">'.$escape($label).'</a></p>';
            }
        }
    }
    $socials='';
    if ($contribution) {
        $links=[['whatsapp','WhatsApp Channel','https://whatsapp.com/channel/0029VbDeDTQAzNbpq2EF6F2l'],['facebook','Facebook','https://www.facebook.com/profile.php?id=61594187877283'],['instagram','Instagram','https://www.instagram.com/elimutaifa'],['youtube','YouTube','https://www.youtube.com/@elimutaifa'],['tiktok','TikTok','https://www.tiktok.com/@elimutaifa']];
        $socials='<h2 style="font-size:18px;color:#031b4e;margin:24px 0 12px">Follow ElimuTaifa</h2>';
        foreach($links as [$icon,$label,$url]) $socials.='<a href="'.$escape($url).'" style="display:inline-block;margin:0 8px 10px 0;padding:12px 14px;background:#e7f8ee;border-radius:8px;color:#058249;text-decoration:none;font-size:14px;font-weight:bold">'.(!empty($socialIcons[$icon])?'<img src="'.$escape($socialIcons[$icon]).'" width="22" height="22" alt="" style="width:22px;height:22px;border:0;vertical-align:middle;margin-right:8px">':'').' '.$label.'</a>';
        $displayBody=preg_replace('/(?:Fuata|Follow) ElimuTaifa:.*?\n\n/s','',$body);
        $paragraphs='';
        foreach(preg_split('/\n\s*\n/',$displayBody) as $block) $paragraphs.='<p style="margin:0 0 18px;line-height:1.65;color:#334155;font-size:15px">'.nl2br($escape($block),false).'</p>';
    }
    $logo=$logoSrc!==''?'<img src="'.$escape($logoSrc).'" width="64" height="64" alt="ElimuTaifa logo" style="display:block;border:0;width:64px;height:64px">':'';
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.$escape($title).'</title></head>'
        .'<body style="margin:0;padding:0;background:#f2f5f8;font-family:Arial,Helvetica,sans-serif">'
        .'<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f2f5f8"><tr><td align="center" style="padding:24px 12px">'
        .'<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;background:#fff;border:1px solid #e2e8f0;border-radius:12px">'
        .'<tr><td style="padding:24px;background:#031b4e;border-radius:12px 12px 0 0"><table role="presentation" cellspacing="0" cellpadding="0"><tr>'
        .($logo!==''?'<td style="padding-right:16px">'.$logo.'</td>':'')
        .'<td><p style="margin:0;color:#fff;font-size:23px;font-weight:bold">ElimuTaifa</p><p style="margin:6px 0 0;color:#b6ebcb;font-size:12px">Prepare for success</p></td></tr></table></td></tr>'
        .'<tr><td style="padding:28px 24px"><p style="margin:0 0 10px;color:#058249;font-size:11px;font-weight:bold;letter-spacing:1px">'.($publicUpdate?'TAARIFA ZA ELIMUTAIFA':($contribution?'COMMUNITY DESK':'SYSTEM NOTIFICATION')).'</p>'
        .'<h1 style="margin:0 0 22px;color:#031b4e;font-size:24px;line-height:1.3">'.$escape($title).'</h1>'.$paragraphs.$socials.'</td></tr>'
        .'<tr><td style="padding:18px 24px;border-top:1px solid #e2e8f0"><p style="margin:0;color:#64748b;font-size:12px;line-height:1.6">'.($publicUpdate?(!empty($item['guide'])?'ElimuTaifa | Mwongozo wa kutafuta taarifa za elimu':'ElimuTaifa | Taarifa za elimu kwa usajili uliokubaliwa'):($contribution?'Sent by ElimuTaifa | Prepare for success':'Sent automatically by ElimuTaifa. Keep passwords, authenticator codes and recovery codes private.')).'</p></td></tr>'
        .'</table></td></tr></table></body></html>';
}

function et_email_apply_branding(\PHPMailer\PHPMailer\PHPMailer $mail,array $item): void {
    $logo='';
    if (is_file(et_email_logo_path())) {
        $mail->addEmbeddedImage(et_email_logo_path(),'elimutaifa-logo','elimutaifa-logo.png','base64','image/png');
        $logo='cid:elimutaifa-logo';
    }
    $socialIcons=[];
    if (($item['event']??'')==='contribution_thanks') {
        foreach(['whatsapp','facebook','instagram','youtube','tiktok'] as $name) {
            $path=dirname(__DIR__).'/assets/img/brand/email-social/'.$name.'.png';
            if (is_file($path)) {
                $mail->addEmbeddedImage($path,'elimutaifa-social-'.$name,$name.'.png','base64','image/png');
                $socialIcons[$name]='cid:elimutaifa-social-'.$name;
            }
        }
    }
    $mail->isHTML(true);
    $mail->Body=et_email_html($item,$logo,$socialIcons);
    $mail->AltBody=(string)$item['body'];
}

function et_email_brevo_content(array $item): array {
    // Brevo's transactional API does not offer the SMTP CID-image path used
    // above. A public HTTPS logo can be configured at deployment; otherwise
    // retain the readable brand header without a broken or invented image URL.
    $url=(string)(getenv('ELIMUTAIFA_EMAIL_LOGO_URL')?:'');
    if (!filter_var($url,FILTER_VALIDATE_URL) || parse_url($url,PHP_URL_SCHEME)!=='https') $url='';
    $socialIcons=[];
    if ($url!=='') {
        $base=substr($url,0,strrpos($url,'/')+1);
        foreach(['whatsapp','facebook','instagram','youtube','tiktok'] as $name) $socialIcons[$name]=$base.'email-social/'.$name.'.png';
    }
    return ['htmlContent'=>et_email_html($item,$url,$socialIcons),'textContent'=>(string)$item['body']];
}
