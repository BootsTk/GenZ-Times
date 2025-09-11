<?php
require __DIR__ . '/inc/dp.php';
ensure_session();

header('Content-Type: application/json; charset=utf-8');

// Helper: resolve featured URL
function resolve_featured($f) {
    if (!$f) return '/uploads/default-image.png'; // fallback
    if (preg_match('~^https?://~', $f)) return $f; // external URL
    return '/uploads/' . basename($f); // local upload
}

// Fetch published articles
$stmt = $mysqli->prepare("
    SELECT a.id, a.title, a.category, a.excerpt, a.featured_image, a.slug, a.created_at, a.views,
           u.username AS authorName, u.avatar AS authorAvatar
    FROM articles a
    LEFT JOIN users u ON a.user_id = u.id
    WHERE a.status='published'
    ORDER BY a.created_at DESC
    LIMIT 50
");
$stmt->execute();
$res = $stmt->get_result();

$articles = [];
while ($row = $res->fetch_assoc()) {
    $article_id = (int)$row['id'];

    // Fetch blocks for this article
    $blocks_stmt = $mysqli->prepare("
        SELECT type, content, sort_order
        FROM blocks
        WHERE article_id = ?
        ORDER BY sort_order ASC
    ");
    $blocks_stmt->bind_param('i', $article_id);
    $blocks_stmt->execute();
    $blocks_res = $blocks_stmt->get_result();

    $blocks = [];
    while($b = $blocks_res->fetch_assoc()){
        $blocks[] = [
            'type' => $b['type'],
            'content' => $b['content']
        ];
    }
    $blocks_stmt->close();

    $articles[] = [
        'id'            => $article_id,
        'title'         => $row['title'],
        'category'      => $row['category'],
        'excerpt'       => $row['excerpt'],
        'slug'          => $row['slug'],
        'created_at'    => $row['created_at'],
        'views'         => (int)$row['views'],
        'featured_image'=> resolve_featured($row['featured_image']),
        'blocks'        => $blocks, // Include blocks so home.php can pick first image
        'author' => [
            'name'   => $row['authorName'] ?? 'Anonymous',
            'avatar' => $row['authorAvatar'] ? resolve_featured($row['authorAvatar']) : '/uploads/default-avatar.png'
        ]
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'articles' => $articles], JSON_PRETTY_PRINT);
