<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) die("Missing user ID");
$id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) die("User not found");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $gender = trim($_POST['gender']);
    $address = trim($_POST['address']);

    $up = $conn->prepare("
        UPDATE users SET fullname=?, username=?, email=?, gender=?, address=? WHERE id=?
    ");
    $up->bind_param("sssssi", $fullname, $username, $email, $gender, $address, $id);
    $up->execute();

    header("Location: manage_users.php");
    exit;
}
?>

<!doctype html>
<html>
<head>
<title>Edit User</title>
<style>
body{font-family:Arial;padding:18px}
label{display:block;margin:6px 0}
</style>
</head>
<body>

<h2>Edit User</h2>
<a href="manage_users.php">← Back</a>

<form method="post">

<label>Full Name:
    <input name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" required>
</label>

<label>Username:
    <input name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
</label>

<label>Email:
    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
</label>

<label>Gender:
    <select name="gender">
        <option <?= $user['gender']=="Male"?"selected":"" ?>>Male</option>
        <option <?= $user['gender']=="Female"?"selected":"" ?>>Female</option>
    </select>
</label>

<label>Address:
    <textarea name="address" rows="3"><?= htmlspecialchars($user['address']) ?></textarea>
</label>

<button type="submit">Save Changes</button>

</form>

</body>
</html>
