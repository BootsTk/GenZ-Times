<?php
require __DIR__ . '/inc/dp.php';
require __DIR__ . '/vendor/autoload.php';
ensure_session();
header('Content-Type: application/json');

$uid = current_user_id();
if (!$uid) { echo json_encode(['success'=>false,'error'=>'Not logged in']); exit; }

$data = json_decode(file_get_contents('php://input'), true);
$id   = intval($data['id'] ?? 0);

if (!$id) {
  echo json_encode(['success'=>false,'error'=>'Missing article ID']); exit;
}

$stmt = $mysqli->prepare("UPDATE articles SET status='deleted' WHERE id=? AND user_id=?");
$stmt->bind_param('ii', $id, $uid);
$stmt->execute();

$success = $stmt->affected_rows > 0;
$stmt->close();

echo json_encode(['success'=>$success]);
