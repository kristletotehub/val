<?php
session_start();
include 'db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $dob      = trim($_POST['dob']);
    $address  = trim($_POST['address']);
    $gender   = trim($_POST['gender']);
    $password = trim($_POST['password']);
    $confirm  = trim($_POST['confirm_password']);

    // Calculate age from DOB
    $birthDate = new DateTime($dob);
    $today = new DateTime();
    $age = $today->diff($birthDate)->y;

    // Validate password matching
    if ($password !== $confirm) {
        $message = "Passwords do not match.";
    } else {

        // Check if username or email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "Username or Email is already taken.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user
            $query = $conn->prepare("INSERT INTO users (fullname, username, email, dob, age, address, gender, password) 
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $query->bind_param("ssssisss", $fullname, $username, $email, $dob, $age, $address, $gender, $hashed_password);

            if ($query->execute()) {
    echo "<script>
        alert('Registration successful! Welcome, $fullname');
        window.location.href = 'login.php';
    </script>";
    exit;
} else {
    $message = "Registration failed. Try again.";
}

        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register | Sandal Haven</title>

<style>
body {
    font-family: Arial;
    background: #f0f2f5;
    margin: 0;
    padding: 0;
}
.register-container {
    max-width: 450px;
    margin: 70px auto;
    padding: 30px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 6px 15px rgba(0,0,0,0.1);
}
h2 {
    text-align: center;
    color: #333;
}
input, select {
    width: 100%;
    padding: 12px;
    margin: 8px 0;
    border: 1px solid #ff7e5f;
    border-radius: 5px;
    font-size: 16px;
}
button {
    width: 100%;
    padding: 12px;
    background: #ff7e5f;
    border: none;
    color: white;
    border-radius: 5px;
    font-size: 16px;
    cursor: pointer;
}
button:hover {
    background: #e66a45;
}
.message {
    background: #ffe0e0;
    padding: 10px;
    border-radius: 5px;
    color: #d8000c;
    margin-bottom: 10px;
    text-align: center;
}
a {
    display: block;
    text-align: center;
    margin-top: 10px;
    color: #ff7e5f;
}
</style>
</head>

<body>

<div class="register-container">
    <h2>Create Your Account</h2>

    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="fullname" placeholder="Full Name" required>
        <input type="text" name="username" placeholder="Username" required>

        <input type="email" name="email" placeholder="Email Address" required>
        
        <input type="date" name="dob" required>
        <input type="text" name="address" placeholder="House Address" required>

        <select name="gender" required>
            <option value="" disabled selected>Select Gender</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            <option value="Prefer not to say">Prefer not to say</option>
        </select>

        <input type="password" name="password" placeholder="Password" required>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required>

        <button type="submit">Register</button>
    </form>

    <a href="login.php">Already have an account? Login</a>
</div>

</body>
</html>
