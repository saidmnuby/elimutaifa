<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { http_response_code(404); exit; }
$root=dirname(__DIR__); $files=['assets/css/exam-search-modes.css','assets/js/secondary-schools.js','includes/secondary_school_page.php'];
$zip=new ZipArchive(); $path=$root.'/deployment/elimutaifa-compact-index-history-20261012.zip';
if($zip->open($path,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true) throw new RuntimeException('ZIP unavailable');
foreach(['acsee','csee','ftna','psle','sfna'] as $level) {
 $file='results/'.$level.'/index.html'; $html=file_get_contents($root.'/'.$file);
 $dom=new DOMDocument(); @$dom->loadHTML($html); $xp=new DOMXPath($dom);
 foreach(['candidate','year'] as $id) {
  $nodes=$xp->query('//form[@id="index1"]//*[@id="'.$id.'"]');
  if($nodes->length!==1 || !$nodes->item(0)->hasAttribute('required')) throw new RuntimeException('Form field lost: '.$level);
 }
 if($xp->query('//*[@id="exam-index-panel"]//*[@class="example-hint"]')->length!==0) throw new RuntimeException('Old hints remain');
 if($xp->query('//form[@id="index1"]')->item(0)->getAttribute('method')!=='post') throw new RuntimeException('Method changed');
 $files[]=$file;
}
$manifest=[];
foreach($files as $file) {
 $data=str_replace('https://saidmnuby.github.io/elimutaifa','https://elimutaifa.co.tz',file_get_contents($root.'/'.$file));
 $zip->addFromString('public_html/'.$file,$data); $manifest[$file]=hash('sha256',$data);
}
$zip->addFromString('ANZA-HAPA.md',"# Update ndogo ya Index search\n\n1. Hifadhi backup ya mafaili manane yaliyo kwenye manifest.\n2. Upload ZIP kwenye cPanel Home (/home/elimutai).\n3. Extract kwenda /home/elimutai; package tayari ina public_html. Kubali overwrite.\n4. Fungua kila level, Ctrl+F5, chagua Index search: namba na mfano mmoja, mwaka na Angalia. School search ibaki default.\n5. Haihitaji database import wala cron mpya.\n\nIkiwa root ya domain ni tofauti, tumia root halisi; usitengeneze public_html/public_html. Kurudi nyuma: restore mafaili manane kutoka backup.\n");
$zip->addFromString('manifest-sha256.json',json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
if(!$zip->close()) throw new RuntimeException('ZIP close failed');
$check=new ZipArchive(); if($check->open($path)!==true) throw new RuntimeException('ZIP reopen failed');
foreach($manifest as $file=>$hash) if(hash('sha256',$check->getFromName('public_html/'.$file))!==$hash) throw new RuntimeException('ZIP integrity failed');
$check->close(); file_put_contents($path.'.sha256',hash_file('sha256',$path)."\n");
echo "PASS: all five forms retain required candidate/year and POST; ZIP hashes match.\nPackage: $path\nSize: ".filesize($path)." bytes\n";
