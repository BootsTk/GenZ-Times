<?php
// inc/db.php
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = 'Takudzwa@123';
$DB_NAME = 'blog';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
  http_response_code(500);
  die('DB connection failed');
}
$mysqli->set_charset('utf8mb4');

function json_out($data, $code = 200) {
  http_response_code($code);
  header('Content-Type: application/json');
  echo json_encode($data);
  exit;
}

function ensure_session() {
  if (session_status() !== PHP_SESSION_ACTIVE) session_start();
}

function current_user_id() {
  ensure_session();
  return $_SESSION['user_id'] ?? null;
}
