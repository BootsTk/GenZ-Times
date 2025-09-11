<?php
require __DIR__ . '/inc/dp.php';
ensure_session();
header('Content-Type: application/json');

$user_id = $_SESSION['user_id'] ?? 0;
if(!$user_id){ echo json_encode(['success'=>false,'error'=>'Not logged in']); exit; }

$id = intval($_POST['id'] ?? 0);
if(!$id){ echo json_encode(['success'=>false,'error'=>'Invalid article ID']); exit; }

// Update article table
$title = trim($_POST['title'] ?? '');
$excerpt = trim($_POST['excerpt'] ?? '');
$category = trim($_POST['category'] ?? 'Latest');

$stmt = $mysqli->prepare("UPDATE articles SET title=?, excerpt=?, category=? WHERE id=? AND user_id=?");
$stmt->bind_param('sssii', $title, $excerpt, $category, $id, $user_id);
if(!$stmt->execute()){ echo json_encode(['success'=>false,'error'=>'DB error: '.$stmt->error]); exit; }
$stmt->close();

// Delete old blocks (simplest strategy)
$mysqli->query("DELETE FROM blocks WHERE article_id=$id");

// Re-insert new blocks
$blocks = $_POST['blocks'] ?? [];
$sort = 0;
foreach($blocks as $idx=>$b){
    $type = $b['type'];
    $content = '';

    if($type=='paragraph'){
        $content = $b['content'] ?? '';
    }
    elseif($type=='image' || $type=='video'){
        if(isset($_FILES['blocks']['name'][$idx]['file']) && $_FILES['blocks']['error'][$idx]['file']==0){
            $tmp = $_FILES['blocks']['tmp_name'][$idx]['file'];
            $ext = pathinfo($_FILES['blocks']['name'][$idx]['file'], PATHINFO_EXTENSION);
            $filename = time().'_'.bin2hex(random_bytes(5)).'.'.$ext;
            move_uploaded_file($tmp, __DIR__."/uploads/$filename");
            $content = "uploads/$filename";
        } else {
            $content = $b['content'] ?? '';
        }
    }

    $stmt = $mysqli->prepare("INSERT INTO blocks(article_id, type, content, sort_order) VALUES(?,?,?,?)");
    $stmt->bind_param('issi',$id,$type,$content,$sort);
    $stmt->execute();
    $stmt->close();
    $sort++;
}

echo json_encode(['success'=>true]);
