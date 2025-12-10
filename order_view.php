<?php
session_start();
include 'db.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? "Administrator";

// Get order ID from GET
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($order_id <= 0) {
    echo "Invalid order ID.";
    exit;
}

// Fetch order info
$stmt = $conn->prepare("
    SELECT o.id, o.customer_id, o.fullname, o.street, o.barangay, o.province, 
           o.grand_total, o.status, o.order_date, u.fullname AS username
    FROM orders o
    LEFT JOIN users u ON o.customer_id = u.id
    WHERE o.id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();

if (!$order) {
    echo "Order not found.";
    exit;
}

// Fetch order items
$items = $conn->query("
    SELECT * 
    FROM order_items 
    WHERE order_id = $order_id
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Order Details #<?= $order_id ?></title>
<style>
body { margin:0; font-family: Arial, sans-serif; background:#f4f6f9; }
/* HEADER */
.header { position: fixed; top:0; left:0; width:100%; height:60px; background:#34495e; color:white; display:flex; align-items:center; padding:0 20px; z-index:1100; box-shadow:0 2px 5px rgba(0,0,0,0.1); box-sizing:border-box; }
.header h1 { margin:0 0 0 20px; font-size:20px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
/* SIDEBAR */
.sidebar { width:250px; height:100vh; background:#2c3e50; color:white; position:fixed; left:-250px; top:0; padding-top:60px; transition:left 0.3s; z-index:1000; }
.sidebar.active { left:0; }
.sidebar a { display:block; padding:14px 20px; color:white; text-decoration:none; font-size:16px; border-bottom:1px solid rgba(255,255,255,0.1); }
.sidebar a:hover { background:#34495e; }
.main-content { margin-top:60px; padding:20px; transition: margin-left 0.3s; }
.main-content.shift { margin-left:250px; }
/* FLEX CONTAINER FOR TABLES */
.tables-container { display:flex; gap:20px; flex-wrap:wrap; }
/* TABLES */
table { width:100%; max-width:700px; border-collapse:collapse; margin-top:10px; }
th, td { border:1px solid #ddd; padding:8px; text-align:left; }
table thead th { background-color: #34495e; color: white; } /* Header color */
tfoot th { background-color: #34495e; color: white; } /* Grand total color */
button { cursor:pointer; margin-top:2px; padding:4px 6px; }
.toggle-btn { cursor:pointer; font-size:28px; color:white; user-select:none; z-index:1200; }
a { text-decoration:none; color:blue; }
@media screen and (max-width: 1100px) {
    .tables-container { flex-direction: column; }
    table { max-width: 100%; }
}
</style>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <div class="toggle-btn" onclick="toggleSidebar()">☰</div>
    <h1>Welcome, <?= htmlspecialchars($admin_name) ?> 👋</h1>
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
<h2>Order Details #<?= $order_id ?></h2>
<p><a href="orders.php">← Back to Orders</a></p>

<div class="tables-container">
    <!-- CUSTOMER INFO TABLE -->
    <table>
        <thead>
            <tr>
                <th>Field</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Name</td>
                <td><?= htmlspecialchars($order['username'] ?? 'Guest') ?></td>
            </tr>
            <tr>
                <td>Shipping Address</td>
                <td><?= htmlspecialchars($order['street'] . ', ' . $order['barangay'] . ', ' . $order['province']) ?></td>
            </tr>
            <tr>
                <td>Order Date</td>
                <td><?= $order['order_date'] ?></td>
            </tr>
            <tr>
                <td>Status</td>
                <td><?= htmlspecialchars($order['status']) ?></td>
            </tr>
        </tbody>
    </table>

    <!-- ORDER ITEMS TABLE -->
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Size</th>
                <th>Quantity</th>
                <th>Price</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
        <?php 
        while($item = $items->fetch_assoc()):
            $subtotal = $item['price'] * $item['quantity'];
        ?>
            <tr>
                <td><?= htmlspecialchars($item['product_name']) ?></td>
                <td><?= htmlspecialchars($item['size']) ?></td>
                <td><?= $item['quantity'] ?></td>
                <td><?= number_format($item['price'],2) ?></td>
                <td><?= number_format($subtotal,2) ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4" style="text-align:right;">Grand Total:</th>
                <th><?= number_format($order['grand_total'],2) ?></th>
            </tr>
        </tfoot>
    </table>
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
