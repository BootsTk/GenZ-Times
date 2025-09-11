<?php
require __DIR__ . '/inc/dp.php';
ensure_session();

// Ensure user is logged in
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

// Collect main article data
$title    = trim($_POST['title'] ?? '');
$category = trim($_POST['category'] ?? '');
$excerpt  = trim($_POST['excerpt'] ?? '');
$status   = 'published';
$featured = null;
$featured_image = null;

// Generate a unique slug
function generate_unique_slug($mysqli, $title): string {
    $baseSlug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $title));
    $slug = trim($baseSlug, '-');
    $i = 1;
    while (true) {
        $stmt = $mysqli->prepare("SELECT COUNT(*) as cnt FROM articles WHERE slug=?");
        $stmt->bind_param('s', $slug);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (($row['cnt'] ?? 0) == 0) break;
        $slug = $baseSlug . '-' . $i++;
    }
    return $slug;
}

$slug = generate_unique_slug($mysqli, $title);

// Insert empty article first
$stmt = $mysqli->prepare("
    INSERT INTO articles (title, category, excerpt, featured, featured_image, user_id, status, slug)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param('ssssisss', $title, $category, $excerpt, $featured, $featured_image, $user_id, $status, $slug);
$stmt->execute();
$article_id = $stmt->insert_id;
$stmt->close();

// Handle blocks
$blocks = $_POST['blocks'] ?? [];
if (!is_array($blocks)) {
    $blocks = json_decode($blocks, true);
    if (!is_array($blocks)) $blocks = [];
}

$first_media_set = false;

// Prepare statement for inserting blocks
$stmt = $mysqli->prepare("INSERT INTO blocks (article_id, type, content, sort_order) VALUES (?, ?, ?, ?)");

foreach ($blocks as $i => $b) {
    $type = $b['type'] ?? 'paragraph';
    $content = '';

    // Paragraph block
    if ($type === 'paragraph') {
        $content = trim($b['content'] ?? '');
    }

    // Video block
    if ($type === 'video') {
        $content = trim($b['content'] ?? '');
        if (!$first_media_set && $content) {
            $featured = $content;
            $mysqli->query("UPDATE articles SET featured='" . $mysqli->real_escape_string($featured) . "' WHERE id=$article_id");
            $first_media_set = true;
        }
    }

    // Image block
    if ($type === 'image') {
        if (isset($_FILES['blocks']['tmp_name'][$i]['file']) && $_FILES['blocks']['error'][$i]['file'] === 0) {
            $tmpName  = $_FILES['blocks']['tmp_name'][$i]['file'];
            $origName = $_FILES['blocks']['name'][$i]['file'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $newFileName = uniqid('article_', true) . '.' . $ext;
            $destPath = $uploadDir . $newFileName;

            if (move_uploaded_file($tmpName, $destPath)) {
                $content = 'uploads/' . $newFileName;

                // Set featured_image if first media
                if (!$first_media_set) {
                    $featured_image = $content;
                    $mysqli->query("UPDATE articles SET featured_image='" . $mysqli->real_escape_string($featured_image) . "' WHERE id=$article_id");
                    $first_media_set = true;
                }
            }
        } elseif (!empty($b['content'])) {
            // If content already set (URL)
            $content = trim($b['content']);
            if (!$first_media_set) {
                $featured_image = $content;
                $mysqli->query("UPDATE articles SET featured_image='" . $mysqli->real_escape_string($featured_image) . "' WHERE id=$article_id");
                $first_media_set = true;
            }
        }
    }

    $stmt->bind_param('issi', $article_id, $type, $content, $i);
    $stmt->execute();
}

$stmt->close();

// Return success JSON
echo json_encode(['success' => true, 'id' => $article_id]);
