<?php
require __DIR__.'/inc/dp.php';
require __DIR__ . '/vendor/autoload.php';
ensure_session();
header('Content-Type: application/json');

$uid = current_user_id();
if(!$uid){
    echo json_encode(['monthly_uniques'=>0,'daily_15s'=>0,'total_articles'=>0,'total_comments'=>0]);
    exit;
}

// Initialize output
$out = [
  'monthly_uniques' => 0,
  'daily_15s' => 0,
  'total_articles' => 0,
  'total_comments' => 0,
  'articles' => [] // per article KPIs
];

// Total published articles
$stmt = $mysqli->prepare("SELECT id, title, featured_image, featured, created_at FROM articles WHERE user_id=? AND status='published'");
$stmt->bind_param('i', $uid);
$stmt->execute();
$res = $stmt->get_result();
$articles = [];
while($row = $res->fetch_assoc()){
    $row['monthly_uniques'] = 0;
    $row['daily_15s'] = 0;
    $row['total_comments'] = 0;
    $articles[$row['id']] = $row;
}
$stmt->close();
$out['total_articles'] = count($articles);

// Fetch metrics per article
if($articles){
    $article_ids = implode(',', array_keys($articles));

    // Monthly uniques (distinct session_id per article for this month)
    $stmt = $mysqli->prepare("
        SELECT article_id, COUNT(DISTINCT session_id) AS cnt
        FROM metrics 
        WHERE article_id IN ($article_ids) AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)
        GROUP BY article_id
    ");
    $stmt->execute();
    $res = $stmt->get_result();
    while($r = $res->fetch_assoc()){
        $articles[$r['article_id']]['monthly_uniques'] = (int)$r['cnt'];
        $out['monthly_uniques'] += (int)$r['cnt'];
    }
    $stmt->close();

    // Daily 15s (sum of reads >=15s for today)
    $stmt = $mysqli->prepare("
        SELECT article_id, COUNT(*) AS cnt
        FROM metrics
        WHERE article_id IN ($article_ids) AND read_seconds >= 15 AND DATE(created_at) = CURDATE()
        GROUP BY article_id
    ");
    $stmt->execute();
    $res = $stmt->get_result();
    while($r = $res->fetch_assoc()){
        $articles[$r['article_id']]['daily_15s'] = (int)$r['cnt'];
        $out['daily_15s'] += (int)$r['cnt'];
    }
    $stmt->close();

    // Total comments per article
    $stmt = $mysqli->prepare("
        SELECT article_id, COALESCE(SUM(comments_count),0) AS cnt
        FROM metrics m
        JOIN articles a ON a.id=m.article_id
        WHERE a.user_id=? AND article_id IN ($article_ids)
        GROUP BY article_id
    ");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    while($r = $res->fetch_assoc()){
        $articles[$r['article_id']]['total_comments'] = (int)$r['cnt'];
        $out['total_comments'] += (int)$r['cnt'];
    }
    $stmt->close();
}

$out['articles'] = array_values($articles);

echo json_encode($out);
