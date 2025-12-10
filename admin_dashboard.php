<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin = $_SESSION['admin'] ?? "Admin";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard</title>
<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
}

/* HEADER */
.header {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 60px;
    background: #34495e;
    color: white;
    display: flex;
    align-items: center;
    padding: 0 20px;
    z-index: 1100;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    box-sizing: border-box;
}

.header h1 {
    margin: 0 0 0 20px; /* space from toggle */
    font-size: 20px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    height: 100vh;
    background: #2c3e50;
    color: white;
    position: fixed;
    left: -250px; /* hidden initially */
    top: 0;
    padding-top: 60px; /* space for header */
    transition: left 0.3s;
    z-index: 1000;
}

.sidebar.active {
    left: 0;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 30px;
    font-size: 22px;
}

.sidebar a {
    display: block;
    padding: 14px 20px;
    color: white;
    text-decoration: none;
    font-size: 16px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar a:hover {
    background: #34495e;
}

/* MAIN CONTENT */
.main-content {
    margin-top: 60px;
    padding: 20px;
    transition: margin-left 0.3s;
}

.main-content.shift {
    margin-left: 250px;
}

.card-container {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(250px,1fr));
    gap: 20px;
}

.card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    text-align: center;
}

.card h3 {
    margin: 10px 0;
}

.logout-btn {
    background: #2c3e50;
    color: white !important;
    text-align: center;
}
.logout-btn:hover {
    background: #2c3e50 !important;
}

/* SIDEBAR TOGGLE BUTTON */
.toggle-btn {
    cursor: pointer;
    font-size: 28px;
    color: white;
    user-select: none;
    z-index: 1200;
}
</style>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <div class="toggle-btn" onclick="toggleSidebar()">☰</div>
    <h1>Welcome, <?= htmlspecialchars($admin) ?> !</h1>
</div>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    
    <a href="admin_dashboard.php">🏠 Dashboard</a>
    <a href="manage_users.php">👤 User / Account Management</a>
    <a href="manage_products.php">📦 Product Management</a>
    <a href="manage_categories.php">👠 Categories Management</a>
    <a href="inventory_management.php">📊 Inventory Management</a>
    <a href="orders.php">🧾 Order Management</a>
    <a href="salesreport.php">📈 Sales and Reports</a>
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
</div>

<!-- MAIN CONTENT -->
<div class="main-content" id="mainContent">
    <p>Use the sidebar to manage the system tools.</p>

    <div class="card-container">
        <div class="card">
            <h3>👤 Users</h3>
            <p>Manage registered accounts</p>
        </div>
        <div class="card">
            <h3>📦 Products</h3>
            <p>Manage store products</p>
        </div>
        <div class="card">
            <h3>📊 Inventory</h3>
            <p>Track product stock</p>
        </div>
        <div class="card">
            <h3>🧾 Orders</h3>
            <p>Review customer orders</p>
        </div>
        <div class="card">
            <h3>📈 Sales Reports</h3>
            <p>View analytics & sales summary</p>
        </div>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('mainContent').classList.toggle('shift');
}
</script>

</body>
</html>
