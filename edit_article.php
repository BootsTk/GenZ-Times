<?php 
require __DIR__ . '/inc/dp.php';
require __DIR__ . '/vendor/autoload.php';
ensure_session();
if (!current_user_id()) { header('Location: login.php'); exit; }

$id = intval($_GET['id'] ?? 0);
if (!$id) { die("Invalid article ID."); }

// Load article
$stmt = $mysqli->prepare("SELECT title, excerpt, category FROM articles WHERE id=? AND user_id=? AND status='published'");
$stmt->bind_param('ii', $id, $_SESSION['user_id']);
$stmt->execute();
$stmt->bind_result($title, $excerpt, $category);
if (!$stmt->fetch()) { die("Article not found or you don’t have access."); }
$stmt->close();

// Load blocks
$blocks = [];
$res = $mysqli->prepare("SELECT id,type,content FROM blocks WHERE article_id=? ORDER BY sort_order ASC");
$res->bind_param('i', $id);
$res->execute();
$res->bind_result($bid,$btype,$bcontent);
while ($res->fetch()) { 
  $blocks[] = ['id'=>$bid,'type'=>$btype,'content'=>$bcontent]; 
}
$res->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Article</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-cover bg-center" style="background-image: url('uploads/2.png');">
<div class="min-h-screen flex items-center justify-center p-6">
  <!-- Card block -->
  <div class="max-w-3xl w-full bg-white/95 rounded-xl shadow-lg p-6">
    <!-- New red button inside form block -->
    <a href="publication.php" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">⬅ Go to Back Publication</a>
    
<br><br>

    <h1 class="text-2xl font-bold mb-4">Edit Article</h1>

    <!-- Form starts -->
    <form id="editForm" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?= $id ?>">

      <label class="block font-semibold mt-2">Title</label>
      <input name="title" class="w-full border rounded p-2" value="<?= htmlspecialchars($title) ?>" required>

      <label class="block font-semibold mt-4">Excerpt</label>
      <input name="excerpt" class="w-full border rounded p-2" value="<?= htmlspecialchars($excerpt) ?>">

      <label class="block font-semibold mt-4">Category</label>
      <select name="category" class="w-full border rounded p-2" required>
        <?php foreach (['Latest','Politics','Business','Sport','Technology','Opinion','World'] as $opt): ?>
          <option <?= $category===$opt?'selected':'' ?>><?= $opt ?></option>
        <?php endforeach; ?>
      </select>

      <div id="blocksContainer" class="space-y-4 mt-6"></div>

      <div class="flex gap-2 mt-3 flex-wrap">
        <button type="button" class="px-3 py-1 bg-gray-200 rounded" onclick="addParagraph()">+ Paragraph</button>
        <button type="button" class="px-3 py-1 bg-gray-200 rounded" onclick="addImage()">+ Image</button>
        <button type="button" class="px-3 py-1 bg-gray-200 rounded" onclick="addVideo()">+ Video</button>
        <button type="button" class="px-3 py-1 bg-gray-200 rounded" onclick="addVideoLink()">+ Video (link)</button>
      </div>

      <div class="mt-6 flex flex-wrap gap-3">
        <button class="px-4 py-2 bg-rose-600 text-white rounded" type="submit">Update</button>
        <a href="publish.php" class="px-4 py-2 border rounded">Cancel</a>
      </div>
    </form>
    <!-- Form ends -->
  </div>
</div>

<script>
const blocks = document.getElementById('blocksContainer');
let blockIndex = 0;

function addParagraph(text=''){
  const idx = blockIndex++;
  const el = document.createElement('div');
  el.className='border p-3 rounded bg-white';
  el.innerHTML = `
    <div class="font-semibold">Paragraph</div>
    <input type="hidden" name="blocks[${idx}][type]" value="paragraph">
    <textarea name="blocks[${idx}][content]" class="w-full border rounded p-2 mt-1 min-h-[80px]">${text}</textarea>`;
  blocks.appendChild(el);
}

function addImage(existing=''){
  const idx = blockIndex++;
  const el = document.createElement('div');
  el.className='border p-3 rounded bg-white';
  el.innerHTML = `
    <div class="font-semibold">Image</div>
    <input type="hidden" name="blocks[${idx}][type]" value="image">
    ${existing ? `<p class="text-sm text-gray-600 mb-1">Current: <a href="${existing}" target="_blank">${existing}</a></p>`:''}
    <input type="file" name="blocks[${idx}][file]" accept="image/*">
    <input type="hidden" name="blocks[${idx}][content]" value="${existing}">`;
  blocks.appendChild(el);
}

function addVideo(existing=''){
  const idx = blockIndex++;
  const el = document.createElement('div');
  el.className='border p-3 rounded bg-white';
  el.innerHTML = `
    <div class="font-semibold">Video (upload)</div>
    <input type="hidden" name="blocks[${idx}][type]" value="video">
    ${existing ? `<p class="text-sm text-gray-600 mb-1">Current: <a href="${existing}" target="_blank">${existing}</a></p>`:''}
    <input type="file" name="blocks[${idx}][file]" accept="video/*">
    <input type="hidden" name="blocks[${idx}][content]" value="${existing}">`;
  blocks.appendChild(el);
}

function addVideoLink(link=''){
  const idx = blockIndex++;
  const el = document.createElement('div');
  el.className='border p-3 rounded bg-white';
  el.innerHTML = `
    <div class="font-semibold">Video (link)</div>
    <input type="hidden" name="blocks[${idx}][type]" value="video">
    <input type="url" name="blocks[${idx}][content]" class="w-full border rounded p-2 mt-1" value="${link}" placeholder="https://youtube.com/...">`;
  blocks.appendChild(el);
}

// preload existing
<?php foreach ($blocks as $b): 
  $safe = htmlspecialchars($b['content'] ?? '', ENT_QUOTES); ?>
  <?php if ($b['type']=='paragraph'): ?>
    addParagraph(`<?= str_replace("`","\\`",$safe) ?>`);
  <?php elseif ($b['type']=='image'): ?>
    addImage("<?= $safe ?>");
  <?php elseif ($b['type']=='video'): ?>
    <?php if (preg_match('~^https?://~', $b['content'])): ?>
      addVideoLink("<?= $safe ?>");
    <?php else: ?>
      addVideo("<?= $safe ?>");
    <?php endif; ?>
  <?php endif; ?>
<?php endforeach; ?>

document.getElementById('editForm').addEventListener('submit', async e=>{
  e.preventDefault();
  const fd = new FormData(e.target);
  const res = await fetch('update_article.php',{method:'POST',body:fd});
  const data = await res.json();
  if(!data.success){ alert(data.error||'Update failed'); return; }
  alert('✅ Article updated!');
  window.location.href='view_article.php?id=<?= $id ?>';
});
</script>
</body>
</html>
