<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? "Administrator";

/* ==============================
   ADD PRODUCT
============================== */
if(isset($_POST['add_product'])){
    $name = $_POST['name'];
    $description = $_POST['description'];
    $category_id = (int)$_POST['category_id'];
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];

    /* --- NEW --- */
    $discount = isset($_POST['discount']) ? intval($_POST['discount']) : 0;
    $sale_price = ($discount > 0) ? round($price - (($discount / 100) * $price), 2) : $price;

    $image = '';
    if(isset($_FILES['image']) && $_FILES['image']['error']==0){
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $image = 'uploads/'.uniqid().'.'.$ext;
        move_uploaded_file($_FILES['image']['tmp_name'], $image);
    }

    /* UPDATED INSERT (includes sale_price, discount) */
    $stmt = $conn->prepare("INSERT INTO products (name, description, category_id, price, sale_price, discount, quantity, image) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssiddiis", $name, $description, $category_id, $price, $sale_price, $discount, $quantity, $image);
    $stmt->execute();
    header("Location: manage_products.php");
    exit;
}

/* ==============================
   AJAX EDIT PRODUCT
   Receives form-data with ajax_edit_product=1
   We will accept optional image upload
============================== */
if(isset($_POST['ajax_edit_product'])){
    $id = intval($_POST['id']);
    $name = $_POST['name'];
    $description = $_POST['description'];
    $category_id = (int)$_POST['category_id'];
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];
    $discount = isset($_POST['discount']) ? intval($_POST['discount']) : 0;
    $sale_price = ($discount > 0) ? round($price - (($discount / 100) * $price), 2) : $price;

    $image_sql = "";
    $image = null;
    if(isset($_FILES['image']) && $_FILES['image']['error']==0){
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $image = 'uploads/'.uniqid().'.'.$ext;
        move_uploaded_file($_FILES['image']['tmp_name'], $image);
        // we will include image in update
        $stmt = $conn->prepare("UPDATE products SET name=?, description=?, category_id=?, price=?, sale_price=?, discount=?, quantity=?, image=? WHERE id=?");
        $stmt->bind_param("ssiddiisi", $name, $description, $category_id, $price, $sale_price, $discount, $quantity, $image, $id);
        $stmt->execute();
    } else {
        // no image uploaded
        $stmt = $conn->prepare("UPDATE products SET name=?, description=?, category_id=?, price=?, sale_price=?, discount=?, quantity=? WHERE id=?");
        $stmt->bind_param("ssiddiii", $name, $description, $category_id, $price, $sale_price, $discount, $quantity, $id);
        $stmt->execute();
    }

    $res = $conn->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.id=$id");
    $prod = $res->fetch_assoc();

    echo json_encode([
        'id'=>$prod['id'],
        'name'=>$prod['name'],
        'description'=>$prod['description'],
        'category_name'=>$prod['category_name'],
        'price'=>number_format($prod['price'],2),
        'sale_price'=>number_format($prod['sale_price'],2),
        'discount'=> (int)$prod['discount'],
        'quantity'=>$prod['quantity'],
        'image'=>$prod['image']
    ]);
    exit;
}

/* ==============================
   DELETE PRODUCT
============================== */
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM products WHERE id=$id");
    header("Location: manage_products.php");
    exit;
}

// Fetch products & categories
$products = $conn->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id ORDER BY p.id DESC");
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard - Product Management</title>
<style>
/* --- KEEP ALL YOUR CSS FROM ORIGINAL FILE --- */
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
.form-box{background:white;padding:15px;width:420px;margin:10px 0;border-radius:8px;box-shadow:0 5px 15px rgba(0,0,0,0.2);}
.form-box input, .form-box select, .form-box textarea{width:90%;padding:6px;margin:4px 0;font-size:14px;}
.form-box button{width:100%;padding:8px;background:#27ae60;border:none;color:white;margin-top:5px;font-size:14px;cursor:pointer;}
.hidden{display:none;}
img{max-width:50px;}
.toggle-btn{cursor:pointer;font-size:28px;color:white;user-select:none;z-index:1200;}
.section-btn{background:#2980b9;color:white;padding:8px 15px;border:none;border-radius:4px;margin-right:10px;cursor:pointer;}

/* small badge styles */
.sale-badge {display:inline-block;padding:3px 6px;background:#e74c3c;color:white;border-radius:4px;font-weight:bold;font-size:12px;}
.price-original {text-decoration:line-through;color:gray;font-size:13px;}
.price-sale {color:green;font-weight:bold;font-size:14px;}
</style>
<script>
// --- KEEP YOUR JS FROM ORIGINAL FILE PLUS EXTENSIONS --- 
function liveSearch() {
    var input = document.getElementById("productSearch");
    var filter = input.value.toLowerCase();
    var table = document.querySelector("table");
    var tr = table.getElementsByTagName("tr");

    for (var i = 1; i < tr.length; i++) { // skip header row
        var tdName = tr[i].getElementsByClassName("name")[0];
        var tdDesc = tr[i].getElementsByClassName("description")[0];
        var tdCat = tr[i].getElementsByClassName("category")[0];
        if (tdName && tdDesc && tdCat) {
            var txtValue = tdName.textContent + " " + tdDesc.textContent + " " + tdCat.textContent;
            tr[i].style.display = txtValue.toLowerCase().indexOf(filter) > -1 ? "" : "none";
        }
    }
}

function toggleSidebar(){document.getElementById('sidebar').classList.toggle('active');document.getElementById('mainContent').classList.toggle('shift');}
function toggleAddProduct(){var addForm=document.getElementById('add-product-form');addForm.style.display=(addForm.style.display==='block'?'none':'block');}
function toggleEditProduct(id, prod){
    var addForm = document.getElementById('add-product-form'); if(addForm.style.display==='block'){ addForm.style.display='none'; }
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = prod.name || '';
    document.getElementById('edit_description').value = prod.description || '';
    document.getElementById('edit_category_id').value = prod.category_id || '';
    document.getElementById('edit_price').value = prod.price || '';
    document.getElementById('edit_quantity').value = prod.quantity || '';
    document.getElementById('edit_discount').value = prod.discount || 0;
    // update sale preview
    updateSalePreview('edit');
    document.getElementById('edit-product-form').style.display = 'block';
    document.getElementById('edit-product-form').scrollIntoView({behavior:"smooth"});
}

/* saveChanges uses ajax to post the edit form */
function saveChanges(){
    var form = document.getElementById('editForm');
    var formData = new FormData(form); formData.append('ajax_edit_product',1);
    fetch('manage_products.php',{method:'POST',body:formData})
    .then(res=>res.json())
    .then(data=>{
        var row=document.getElementById('row-'+data.id);
        row.querySelector('.name').innerText=data.name;
        row.querySelector('.description').innerText=data.description;
        row.querySelector('.category').innerText=data.category_name;
        row.querySelector('.quantity').innerText=data.quantity;

        // update image cell if available
        if(data.image){
            row.querySelector('.img').innerHTML='<img src="'+data.image+'">';
        }

        // update price cell (handle sale badge)
        var priceCell = row.querySelector('.price');
        if(parseInt(data.discount) > 0){
            priceCell.innerHTML = '<span class="sale-badge">SALE ' + parseInt(data.discount) + '% OFF</span><br>'
                + '<span class="price-original">₱' + data.price + '</span><br>'
                + '<span class="price-sale">₱' + data.sale_price + '</span>';
        } else {
            priceCell.innerHTML = '₱' + data.price;
        }

        document.getElementById('edit-product-form').style.display='none';
    }).catch(err=>console.error(err));
    return false;
}

/* Live preview for sale price in add/edit forms */
function updateSalePreview(which){
    var priceEl = document.getElementById((which==='add'?'add_price':'edit_price'));
    var discountEl = document.getElementById((which==='add'?'add_discount':'edit_discount'));
    var previewEl = document.getElementById((which==='add'?'add_sale_preview':'edit_sale_preview'));
    var price = parseFloat(priceEl.value) || 0;
    var discount = parseInt(discountEl.value) || 0;
    if(discount > 0 && price > 0){
        var sale = (price - ((discount/100)*price));
        sale = Math.round(sale*100)/100;
        previewEl.innerHTML = '<span class="sale-badge">SALE '+discount+'% OFF</span> &nbsp; <span class="price-original">₱'+price.toFixed(2)+'</span> &nbsp; <span class="price-sale">₱'+sale.toFixed(2)+'</span>';
    } else {
        previewEl.innerHTML = '';
    }
}

/* Attach listeners after DOM loads */
document.addEventListener('DOMContentLoaded', function(){
    var addDiscount = document.querySelector('input[name="discount"]');
    var addPrice = document.querySelector('input[name="price"]');
    if(addDiscount && addPrice){
        addDiscount.setAttribute('id','add_discount');
        addPrice.setAttribute('id','add_price');
        addDiscount.addEventListener('input', function(){ updateSalePreview('add'); });
        addPrice.addEventListener('input', function(){ updateSalePreview('add'); });
    }

    var editDiscount = document.querySelector('input[name="edit_discount"]');
    var editPrice = document.querySelector('input[name="price"]#edit_price') || null;
    // we already set IDs for edit form below; but ensure listeners
    var ePrice = document.getElementById('edit_price');
    var eDiscount = document.getElementById('edit_discount');
    if(ePrice && eDiscount){
        ePrice.addEventListener('input', function(){ updateSalePreview('edit'); });
        eDiscount.addEventListener('input', function(){ updateSalePreview('edit'); });
    }
});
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
<h2>Product Management</h2>
<button class="add-btn" onclick="toggleAddProduct()">+ Add New Product</button>
<input type="text" id="productSearch" placeholder="Search products..." style="padding:4px;width:15%;margin-bottom:10px;" onkeyup="liveSearch()">


<div id="add-product-form" class="form-box hidden">
    <h3>Add Product</h3>
    <form method="POST" enctype="multipart/form-data">
        <input type="text" name="name" placeholder="Product Name" required>
        <textarea name="description" placeholder="Description" required></textarea>
        <select name="category_id" required>
            <option disabled selected>Select Category</option>
            <?php $categories->data_seek(0); while($cat=$categories->fetch_assoc()): ?>
                <option value="<?= $cat['id'] ?>"><?= $cat['name'] ?></option>
            <?php endwhile; ?>
        </select>
        <input type="number" name="price" id="add_price" placeholder="Price" required step="0.01">
        <!-- only discount input on the adding form -->
        <input type="number" name="discount" id="add_discount" placeholder="Discount % (optional)" min="0" max="100">
        <div id="add_sale_preview" style="margin:6px 0;"></div>
        <input type="number" name="quantity" placeholder="Stock Quantity" required>
        <label>Upload Image:</label>
        <input type="file" name="image" accept="image/*">
        <button type="submit" name="add_product">Add Product</button>
    </form>
</div>

<div id="edit-product-form" class="form-box hidden">
    <h3>Edit Product</h3>
    <form id="editForm" onsubmit="return saveChanges();" enctype="multipart/form-data">
        <input type="hidden" name="id" id="edit_id">
        <input type="text" name="name" id="edit_name" placeholder="Product Name" required>
        <textarea name="description" id="edit_description" placeholder="Description" required></textarea>
        <select name="category_id" id="edit_category_id" required>
            <?php $categories->data_seek(0); while($cat=$categories->fetch_assoc()): ?>
                <option value="<?= $cat['id'] ?>"><?= $cat['name'] ?></option>
            <?php endwhile; ?>
        </select>
        <input type="number" name="price" id="edit_price" placeholder="Price" required step="0.01">
        <!-- allow editing discount here too -->
        <input type="number" name="discount" id="edit_discount" placeholder="Discount % (optional)" min="0" max="100">
        <div id="edit_sale_preview" style="margin:6px 0;"></div>
        <input type="number" name="quantity" id="edit_quantity" placeholder="Stock Quantity" required>
        <label>Upload Image:</label>
        <input type="file" name="image" accept="image/*">
        <button type="submit">Save Changes</button>
    </form>
</div>

<table>
<tr>
    <th>ID</th><th>Name</th><th>Description</th><th>Category</th><th>Price</th><th>Quantity</th><th>Image</th><th>Actions</th>
</tr>
<?php $products->data_seek(0); while($prod=$products->fetch_assoc()): ?>
<tr id="row-<?= $prod['id'] ?>" style="background-color: <?= ($prod['quantity'] < 5 ? '#f8d7da' : 'white') ?>;">

    <td><?= $prod['id'] ?></td>
    <td class="name"><?= htmlspecialchars($prod['name']) ?></td>
    <td class="description"><?= htmlspecialchars($prod['description']) ?></td>
    <td class="category"><?= $prod['category_name'] ?></td>
    <td class="price">
        <?php if((int)$prod['discount'] > 0): ?>
            <span class="sale-badge">SALE <?= (int)$prod['discount'] ?>% OFF</span><br>
            <span class="price-original">₱<?= number_format($prod['price'],2) ?></span><br>
            <span class="price-sale">₱<?= number_format($prod['sale_price'],2) ?></span>
        <?php else: ?>
            ₱<?= number_format($prod['price'],2) ?>
        <?php endif; ?>
    </td>
    <td class="quantity" style="color:<?= ($prod['quantity'] < 5 ? 'red' : 'black') ?>; font-weight:<?= ($prod['quantity'] < 5 ? 'bold' : 'normal') ?>;">
    <?= $prod['quantity'] ?>
</td>

    <td class="img"><?php if($prod['image']): ?><img src="<?= $prod['image'] ?>"><?php endif; ?></td>
    <td>
        <button class="btn edit"
            onclick='toggleEditProduct(<?= $prod['id'] ?>, <?= json_encode([
                'name'=>$prod['name'],
                'description'=>$prod['description'],
                'category_id'=>$prod['category_id'],
                'price'=>$prod['price'],
                'quantity'=>$prod['quantity'],
                'discount'=> (int)$prod['discount']
            ]) ?>)'>Edit</button>
        <a class="btn delete" href="manage_products.php?delete=<?= $prod['id'] ?>" onclick="return confirm('Delete this product?')">Delete</a>
    </td>
</tr>
<?php endwhile; ?>
</table>
</div>
</body>
</html>
