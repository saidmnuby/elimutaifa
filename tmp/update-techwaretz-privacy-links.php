<?php
declare(strict_types=1);
$root=__DIR__.'/techwaretz-google-passwordless-20261012';
function edit(string $path,callable $change): void {
    $old=file_get_contents($path);if($old===false)throw new RuntimeException('Missing source file');
    $new=$change($old);if(!is_string($new)||$new===$old)throw new RuntimeException('Expected edit absent: '.basename($path));
    file_put_contents($path,$new);
}
edit($root.'/account.php',static function(string $html): string {
    $html=str_replace(['Read service & privacy terms ↗','Service & privacy terms','assets/account.js?v=9'],['Read service terms ↗','Service terms','assets/account.js?v=10'],$html);
    $html=preg_replace('~(<a\b[^>]*data-a="terms"[^>]*>.*?</a>)~u','$1 <a class="textlink auth-terms" href="privacy.html" data-a="privacy">Privacy Policy</a>',$html,-1,$count);
    if($count!==2)throw new RuntimeException('Expected two signup policy links');
    return str_replace('</footer>','<a href="privacy.html" data-a="privacy">Privacy Policy</a></footer>',$html);
});
foreach(['index.html','pricing.html','templates.html','ai.html','request.php'] as $page)edit($root.'/'.$page,static function(string $html)use($page): string {
    $key=$page==='request.php'?'data-w':'data-i';
    $html=str_replace('<small>©','<a href="privacy.html" '.$key.'="privacy">Privacy Policy</a><small>©',$html,$count);
    if($count!==1)throw new RuntimeException('Expected footer on '.$page);
    $html=str_replace(['assets/app.js?v=7','assets/request.js?v=2'],['assets/app.js?v=8','assets/request.js?v=3'],$html);
    if($page==='request.php'){
        $html=str_replace('I agree to the service and privacy terms. I understand','I agree to the project service terms. I understand',$html);
        $html=str_replace('Read service & privacy terms ↗','Read service terms ↗',$html);
        $html=str_replace('data-w="terms">Read service terms ↗</a></fieldset>','data-w="terms">Read service terms ↗</a> <a href="privacy.html" class="textlink" data-w="privacy">Privacy Policy</a></fieldset>',$html);
    }
    if($page==='index.html'){
        $html=str_replace('Service terms & privacy','Service terms',$html);
        $html=preg_replace('~(<p data-i="termsText">)(.*?)(</p>)~us',static_terms_text(),$html,-1,$termsCount);
        if($termsCount!==1)throw new RuntimeException('Expected service terms paragraph');
    }
    return $html;
});
function static_terms_text(): string {return '$1Requests are reviewed before acceptance. Free websites use existing templates, up to five core pages and one revision round. Blog storage and publishing limits are agreed before acceptance. Free hosting depends on capacity and domain setup. Branding removal, domains, additional changes and external services may incur charges. You must have permission to use the content you submit. Do not send passwords, payment-card details or sensitive records. See the separate Privacy Policy for how account and project information is handled.$3';}
edit($root.'/assets/app.js',static function(string $js): string {
    $js=str_replace('const sw={',"const sw={privacy:'Sera ya Faragha',",$js,$count);if($count!==1)throw new RuntimeException('Missing app translations');
    $js=str_replace("termsTitle:'Masharti ya huduma na faragha'","termsTitle:'Masharti ya huduma'",$js);
    return preg_replace("~termsText:'[^']*'~u","termsText:'Maombi hupitiwa kabla ya kukubaliwa. Website za bure hutumia templates zilizopo, hadi kurasa 5 za msingi na awamu moja ya marekebisho. Mipaka ya hifadhi na makala hukubaliwa kabla ya kazi. Hosting ya bure hutegemea uwezo na usanidi wa domain. Kuondoa banner, domain, marekebisho ya ziada na huduma za nje vinaweza kutozwa. Lazima uwe na ruhusa ya kutumia maudhui unayotuma. Usitume password, taarifa za kadi za malipo au rekodi nyeti. Soma Sera ya Faragha inayojitegemea kuhusu matumizi ya taarifa za akaunti na mradi.'",$js);
});
edit($root.'/assets/request.js',static function(string $js): string {
    $js=str_replace('const copy={',"const copy={privacy:'Sera ya Faragha',",$js,$count);if($count!==1)throw new RuntimeException('Missing request translations');
    return str_replace(['Nakubali masharti ya huduma na faragha. Ninaelewa','Soma masharti ya huduma na faragha ↗'],['Nakubali masharti ya huduma ya mradi. Ninaelewa','Soma masharti ya huduma ↗'],$js);
});
echo "Privacy links and signup-only policy consent updated in staged code.\n";
