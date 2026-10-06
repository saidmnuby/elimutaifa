<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$base = rtrim($argv[1] ?? 'http://localhost/elimutaifa', '/');
if (!preg_match('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?(?:/[a-zA-Z0-9_-]+)*$#D', $base)) {
    fwrite(STDERR, "Use a local HTTP base URL.\n"); exit(1);
}
$map = simplexml_load_file(dirname(__DIR__).'/sitemap.xml');
$report = []; $failed = false;
foreach ($map->url as $entry) {
    $path = parse_url((string)$entry->loc, PHP_URL_PATH);
    $path = preg_replace('#^/elimutaifa#', '', $path);
    $curl = curl_init($base.$path);
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10,CURLOPT_FOLLOWLOCATION=>false]);
    $html = curl_exec($curl); $status = curl_getinfo($curl,CURLINFO_HTTP_CODE); curl_close($curl);
    $dom=new DOMDocument(); $prev=libxml_use_internal_errors(true);
    if (is_string($html)) $dom->loadHTML($html,LIBXML_NONET);
    libxml_clear_errors(); libxml_use_internal_errors($prev); $xp=new DOMXPath($dom);
    $row=['path'=>$path,'status'=>$status];
    foreach (['title'=>'//title','description'=>'//meta[@name="description"]/@content','robots'=>'//meta[@name="robots"]/@content','canonical'=>'//link[@rel="canonical"]/@href','h1'=>'//h1','og_title'=>'//meta[@property="og:title"]/@content'] as $key=>$query) {
        $row[$key]=trim($xp->evaluate('string('.$query.')'));
    }
    $row['canonical_matches_sitemap']=$row['canonical']===(string)$entry->loc;
    $row['ok']=$status===200 && $row['title']!=='' && $row['description']!=='' && $row['canonical_matches_sitemap'] && $row['h1']!=='' && $row['og_title']!=='' && !str_contains($row['robots'],'noindex');
    $failed=$failed || !$row['ok']; $report[]=$row;
}
echo json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)."\n";
exit($failed?1:0);
