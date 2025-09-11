<?php
// inc/util.php
require_once __DIR__ . '/dp.php';

function generate_otp(int $len = 5): string {
  // 5-digit numeric code, no leading zero
  $min = (int) str_pad('1', $len, '0'); // 10000 for len=5
  $max = (int) str_pad('', $len, '9');  // 99999 for len=5
  return (string) random_int($min, $max);
}

function create_otp(mysqli $mysqli, int $user_id, string $type = 'sms', int $ttlMinutes = 15): string {
  $code = generate_otp(5);
  $expires = (new DateTime("+$ttlMinutes minutes"))->format('Y-m-d H:i:s');
  $stmt = $mysqli->prepare("INSERT INTO otp_codes (user_id, code, type, expires_at) VALUES (?,?,?,?)");
  $stmt->bind_param('isss', $user_id, $code, $type, $expires);
  $stmt->execute();
  $stmt->close();
  return $code;
}

function verify_and_consume_otp(mysqli $mysqli, int $user_id, string $type, string $code): bool {
  $now = (new DateTime())->format('Y-m-d H:i:s');
  $stmt = $mysqli->prepare("SELECT id FROM otp_codes WHERE user_id=? AND type=? AND code=? AND expires_at>=? LIMIT 1");
  $stmt->bind_param('isss', $user_id, $type, $code, $now);
  $stmt->execute();
  $stmt->bind_result($id);
  $ok = $stmt->fetch();
  $stmt->close();

  if ($ok) {
    $del = $mysqli->prepare("DELETE FROM otp_codes WHERE id=?");
    $del->bind_param('i', $id);
    $del->execute();
    $del->close();
    return true;
  }
  return false;
}

/**
 * DEV STUBS — replace with real integrations later.
 * For now, we log to /tmp and also return the message (to display a small dev banner if you want).
 */
function send_sms_stub(string $phone, string $message): bool {
  @file_put_contents('/tmp/sms_log.txt', "[".date('c')."] {$phone}: {$message}\n", FILE_APPEND);
  return true;
}

function send_email_stub(string $to, string $subject, string $body): bool {
  @file_put_contents('/tmp/email_log.txt', "[".date('c')."] {$to} | {$subject}\n{$body}\n\n", FILE_APPEND);
  return true;
}

function require_login(): void {
  ensure_session();
  if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
  }
}

function current_user(mysqli $mysqli): ?array {
  if (!isset($_SESSION['user_id'])) return null;
  $uid = $_SESSION['user_id'];
  $stmt = $mysqli->prepare("SELECT id, name, surname, email, phone, COALESCE(profile_pic,'') FROM users WHERE id=?");
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $stmt->bind_result($id, $name, $surname, $email, $phone, $pic);
  if ($stmt->fetch()) {
    $stmt->close();
    return ['id'=>$id,'name'=>$name,'surname'=>$surname,'email'=>$email,'phone'=>$phone,'profile_pic'=>$pic];
  }
  $stmt->close();
  return null;
}
