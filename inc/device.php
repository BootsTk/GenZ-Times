<?php
// inc/device.php
function ensure_device_cookie() {
  if (!isset($_COOKIE['device_id'])) {
    $id = bin2hex(random_bytes(16));
    setcookie('device_id', $id, time()+60*60*24*365*5, '/'); // 5 years
    $_COOKIE['device_id'] = $id;
  }
  return $_COOKIE['device_id'];
}
