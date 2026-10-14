<?php
declare(strict_types=1);
require __DIR__.'/includes/backend.php';
ini_set('display_errors','0');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
try {
    if($_SERVER['REQUEST_METHOD']!=='GET'){header('Allow: GET');http_response_code(405);echo '{"error":"Method not allowed"}';exit;}
    tw_session();$user=tw_user();
    if(!$user){http_response_code(401);echo '{"error":"Sign in to see your orders."}';exit;}
    $q=tw_db()->prepare('SELECT reference,created_at,status,details_json FROM tw_orders WHERE user_id=? ORDER BY id DESC LIMIT 100');$q->execute([$user['id']]);$orders=[];
    foreach($q as $row){$data=json_decode($row['details_json'],true);$orders[]=['reference'=>$row['reference'],'createdAt'=>$row['created_at'],'status'=>$row['status'],'siteName'=>$data['siteName'],'style'=>$data['style'],'plan'=>$data['plan']];}
    echo json_encode(['orders'=>$orders],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(Throwable $e){http_response_code(503);echo '{"error":"Order service is temporarily unavailable."}';}
