<?php
session_start();
include 'db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

$admin_name = $_SESSION['admin_name'] ?? "Administrator";

// Change status (dropdown or buttons)
if (isset($_POST['change_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
    $stmt->bind_param("si", $status, $order_id);
    $stmt->execute();
    header("Location: orders.php");
    exit;
}

// Fetch orders
$orders = $conn->query("
    SELECT o.id, o.customer_id, o.fullname, o.street, o.barangay, o.province,
           o.grand_total, o.status, o.order_date,
           u.fullname AS username
    FROM orders o
    LEFT JOIN users u ON o.customer_id = u.id
    ORDER BY o.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Order Management</title>
<style>
body { margin:0; font-family: Arial, sans-serif; background:#f4f6f9; }
/* HEADER */
.header { position: fixed; top:0; left:0; width:100%; height:60px; background:#34495e; color:white; display:flex; align-items:center; padding:0 20px; z-index:1100; box-shadow:0 2px 5px rgba(0,0,0,0.1); box-sizing:border-box; }
.header h1 { margin:0 0 0 20px; font-size:20px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
/* SIDEBAR */
.sidebar { width:250px; height:100vh; background:#2c3e50; color:white; position:fixed; left:-250px; top:0; padding-top:60px; transition:left 0.3s; z-index:1000; }
.sidebar.active { left:0; }
.sidebar h2 { text-align:center; margin-bottom:30px; font-size:22px; }
.sidebar a { display:block; padding:14px 20px; color:white; text-decoration:none; font-size:16px; border-bottom:1px solid rgba(255,255,255,0.1); }
.sidebar a:hover { background:#34495e; }
.main-content { margin-top:60px; padding:20px; transition: margin-left 0.3s; }
.main-content.shift { margin-left:250px; }
table { width:100%; border-collapse:collapse; margin-top:10px; }
th, td { border:1px solid #ddd; padding:8px; text-align:left; }
/* Table header color */
table thead th {
    background-color: #34495e; /* Change this to any color you like */
    color: white;
}
button { cursor:pointer; margin-top:2px; padding:4px 6px; }
.toggle-btn { cursor:pointer; font-size:28px; color:white; user-select:none; z-index:1200; }
a { text-decoration:none; color:blue; }
.status-pending { background-color: #f1c40f; color: #000; padding:4px 6px; border-radius:4px; text-align:center; }
.status-paid { background-color: #2ecc71; color: #fff; padding:4px 6px; border-radius:4px; text-align:center; }
.status-packed { background-color: #3498db; color: #fff; padding:4px 6px; border-radius:4px; text-align:center; }
.status-shipped { background-color: #9b59b6; color: #fff; padding:4px 6px; border-radius:4px; text-align:center; }
.status-delivered { background-color: #16a085; color: #fff; padding:4px 6px; border-radius:4px; text-align:center; }
.status-cancelled { background-color: #e74c3c; color: #fff; padding:4px 6px; border-radius:4px; text-align:center; }
/* Buttons for actions */
button.approve { background-color: #2ecc71; color: white; border: none; border-radius: 4px; padding: 4px 8px; margin-right: 2px; }
button.reject { background-color: #e74c3c; color: white; border: none; border-radius: 4px; padding: 4px 8px; margin-right: 2px; }
button.update { background-color: #3498db; color: white; border: none; border-radius: 4px; padding: 4px 8px; margin-left: 4px; }

/* Status dropdown */
select[name="status"] {
    padding: 4px 6px;
    border-radius: 4px;
    border: 1px solid #ccc;
}

/* Optional: hover effects */
button.approve:hover { background-color: #27ae60; }
button.reject:hover { background-color: #c0392b; }
button.update:hover { background-color: #2980b9; }
button.view-details { 
    background-color: #f39c12; /* Orange */
    color: white; 
    border: none; 
    border-radius: 4px; 
    padding: 4px 8px; 
    margin-left: 4px; 
    cursor: pointer; 
}
button.view-details:hover { background-color: #e67e22; }


</style>

</head>
<body>

<!-- HEADER -->
<div class="header">
    <div class="toggle-btn" onclick="toggleSidebar()">☰</div>
    <h1>Luxe Heel Studio Admin Dashboard</h1>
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
<h2>Order Management</h2>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Address</th>
            <th>Total</th>
            <th>Status</th>
            <th>Date</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
<?php while($o = $orders->fetch_assoc()): ?>
    <tr>
        <td><?= $o['id'] ?></td>
        <td><?= htmlspecialchars($o['username'] ?? 'Guest') ?></td>
        <td><?= htmlspecialchars($o['street'] . ', ' . $o['barangay'] . ', ' . $o['province']) ?></td>
        <td><?= number_format($o['grand_total'],2) ?></td>
        <td>
    <span class="status-<?= strtolower($o['status']) ?>">
        <?= htmlspecialchars(ucfirst($o['status'])) ?>
    </span>
</td>

        <td><?= $o['order_date'] ?></td>
        <td>
            
            <?php if($o['status']=='pending'): ?>
<form method="post" style="display:inline-block">
    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
    <input type="hidden" name="status" value="paid">
    <button type="submit" name="change_status" class="approve">Approve</button>
</form>
<form method="post" style="display:inline-block">
    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
    <input type="hidden" name="status" value="cancelled">
    <button type="submit" name="change_status" class="reject">Reject</button>
</form>
<?php endif; ?>
<form method="post" style="display:inline-block">
    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
    <select name="status">
        <option <?= $o['status']=='pending'?'selected':'' ?> value="pending">pending</option>
        <option <?= $o['status']=='paid'?'selected':'' ?> value="paid">paid</option>
        <option <?= $o['status']=='packed'?'selected':'' ?> value="packed">packed</option>
        <option <?= $o['status']=='shipped'?'selected':'' ?> value="shipped">shipped</option>
        <option <?= $o['status']=='delivered'?'selected':'' ?> value="delivered">delivered</option>
        <option <?= $o['status']=='cancelled'?'selected':'' ?> value="cancelled">cancelled</option>
    </select>
    <button type="submit" name="change_status" class="update">Update</button>
    <button type="button" class="view-details" onclick="window.location='order_view.php?id=<?= $o['id'] ?>'">View Details</button>
</form>


        </td>
    </tr>
<?php endwhile; ?>
    </tbody>
</table>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('mainContent').classList.toggle('shift');
}
</script>

</body>
</html>
