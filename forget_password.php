<?php
require __DIR__ . '/inc/dp.php';
require __DIR__ . '/inc/util.php';
ensure_session();

$step = 1;
$err = '';
$info = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Step 1: Request reset
    if ($action === 'request') {
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($email === '' || $phone === '') {
            $err = 'Please enter both email and phone number.';
        } else {
            $stmt = $mysqli->prepare("SELECT id FROM users WHERE email=? AND phone=? LIMIT 1");
            $stmt->bind_param("ss", $email, $phone);
            $stmt->execute();
            $stmt->bind_result($uid);

            if ($stmt->fetch()) {
                $stmt->close();

                // generate OTP
                $code = rand(10000, 99999);
                $expiry = date('Y-m-d H:i:s', time() + 900);

                $stmt = $mysqli->prepare("UPDATE users SET reset_code=?, reset_expiry=? WHERE id=?");
                $stmt->bind_param('ssi', $code, $expiry, $uid);
                $stmt->execute();
                $stmt->close();

                $_SESSION['reset_user_id'] = (int)$uid;
                $_SESSION['reset_email']   = $email;
                $_SESSION['reset_phone']   = $phone;

                $step = 2;
                $info = 'A verification code has been generated. Please enter it below.';
            } else {
                $err = 'No account found with that email + phone combination.';
                $stmt->close();
            }
        }
    }

    // Step 2: Verify code
    if ($action === 'verify') {
        $otp = trim($_POST['otp'] ?? '');
        $uid = $_SESSION['reset_user_id'] ?? 0;

        if ($otp === '' || !$uid) {
            $err = 'Invalid request.';
        } else {
            $stmt = $mysqli->prepare("SELECT reset_code, reset_expiry FROM users WHERE id=?");
            $stmt->bind_param('i', $uid);
            $stmt->execute();
            $stmt->bind_result($db_code, $db_expiry);

            if ($stmt->fetch()) {
                if ($otp === $db_code && strtotime($db_expiry) > time()) {
                    $step = 3;
                } else {
                    $err = 'Invalid or expired code.';
                }
            }
            $stmt->close();
        }
    }

    // Step 3: Reset password
    if ($action === 'reset') {
        $uid = $_SESSION['reset_user_id'] ?? 0;
        $pass = trim($_POST['password'] ?? '');
        $confirm = trim($_POST['confirm'] ?? '');

        if ($uid && $pass !== '' && $pass === $confirm) {
            $hash = password_hash($pass, PASSWORD_BCRYPT);

            $newCode = rand(10000, 99999);
            $newExpiry = date('Y-m-d H:i:s', time() + 900);

            $stmt = $mysqli->prepare("UPDATE users 
            SET password_hash=?, reset_code=?, reset_expiry=? 
            WHERE id=?");
            $stmt->bind_param("sssi", $hash, $newCode, $newExpiry, $uid);
            $stmt->execute();
            $stmt->close();

            unset($_SESSION['reset_user_id'], $_SESSION['reset_email'], $_SESSION['reset_phone']);
            $success = true;
        } else {
            $err = 'Passwords do not match.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>BOTG — Password Reset</title>
<style>
body {
    font-family: Arial, Helvetica, sans-serif;
    margin:0;
    background: url('uploads/1.png') no-repeat center center fixed;
    background-size: cover;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}
.back {
    position: absolute;
    top: 20px;
    left: 20px;
    text-decoration: none;
    background: #f97316; /* orange */
    color: #fff;
    padding: 10px 16px;
    border-radius: 8px;
    font-weight: 600;
    z-index: 1;
    transition: 0.2s;
}
form {
    background: rgba(255,255,255,0.95);
    padding: 24px;
    border-radius: 12px;
    max-width: 400px;
    width: 90%;
    box-shadow: 0 6px 30px rgba(0,0,0,.06);
    text-align: center;
}
form h2, form h3 { margin-bottom: 16px; }
input[type=text], input[type=password], input[type=email] {
    width: 100%; padding: 12px 20px; margin: 8px 0; border: 1px solid #ccc; border-radius: 8px; box-sizing: border-box;
}
button {
    background-color: #04AA6D; /* login button color */
    color: white; padding: 14px 20px; margin: 8px 0; border: none; cursor: pointer; width: 100%; border-radius: 8px;
    font-weight: 600;
}
button:hover { opacity: 0.9; }
.msg { text-align:center; color:#b91c1c; font-weight:600; margin-top:10px; }
.info { text-align:center; color:#065f46; font-weight:600; margin-top:10px; }
.avatar-container { margin-bottom: 20px; text-align:center; }
.avatar-container img { width: 100px; height: 100px; object-fit: cover; border-radius: 50%; }


.forgot-link:hover { opacity: 0.9; }
</style>
</head>
<body>

<a class="back" href="login.php">← Back</a>

<form method="post" autocomplete="off" novalidate>

    <h2>GenZ Times</h2>

    <!-- Profile picture -->
    <div class="avatar-container">
        <img src="uploads/profilepic.png" alt="Profile Picture">
    </div>

    <?php if ($step === 1): ?>
        <h3>Reset Your Password</h3>
        <input type="email" placeholder="Enter Email" name="email" required>
        <input type="text" placeholder="Enter Phone: +2712345678" name="phone" required>
        <button type="submit" name="action" value="request">Request Code</button>
    <?php elseif ($step === 2): ?>
        <h3>Enter Verification Code</h3>
        <input type="text" name="otp" maxlength="5" pattern="\d{5}" placeholder="•••••" required>
        <button type="submit" name="action" value="verify">Verify Code</button>
    <?php elseif ($step === 3): ?>
        <h3>Set a New Password</h3>
        <input type="password" name="password" placeholder="Enter new password" required>
        <input type="password" name="confirm" placeholder="Confirm new password" required>
        <button type="submit" name="action" value="reset">Reset Password</button>
    <?php endif; ?>

    <?php if ($err): ?><div class="msg"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <?php if ($info): ?><div class="info"><?= htmlspecialchars($info) ?></div><?php endif; ?>

</form>

<?php if ($success): ?>
<div class="info" id="successMsg">✅ Password updated successfully! Redirecting...</div>
<script>
    setTimeout(function() {
        window.location.href = "login.php";
    }, 5000);
</script>
<?php endif; ?>

</body>
</html>
