<?php
require __DIR__.'/inc/dp.php';
require __DIR__ . '/vendor/autoload.php';
ensure_session();
header('Content-Type: application/json');

$uid = current_user_id();
if(!$uid){
  echo json_encode(['success'=>false,'error'=>'Not logged in']); 
  exit;
}

$first = trim($_POST['first_name'] ?? '');
$email = trim($_POST['email'] ?? '');
if($first==='' || $email===''){
  echo json_encode(['success'=>false,'error'=>'Name and email required']); 
  exit;
}

$avatarPath = null;
if(isset($_FILES['avatar']) && $_FILES['avatar']['error']===UPLOAD_ERR_OK){
  $updir = __DIR__.'/uploads';
  if(!is_dir($updir)) mkdir($updir,0775,true);
  $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
  $ext = preg_replace('/[^a-z0-9]/','',$ext);
  $name = 'avatar_'.$uid.'_'.time().'.'.$ext;
  $dest = $updir.'/'.$name;
  if(move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)){
    $avatarPath = 'uploads/'.$name;
  }
}

if($avatarPath){
  $stmt=$mysqli->prepare("UPDATE users SET first_name=?, email=?, avatar=? WHERE id=?");
  $stmt->bind_param('sssi',$first,$email,$avatarPath,$uid);
} else {
  $stmt=$mysqli->prepare("UPDATE users SET first_name=?, email=? WHERE id=?");
  $stmt->bind_param('ssi',$first,$email,$uid);
}
$stmt->execute();
$stmt->close();

// return avatar always (existing or new)
$avatarReturn = $avatarPath ?: (
  $mysqli->query("SELECT avatar FROM users WHERE id=$uid")->fetch_row()[0] ?? ''
);

echo json_encode([
  'success'=>true,
  'first_name'=>$first,
  'email'=>$email,
  'avatar'=>$avatarReturn
]);
