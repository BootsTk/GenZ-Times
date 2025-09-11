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

function resolve_media($file, $type='image') {
    if (!$file) return $type==='video' ? '' : '/uploads/default-image.png';
    if (preg_match('~^https?://~',$file)) return $file;
    $relative = preg_replace('~^/|^uploads/~','',$file);
    return '/uploads/'.$relative;
}
?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
<meta charset="UTF-8" />
<title>GenZ Times — Publish & Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --brand:#b91c1c;
  --brand-dark:#7f1d1d;
  --ink:#0a1022;
  --ink-muted:#5b6b83;
  --paper:#ffffff;
  --card:#ffffff;
  --border:#e5e7eb;
}
body{ background:var(--paper); color:var(--ink); font-family:'Inter',system-ui; margin:0; padding:0; }
.container-w{ max-width:1200px; margin:0 auto; padding:0 1rem; }
.card{ background:var(--card); border:1px solid var(--border); border-radius:1rem; box-shadow:0 4px 12px rgba(0,0,0,0.05); padding:1rem; margin-bottom:1rem; }
.input{ background:var(--card); border:1px solid var(--border); border-radius:.75rem; padding:.6rem .9rem; width:100%; color:var(--ink); }
.btn-primary{ background:var(--brand); color:#fff; padding:.5rem 1rem; border-radius:.75rem; font-weight:600; transition:0.2s; }
.btn-primary:hover{ background:var(--brand-dark); }
.btn-ghost{ background:transparent; border:1px solid var(--border); padding:.5rem 1rem; border-radius:.75rem; font-weight:600; transition:0.2s; }
.btn-ghost:hover{ background:var(--brand); color:#fff; }
.pill{ border-radius:9999px; }
header{ background:var(--brand); color:#fff; padding:1rem; display:flex; justify-content:space-between; align-items:center; }
header a{ color:#fff; font-weight:bold; font-size:1.25rem; text-decoration:none; }
footer{ background:var(--brand); color:#fff; padding:1rem; text-align:center; font-size:0.9rem; }
figure img, figure video { width:100%; border-radius:.75rem; }
.modal{ position:fixed; inset:0; display:none; align-items:center; justify-content:center; background:rgba(0,0,0,.55); z-index:50; padding:1rem; }
.draggable{ cursor:grab; }
.drag-over{ outline:2px dashed var(--brand); }
#blocksContainer > .card{ margin-bottom:1rem; }
</style>
</head>
<body>

<header>
  <a href="home.php">GenZ Times</a>
  <div class="flex items-center gap-4">
    <span>Logged in as <b id="profNameHead"><?= htmlspecialchars($uname) ?></b></span>
    <form action="logout.php" method="post">
      <button type="submit" class="btn-primary">Sign Out</button>
    </form>
  </div>
</header>

<main class="container-w py-6">

  <!-- Profile -->
  <section class="card flex items-center gap-4">
    <img id="profAvatar" class="w-12 h-12 rounded-full border object-cover" src="<?= $uavatar?htmlspecialchars($uavatar):'https://placehold.co/96x96' ?>">
    <div>
      <div id="profName" class="font-semibold"><?= htmlspecialchars($uname) ?></div>
      <div id="profEmail" class="text-sm text-gray-500"><?= htmlspecialchars($uemail) ?></div>
    </div>
    <div class="ml-auto">
      <button id="editProfileBtn" class="btn-ghost">Edit Profile</button>
    </div>
  </section>

  <!-- Composer -->
  <section class="card mb-6">
    <form id="articleForm" enctype="multipart/form-data">
      <div class="font-bold text-lg mb-4">Create Article</div>

      <input name="title" class="input mb-3" placeholder="Headline" required />
      <textarea name="excerpt" class="input mb-3 min-h-[80px]" placeholder="Excerpt (short summary, 1–3 sentences)" required></textarea>

      <label class="block mb-2 font-semibold">Category <span class="text-red-600">*</span></label>
      <select name="category" class="input mb-4" required>
        <option value="">Select a category</option>
        <option>Politics</option>
        <option>Business</option>
        <option>Sport</option>
        <option>Technology</option>
        <option>Opinion</option>
        <option>World</option>
      </select>

      <div id="blocksContainer"></div>

      <div class="flex gap-2 mt-3 flex-wrap">
        <button type="button" class="btn-ghost pill" onclick="addParagraph()">+ Paragraph</button>
        <button type="button" class="btn-ghost pill" onclick="addImage()">+ Image</button>
        <button type="button" class="btn-ghost pill" onclick="addVideoLink()">+ Video (link)</button>
      </div>

      <div class="mt-4 flex gap-2">
        <button type="button" id="btnPublish" class="btn-primary pill">Publish</button>
        <a href="publication.php" class="btn-ghost pill">Editorial & Analytics</a>
      </div>
    </form>
  </section>

</main>

<!-- ✅ Publish Modal -->
<div id="publishModal" class="modal">
  <div class="card w-full max-w-md bg-white">
    <h2 class="text-xl font-bold mb-4">Confirm Publish</h2>
    <p>Are you sure you want to publish this article?</p>
    <div class="flex justify-end gap-2 mt-4">
      <button type="button" id="pubCancel" class="btn-ghost">Cancel</button>
      <button type="button" id="pubOk" class="btn-primary">Publish</button>
    </div>
  </div>
</div>

<!-- ✅ Profile Edit Modal -->
<div id="profileModal" class="modal">
  <div class="card w-full max-w-md bg-white">
    <h2 class="text-xl font-bold mb-4">Edit Profile</h2>
    <form id="profileForm" enctype="multipart/form-data">
      <label class="block mb-2">Name</label>
      <input type="text" name="first_name" class="input mb-3" value="<?= htmlspecialchars($uname) ?>" required>
      <label class="block mb-2">Email</label>
      <input type="email" name="email" class="input mb-3" value="<?= htmlspecialchars($uemail) ?>" required>
      <label class="block mb-2">Avatar</label>
      <input type="file" name="avatar" accept="image/*" class="input mb-3">
      <div class="flex justify-end gap-2">
        <button type="button" id="profCancel" class="btn-ghost">Cancel</button>
        <button type="submit" class="btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<footer>
  &copy; <?= date("Y") ?> GenZ Times — All rights reserved.
</footer>

<script>
const blocks = document.getElementById('blocksContainer');
let blockIndex = 0;
function wrap(draggableHtml){
  const el = document.createElement('div');
  el.className = 'card draggable';
  el.innerHTML = draggableHtml + `
    <div class="flex gap-2 mt-2">
      <button type="button" class="btn-ghost pill px-2 py-1" onclick="moveUp(this)">▲</button>
      <button type="button" class="btn-ghost pill px-2 py-1" onclick="moveDown(this)">▼</button>
      <button type="button" class="btn-ghost pill px-2 py-1" onclick="this.closest('.draggable').remove()">Remove</button>
    </div>`;
  enableDrag(el);
  return el;
}
function addParagraph(text=''){ const idx=blockIndex++; const html=`<div class="font-semibold">Paragraph</div><input type="hidden" name="blocks[${idx}][type]" value="paragraph"><textarea name="blocks[${idx}][content]" class="input mt-2 min-h-[100px]">${text}</textarea>`; blocks.appendChild(wrap(html)); }
function addImage(){ const idx=blockIndex++; const container=document.createElement('div'); container.innerHTML=`<div class="font-semibold">Image</div><input type="hidden" name="blocks[${idx}][type]" value="image"><input type="file" name="blocks[${idx}][file]" accept="image/*" class="mt-2 preview-img-input"><div class="mt-2"><img class="preview-img rounded-lg max-h-60 hidden"></div>`; const fileInput=container.querySelector('input[type="file"]'); const previewImg=container.querySelector('img.preview-img'); fileInput.addEventListener('change', e=>{ const file=e.target.files[0]; if(file){ previewImg.src=URL.createObjectURL(file); previewImg.classList.remove('hidden'); }}); blocks.appendChild(container);}
function addVideoLink(){ const idx=blockIndex++; const html=`<div class="font-semibold">Video (link)</div><input type="hidden" name="blocks[${idx}][type]" value="video"><input type="url" name="blocks[${idx}][content]" class="input mt-2 preview-youtube-input" placeholder="https://youtube.com/..."><div class="mt-2"><iframe class="preview-youtube hidden rounded-lg w-full h-60" allowfullscreen></iframe></div>`; blocks.appendChild(wrap(html));}
function moveUp(btn){ const card=btn.closest('.draggable'); if(card.previousElementSibling) blocks.insertBefore(card,card.previousElementSibling);}
function moveDown(btn){ const card=btn.closest('.draggable'); if(card.nextElementSibling) blocks.insertBefore(card.nextElementSibling,card);}
function enableDrag(el){ el.addEventListener('dragstart',e=>{ e.dataTransfer.setData('text/plain','drag'); el.classList.add('opacity-60'); window._dragEl=el;}); el.addEventListener('dragend',e=>{ el.classList.remove('opacity-60'); window._dragEl=null;}); el.addEventListener('dragover',e=>{ e.preventDefault(); el.classList.add('drag-over');}); el.addEventListener('dragleave',()=>el.classList.remove('drag-over')); el.addEventListener('drop',e=>{ e.preventDefault(); el.classList.remove('drag-over'); const src=window._dragEl; if(!src||src===el) return; blocks.insertBefore(src,el); });}

// ✅ Publish modal with validation
const pubModal = document.getElementById('publishModal');
const btnPublish = document.getElementById('btnPublish');
const btnCancel = document.getElementById('pubCancel');
const btnOk = document.getElementById('pubOk');
const articleForm = document.getElementById('articleForm');

btnPublish.addEventListener('click', ()=>pubModal.style.display='flex');
btnCancel.addEventListener('click', ()=>pubModal.style.display='none');

btnOk.addEventListener('click', async ()=>{
  if (!articleForm.checkValidity()) {
    articleForm.reportValidity();
    return;
  }
  if (blocks.children.length === 0) {
    alert("⚠️ Please add at least one content block (paragraph, image, or video).");
    return;
  }
  pubModal.style.display='none';
  const fd = new FormData(articleForm);
  try{
    const res=await fetch('save_article.php',{method:'POST',body:fd,headers:{'Accept':'application/json'}});
    const raw=await res.text();
    let data;
    try{ data=JSON.parse(raw);}catch(e){ alert('Server error:\n'+raw); return;}
    if(!res.ok||!data.success){ alert('❌ Failed: '+(data.error||res.status)); return;}
    articleForm.reset(); blocks.innerHTML=''; blockIndex=0;
    window.location.href='home.php';
  }catch(err){ alert('Network error: '+err.message);}
});

// Profile modal
const pModal = document.getElementById('profileModal');
document.getElementById('editProfileBtn').onclick=()=>pModal.style.display='flex';
document.getElementById('profCancel').onclick=()=>pModal.style.display='none';
document.getElementById('profileForm').addEventListener('submit', async e=>{
  e.preventDefault();
  const fd=new FormData(e.target);
  try{
    const res=await fetch('update_profile.php',{method:'POST',body:fd,headers:{'Accept':'application/json'}});
    const raw=await res.text(); let j; try{j=JSON.parse(raw);}catch(e){ alert('Profile error:\n'+raw); return;}
    if(!j.success){ alert(j.error||'Update failed'); return;}
    document.getElementById('profName').textContent=j.first_name;
    document.getElementById('profNameHead').textContent=j.first_name;
    document.getElementById('profEmail').textContent=j.email;
    if(j.avatar) document.getElementById('profAvatar').src=j.avatar;
    pModal.style.display='none';
  }catch(err){ alert('Network error: '+err.message);}
});

// Live preview handlers
document.addEventListener('change', e=>{
  if(e.target.classList.contains('preview-img-input')){
    const file=e.target.files[0];
    const img=e.target.parentElement.querySelector('.preview-img');
    if(file){ img.src=URL.createObjectURL(file); img.classList.remove('hidden'); }
  }
});
document.addEventListener('input', e=>{
  if(e.target.classList.contains('preview-youtube-input')){
    const val=e.target.value.trim();
    const iframe=e.target.parentElement.querySelector('.preview-youtube');
    if(val.includes('youtube.com')||val.includes('youtu.be')){
      let embed=val.replace("watch?v=","embed/").replace("youtu.be/","youtube.com/embed/");
      iframe.src=embed; iframe.classList.remove('hidden');
    } else { iframe.classList.add('hidden'); }
  }
});
</script>
</body>
</html>
