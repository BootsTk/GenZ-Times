<?php
require __DIR__ . '/inc/dp.php';
ensure_session();

$id = intval($_GET['id'] ?? 0);
if(!$id){ echo "Article not found"; exit; }

// Increment the view count
$stmt = $mysqli->prepare("UPDATE articles SET views = views + 1 WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo "Article not found"; exit; }

// Fetch article + author
$stmt = $mysqli->prepare("
    SELECT a.*, u.username AS authorName, u.avatar AS authorAvatar
    FROM articles a
    LEFT JOIN users u ON a.user_id = u.id
    WHERE a.id=?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$article = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$article) { echo "Article not found"; exit; }

// Fetch blocks
$stmt = $mysqli->prepare("SELECT * FROM blocks WHERE article_id=? ORDER BY sort_order ASC");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$blocks = [];
while ($b = $res->fetch_assoc()) {
    $blocks[] = $b;
}
$stmt->close();

// Helper: resolve block media
function resolve_media($content, $type) {
    if (!$content) return null;

    if ($type === 'image') {
        // If path already starts with "uploads/" or "/uploads/", return as is
        if (preg_match('~^/?uploads/~', $content)) {
            return '/' . ltrim($content, '/'); 
        }
        return '/uploads/' . ltrim($content, '/');
    }

    if ($type === 'video') {
        if (preg_match('~^https?://(www\.)?(youtube\.com|youtu\.be)~', $content)) {
            return $content; // external YouTube URL
        }
        if (preg_match('~^/?uploads/~', $content)) {
            return '/' . ltrim($content, '/');
        }
        return '/uploads/' . ltrim($content, '/');
    }

    return $content;
}


$authorName = $article['authorName'] ?? 'Anonymous';
$authorAvatar = $article['authorAvatar'] ?: '/uploads/default-avatar.png';

// Categories for navbar
$CATEGORIES = ['Politics', 'Business', 'Sport', 'Technology', 'Opinion', 'World'];
?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars((string)($article['title'] ?? 'Untitled'), ENT_QUOTES, 'UTF-8') ?> — GenZ Times</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" />
<style>
:root {
    --brand:#b91c1c;
    --brand-dark:#7f1d1d;
    --ink:#0a1022;
    --ink-muted:#5b6b83;
    --paper:#ffffff;
    --card:#ffffff;
    --border:#000000;
}

body {
    font-family:'Inter', system-ui;
    background:var(--paper);
    color:var(--ink);
    margin:0;
    padding:0;
}

.container-w {
    max-width:1200px;
    margin:0 auto;
    padding:0 1rem;
}

.toolbar-sticky {
    background: var(--brand);
    color: #fff;
    height: 72px;
    width: 100%;
    display: flex;
    align-items: center;
}

.nav-link{padding:.42rem .7rem;border-radius:9999px;transition:.2s;}
.nav-link:hover{background:#fff;color:var(--brand);}

.header-left { display:flex; flex-direction:column; font-weight:bold; font-size:1.25rem; line-height:1; margin-right:2rem; }
.header-left span { display:block; }

.thumb{display:block;margin:1.5rem auto;border-radius:1rem;max-width:100%;max-height:480px;object-fit:contain;box-shadow:0 4px 16px rgba(0,0,0,0.08);}
#body{ background:white; padding:1.5rem; border-radius:1rem; border:2px solid var(--border); }

.share-col{ position: fixed; left: 16px; top: 40%; transform: translateY(-40%); display:flex; flex-direction:column; gap:.75rem; background:white; padding:1rem; border-radius:1rem; border:2px solid var(--border); }
.share-col a{ font-size:.9rem; font-weight:600; display:flex; align-items:center; gap:.5rem; transition:.3s; }
.share-col a:hover{ transform:scale(1.05); }

.back-btn{ display:inline-flex; align-items:center; gap:0.5rem; margin-bottom:1rem; color:var(--brand); font-weight:600; }

.mini{ font-size:.82rem; color:#333; }
</style>
</head>
<body class="light">

<!-- Header -->
<header class="toolbar-sticky">
    <div class="container-w flex justify-start items-center h-full">
        <div class="header-left">
            <span>GenZ</span>
            <span>Times</span>
        </div>
        <div class="flex flex-wrap gap-3 items-center">
            <a href="index.php" class="nav-link text-white">Home</a>
            <?php foreach($CATEGORIES as $cat): ?>
                <a href="<?= strtolower($cat) ?>.php" class="nav-link text-white"><?= $cat ?></a>
            <?php endforeach; ?>
            <form action="login.php" method="get" class="ml-2">
                <button type="submit" class="flex items-center gap-1 px-3 py-1 bg-white text-red-700 font-semibold rounded-md hover:bg-gray-100">
                    <i class="fas fa-key"></i> Admin login
                </button>
            </form>
        </div>
    </div>
</header>

<main class="container-w py-6">
<a href="index.php" class="back-btn">&larr; Back to Home</a>

<article id="articleWrap" class="space-y-4">
  <div class="space-y-2">
    <div class="flex items-center gap-2">
      <span id="cat" class="mini"><?= htmlspecialchars($article['category'] ?? '') ?></span>
    </div>
    <h1 id="title" class="text-3xl md:text-4xl font-extrabold leading-tight"><?= htmlspecialchars($article['title'] ?? 'Untitled') ?></h1>
    <div class="flex items-center gap-3">
      <img id="authorAvatar" src="<?= htmlspecialchars($authorAvatar) ?>" class="w-12 h-12 rounded-full border" />
      <div class="mini">Published by <b id="authorNameBold"><?= htmlspecialchars($authorName) ?></b></div>
    </div>
    <div class="mini" id="date"><?= !empty($article['created_at']) ? date('Y M d • H:i', strtotime($article['created_at'])) : '' ?></div>
  </div>

  <div id="body" class="prose prose-slate max-w-none">
    <?php foreach($blocks as $b): ?>
        <?php if($b['type'] === 'paragraph'): ?>
            <p><?= nl2br(htmlspecialchars((string)($b['content'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>

        <?php elseif($b['type'] === 'image'): ?>
            <img src="<?= htmlspecialchars((string)resolve_media($b['content'] ?? '', 'image'), ENT_QUOTES, 'UTF-8') ?>" class="thumb" alt="Article image">

        <?php elseif($b['type'] === 'video'): 
            $videoUrl = resolve_media($b['content'] ?? '', 'video');
            if (preg_match('~youtube\.com|youtu\.be~', (string)$videoUrl)):
                $vidId = '';
                if (preg_match('/youtu\.be\/([^\?&]+)/',(string)$videoUrl,$m)) $vidId=$m[1];
                elseif (preg_match('/v=([^\?&]+)/',(string)$videoUrl,$m)) $vidId=$m[1];
                if ($vidId): ?>
                    <iframe class="w-full my-4 max-h-[480px]" height="360"
                        src="https://www.youtube.com/embed/<?= htmlspecialchars((string)$vidId, ENT_QUOTES, 'UTF-8') ?>"
                        frameborder="0" allowfullscreen></iframe>
                <?php endif;
            else: ?>
                <video controls class="w-full my-4 max-h-[480px]">
                    <source src="<?= htmlspecialchars((string)$videoUrl, ENT_QUOTES, 'UTF-8') ?>" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            <?php endif; ?>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

  <!-- Social Share -->
  <div class="share-col">
    <?php $shareUrl = urlencode('http://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']); ?>
    <?php $shareText = urlencode($article['title'] ?? ''); ?>
    <a target="_blank" style="color:#1DA1F2;" href="https://twitter.com/intent/tweet?url=<?= $shareUrl ?>&text=<?= $shareText ?>"><i class="fab fa-twitter"></i> Twitter</a>
    <a target="_blank" style="color:#1877F2;" href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrl ?>"><i class="fab fa-facebook"></i> Facebook</a>
    <a target="_blank" style="color:#0A66C2;" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $shareUrl ?>"><i class="fab fa-linkedin"></i> LinkedIn</a>
    <a target="_blank" style="color:#25D366;" href="https://api.whatsapp.com/send?text=<?= $shareText ?>%20<?= $shareUrl ?>"><i class="fab fa-whatsapp"></i> WhatsApp</a>
    <a target="_blank" style="color:#FF4500;" href="https://www.reddit.com/submit?url=<?= $shareUrl ?>&title=<?= $shareText ?>"><i class="fab fa-reddit"></i> Reddit</a>
  </div>
</article>
</main>

<!-- Footer -->
<footer class="toolbar-sticky mt-10">
    <div class="container-w flex justify-between items-center h-full">
        <div class="text-sm">&copy; <?= date("Y"); ?> GenZ Times — All rights reserved.</div>
    </div>
</footer>

</body>
</html>

<?php
// After incrementing views:
if(isset($_GET['ajax']) && $_GET['ajax'] == 1){
    echo json_encode(['views' => $article['views'] + 1]);
    exit;
}
?>