<?php
require __DIR__ . '/inc/dp.php';
ensure_session();
header('Content-Type: application/json');

$uid = current_user_id();
if (!$uid) { echo json_encode([]); exit; }

$status = $_GET['status'] ?? 'published';

$stmt = $mysqli->prepare("
  SELECT id, title, excerpt, category, featured, featured_image, created_at,
         views, views15, likes, comments
  FROM articles
  WHERE user_id = ? AND status = ?
  ORDER BY created_at DESC
");
if (!$stmt) { echo json_encode([]); exit; }

$stmt->bind_param('is', $uid, $status);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($r = $res->fetch_assoc()) {

    // Prefer featured_image if available, fallback to featured
    $featured = $r['featured_image'] ?: $r['featured'];

    // Normalize path for browser
    if ($featured && !preg_match('~^https?://~', $featured)) {
        $featured = '/uploads/' . basename($featured);
    }

    // Fallback if no media
    if (!$featured) $featured = '/uploads/default-image.png';

    $r['featured'] = $featured;

    $rows[] = $r;
}

echo json_encode($rows);
