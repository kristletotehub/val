<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? "Administrator";

// Set PHP timezone to Philippines
date_default_timezone_set('Asia/Manila');
$conn->query("SET time_zone = '+08:00'");

// Initialize
$query = false;
$grand_total_all = 0;
$chart_data = []; 

if(isset($_GET['filter'])){
    $where = "1"; 

    switch($_GET['filter']){
        case 'daily': 
            $where = "DATE(o.order_date) = CURDATE()"; 
            break;
        case 'weekly': 
            $where = "YEARWEEK(o.order_date,1) = YEARWEEK(CURDATE(),1)";
            break;
        case 'monthly': 
            $where = "MONTH(o.order_date) = MONTH(CURDATE()) AND YEAR(o.order_date) = YEAR(CURDATE())"; 
            break;
        case 'monthyear':
            $month = intval($_GET['month']);
            $year = intval($_GET['year']);
            if($month>0 && $year>0){
                $where = "MONTH(o.order_date) = $month AND YEAR(o.order_date) = $year";
            }
            break;
        case 'range':
            $start = $_GET['start'];
            $end = $_GET['end'];
            if(!empty($start) && !empty($end)){
                $where = "DATE(o.order_date) BETWEEN '$start' AND '$end'";
            }
            break;
    }

    $query = $conn->query("
        SELECT 
            oi.order_id,
            oi.product_name AS product,
            oi.size,
            oi.quantity,
            oi.price,
            oi.grand_total AS subtotal,
            o.fullname AS customer,
            o.order_date
        FROM order_items oi
        INNER JOIN orders o ON oi.order_id = o.id
        WHERE $where
        ORDER BY oi.order_id
    ");

    if($query && $query->num_rows > 0){
        $chart_data_temp = [];
        while($row = $query->fetch_assoc()){
            $day = date("Y-m-d", strtotime($row['order_date']));
            $chart_data_temp[$day] = ($chart_data_temp[$day] ?? 0) + $row['subtotal'];
        }
        $query->data_seek(0);
        ksort($chart_data_temp);
        $chart_data = $chart_data_temp;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sales Report</title>

<style>
body { margin:0; font-family:Arial,sans-serif; background:#f4f6f9; }

/* HEADER */
.header {
    position: fixed; top:0; left:0; width:100%; height:60px;
    background:#34495e; color:white; display:flex; align-items:center; padding:0 20px;
    z-index:1100; box-shadow:0 2px 5px rgba(0,0,0,0.1); box-sizing:border-box;
}
.header h1 { margin:0 0 0 20px; font-size:20px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

/* SIDEBAR */
.sidebar {
    width:250px; height:100vh; background:#2c3e50; color:white;
    position:fixed; left:-250px; top:0; padding-top:60px; transition:left 0.3s; z-index:1000;
}
.sidebar.active { left:0; }
.sidebar a { display:block; padding:14px 20px; color:white; text-decoration:none; font-size:16px; border-bottom:1px solid rgba(255,255,255,0.1); }
.sidebar a:hover { background:#34495e; }
.sidebar .logout-btn { background:#e74c3c; text-align:center; }
.sidebar .logout-btn:hover { background:#c0392b; }

/* MAIN CONTENT */
.main-content { margin-top:60px; padding:20px; transition: margin-left 0.3s; }
.main-content.shift { margin-left:250px; }

/* CARD */
.card { background:white; padding:20px; border-radius:8px; box-shadow:0 4px 10px rgba(0,0,0,0.1); margin-bottom:30px; }

/* FILTERS */
.filter-buttons { text-align:center; margin-bottom:20px; }
.filter-buttons button { padding:10px 20px; margin:5px; border:none; border-radius:6px; cursor:pointer; color:white; font-size:16px; }
.daily { background:#007bff; } .weekly { background:#ffa500; } .monthly { background:#6a5acd; }
.filter-box { display:flex; gap:10px; justify-content:center; margin-bottom:25px; flex-wrap:wrap; }
select,input[type=date] { padding:10px; font-size:14px; border-radius:5px; border:1px solid #ccc; }
.custom-btn { background:#6a5acd; padding:10px 20px; color:white; border-radius:6px; border:none; cursor:pointer; }

/* TABLE */
table { width:100%; border-collapse:collapse; margin-top:10px; background:white; border-radius:8px; overflow:hidden; }
th,td { border:1px solid #ddd; padding:12px; text-align:center; }
th { background:#34495e; color:white; font-weight:bold; }
.print-btn { display:inline-block; margin-bottom:10px; background:#28a745; padding:10px 20px; border-radius:6px; color:white; text-decoration:none; }
.print-btn:hover { background:#218838; }
.no-orders { text-align:center; font-weight:bold; font-size:18px; margin-top:30px; color:#555; }
#chart-container { width:100%; margin-top:50px; }

/* SIDEBAR TOGGLE */
.toggle-btn { cursor:pointer; font-size:28px; color:white; user-select:none; z-index:1200; }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

<div class="card">
<h1 style="text-align:center; margin-bottom:20px;">📊 Sales Report</h1>

<!-- Filters -->
<div class="filter-buttons">
    <a href="?filter=daily"><button class="daily">Daily</button></a>
    <a href="?filter=weekly"><button class="weekly">Weekly</button></a>
    <a href="?filter=monthly"><button class="monthly">Monthly</button></a>
</div>

<form method="GET" class="filter-box">
    <input type="hidden" name="filter" value="monthyear">
    <select name="month" required>
        <option value="">--Select Month--</option>
        <?php for($m=1;$m<=12;$m++): ?>
            <option value="<?= $m ?>"><?= date("F", mktime(0,0,0,$m,1)) ?></option>
        <?php endfor; ?>
    </select>

    <select name="year" required>
        <option value="">--Select Year--</option>
        <?php for($y=2020;$y<=2030;$y++): ?>
            <option><?= $y ?></option>
        <?php endfor; ?>
    </select>

    <button class="custom-btn">Filter Month/Year</button>
</form>

<form method="GET" class="filter-box">
    <input type="hidden" name="filter" value="range">
    <input type="date" name="start" required>
    <input type="date" name="end" required>
    <button class="custom-btn">Custom Range</button>
</form>

<!-- Print Button Above Table -->
<a href="#" class="print-btn" onclick="window.print()">Print Report</a>

<?php if($query && $query->num_rows > 0): ?>
<div style="overflow-x:auto; margin-top:10px;">
<table>
<tr>
    <th>Order Date</th>
    <th>Customer</th>
    <th>Product</th>
    <th>Size</th>
    <th>Quantity</th>
    <th>Price (₱)</th>
    <th>Subtotal (₱)</th>
</tr>

<?php 
$prev_order = 0;
while($row = $query->fetch_assoc()):
    if($prev_order != $row['order_id']){
        if($prev_order != 0){
            echo '<tr style="font-weight:bold; background:#f0f0f0;">
                    <td colspan="5" style="text-align:right;">Order Total:</td>
                    <td colspan="2">₱'.number_format($order_total,2).'</td>
                  </tr>';
        }
        $prev_order = $row['order_id'];
        $order_total = 0;
    }

    $order_total += $row['subtotal'];
    $grand_total_all += $row['subtotal'];
?>
<tr>
    <td><?= date("Y-m-d H:i", strtotime($row['order_date'])) ?></td>
    <td><?= htmlspecialchars($row['customer']) ?></td>
    <td><?= htmlspecialchars($row['product']) ?></td>
    <td><?= htmlspecialchars($row['size']) ?></td>
    <td><?= number_format($row['quantity'],0) ?></td>
    <td><?= number_format($row['price'],2) ?></td>
    <td><?= number_format($row['subtotal'],2) ?></td>
</tr>
<?php endwhile; ?>

<tr style="font-weight:bold; background:#f0f0f0;">
    <td colspan="5" style="text-align:right;">Order Total:</td>
    <td colspan="2">₱<?= number_format($order_total,2) ?></td>
</tr>

<tr style="font-weight:bold; background:#dcdcdc;">
    <td colspan="5" style="text-align:right;">Grand Total:</td>
    <td colspan="2">₱<?= number_format($grand_total_all,2) ?></td>
</tr>

</table>
</div>

<div id="chart-container">
    <canvas id="salesChart"></canvas>
</div>

<script>
const ctx = document.getElementById('salesChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_keys($chart_data)) ?>,
        datasets: [{
            label: 'Total Sales (₱) per Day',
            data: <?= json_encode(array_values($chart_data)) ?>,
            backgroundColor: 'rgba(75, 192, 192, 0.7)',
            borderColor: 'rgba(75, 192, 192, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive:true,
        plugins:{ legend:{ display:false }, title:{ display:true, text:'Sales Per Day' } },
        scales:{ y:{ beginAtZero:true, ticks:{ callback:value=>'₱'+value } } }
    }
});
</script>

<?php else: ?>
<p class="no-orders">No orders found.</p>
<?php endif; ?>

</div> <!-- End card -->

</div> <!-- End main-content -->

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('mainContent').classList.toggle('shift');
}
</script>

</body>
</html>
