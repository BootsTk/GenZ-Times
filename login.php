<?php 
require __DIR__ . '/inc/dp.php';
require __DIR__ . '/vendor/autoload.php';
session_start();

$err = '';
$info = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $err = "Please enter both email and password.";
    } else {
        $stmt = $mysqli->prepare("SELECT id, first_name, last_name, email, password_hash, COALESCE(avatar,'') 
                                  FROM users 
                                  WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            $stmt->bind_result($uid, $fname, $lname, $uemail, $hash, $uavatar);
            $stmt->fetch();

            if (password_verify($password, $hash)) {
                $_SESSION['user_id'] = $uid;
                $_SESSION['name'] = trim($fname . ' ' . $lname);
                $_SESSION['email'] = $uemail;
                $_SESSION['avatar'] = $uavatar;

                header("Location: publish.php");
                exit;
            } else {
                $err = "Incorrect password.";
            }
        } else {
            $err = "Email not found.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>BOTG — Login</title>
<style>
/* Reset */
* { box-sizing: border-box; margin:0; padding:0; }

/* Background */
body {
    font-family: Arial, Helvetica, sans-serif;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background-image: url('uploads/1.png');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
}

/* Overlay */
.overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.35);
    z-index: 0;
}

/* Back button top-left */
.back-btn {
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
.back-btn:hover { opacity: 0.9; }

/* Login form */
form {
    position: relative;
    z-index: 1;
    background: #fff;
    max-width: 400px;
    width: 90%;
    padding: 32px;
    border-radius: 12px;
    box-shadow: 0 6px 30px rgba(0,0,0,0.3);
    text-align: center;
}

/* Form inputs */
input[type=text], input[type=password], input[type=email] {
    width: 100%;
    padding: 12px 16px;
    margin: 8px 0;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 1rem;
}

/* Buttons */
button {
    width: 100%;
    padding: 14px 20px;
    margin-top: 12px;
    background-color: #04AA6D; /* green login button */
    color: #fff;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1rem;
    transition: 0.2s;
}
button:hover { opacity: 0.9; }

/* Forgot password link as button */
.forgot-btn {
    display: inline-block;
    width: 100%;
    padding: 14px 20px;
    margin-top: 12px;
    background: #f97316; /* orange */
    color: #fff;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: 0.2s;
}
.forgot-btn:hover { opacity: 0.9; }

/* Messages */
.msg { text-align: center; color: #b91c1c; font-weight: 600; margin-top: 10px; }
.info { text-align: center; color: #065f46; font-weight: 600; margin-top: 10px; }

/* Responsive */
@media (max-width: 480px) {
    form { padding: 24px; }
}
</style>
</head>
<body>

<div class="overlay"></div>

<a href="index.php" class="back-btn">← Back to Home</a>

<form method="post" autocomplete="off" novalidate>
    <h2 style="margin-bottom:20px;">GenZ Times</h2>

    <!-- Profile picture -->
    <div style="text-align:center; margin-bottom:20px;">
        <img src="uploads/profilepic.png" alt="Avatar" 
             style="width:100px; height:100px; object-fit:cover; border-radius:50%;">
    </div>

    <label for="email"><b>Email</b></label>
    <input type="email" placeholder="Enter Email" name="email" id="email" required>

    <label for="psw"><b>Password</b></label>
    <input type="password" placeholder="Enter Password" name="password" id="psw" required>

    <button type="submit">Login</button>

    <a href="forget_password.php" class="forgot-btn">Forgot Password?</a>

    <?php if ($err): ?><div class="msg"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <?php if ($info): ?><div class="info"><?= htmlspecialchars($info) ?></div><?php endif; ?>
</form>

</body>
</html>
