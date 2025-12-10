<?php
session_start();
include 'db.php';

$message = '';

if (!isset($_SESSION['reset_username'], $_SESSION['reset_code'])) {
    // No reset process initiated
    header("Location: forgot_password.php");
    exit;
}

$username   = $_SESSION['reset_username'];
$reset_code = $_SESSION['reset_code'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input_code    = trim($_POST['code']);
    $new_password  = trim($_POST['password']);
    $confirm_pass  = trim($_POST['confirm_password']);

    // Validate code
    if ($input_code != $reset_code) {
        $message = "Invalid reset code.";
    } elseif ($new_password !== $confirm_pass) {
        $message = "Passwords do not match.";
    } else {
        // Hash the new password
        $hashed_pass = password_hash($new_password, PASSWORD_DEFAULT);

        // Update password in database
        $update = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
        $update->bind_param("ss", $hashed_pass, $username);

        if ($update->execute()) {
            // Clear reset session
            unset($_SESSION['reset_username'], $_SESSION['reset_code']);

            // Redirect to login with success message
            echo "<script>alert('Password successfully changed!'); window.location='login.php';</script>";
            exit;
        } else {
            $message = "Failed to update password. Try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reset Password | Sandal Haven</title>
<style>
body, html { margin: 0; padding: 0; font-family: Arial; background:#f0f2f5; height:100%; }
.container { width:100%; max-width:400px; margin:80px auto; padding:30px; background:#fff; border-radius:10px; box-shadow:0 6px 15px rgba(0,0,0,0.1); text-align:center; }
.container h2 { margin-bottom:20px; color:#333; }
.message { background-color:#ffe0e0; color:#d8000c; padding:10px; border-radius:5px; margin-bottom:15px; }
.container input[type="text"], .container input[type="password"] { width:100%; padding:12px; margin:8px 0 10px 0; border:1px solid #ff7e5f; border-radius:5px; box-sizing:border-box; font-size:16px; }
.container button { width:100%; padding:12px; background-color:#ff7e5f; color:white; border:none; border-radius:5px; font-size:16px; cursor:pointer; transition:0.3s; }
.container button:hover { background-color:#e66a45; }
.container a { display:inline-block; margin-top:10px; text-decoration:none; color:#ff7e5f; }
.container a:hover { color:#e66a45; }
</style>
</head>
<body>

<div class="container">
  <h2>Reset Password</h2>

  <?php if ($message): ?>
      <div class="message"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <form method="POST" action="">
    <input type="text" name="code" placeholder="Enter reset code" required>
    <input type="password" name="password" placeholder="New password" required>
    <input type="password" name="confirm_password" placeholder="Confirm new password" required>
    <button type="submit">Change Password</button>
  </form>

  <a href="login.php">← Back to Login</a>
</div>

</body>
</html>
