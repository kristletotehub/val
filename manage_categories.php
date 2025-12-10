<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? "Administrator";

/* ==============================
   ADD CATEGORY
============================== */
if(isset($_POST['add_category'])){
    $cat_name = $_POST['category_name'];
    $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
    $stmt->bind_param("s", $cat_name);
    $stmt->execute();
    header("Location: manage_categories.php");
    exit;
}

/* ==============================
   AJAX EDIT CATEGORY
============================== */
if(isset($_POST['ajax_edit_category'])){
    $id = intval($_POST['id']);
    $name = $_POST['name'];
    $stmt = $conn->prepare("UPDATE categories SET name=? WHERE id=?");
    $stmt->bind_param("si", $name, $id);
    $stmt->execute();
    echo json_encode(['id'=>$id,'name'=>$name]);
    exit;
}

/* ==============================
   DELETE CATEGORY
============================== */
if(isset($_GET['delete_category'])){
    $id = intval($_GET['delete_category']);
    $conn->query("DELETE FROM categories WHERE id=$id");
    header("Location: manage_categories.php");
    exit;
}

// Fetch categories
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard - Category Management</title>
<style>
/* --- KEEP CSS FROM PRODUCTS FILE --- */
body{margin:0;font-family:Arial,sans-serif;background:#f4f6f9;}
.header{position:fixed;top:0;left:0;width:100%;height:60px;background:#34495e;color:white;display:flex;align-items:center;padding:0 20px;z-index:1100;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
.header h1{margin:0 0 0 20px;font-size:20px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.sidebar{width:250px;height:100vh;background:#2c3e50;color:white;position:fixed;left:-250px;top:0;padding-top:60px;transition:left 0.3s;z-index:1000;}
.sidebar.active{left:0;}
.sidebar a{display:block;padding:14px 20px;color:white;text-decoration:none;font-size:16px;border-bottom:1px solid rgba(255,255,255,0.1);}
.sidebar a:hover{background:#34495e;}
.logout-btn{background:#e74c3c;color:white !important;text-align:center;display:block;margin-top:20px;}
.main-content{margin-top:60px;padding:20px;transition:margin-left 0.3s;margin-left:0;}
.main-content.shift{margin-left:250px;}
table{width:100%;background:white;border-collapse:collapse;margin-top:10px;font-size:14px;}
table th { padding: 8px; border: 1px solid #ddd; text-align: left; background-color: #34495e; color: white;}
table td{padding:8px;border:1px solid #ddd;text-align:left;}
.btn {padding: 5px 10px;color: white;text-decoration: none;border-radius: 4px;cursor: pointer;border: none;}
.edit{background:#3498db;}
.delete{background:#e74c3c;}
.add-btn{background:#27ae60;color:white;padding:6px 12px;margin-bottom:10px;border:none;border-radius:4px;cursor:pointer;margin-top:10px;}
.form-box{background:white;padding:15px;width:400px;margin:10px 0;border-radius:8px;box-shadow:0 5px 15px rgba(0,0,0,0.2);}
.form-box input{width:90%;padding:6px;margin:4px 0;font-size:14px;}
.hidden{display:none;}
.toggle-btn{cursor:pointer;font-size:28px;color:white;user-select:none;z-index:1200;}
</style>
<script>
    function liveSearchCategories() {
    var input = document.getElementById("categorySearch");
    var filter = input.value.toLowerCase();
    var table = document.querySelector("table");
    var tr = table.getElementsByTagName("tr");

    for (var i = 1; i < tr.length; i++) { // skip header row
        var tdId = tr[i].getElementsByTagName("td")[0];
        var tdName = tr[i].getElementsByTagName("td")[1];
        if (tdId && tdName) {
            var txtValue = tdId.textContent + " " + tdName.getElementsByTagName('input')[0].value;
            tr[i].style.display = txtValue.toLowerCase().indexOf(filter) > -1 ? "" : "none";
        }
    }
}

function toggleSidebar(){document.getElementById('sidebar').classList.toggle('active');document.getElementById('mainContent').classList.toggle('shift');}
function updateCategory(id){
    var name=document.getElementById('cat-name-'+id).value;
    var formData=new FormData();
    formData.append('ajax_edit_category',1);
    formData.append('id',id);
    formData.append('name',name);
    fetch('manage_categories.php',{method:'POST',body:formData})
    .then(res=>res.json())
    .then(data=>{document.getElementById('cat-name-'+data.id).value=data.name; alert('Category updated successfully!');})
    .catch(err=>console.error(err));
}
</script>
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
<h2>Category Management</h2>
<button class="add-btn" onclick="document.getElementById('add-category-form').style.display=document.getElementById('add-category-form').style.display==='block'?'none':'block'">+ Add Category</button>
<div id="add-category-form" class="form-box hidden">
    <h3>Add Category</h3>
    <form method="POST">
        <input type="text" name="category_name" placeholder="New Category Name" required>
        <button type="submit" name="add_category">Add Category</button>
    </form>
</div>
<input type="text" id="categorySearch" placeholder="Search categories..." 
       style="padding:4px;width:15%;margin-bottom:10px;" onkeyup="liveSearchCategories()">
<table>
<tr><th>ID</th><th>Name</th><th>Actions</th></tr>
<?php while($cat=$categories->fetch_assoc()): ?>
<tr>
    <td><?= $cat['id'] ?></td>
    <td><input type="text" value="<?= htmlspecialchars($cat['name']) ?>" id="cat-name-<?= $cat['id'] ?>" style="margin-right:5px;"></td>
    <td>
        <button class="btn edit" onclick="updateCategory(<?= $cat['id'] ?>)">Update</button>
        <a class="btn delete" href="manage_categories.php?delete_category=<?= $cat['id'] ?>" onclick="return confirm('Delete this category?')">Delete</a>
    </td>
</tr>
<?php endwhile; ?>
</table>
</div>
</body>
</html>
