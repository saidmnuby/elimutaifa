<?php
declare(strict_types=1);
// Offline, explicit allowlist: no database connection or private configuration.
if(PHP_SAPI!=='cli') { http_response_code(404); exit; }
$root=dirname(__DIR__);
$files=[
 'assets/css/secondary-schools.css','assets/css/exam-search-modes.css','assets/css/selection-mobile-layout.css',
 'assets/js/secondary-schools.js','assets/js/school-search.js','assets/js/school-mobile-layout.js','assets/js/exam-search-modes.js',
 'includes/exam_cycles.php','includes/exam_landing.php','includes/result_request.php','includes/secondary_school_page.php',
 'includes/selection_activity.php','includes/selection_navigation.php','includes/form_five.php','includes/form_five_directory.php',
 'scripts/build_form_five_directory.php',
];
foreach(['results','selection'] as $folder) {
 foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$folder,FilesystemIterator::SKIP_DOTS)) as $file) {
  if($file->isLink()) throw new RuntimeException('Symlink refused.');
  if($file->isFile() && in_array(strtolower($file->getExtension()),['php','html','css','js'],true)) $files[]=str_replace('\\','/',substr($file->getPathname(),strlen($root)+1));
 }
}
foreach(glob($root.'/storage/form-five-directory-*.json') as $file) {
 $data=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
 if(empty($data['complete']) || !isset($data['schools'])) continue;
 foreach($data['schools'] as $school) {
  if(!isset($school['url']) || parse_url($school['url'],PHP_URL_HOST)!=='selform.tamisemi.go.tz') throw new RuntimeException('Unexpected directory URL.');
 }
 $files[]='storage/'.basename($file);
}
$files=array_values(array_unique($files)); sort($files);
$release='elimutaifa-school-selection-update-'.(new DateTimeImmutable('now',new DateTimeZone('Africa/Dar_es_Salaam')))->format('Ymd-His');
$path=$root.'/deployment/'.$release.'.zip'; $zip=new ZipArchive();
if($zip->open($path,ZipArchive::CREATE|ZipArchive::EXCL)!==true) throw new RuntimeException('ZIP failed.');
$manifest=[];
foreach($files as $relative) {
 $content=file_get_contents($root.'/'.$relative);
 if($content===false) throw new RuntimeException('Missing: '.$relative);
 $content=str_replace('https://saidmnuby.github.io/elimutaifa','https://elimutaifa.co.tz',$content);
 $zip->addFromString('public_html/'.$relative,$content);
 $manifest[$relative]=hash('sha256',$content);
 if(str_ends_with($relative,'.php')) {
  $temp=tempnam(sys_get_temp_dir(),'etlint'); file_put_contents($temp,$content);
  exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($temp).' 2>&1',$out,$status); unlink($temp);
  if($status!==0) throw new RuntimeException('PHP lint failed: '.$relative);
 }
}
$zip->addFromString('public_html/scripts/.htaccess',"Require all denied\n");
$zip->addFromString('public_html/includes/.htaccess',"Require all denied\n");
$zip->addFromString('public_html/storage/.htaccess',"Require all denied\n");
$zip->addFile($root.'/docs/DEPLOY-SCHOOL-SELECTION-KISWAHILI.md','ANZA-HAPA.md');
$zip->addFromString('manifest-sha256.json',json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
if(!$zip->close()) throw new RuntimeException('ZIP close failed.');
file_put_contents($path.'.sha256',hash_file('sha256',$path).'  '.basename($path)."\n");
echo 'Package: '.$path."\nFiles checked: ".count($files)."\n";
