<?php
require __DIR__ . '/inc/dp.php';
require __DIR__ . '/vendor/autoload.php';
ensure_session();

function resolve_image($img) {
    if (!$img) return 'uploads/placeholder.png';
    if (preg_match('~^https?://~', $img)) return $img;
    return 'uploads/' . basename($img);
}

// Add Home as the first category for navigation
$CATEGORIES = ['Home', 'Politics', 'Business', 'Sport', 'Technology', 'Opinion', 'World'];

// Fetch latest 7 per category (excluding Home)
$articlesByCategory = [];
foreach ($CATEGORIES as $cat) {
    if ($cat === 'Home') continue;
    $stmt = $mysqli->prepare("
        SELECT a.id, a.title, a.excerpt, a.category, a.created_at, a.featured_image
        FROM articles a
        WHERE a.status='published' AND a.category=?
        ORDER BY a.created_at DESC
        LIMIT 7
    ");
    $stmt->bind_param('s', $cat);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as &$r) { $r['featured_image'] = resolve_image($r['featured_image']); }
    $articlesByCategory[$cat] = $rows;
    $stmt->close();
}

// Latest published article
$latestRes = $mysqli->query("
    SELECT a.id, a.title, a.excerpt, a.featured_image
    FROM articles a
    WHERE a.status='published'
    ORDER BY a.created_at DESC
    LIMIT 1
");
$latestArticle = $latestRes->fetch_assoc();
if ($latestArticle) $latestArticle['featured_image'] = resolve_image($latestArticle['featured_image']);

// Trending: top 5 by views
$trendingRes = $mysqli->query("
    SELECT a.id, a.title, a.excerpt, a.featured_image, a.views
    FROM articles a
    WHERE a.status='published'
    ORDER BY a.views DESC, a.created_at DESC
    LIMIT 5
");
$trending = $trendingRes->fetch_all(MYSQLI_ASSOC);
foreach ($trending as &$t) { $t['featured_image'] = resolve_image($t['featured_image']); }

// Editorial picks: random 3 changing every 24h
$seed = floor(time() / 86400);
$editorRes = $mysqli->query("
    SELECT a.id, a.title, a.excerpt, a.featured_image
    FROM articles a
    WHERE a.status='published'
    ORDER BY RAND($seed)
    LIMIT 3
");
$editorPicks = $editorRes->fetch_all(MYSQLI_ASSOC);
foreach ($editorPicks as &$e) { $e['featured_image'] = resolve_image($e['featured_image']); }

$searchQuery = trim($_GET['search'] ?? '');

// If searching, fetch matching articles including content blocks
$searchResults = [];
if ($searchQuery !== '') {
    // Use blocks table (paragraph blocks) for searching the body
    $like = '%' . $searchQuery . '%';
    $stmt = $mysqli->prepare("
        SELECT DISTINCT a.id, a.title, a.excerpt, a.featured_image, a.created_at
        FROM articles a
        LEFT JOIN blocks b ON a.id = b.article_id AND b.type='paragraph'
        WHERE a.status='published'
          AND (
              a.title LIKE ? 
              OR a.excerpt LIKE ? 
              OR b.content LIKE ?
          )
        ORDER BY a.created_at DESC
        LIMIT 30
    ");
    $stmt->bind_param('sss', $like, $like, $like);
    $stmt->execute();
    $res = $stmt->get_result();
    $searchResults = $res->fetch_all(MYSQLI_ASSOC);
    foreach ($searchResults as &$r) { $r['featured_image'] = resolve_image($r['featured_image']); }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
<meta charset="UTF-8">
<title>Home — GenZ Times</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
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

.card{background:var(--card);border:2px solid var(--border);border-radius:1rem;overflow:hidden;transition:transform 0.3s, box-shadow 0.3s;}
.card:hover{transform:scale(1.05);box-shadow:0 8px 20px rgba(0,0,0,0.2);}
.thumb{width:100%;height:180px;object-fit:cover;border-radius:1rem 1rem 0 0;}
.article-title{font-weight:700;margin-bottom:0.5rem;}
.article-snippet{color:#5b6b83;}
#search { color: black; }

.featured-card {
    position: relative;
    width: 100%;
    height: 400px;
    border-radius: 1rem;
    overflow: hidden;
    display: block;
}
.featured-card img {
    position: absolute;
    width: 100%;
    height: 100%;
    object-fit: cover;
    top: 0;
    left: 0;
}
.featured-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.4);
}
.featured-text {
    position: absolute;
    bottom: 2rem;
    left: 2rem;
    right: 2rem;
    color: #fff;
}
.featured-text h1 {
    font-size: 2rem;
    font-weight: 800;
    margin: 0 0 0.5rem 0;
}
.featured-text p {
    font-size: 1rem;
}

.grid-article { display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:1rem; }
.grid-article .card { height: 100%; display:flex; flex-direction:column; }
.zoom-on-hover:hover { transform: scale(1.05); }
.share-col a { text-decoration:none; font-weight:bold; padding:0.5rem; display:flex; align-items:center; gap:0.5rem; transition:0.3s; }
.share-col a:hover { transform:scale(1.05); }
.sticky { position:sticky; top:6rem; }
.header-left { display:flex; flex-direction:column; font-weight:bold; font-size:1.25rem; line-height:1; margin-right:2rem; }
.header-left span { display:block; }
@media (max-width:768px){
    .toolbar-sticky .container-w { flex-wrap:wrap; justify-content:space-between; }
    .header-left { margin-bottom:0.5rem; }
    .featured-card { height: 300px; }
    .featured-text h1 { font-size:1.5rem; }
}
</style>
</head>
<body class="light">

<header class="toolbar-sticky">
    <div class="container-w flex justify-start items-center h-full">
        <div class="header-left">
            <span>GenZ</span>
            <span>Times</span>
        </div>
        <div class="flex flex-wrap gap-3 items-center">
            <?php foreach($CATEGORIES as $cat): 
                $href = $cat === 'Home' ? 'index.php' : strtolower($cat) . '.php';
            ?>
                <a href="<?= $href ?>" class="nav-link text-white"><?= $cat ?></a>
            <?php endforeach; ?>
            <form id="searchForm" action="index.php" method="get" class="ml-2">
                <input id="search" name="search" type="text" placeholder="Search..." class="px-2 py-1 rounded-md" value="<?= htmlspecialchars($searchQuery) ?>"/>
            </form>
            <form action="login.php" method="get" class="ml-2">
                <button type="submit" class="flex items-center gap-1 px-3 py-1 bg-white text-red-700 font-semibold rounded-md hover:bg-gray-100">
                    <i class="fas fa-key"></i> Admin login
                </button>
            </form>
        </div>
    </div>
</header>

<main class="container-w py-6 grid lg:grid-cols-3 gap-6">
<div class="lg:col-span-2">

<?php if ($searchQuery !== ''): ?>
    <h2 class="text-2xl font-bold mb-4">Search results for "<?= htmlspecialchars($searchQuery) ?>"</h2>
    <?php if (count($searchResults) === 0): ?>
        <p>No articles found.</p>
    <?php else: ?>
        <div class="grid-article">
            <?php foreach($searchResults as $a): ?>
                <a href="view_article.php?id=<?= $a['id'] ?>" class="card zoom-on-hover">
                    <img src="<?= htmlspecialchars($a['featured_image']) ?>" class="thumb"/>
                    <div class="p-3">
                        <div class="article-title"><?= htmlspecialchars($a['title']) ?></div>
                        <div class="article-snippet"><?= htmlspecialchars(substr($a['excerpt'],0,120)) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php else: ?>
    <?php if($latestArticle): ?>
    <a href="view_article.php?id=<?= $latestArticle['id'] ?>" class="featured-card mb-8">
        <img src="<?= htmlspecialchars($latestArticle['featured_image']) ?>" alt="">
        <div class="featured-overlay"></div>
        <div class="featured-text">
            <h1><?= htmlspecialchars($latestArticle['title']) ?></h1>
            <p><?= htmlspecialchars($latestArticle['excerpt']) ?></p>
        </div>
    </a>
    <?php endif; ?>

    <?php foreach($CATEGORIES as $cat):
        if ($cat === 'Home') continue;
        $rows = $articlesByCategory[$cat] ?? [];
        if(!$rows) continue; ?>
        <section class="mb-8">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-2xl font-bold"><?= htmlspecialchars($cat) ?></h2>
                <a href="<?= strtolower($cat) ?>.php" class="text-red-700 font-semibold">See More →</a>
            </div>
            <div class="grid-article">
            <?php foreach($rows as $a): ?>
                <a href="view_article.php?id=<?= $a['id'] ?>" class="card zoom-on-hover">
                    <img src="<?= htmlspecialchars($a['featured_image']) ?>" class="thumb"/>
                    <div class="p-3">
                        <div class="article-title"><?= htmlspecialchars($a['title']) ?></div>
                        <div class="article-snippet"><?= htmlspecialchars(substr($a['excerpt'],0,120)) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
</div>

<!-- Sidebar -->
<aside class="space-y-6 sticky top-6">
<section class="card p-4">
    <div class="font-bold mb-2">🔥 Trending</div>
    <?php foreach($trending as $i => $a): ?>
        <a href="view_article.php?id=<?= $a['id'] ?>" class="flex items-center gap-2 mb-3 zoom-on-hover">
            <div class="font-bold text-red-700"><?= $i+1 ?>.</div>
            <img src="<?= htmlspecialchars($a['featured_image']) ?>" class="thumb w-16 h-16"/>
            <div>
                <div class="font-semibold"><?= htmlspecialchars($a['title']) ?></div>
                <div class="text-sm"><?= htmlspecialchars($a['excerpt']) ?></div>
            </div>
        </a>
    <?php endforeach; ?>
</section>

<section class="card p-4">
    <div class="font-bold mb-2">✍️ Editor’s Picks</div>
    <?php foreach($editorPicks as $a): ?>
        <a href="view_article.php?id=<?= $a['id'] ?>" class="flex items-center gap-2 mb-3 zoom-on-hover">
            <img src="<?= htmlspecialchars($a['featured_image']) ?>" class="thumb w-16 h-16"/>
            <div>
                <div class="font-semibold"><?= htmlspecialchars($a['title']) ?></div>
                <div class="text-sm"><?= htmlspecialchars($a['excerpt']) ?></div>
            </div>
        </a>
    <?php endforeach; ?>
</section>

<section class="card p-4" id="social-block">
    <div class="font-bold mb-2">Share this site</div>
    <div class="share-col flex flex-col gap-2 border-2 border-black p-2 rounded-md">
        <?php $shareUrl = urlencode('http://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']); ?>
        <?php $shareText = urlencode($latestArticle['title'] ?? 'GenZ Times'); ?>
        <a target="_blank" style="color:#1DA1F2;" href="https://twitter.com/intent/tweet?url=<?= $shareUrl ?>&text=<?= $shareText ?>">
            <i class="fab fa-twitter"></i> Twitter
        </a>
        <a target="_blank" style="color:#1877F2;" href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrl ?>">
            <i class="fab fa-facebook"></i> Facebook
        </a>
        <a target="_blank" style="color:#0A66C2;" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $shareUrl ?>">
            <i class="fab fa-linkedin"></i> LinkedIn
        </a>
        <a target="_blank" style="color:#25D366;" href="https://api.whatsapp.com/send?text=<?= $shareText ?>%20<?= $shareUrl ?>">
            <i class="fab fa-whatsapp"></i> WhatsApp
        </a>
        <a target="_blank" style="color:#FF4500;" href="https://www.reddit.com/submit?url=<?= $shareUrl ?>&title=<?= $shareText ?>">
            <i class="fab fa-reddit"></i> Reddit
        </a>
    </div>
</section>
</aside>
</main>

<footer class="toolbar-sticky mt-10">
    <div class="container-w flex justify-between items-center h-full">
        <div class="text-sm">&copy; <?= date("Y"); ?> GenZ Times — All rights reserved.</div>
    </div>
</footer>

<script>
document.getElementById('search').addEventListener('keypress', function(e){
    if(e.key === 'Enter'){
        e.preventDefault();
        // submit the search form so the server handles filtering
        document.getElementById('searchForm').submit();
    }
});

const social = document.getElementById('social-block');
const offsetTop = social.offsetTop;
window.addEventListener('scroll', ()=>{
    if(window.scrollY + 80 > offsetTop){
        social.style.position = 'fixed';
        social.style.top = '80px';
        social.style.width = social.offsetWidth+'px';
    } else {
        social.style.position = 'relative';
        social.style.top = '0';
        social.style.width = 'auto';
    }
});
</script>
</body>
</html>
