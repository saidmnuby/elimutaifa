<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/form_five_directory.php';
function fd_check(bool $ok,string $label):void { if(!$ok) throw new RuntimeException($label); }
function fd_error(callable $run,string $expected):void {
    try { $run(); } catch(Throwable $e) { fd_check($e->getMessage()===$expected,'Unexpected error: '.$e->getMessage()); return; }
    throw new RuntimeException('Expected '.$expected);
}
$base='https://selform.tamisemi.go.tz/content/selection-and-allocation/2026/first-selection/index.html';
$cycle=['url'=>$base,'exam_year'=>2025,'intake_year'=>2026,'verified_at'=>'fixture'];
$directory=sys_get_temp_dir().'/et-f5-directory-test-'.bin2hex(random_bytes(6));
mkdir($directory,0700); $file=$directory.'/directory.json';
$root=dirname($base).'/'; $calls=[];
$pages=[
    $base=>'<a href="region/index.html">REGION</a>',
    $root.'region/index.html'=>'<a href="council/index.html">COUNCIL</a>',
    $root.'region/council/index.html'=>'<a href="S1234/index.html">SYNTHETIC SCHOOL</a><a href="P1234/index.html">SYNTHETIC CENTRE</a>',
    $root.'region/council/S1234/index.html'=>'<table id="students-table"><tbody><tr><td>1</td><td>S1234.0001.2025</td><td>DEMO DESTINATION</td><td>PCM</td><td>Boarding</td><td>DEMO DC</td><td></td></tr><tr><td>2</td><td>S1234.0002.2025</td><td>OTHER</td><td>HGK</td><td>Day</td><td>DC</td><td></td></tr></tbody></table>',
];
$fetch=static function(string $url)use(&$calls,$pages):array{$calls[]=$url;return ['status'=>isset($pages[$url])?200:404,'html'=>$pages[$url]??false,'fetched_at'=>123];};
try {
    fd_check(grf_fetch_result('http://127.0.0.1/internal',false,true)['status']===400,'CLI job bypassed HTTPS guard');
    fd_check(grf_fetch_result('https://selform.tamisemi.go.tz/Account/Login',false,true)['status']===400,'CLI job bypassed path guard');
    $status=f5_directory_batch($cycle,$file,1,$fetch);
    fd_check(!$status['complete'] && !is_file($file),'Partial directory exposed');
    fd_error(fn()=>f5_directory_read($cycle,$file),'DIRECTORY_NOT_READY');
    $status=f5_directory_batch($cycle,$file,10,$fetch);
    fd_check($status['complete'] && $status['schools']===2 && count($calls)===3,'Resume/S/P directory traversal');
    fd_check(!str_contains(file_get_contents($file),'candidate'),'Student data stored in directory');
    $calls=[]; $result=f5_candidate_selection($cycle,'s1234/0001',$file,$fetch);
    fd_check($result['record']['destination']==='DEMO DESTINATION' && count($calls)===1,'Exact candidate / single school fetch');
    fd_check(f5_candidate_index('P1234.0001.2025',2025)==='P1234.0001.2025','Private centre index');
    fd_error(fn()=>f5_candidate_selection($cycle,'S1234.0001.2024',$file,$fetch),'INVALID_CANDIDATE');
    fd_error(fn()=>f5_candidate_selection($cycle,'S1234/001',$file,$fetch),'INVALID_CANDIDATE');
    fd_error(fn()=>f5_candidate_selection($cycle,'S1234/0003',$file,$fetch),'CANDIDATE_NOT_FOUND');
    fd_error(fn()=>f5_candidate_selection($cycle,'S9999/0001',$file,$fetch),'CANDIDATE_NOT_FOUND');
    fd_error(fn()=>f5_candidate_selection($cycle,'S1234/0001',$file,static fn()=>['status'=>503,'html'=>false]),'SOURCE_UNAVAILABLE');
    $changed=$cycle; $changed['url']=str_replace('first-selection','second-selection',$base);
    fd_error(fn()=>f5_directory_read($changed,$file),'DIRECTORY_NOT_READY');
    $old=file_get_contents($file);
    fd_error(fn()=>f5_directory_batch($cycle,$file,1,static fn()=>['status'=>503,'html'=>false]),'SOURCE_UNAVAILABLE');
    fd_check(file_get_contents($file)===$old,'Failed refresh replaced good directory');
    $data=f5_directory_read($cycle,$file); $data['schools']['S1234']['url']='https://evil.test/index.html'; f5_directory_write($file,$data);
    fd_error(fn()=>f5_candidate_selection($cycle,'S1234/0001',$file,$fetch),'DIRECTORY_NOT_READY');
    $data['built_at']=time()-7*86400-1; f5_directory_write($file,$data);
    fd_error(fn()=>f5_directory_read($cycle,$file),'DIRECTORY_STALE');
    $duplicate=$directory.'/duplicate.json';
    $duplicatePages=[
        $base=>'<a href="r1/index.html">R1</a><a href="r2/index.html">R2</a>',
        $root.'r1/index.html'=>'<a href="c1/index.html">C1</a>',
        $root.'r2/index.html'=>'<a href="c2/index.html">C2</a>',
        $root.'r1/c1/index.html'=>'<a href="S1234/index.html">A</a>',
        $root.'r2/c2/index.html'=>'<a href="S1234/index.html">B</a>',
    ];
    fd_error(fn()=>f5_directory_batch($cycle,$duplicate,10,static fn($url)=>['status'=>200,'html'=>$duplicatePages[$url]]),'DIRECTORY_AMBIGUOUS');
    fd_check(!is_file($duplicate),'Ambiguous school code published');
    echo "PASS: resumable directory, no partial publication, exact candidate, cycle/year isolation, one fetch, safe URL, stale/missing/source failure separation.\n";
} finally { foreach(glob($directory.'/*')?:[] as $temporary) unlink($temporary); rmdir($directory); }
