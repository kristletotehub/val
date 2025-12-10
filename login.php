<?php 
session_start();
include 'db.php';

$message = '';

// ----------------------------------------------------
// NOTE: Fix undefined variables for Remember Me fields
// ----------------------------------------------------
$cookie_username = $_COOKIE['login_user'] ?? '';
$cookie_password = $_COOKIE['login_pass'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $input = trim($_POST['username']);      // can be username or email
    $password = trim($_POST['password']);
    $remember = isset($_POST['remember']);  // Remember Me checkbox

    /* ===========================================================
        1. CHECK ADMIN LOGIN
       =========================================================== */
    $admin_query = $conn->prepare("SELECT * FROM admins WHERE username = ?");
    $admin_query->bind_param("s", $input);
    $admin_query->execute();
    $admin_result = $admin_query->get_result();

    if ($admin_result->num_rows > 0) {

        $admin = $admin_result->fetch_assoc();

        if (password_verify($password, $admin['password'])) {

            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_name'] = $admin['fullname'];
            $_SESSION['welcome_msg'] = "Welcome back, " . $admin['fullname'] . "!";

            if ($remember) {
                setcookie('login_user', $input, time() + (30 * 24 * 60 * 60), "/");
                setcookie('login_pass', $password, time() + (30 * 24 * 60 * 60), "/");
            }

            header("Location: admin_dashboard.php");
            exit;
        }
    }

    /* ===========================================================
        2. CHECK USER LOGIN
       =========================================================== */
    $user_query = $conn->prepare(
        "SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1"
    );
    $user_query->bind_param("ss", $input, $input);
    $user_query->execute();
    $user_result = $user_query->get_result();

    if ($user_result->num_rows === 0) {
        $message = "Account not found.";
    } else {
        $user = $user_result->fetch_assoc();

        if (!password_verify($password, $user['password'])) {
            $message = "Invalid password.";
        } else {
            // -----------------------------
// Existing successful login logic
// -----------------------------
$_SESSION['user_id']     = $user['id'];
$_SESSION['customer_id'] = $user['id'];
$_SESSION['user_name']   = $user['fullname'];
$_SESSION['welcome_msg'] = "Welcome back, " . $user['fullname'] . "!";

// Load persistent cart for this user
$db_cart = $conn->query("SELECT * FROM user_cart WHERE user_id = " . $user['id']);
$_SESSION['cart'] = [];
while ($row = $db_cart->fetch_assoc()) {
    $key = $row['product_id'] . ($row['size'] ? '_' . $row['size'] : '');
    $_SESSION['cart'][$key] = (int)$row['quantity'];
}

if ($remember) {
    setcookie('login_user', $input, time() + (30 * 24 * 60 * 60), "/");
    setcookie('login_pass', $password, time() + (30 * 24 * 60 * 60), "/");
}

header("Location: home.php");
exit;

        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | Sandal Haven</title>

<style>
body, html {
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
    background: #f0f2f5;
    height: 100%;
}
.login-container {
    width: 100%;
    max-width: 400px;
    margin: 80px auto;
    padding: 30px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 6px 15px rgba(0,0,0,0.1);
    text-align: center;
}
.login-container h2 {
    margin-bottom: 20px;
    color: #333;
}
.message {
    background-color: #ffe0e0;
    color: #d8000c;
    padding: 10px;
    border-radius: 5px;
    margin-bottom: 15px;
}
.login-container input[type="text"],
.login-container input[type="password"] {
    width: 100%;
    padding: 12px;
    margin: 8px 0 10px 0;
    border: 1px solid #ff7e5f; 
    border-radius: 5px;
    box-sizing: border-box;
    font-size: 16px;
}
.login-container label {
    display: flex;
    align-items: center;
    font-size: 14px;
    margin-bottom: 15px;
}
.login-container input[type="checkbox"] {
    margin-right: 8px;
}
.login-container button {
    width: 100%;
    padding: 12px;
    background-color: #ff7e5f; 
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    cursor: pointer;
    transition: background 0.3s ease;
}
.login-container button:hover {
    background-color: #e66a45;
}
.login-container a {
    display: inline-block;
    margin-top: 10px;
    text-decoration: none;
    color: #ff7e5f;
}
.login-container a:hover {
    color: #e66a45;
}
.back-home {
    font-size: 14px;
}
</style>
</head>

<body>

<div class="login-container">
  <h2>Login</h2>

  <?php if ($message): ?>
    <div class="message"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

 <form method="POST" action="">
    <input type="text" name="username" placeholder="Username or Email" 
           value="<?= htmlspecialchars($cookie_username) ?>" required>

    <input type="password" name="password" placeholder="Password" 
           value="<?= htmlspecialchars($cookie_password) ?>" required>

    <label>
      <input type="checkbox" name="remember" <?= $cookie_username ? 'checked' : '' ?>>
      Remember Me
    </label>

    <button type="submit">Login</button>
</form>

<a href="forgot_password.php">🔑 Forgot Password?</a>
<a href="register.php">📝 Register here</a>
<a href="home.php" class="back-home">← Back to Home</a>
</div>

</body>
</html>
