<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root=dirname(__DIR__); $zip=new ZipArchive();
$path=$root.'/deployment/adsterra-placements-20261006.zip';
if ($zip->open($path,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true) throw new RuntimeException('Cannot create archive.');
foreach (['includes/ad_networks.php','admin/placements/network-edit.php','assets/js/placements.js','assets/css/placements.css','ad-frames/banner/index.php','ad-frames/banner/.htaccess'] as $file) $zip->addFile($root.'/'.$file,$file);
$references=['index.html'];
foreach(['about','announcements','contact','contribution','includes','privacy','results','selection'] as $directory) {
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory,FilesystemIterator::SKIP_DOTS)) as $file) {
        if($file->isFile() && in_array($file->getExtension(),['php','html'],true)) $references[]=str_replace('\\','/',substr($file->getPathname(),strlen($root)+1));
    }
}
foreach($references as $file) {
    $text=file_get_contents($root.'/'.$file);
    if(!preg_match('/placements\.js\?v=[0-9.]+/',$text)) continue;
    $text=str_replace('https://saidmnuby.github.io/elimutaifa','https://elimutaifa.wuaze.com',$text);
    $text=preg_replace('/placements\.js\?v=[0-9.]+/','placements.js?v=20261006.1',$text);
    $zip->addFromString($file,$text);
}
$zip->close();
echo "Created {$path}\n";
