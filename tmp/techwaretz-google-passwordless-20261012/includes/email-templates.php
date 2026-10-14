<?php
declare(strict_types=1);

// Pure presentation helpers: these functions never read configuration or send mail.
function tw_email_escape(string $value): string {
    return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}

function tw_email_frame(string $title,string $preheader,string $content): string {
    $title=tw_email_escape($title);$preheader=tw_email_escape($preheader);
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.$title.'</title></head>'
        .'<body style="margin:0;padding:0;background-color:#f1f5fb;color:#101e37;font-family:Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%;">'
        .'<div style="display:none;max-height:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px;">'.$preheader.'</div>'
        .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background-color:#f1f5fb;"><tr><td align="center" style="padding:28px 12px;">'
        .'<table role="presentation" width="640" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:640px;table-layout:fixed;border:1px solid #dce4ef;border-radius:18px;background-color:#ffffff;overflow:hidden;">'
        .'<tr><td height="6" style="height:6px;background-color:#0757ed;font-size:1px;line-height:1px;">&nbsp;</td></tr>'
        .'<tr><td style="padding:25px 24px 22px;border-bottom:1px solid #e8edf5;">'
        .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="font-size:23px;line-height:30px;font-weight:bold;letter-spacing:-1px;color:#101e37;">Techware<span style="color:#0757ed;">Tz</span></td>'
        .'<td align="right" style="font-size:10px;line-height:16px;font-weight:bold;letter-spacing:1.2px;color:#64748b;">BUILD WITH US</td></tr></table></td></tr>'
        .'<tr><td style="padding:29px 24px;">'.$content.'</td></tr>'
        .'<tr><td style="padding:21px 24px;border-top:1px solid #e8edf5;background-color:#f8faff;font-size:11px;line-height:19px;color:#64748b;">'
        .'<strong style="color:#101e37;">TechwareTz</strong><br>Websites &amp; software, built around your ideas.<br><span lang="sw">Websites na mifumo kwa mahitaji yako.</span></td></tr>'
        .'</table></td></tr></table></body></html>';
}

function tw_email_field_row(string $label,string $value): string {
    return '<tr><th scope="row" align="left" valign="top" width="34%" style="width:34%;padding:12px 13px;border-bottom:1px solid #e8edf5;color:#64748b;font-size:12px;line-height:20px;font-weight:normal;word-break:break-word;">'.tw_email_escape($label).'</th>'
        .'<td valign="top" style="padding:12px 13px;border-bottom:1px solid #e8edf5;color:#101e37;font-size:13px;line-height:21px;word-break:break-word;overflow-wrap:anywhere;">'.nl2br(tw_email_escape($value!==''?$value:'—'),false).'</td></tr>';
}

function tw_order_email_content(array $order): array {
    $reference=(string)$order['reference'];
    $received=(new DateTimeImmutable((string)$order['createdAt']))->setTimezone(new DateTimeZone('Africa/Dar_es_Salaam'))->format('d M Y H:i').' EAT';
    $data=$order['data'];
    $states=['received'=>'Received / Limepokelewa','reviewing'=>'Under review / Linapitiwa','building'=>'Building / Linatengenezwa','approval'=>'Awaiting approval / Linasubiri uhakiki','completed'=>'Completed / Limekamilika'];
    $status=$states[(string)($order['status']??'received')]??(string)$order['status'];
    // Only intended order details are rendered; bearer codes and internal fields stay private.
    $groups=[
        'Customer details'=>['name'=>'Customer name','email'=>'Email','phone'=>'Phone / WhatsApp'],
        'Project overview'=>['siteName'=>'Website / project name','plan'=>'Plan','type'=>'Website type','style'=>'Selected style','colours'=>'Colours','readiness'=>'Content readiness','budget'=>'Budget / timeline','reference'=>'Reference website'],
        'Project requirements'=>['details'=>'Project details','audience'=>'Audience','goals'=>'Goals','pages'=>'Pages','features'=>'Features','integrations'=>'Integrations','domain'=>'Domain / hosting','timeline'=>'Timeline','contentNeeds'=>'Content needed']
    ];
    $optional=['audience','goals','pages','features','integrations','domain','timeline','contentNeeds'];
    $content='<p style="margin:0 0 12px;color:#0757ed;font-size:10px;line-height:16px;font-weight:bold;letter-spacing:1.7px;">NEW PROJECT ORDER</p>'
        .'<h1 style="margin:0 0 12px;font-size:28px;line-height:36px;letter-spacing:-.6px;color:#101e37;">A new idea is ready for you.</h1>'
        .'<p style="margin:0 0 22px;font-size:14px;line-height:23px;color:#64748b;">A customer has submitted a project request. Review their brief below.<br><span lang="sw">Mteja ametuma ombi jipya la mradi. Angalia mahitaji yake hapa chini.</span></p>'
        .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;table-layout:fixed;border:1px solid #d5e3ff;background-color:#eef4ff;border-radius:10px;"><tr><td style="padding:17px 16px;">'
        .'<p style="margin:0 0 5px;font-size:10px;line-height:16px;letter-spacing:1px;color:#53719c;">ORDER REFERENCE</p>'
        .'<p style="margin:0 0 8px;font-size:19px;line-height:28px;font-weight:bold;color:#0757ed;word-break:break-word;overflow-wrap:anywhere;">'.tw_email_escape($reference).'</p>'
        .'<p style="margin:0;font-size:11px;line-height:19px;color:#385578;">Received: '.tw_email_escape($received).'<br>Status: '.tw_email_escape($status).'</p></td></tr></table>';
    $lines=['New project order',$reference,'Received: '.$received,'Status: '.$status,''];
    foreach($groups as $heading=>$fields){
        $rows='';$sectionLines=[];
        foreach($fields as $key=>$label){
            $raw=$data[$key]??'';
            $value=is_scalar($raw)?(string)$raw:'';
            if(in_array($key,$optional,true)&&trim($value)==='')continue;
            $rows.=tw_email_field_row($label,$value);
            $sectionLines[]=$label.': '.($value!==''?$value:'—');
        }
        if($rows==='')continue;
        $content.='<h2 style="margin:26px 0 11px;font-size:15px;line-height:22px;color:#101e37;">'.tw_email_escape($heading).'</h2>'
            .'<table width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;table-layout:fixed;border:1px solid #e1e7f0;border-radius:9px;border-collapse:separate;border-spacing:0;">'.$rows.'</table>';
        $lines=array_merge($lines,[$heading],$sectionLines,['']);
    }
    $content.='<p style="margin:26px 0 0;padding:15px;background-color:#f6f8fc;border-left:3px solid #0757ed;font-size:12px;line-height:21px;color:#53647b;">Review this request in the protected TechwareTz request desk.<br><span lang="sw">Pitia ombi hili kwenye sehemu salama ya usimamizi wa TechwareTz.</span></p>';
    $lines[]='Review this request in the protected TechwareTz request desk.';
    $lines[]='Pitia ombi hili kwenye sehemu salama ya usimamizi wa TechwareTz.';
    return ['html'=>tw_email_frame('New TechwareTz order — '.$reference,'New project request '.$reference.' received.',$content),'text'=>implode("\n",$lines)];
}

function tw_otp_email_content(string $code): array {
    if(!preg_match('/^[0-9]{6}$/D',$code))throw new InvalidArgumentException('Verification code must be six digits.');
    $content='<p style="margin:0 0 12px;color:#0757ed;font-size:10px;line-height:16px;font-weight:bold;letter-spacing:1.7px;">EMAIL VERIFICATION / UTHIBITISHO WA EMAIL</p>'
        .'<h1 style="margin:0 0 12px;font-size:28px;line-height:36px;letter-spacing:-.6px;color:#101e37;">One step closer.</h1>'
        .'<p style="margin:0 0 23px;font-size:14px;line-height:24px;color:#64748b;">Enter this code in your TechwareTz account to verify your email before placing an order.<br><span lang="sw">Weka msimbo huu kwenye akaunti yako ya TechwareTz kuthibitisha email kabla ya kutuma oda.</span></p>'
        .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;table-layout:fixed;border:1px solid #d5e3ff;border-radius:12px;background-color:#eef4ff;"><tr><td align="center" style="padding:24px 10px;">'
        .'<p style="margin:0 0 12px;font-size:10px;line-height:17px;letter-spacing:1px;color:#53719c;">YOUR VERIFICATION CODE / MSIMBO WAKO</p>'
        .'<p style="margin:0 0 12px;font-family:Consolas,Menlo,monospace;font-size:36px;line-height:46px;letter-spacing:6px;font-weight:bold;color:#0757ed;">'.$code.'</p>'
        .'<p style="margin:0;font-size:12px;line-height:21px;color:#385578;">Expires in <strong>10 minutes</strong>.<br><span lang="sw">Unaisha baada ya <strong>dakika 10</strong>.</span></p></td></tr></table>'
        .'<h2 style="margin:26px 0 9px;font-size:14px;line-height:22px;color:#101e37;">Keep this code private / Linda msimbo wako</h2>'
        .'<p style="margin:0;font-size:12px;line-height:22px;color:#64748b;">Do not share this code. TechwareTz will never ask you to send it by email or chat. If you did not request it, you can ignore this email.<br><span lang="sw">Usimpe mtu mwingine msimbo huu. TechwareTz haitakuomba uutume kwa email au chat. Kama hukuomba msimbo, puuza email hii.</span></p>';
    return ['html'=>tw_email_frame('TechwareTz — verify your email','Your TechwareTz email verification code expires in 10 minutes.',$content),
        'text'=>"Your TechwareTz verification code is: $code\n\nEnter it in your TechwareTz account to verify your email before placing an order.\nExpires in 10 minutes. Do not share this code. TechwareTz will never ask you to send it by email or chat. If you did not request it, ignore this email.\n\nMsimbo wa kuthibitisha email yako ni: $code\n\nWeka msimbo kwenye akaunti yako ya TechwareTz kuthibitisha email kabla ya kutuma oda.\nUnaisha baada ya dakika 10. Usimpe mtu mwingine. TechwareTz haitakuomba uutume kwa email au chat. Kama hukuomba msimbo, puuza email hii."];
}

function tw_google_link_email_content(string $code): array {
    if(!preg_match('/^[0-9]{6}$/D',$code))throw new InvalidArgumentException('Linking code must be six digits.');
    $content='<p style="margin:0 0 12px;color:#0757ed;font-size:10px;line-height:16px;font-weight:bold;letter-spacing:1.7px;">LINK YOUR GOOGLE ACCOUNT / UNGANISHA AKAUNTI YA GOOGLE</p>'
        .'<h1 style="margin:0 0 12px;font-size:28px;line-height:36px;letter-spacing:-.6px;color:#101e37;">Connect once. Sign in with Google.</h1>'
        .'<p style="margin:0 0 23px;font-size:14px;line-height:24px;color:#64748b;">Enter this code in the Google sign-in screen to connect Google to your existing TechwareTz account. This confirms you own the email on that account. Future Google sign-ins will not ask for your TechwareTz password.<br><span lang="sw">Weka msimbo huu kwenye ukurasa wa kuingia kwa Google ili kuunganisha Google na akaunti yako iliyopo ya TechwareTz. Huu unathibitisha umiliki wa email ya akaunti hiyo. Ukishaunganisha, kuingia kwa Google hakutakuomba password ya TechwareTz.</span></p>'
        .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;table-layout:fixed;border:1px solid #d5e3ff;border-radius:12px;background-color:#eef4ff;"><tr><td align="center" style="padding:24px 10px;">'
        .'<p style="margin:0 0 12px;font-size:10px;line-height:17px;letter-spacing:1px;color:#53719c;">GOOGLE LINKING CODE / MSIMBO WA KUUNGANISHA GOOGLE</p>'
        .'<p style="margin:0 0 12px;font-family:Consolas,Menlo,monospace;font-size:36px;line-height:46px;letter-spacing:6px;font-weight:bold;color:#0757ed;">'.$code.'</p>'
        .'<p style="margin:0;font-size:12px;line-height:21px;color:#385578;">Expires in <strong>10 minutes</strong> or when your Google sign-in session ends.<br><span lang="sw">Unaisha baada ya <strong>dakika 10</strong> au kikao cha kuingia kwa Google kinapoisha.</span></p></td></tr></table>'
        .'<p style="margin:26px 0 0;font-size:12px;line-height:22px;color:#64748b;">Use this code only to link Google. Do not share it. If you did not request this connection, ignore this email; your account will stay unchanged.<br><span lang="sw">Tumia msimbo huu kuunganisha Google pekee. Usimpe mtu mwingine. Kama hukuomba muunganisho huu, puuza email; akaunti yako haitabadilishwa.</span></p>';
    return ['html'=>tw_email_frame('TechwareTz — link your Google account','Confirm your existing account email to connect Google.',$content),
        'text'=>"Google linking code: $code\n\nEnter this code only in the TechwareTz Google sign-in screen to connect Google to your existing account. Future Google sign-ins will not ask for your TechwareTz password. Expires in 10 minutes or when your sign-in session ends. Do not share it. If you did not request this connection, ignore this email; your account stays unchanged.\n\nMsimbo wa kuunganisha Google: $code\n\nWeka msimbo huu kwenye ukurasa wa TechwareTz wa kuingia kwa Google ili kuunganisha Google na akaunti yako iliyopo. Baada ya kuunganisha, kuingia kwa Google hakutakuomba password ya TechwareTz. Unaisha baada ya dakika 10 au kikao chako kinapoisha. Usimpe mtu mwingine. Kama hukuomba muunganisho huu, puuza email; akaunti haitabadilishwa."];
}
