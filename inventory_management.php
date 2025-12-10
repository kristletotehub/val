<?php
session_start();
include 'db.php';

// Only admin
if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? "Administrator";

// ============================
// AUTOMATIC STOCK DEDUCTION AFTER CHECKOUT
// ============================
// Example usage:
if(isset($_POST['deduct_stock'])){
    $order_id = intval($_POST['order_id']);

    // Fetch all order items
    $items = $conn->query("SELECT * FROM order_items WHERE order_id=$order_id");
    while($item = $items->fetch_assoc()){
        $product_id = $item['product_id'] ?? null; // Make sure order_items has product_id
        if($product_id){
            $conn->query("UPDATE products SET quantity = quantity - ".$item['quantity']." WHERE id=$product_id");
        }
    }
    header("Location: inventory_management.php");
    exit;
}

// Fetch products for inventory view
$products = $conn->query("SELECT * FROM products ORDER BY quantity ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Inventory Management</title>
<style>
/* -------------------- DASHBOARD STYLES -------------------- */
body{margin:0;font-family:Arial;background:#f4f6f9;}
.header{position:fixed;top:0;left:0;width:100%;height:60px;background:#34495e;color:white;display:flex;align-items:center;padding:0 20px;z-index:1100;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
.header h1{margin:0 0 0 20px;font-size:20px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.sidebar{width:250px;height:100vh;background:#2c3e50;color:white;position:fixed;left:-250px;top:0;padding-top:60px;transition:left 0.3s;z-index:1000;}
.sidebar.active{left:0;}
.sidebar h2{text-align:center;margin-bottom:30px;font-size:22px;}
.sidebar a{display:block;padding:14px 20px;color:white;text-decoration:none;font-size:16px;border-bottom:1px solid rgba(255,255,255,0.1);}
.sidebar a:hover{background:#34495e;}
.logout-btn{background:#e74c3c;color:white !important;text-align:center;display:block;margin-top:20px;}
.main-content{margin-top:60px;padding:20px;transition:margin-left 0.3s;margin-left:0;}
.main-content.shift{margin-left:250px;}
table{width:100%;background:white;border-collapse:collapse;margin-top:20px;}
table th {
    padding: 8px;
    border: 1px solid #ddd;
    text-align: left;
    background-color: #34495e; /* header background color */
    color: white; /* header text color */
}
table td{padding:12px;border:1px solid #ddd;text-align:left;}
.low-stock{background:#ffe0e0;} /* highlight low stock */
.toggle-btn{cursor:pointer;font-size:28px;color:white;user-select:none;z-index:1200;}
</style>
<script>
function toggleSidebar(){
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('mainContent').classList.toggle('shift');
}
</script>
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
<h2>Inventory Management</h2>
<p>Red rows indicate low-stock items (5 units or less)</p>

<table>
<tr>
<th>ID</th><th>Name</th><th>Category</th><th>Price</th><th>Stock Quantity</th></tr>
<?php
while($prod = $products->fetch_assoc()):
$low_stock = $prod['quantity'] <= 5 ? 'low-stock' : '';
?>
<tr class="<?= $low_stock ?>">
<td><?= $prod['id'] ?></td>
<td><?= htmlspecialchars($prod['name']) ?></td>
<td>
<?php 
$cat_id = $prod['category_id'];
$cat = $conn->query("SELECT name FROM categories WHERE id=$cat_id")->fetch_assoc();
echo htmlspecialchars($cat['name'] ?? '-');
?>
</td>
<td><?= number_format($prod['price'],2) ?></td>
<td><?= $prod['quantity'] ?></td>
</tr>
<?php endwhile; ?>
</table>

</div>
</body>
</html>
