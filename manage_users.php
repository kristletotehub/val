<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? "Administrator";

/* HANDLE POST ACTIONS */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    if (isset($_POST['add_user'])) {
        $fullname = $_POST['fullname'];
        $username = $_POST['username'];
        $email    = $_POST['email'];
        $dob      = $_POST['dob'];
        $address  = $_POST['address'];
        $gender   = $_POST['gender'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $age = (new DateTime($dob))->diff(new DateTime())->y;

        $stmt = $conn->prepare("INSERT INTO users (fullname,username,email,dob,age,address,gender,password,created_at) VALUES (?,?,?,?,?,?,?,?,NOW())");
        $stmt->bind_param("ssssissss", $fullname,$username,$email,$dob,$age,$address,$gender,$password);
        $stmt->execute();
        exit(json_encode(['success'=>true]));
    }

    if (isset($_POST['edit_user'])) {
        $id       = $_POST['id'];
        $fullname = $_POST['fullname'];
        $email    = $_POST['email'];
        $address  = $_POST['address'];
        $gender   = $_POST['gender'];

        $stmt = $conn->prepare("UPDATE users SET fullname=?, email=?, address=?, gender=? WHERE id=?");
        $stmt->bind_param("ssssi", $fullname, $email, $address, $gender, $id);
        $stmt->execute();
        exit(json_encode(['success'=>true]));
    }
}

/* AJAX ACTIONS */
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];
    $id = intval($_GET['id'] ?? 0);

    if ($action == 'delete') {
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        exit(json_encode(['success'=>true]));
    }

    if ($action == 'ban' || $action == 'unban') {
        $status = $action == 'ban' ? 'BANNED' : 'ACTIVE';
        $stmt = $conn->prepare("UPDATE users SET status=? WHERE id=?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        exit(json_encode(['success'=>true,'status'=>$status]));
    }

    if ($action == 'orders') {
        $user_id = $id;
        $orders_res = $conn->query("SELECT * FROM orders WHERE customer_id=$user_id");
        $orders = [];

        while($order = $orders_res->fetch_assoc()){
            $order_id = $order['id'];
            $items_res = $conn->query("SELECT * FROM order_items WHERE order_id=$order_id");
            while($item = $items_res->fetch_assoc()){
                $orders[] = [
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'size' => $item['size'],
                    'price' => $item['price'],
                    'grand_total' => $item['grand_total']
                ];
            }
        }
        exit(json_encode($orders));
    }
}

/* FETCH USERS */
$users = $conn->query("SELECT * FROM users ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard - User Management</title>
<style>
body { margin:0; font-family:Arial,sans-serif; background:#f4f6f9; }
.header { position:fixed; top:0; left:0; width:100%; height:60px; background:#34495e; color:white; display:flex; align-items:center; padding:0 20px; z-index:1100; box-shadow:0 2px 5px rgba(0,0,0,0.1); }
.header h1 { margin:0 0 0 20px; font-size:20px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.sidebar { width:250px; height:100vh; background:#2c3e50; color:white; position:fixed; left:-250px; top:0; padding-top:60px; transition:left 0.3s; z-index:1000; }
.sidebar.active { left:0; }
.sidebar a { display:block; padding:14px 20px; color:white; text-decoration:none; font-size:16px; border-bottom:1px solid rgba(255,255,255,0.1); }
.sidebar a:hover { background:#34495e; }
.logout-btn { background:#e74c3c; color:white !important; text-align:center; display:block; margin-top:20px; }
.main-content { margin-top:60px; padding:20px; transition: margin-left 0.3s; margin-left:0; }
.main-content.shift { margin-left:250px; }
.add-btn { background:#27ae60; color:white; padding:8px 12px; border-radius:5px; margin-bottom:10px; display:inline-block; cursor:pointer; transition:background 0.3s; }
.add-btn:hover { background:#2ecc71; }
table { width:100%; background:white; border-collapse:collapse; margin-top:10px; }
table th {
    padding:10px;
    border:1px solid #ddd;
    text-align:left;
    background-color:#34495e;  /* Blue background */
    color:white;               /* White text */
}

table td { padding:10px; border:1px solid #ddd; text-align:left; }
.btn { padding:4px 8px; color:white; border-radius:4px; text-decoration:none; margin-right:4px; cursor:pointer; font-size:13px; }
.edit { background:#3498db; }
.delete { background:#e74c3c; }
.ban { background:#f39c12; }
.unban { background:#2ecc71; }
.orders-btn { background:#8e44ad; }
.form-box { display:none; max-width:350px; background:white; padding:15px; margin-bottom:15px; border-radius:6px; box-shadow:0 2px 8px rgba(255, 255, 255, 0.15); transition: all 0.3s ease; }
.form-box input, .form-box select, .form-box button { width:90%; margin:5px 0; padding:8px; border-radius:4px; border:1px solid #ccc; }
.form-box button { background:#27ae60; color:white; border:none; cursor:pointer; transition: background 0.3s; }
.form-box button:hover { background:#2ecc71; }
.orders-box { background:white; padding:15px; border-radius:8px; margin-top:20px; box-shadow:0 5px 10px rgba(0,0,0,0.1); display:none; overflow-x:auto; }
.toggle-btn { cursor:pointer; font-size:28px; color:white; user-select:none; z-index:1200; }
</style>
</head>
<body>
<div class="header">
<div class="toggle-btn" onclick="toggleSidebar()">☰</div>
<h1>Luxe Heel Studio Admin Dashboard</h1>
</div>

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

<div class="main-content" id="mainContent">
<h2>User / Account Management</h2>
<span class="add-btn" onclick="toggleAddForm()">+ Add New User</span>

<!-- ADD FORM -->
<div class="form-box" id="addUserForm">
<form id="addForm">
<input type="text" name="fullname" placeholder="Full Name" required>
<input type="text" name="username" placeholder="Username" required>
<input type="email" name="email" placeholder="Email" required>
<input type="date" name="dob" required>
<input type="text" name="address" placeholder="Address" required>
<select name="gender" required>
<option disabled selected>Select Gender</option>
<option>Male</option>
<option>Female</option>
</select>
<input type="password" name="password" placeholder="Password" required>
<button type="submit">Add User</button>
</form>
</div>

<!-- EDIT FORM -->
<div class="form-box" id="editUserForm">
<form id="editForm">
<input type="hidden" name="id" id="edit_id">
<input type="text" name="fullname" id="edit_fullname" placeholder="Full Name" required>
<input type="email" name="email" id="edit_email" placeholder="Email" required>
<input type="text" name="address" id="edit_address" placeholder="Address" required>
<select name="gender" id="edit_gender" required>
<option>Male</option>
<option>Female</option>
</select>
<button type="submit">Update User</button>
</form>
</div>
<input type="text" id="searchInput" placeholder="Search user..." 
style="width:250px;padding:8px;margin-top:10px;margin-bottom:10px;border:1px solid #ccc;border-radius:5px;">

<!-- USERS TABLE -->
<table id="usersTable">
<tr>
<th>ID</th><th>Full Name</th><th>Username</th><th>Email</th><th>Status</th><th>Registered</th><th>Actions</th>
</tr>
<?php while($row=$users->fetch_assoc()): ?>
<tr data-id="<?= $row['id'] ?>">
<td><?= $row['id'] ?></td>
<td><?= htmlspecialchars($row['fullname']) ?></td>
<td><?= htmlspecialchars($row['username']) ?></td>
<td><?= htmlspecialchars($row['email']) ?></td>
<td class="status"><?= $row['status']=='BANNED'?'<span style="color:red;font-weight:bold;">BANNED</span>':'<span style="color:green;font-weight:bold;">ACTIVE</span>' ?></td>
<td><?= $row['created_at'] ?></td>
<td>
<span class="btn edit" onclick="toggleEditForm(<?= $row['id'] ?>,'<?= htmlspecialchars($row['fullname'],ENT_QUOTES) ?>','<?= htmlspecialchars($row['email'],ENT_QUOTES) ?>','<?= htmlspecialchars($row['address'],ENT_QUOTES) ?>','<?= $row['gender'] ?>')">Edit</span>
<span class="btn delete" onclick="deleteUser(<?= $row['id'] ?>)">Delete</span>
<span class="btn <?= $row['status']=='ACTIVE'?'ban':'unban' ?>" onclick="toggleBan(<?= $row['id'] ?>,'<?= $row['status'] ?>')"><?= $row['status']=='ACTIVE'?'Ban':'Unban' ?></span>
<span class="btn orders-btn" onclick="showOrders(<?= $row['id'] ?>)">Orders</span>
</td>
</tr>
<?php endwhile; ?>
</table>

<!-- ORDERS BOX -->
<div class="orders-box" id="ordersBox">
<h3>Orders</h3>
<table id="ordersTable">
<tr>
<th>Product Name</th><th>Quantity</th><th>Size</th><th>Price</th><th>Grand Total</th>
</tr>
</table>

</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('mainContent').classList.toggle('shift');
}

/* ADD FORM TOGGLE */
function toggleAddForm(){
    const addForm = document.getElementById('addUserForm');
    const editForm = document.getElementById('editUserForm');
    editForm.style.display='none';
    addForm.style.display = addForm.style.display==='block'?'none':'block';
}

/* EDIT FORM TOGGLE */
function toggleEditForm(id,fullname,email,address,gender){
    const addForm = document.getElementById('addUserForm');
    const editForm = document.getElementById('editUserForm');
    addForm.style.display='none';
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_fullname').value = fullname;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_address').value = address;
    document.getElementById('edit_gender').value = gender;
    editForm.style.display = editForm.style.display==='block'?'none':'block';
}

/* SUBMIT ADD FORM */
document.getElementById('addForm').onsubmit = function(e){
    e.preventDefault();
    let form = new FormData(this);
    form.append('add_user',true);
    fetch('manage_users.php',{method:'POST',body:form})
    .then(r=>r.json()).then(d=>{ if(d.success) location.reload(); });
}

/* SUBMIT EDIT FORM */
document.getElementById('editForm').onsubmit = function(e){
    e.preventDefault();
    let form = new FormData(this);
    form.append('edit_user',true);
    fetch('manage_users.php',{method:'POST',body:form})
    .then(r=>r.json()).then(d=>{ if(d.success) location.reload(); });
}
// LIVE SEARCH FILTER
document.getElementById("searchInput").addEventListener("keyup", function () {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#usersTable tr:not(:first-child)");

    rows.forEach(row => {
        let text = row.innerText.toLowerCase();
        row.style.display = text.includes(filter) ? "" : "none";
    });
});

/* DELETE USER */
function deleteUser(id){
    if(confirm('Delete this account?')){
        fetch('manage_users.php?action=delete&id='+id)
        .then(r=>r.json()).then(d=>{ if(d.success) location.reload(); });
    }
}

/* BAN/UNBAN USER */
function toggleBan(id,status){
    let action = status=='ACTIVE'?'ban':'unban';
    fetch('manage_users.php?action='+action+'&id='+id)
    .then(r=>r.json()).then(d=>{ if(d.success) location.reload(); });
}

/* ORDERS */
function showOrders(userId){
    fetch('manage_users.php?action=orders&id='+userId)
    .then(r=>r.json())
    .then(data=>{
        let table=document.getElementById('ordersTable');
        table.innerHTML='<tr><th>Product Name</th><th>Quantity</th><th>Size</th><th>Price</th><th>Grand Total</th></tr>';
        data.forEach(item=>{
            let row=table.insertRow();
            row.insertCell(0).innerText=item.product_name;
            row.insertCell(1).innerText=item.quantity;
            row.insertCell(2).innerText=item.size;
            row.insertCell(3).innerText='₱'+parseFloat(item.price).toFixed(2);
            row.insertCell(4).innerText='₱'+parseFloat(item.grand_total).toFixed(2);
        });
        document.getElementById('ordersBox').style.display='block';
    });
}
function hideOrders(){ document.getElementById('ordersBox').style.display='none'; }
</script>
</body>
</html>
