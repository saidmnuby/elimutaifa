<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/includes/notifications.php';
try {echo json_encode(tw_dispatch_jobs(20),JSON_THROW_ON_ERROR).PHP_EOL;}catch(Throwable $e){fwrite(STDERR,"Worker unavailable; check protected configuration.\n");exit(1);}
