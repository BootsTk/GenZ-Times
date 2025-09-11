<?php 
require __DIR__ . '/inc/dp.php';
require __DIR__ . '/vendor/autoload.php';
ensure_session();
if (!current_user_id()) { header('Location: login.php'); exit; }

$uid = current_user_id();

// Load user
$stmt = $mysqli->prepare("SELECT first_name,email,COALESCE(avatar,'') FROM users WHERE id=?");
$stmt->bind_param('i',$uid);
$stmt->execute();
$stmt->bind_result($uname,$uemail,$uavatar);
$stmt->fetch();
$stmt->close();

// Fetch all published articles
$stmt = $mysqli->prepare("SELECT id, title, excerpt, category, views, created_at, featured_image FROM articles WHERE user_id=? AND status='published' ORDER BY created_at DESC");
$stmt->bind_param('i', $uid);
$stmt->execute();
$res = $stmt->get_result();
$articles = [];
while ($row = $res->fetch_assoc()) {
    $articles[] = $row;
}
$stmt->close();

// Fetch all deleted articles
$stmt = $mysqli->prepare("SELECT id, title, excerpt, category, views, created_at, featured_image FROM articles WHERE user_id=? AND status='deleted' ORDER BY created_at DESC");
$stmt->bind_param('i', $uid);
$stmt->execute();
$res = $stmt->get_result();
$deleted_articles = [];
while ($row = $res->fetch_assoc()) {
    $deleted_articles[] = $row;
}
$stmt->close();

function resolve_thumb($path) {
    if (!$path) return null;
    if (preg_match('~^/?uploads/~', $path)) {
        return '/' . ltrim($path, '/');
    }
    return '/uploads/' . ltrim($path, '/');
}
?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
<meta charset="UTF-8">
<title>My Publications — GenZTimes</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
  --brand:#b91c1c;
  --brand-dark:#7f1d1d;
  --ink:#0a1022;
  --ink-muted:#5b6b83;
  --paper:#ffffff;
  --card:#ffffff;
  --border:#e5e7eb;
}
body { font-family:'Inter', system-ui; background:var(--paper); color:var(--ink); margin:0; padding:0; }
.container-w { max-width:1200px; margin:0 auto; padding:0 1rem; }

header{ background:var(--brand); color:#fff; padding:1rem; display:flex; justify-content:space-between; align-items:center; }
header a{ color:#fff; font-weight:bold; font-size:1.25rem; text-decoration:none; }
footer{ background:var(--brand); color:#fff; padding:1rem; text-align:center; font-size:0.9rem; }

.btn-primary{ background:var(--brand); color:#fff; padding:.5rem 1rem; border-radius:.75rem; font-weight:600; transition:0.2s; }
.btn-primary:hover{ background:var(--brand-dark); }
.btn-danger{ background:#dc2626; color:#fff; padding:.5rem 1rem; border-radius:.75rem; text-decoration:none; text-align:center; }
.back-btn{margin-bottom:1rem; display:inline-block; background:red; color:white; padding:.5rem 1rem; border-radius:.75rem; text-decoration:none; font-weight:600;}

.card{background:var(--card);border:2px solid var(--border);border-radius:1rem;overflow:hidden;transition:transform 0.3s, box-shadow 0.3s;}
.card:hover{transform:scale(1.05);box-shadow:0 8px 20px rgba(0,0,0,0.2);}
.thumb{width:100%;height:180px;object-fit:cover;border-radius:1rem 1rem 0 0;}
.article-title{font-weight:700;margin-bottom:0.5rem;}
.article-snippet{color:#5b6b83;}
.grid-article { display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:1rem; }
.grid-article .card { height: 100%; display:flex; flex-direction:column; }
</style>
</head>
<body>

<header>
  <a href="home.php">GenZ Times</a>
  <div class="flex items-center gap-4">
    <span>Logged in as <b><?= htmlspecialchars($uname) ?></b></span>
    <form action="logout.php" method="post">
      <button type="submit" class="btn-primary">Sign Out</button>
    </form>
  </div>
</header>

<main class="container-w py-6">
  <a href="publish.php" class="back-btn">&larr; Back to Publish</a>
  <h1 class="text-2xl font-bold mb-6">My Publications & Statistics</h1>

  <?php if(empty($articles)): ?>
    <div class="card text-center text-gray-600 py-10">You have not published any articles yet.</div>
  <?php else: ?>
    <div class="grid-article">
      <?php foreach($articles as $art): ?>
        <div class="card flex flex-col">
          <?php if(!empty($art['featured_image'])): ?>
            <img src="<?= htmlspecialchars((string)resolve_thumb($art['featured_image']), ENT_QUOTES, 'UTF-8') ?>" class="thumb" alt="<?= htmlspecialchars((string)($art['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          <?php else: ?>
            <div class="thumb bg-gray-200"></div>
          <?php endif; ?>
          <div class="p-4 flex-1 flex flex-col">
            <div class="article-title"><?= htmlspecialchars((string)($art['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
            <div class="article-snippet mb-2"><?= htmlspecialchars((string)($art['excerpt'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
            <div class="flex justify-between items-center mt-auto text-sm text-gray-600">
              <span><?= htmlspecialchars((string)($art['category'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
              <span>Views: <?= intval($art['views']) ?></span>
            </div>
            <div class="mt-3 flex gap-2">
              <a href="view_article.php?id=<?= $art['id'] ?>" class="btn-primary">View</a>
              <a href="edit_article.php?id=<?= $art['id'] ?>" class="btn-primary" style="background:#16a34a;">Edit</a>
              <button class="btn-danger" onclick="deleteArticle(<?= $art['id'] ?>)">Delete</button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if(!empty($deleted_articles)): ?>
    <h2 class="text-xl font-bold mt-12 mb-4">Recently Deleted</h2>
    <div class="grid-article">
      <?php foreach($deleted_articles as $del): ?>
        <div class="card flex flex-col">
          <?php if(!empty($del['featured_image'])): ?>
            <img src="<?= htmlspecialchars((string)resolve_thumb($del['featured_image']), ENT_QUOTES, 'UTF-8') ?>" class="thumb" alt="<?= htmlspecialchars((string)($del['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          <?php else: ?>
            <div class="thumb bg-gray-200"></div>
          <?php endif; ?>
          <div class="p-4 flex-1 flex flex-col">
            <div class="article-title"><?= htmlspecialchars((string)($del['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
            <div class="article-snippet mb-2"><?= htmlspecialchars((string)($del['excerpt'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
            <div class="flex justify-between items-center mt-auto text-sm text-gray-600">
              <span><?= htmlspecialchars((string)($del['category'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
              <span>Views: <?= intval($del['views']) ?></span>
            </div>
            <div class="mt-3 flex gap-2">
              <button class="btn-primary" onclick="restoreArticle(<?= $del['id'] ?>)">Restore</button>
              <button class="btn-danger" onclick="deleteForever(<?= $del['id'] ?>)">Delete Forever</button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<footer>
  &copy; <?= date("Y") ?> GenZ Times — All rights reserved.
</footer>

<script>
async function deleteArticle(id){
  if(!confirm('Are you sure you want to delete this article?')) return;
  const res = await fetch('delete_article.php',{method:'POST',body:JSON.stringify({id})});
  const data = await res.json();
  if(data.success){ alert('Article deleted'); location.reload(); }
  else alert('Failed: '+(data.error||'Unknown error'));
}
async function restoreArticle(id){
  const res = await fetch('restore_article.php',{method:'POST',body:JSON.stringify({id})});
  const data = await res.json();
  if(data.success){ alert('Article restored'); location.reload(); }
  else alert('Failed to restore');
}
async function deleteForever(id){
  if(!confirm('This will permanently delete the article. Continue?')) return;
  const res = await fetch('delete_forever.php',{method:'POST',body:JSON.stringify({id})});
  const data = await res.json();
  if(data.success){ alert('Article permanently deleted'); location.reload(); }
  else alert('Failed to delete forever');
}
</script>
</body>
</html>
