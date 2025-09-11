<?php
require __DIR__.'/inc/dp.php';
require __DIR__ . '/vendor/autoload.php';
ensure_session(); header('Content-Type: application/json');

$uid=current_user_id(); if(!$uid){ echo json_encode(['success'=>false]); exit; }
$data=json_decode(file_get_contents('php://input'),true);
$id=intval($data['id']??0);

$stmt=$mysqli->prepare("UPDATE articles SET status='published' WHERE id=? AND user_id=?");
$stmt->bind_param('ii',$id,$uid);
$stmt->execute();
echo json_encode(['success'=>$stmt->affected_rows>0]);
