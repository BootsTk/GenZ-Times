<?php
require __DIR__.'/inc/dp.php';
require __DIR__ . '/vendor/autoload.php';
ensure_session(); header('Content-Type: application/json');

$uid=current_user_id(); if(!$uid){ echo json_encode(['success'=>false]); exit; }
$data=json_decode(file_get_contents('php://input'),true);
$id=intval($data['id']??0);

// remove blocks then article (in case FK not cascading)
$stmt=$mysqli->prepare("DELETE FROM blocks WHERE article_id=?");
$stmt->bind_param('i',$id);
$stmt->execute(); $stmt->close();

$stmt=$mysqli->prepare("DELETE FROM articles WHERE id=? AND user_id=? AND status='deleted'");
$stmt->bind_param('ii',$id,$uid);
$stmt->execute();
echo json_encode(['success'=>$stmt->affected_rows>0]);
