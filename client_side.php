<?php 
session_start();
include 'db.php';

$user_name = $_SESSION['user_name'] ?? "Guest";

// Fetch categories
$category_query = "SELECT * FROM categories";
$category_result = $conn->query($category_query);

// Fetch products
$product_query = "SELECT * FROM products";
if (isset($_GET['category_id'])) {
    $category_id = (int)$_GET['category_id'];
    $product_query .= " WHERE category_id = $category_id";
} elseif (isset($_GET['search'])) {
    $search_term = $conn->real_escape_string($_GET['search']);
    $product_query .= " WHERE name LIKE '%$search_term%'";
}
$product_result = $conn->query($product_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sandal Haven</title>
<style>
:root {
  --primary: #34495e;
  --secondary: #34495e;
  --accent: #ff6f61;
  --light: #f9f9f9;
  --dark: #333;
}
body { margin:0; font-family:Arial,sans-serif; background:var(--light); }

/* HEADER */
.header {
  position: fixed;
  top:0; left:0; width:100%; height:60px;
  background: linear-gradient(90deg, var(--primary), var(--secondary));
  color:white; display:flex; align-items:center; justify-content:space-between;
  padding:0 20px; z-index:1100; box-shadow:0 2px 5px rgba(0,0,0,0.1); box-sizing:border-box;
}
.header-left { display:flex; align-items:center; }
.header-left .toggle-btn { cursor:pointer; font-size:28px; color:white; user-select:none; }
.header-left h1 { margin:0 0 0 20px; font-size:20px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.header-right { display:flex; align-items:center; gap:10px; }
/* Circle Logo */
.circle-logo {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    margin-left: 10px;
    object-fit: cover;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}
.search-form input { padding:6px 12px; border:2px solid var(--primary); border-radius:20px; outline:none; }
.search-form button { padding:6px 12px; border:none; border-radius:20px; background:var(--light); color:white; cursor:pointer; transition:0.3s; }
.search-form button:hover { background:var(--light); }
#cart-toggle { position:relative; padding:6px 12px; border:none; border-radius:20px; background:var(--light); color:white; cursor:pointer; transition:0.3s; text-decoration:none; }
#cart-toggle:hover { background:var(--light); }
#cart-count { background:red; color:white; border-radius:50%; padding:2px 6px; font-size:12px; position:absolute; top:-5px; right:-5px; }

/* SIDEBAR */
.sidebar {
    width:250px; height:100vh; background:#2c3e50; color:white;
    position:fixed; left:-250px; top:0; padding-top:60px; transition:left 0.3s; z-index:1000; overflow-y:auto;
}
.sidebar.active { left:0; }
.sidebar a, .dropdown-toggle { display:block; padding:14px 20px; color:white; text-decoration:none; font-size:16px; border-bottom:1px solid rgba(255,255,255,0.1); cursor:pointer; }
.sidebar a:hover, .dropdown-toggle:hover { background:#34495e; }
.logout-btn { background:#333; text-align:center; }
.logout-btn:hover { background:#34495e; }

/* FLOATING DROPDOWN */
.floating-dropdown { display:none; position:absolute; top:0; left:100%; background:#34495e; padding:10px 0; border-radius:0 8px 8px 0; box-shadow:2px 0 8px rgba(0,0,0,0.3); z-index:1500; min-width:200px; }
.floating-dropdown a { display:block; padding:10px 20px; color:white; text-decoration:none; }
.floating-dropdown a:hover { background:#3d566e; }

/* MAIN CONTENT */
.main-content { margin-top:60px; padding:20px; transition: margin-left 0.3s; }
/* SHIFT MAIN CONTENT WHEN SIDEBAR IS OPEN */
.main-content.shift { margin-left: 250px; }

/* PRODUCTS GRID */
.products { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:20px; }
.product { background:white; padding:15px; border-radius:10px; box-shadow:0 2px 5px rgba(0,0,0,0.1); text-align:center; cursor:pointer; transition:transform 0.3s; position:relative; }
.product:hover { transform:translateY(-5px); }
.image-container { position:relative; }
.product img { max-width:150px; height:auto; margin-bottom:10px; border-radius:8px; }
.sale-badge-overlay { position:absolute; top:10px; left:10px; background:#e74c3c; color:white; font-weight:bold; font-size:12px; padding:4px 6px; border-radius:4px; z-index:2; }
.product h3 { margin:10px 0; font-size:18px; }
.price-original { text-decoration:line-through; color:gray; font-size:13px; }
.price-sale { color:green; font-weight:bold; font-size:14px; }
.product p { margin:5px 0; color:var(--dark); }
.product select { margin-top:10px; padding:5px; border-radius:5px; width:80px; }
.product button { display:block; width:140px; margin:10px auto 0 auto; padding:8px 12px; background:var(--primary); border:none; border-radius:20px; color:white; cursor:pointer; transition:0.3s; }
.product button:hover { background:var(--accent); }
.product button.out-of-stock { background:#888; cursor:not-allowed; }
.promo-btn { display:block; width:140px; margin:10px auto 0 auto; padding:8px 12px; background:var(--secondary); border:none; border-radius:20px; color:white; cursor:pointer; transition:0.3s; }
.promo-btn:hover { background:var(--accent); }
.promo-message { display:none; margin-top:10px; color:var(--accent); font-weight:bold; }

/* FOOTER */
footer { position:fixed; bottom:0; left:0; width:100%; background:var(--dark); color:white; text-align:center; padding:10px 0; box-shadow:0 -2px 5px rgba(0,0,0,0.1); }

/* MODAL */
#product-modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.5); z-index:2000; justify-content:center; align-items:center; }
#product-modal .modal-content { background:white; padding:20px; border-radius:10px; max-width:400px; width:90%; text-align:center; position:relative; }
#product-modal .modal-content img { max-width:200px; margin-bottom:10px; border-radius:8px; }
#product-modal .close-modal { position:absolute; top:10px; right:10px; font-size:20px; cursor:pointer; }
</style>
</head>
<body>

<!-- HEADER -->
<div class="header">
  <div class="header-left">
    <div class="toggle-btn" onclick="toggleSidebar()">☰</div>
    <img src="images/logos.png" alt="Logo" class="circle-logo">
    <h1>Luxe Heel Studio</h1>
  </div>

  <div class="header-right">
    <form method="GET" action="client_side.php" class="search-form">
      <input type="text" name="search" placeholder="Search..." value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
      <button type="submit">🔍</button>
    </form>
    <a id="cart-toggle" href="cart.php">🛒 <span id="cart-count"><?= isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0 ?></span></a>
  </div>
</div>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <a href="home.php">🏠 Home</a>
    <a href="products.php" class="dropdown-toggle">🛍️ Products ▼</a>
    <a href="client_side.php">🛒 Shop Now</a>
    <a href="about.php">ℹ️ About Us</a>
    <?php if(isset($_SESSION['user_id'])): ?>
        <a href="logout.php" class="logout-btn">🚪 Logout</a>
    <?php else: ?>
        <a href="login.php">🔑 Login</a>
    <?php endif; ?>
</div>

<!-- FLOATING DROPDOWN -->
<div class="floating-dropdown" id="floatingDropdown">
    <?php 
    $category_result->data_seek(0);
    while ($row = $category_result->fetch_assoc()): ?>
        <a href="products.php?category_id=<?= $row['id'] ?>"><?= htmlspecialchars($row['name']) ?></a>
    <?php endwhile; ?>
</div>

<!-- MAIN CONTENT -->
<div class="main-content" id="mainContent">
  <div class="products">
    <?php 
    $product_result->data_seek(0);
    while ($row = $product_result->fetch_assoc()): 
        $ds_name = htmlspecialchars($row['name'], ENT_QUOTES);
        $ds_desc = htmlspecialchars($row['description'], ENT_QUOTES);
        $ds_image = $row['image'] ? htmlspecialchars($row['image'], ENT_QUOTES) : '';
        $ds_price = htmlspecialchars($row['price'], ENT_QUOTES);

        $cart_key_default = (string)$row['id']; 
        $quantity_in_cart = $_SESSION['cart'][$cart_key_default] ?? 0;
        $available_stock = (int)$row['quantity'] - $quantity_in_cart;
        $out_of_stock = $available_stock <= 0;
    ?>
    <div class="product" data-id="<?= (int)$row['id'] ?>" data-name="<?= $ds_name ?>" data-price="<?= $ds_price ?>" data-description="<?= $ds_desc ?>" data-image="<?= $ds_image ?>">
        <div class="image-container">
            <?php if($ds_image): ?>
                <img src="<?= $ds_image ?>" alt="<?= htmlspecialchars($row['name']) ?>">
            <?php endif; ?>
            <?php if($row['discount'] > 0): ?>
                <span class="sale-badge-overlay">-<?= $row['discount'] ?>% OFF</span>
            <?php endif; ?>
        </div>

        <h3><?= htmlspecialchars($row['name']) ?></h3>

        <?php if($row['discount'] > 0): ?>
            <p>
                <span class="price-original">₱<?= number_format($row['price'], 2) ?></span>
                <span class="price-sale">₱<?= number_format($row['sale_price'], 2) ?></span>
            </p>
        <?php else: ?>
            <p>₱<?= number_format($row['price'], 2) ?></p>
        <?php endif; ?>

        <label for="size-<?= (int)$row['id'] ?>">Size:</label>
        <select id="size-<?= (int)$row['id'] ?>" class="product-size" required onclick="event.stopPropagation();" onmousedown="event.stopPropagation();">
            <option value="">Select size</option>
            <option value="6">6</option>
            <option value="7">7</option>
            <option value="8">8</option>
            <option value="9">9</option>
            <option value="10">10</option>
        </select>
        <button <?= $out_of_stock ? 'class="out-of-stock" disabled' : '' ?> onclick="event.stopPropagation(); addToCartWithSize(<?= (int)$row['id'] ?>)">
            <?= $out_of_stock ? 'Out of Stock' : 'Add to Cart' ?>
        </button>
        <button class="promo-btn" onclick="event.stopPropagation(); showPromo(this)">Show Promo</button>
        <div class="promo-message">🎉 Get 10% off your next purchase!</div>
    </div>
    <?php endwhile; ?>
  </div>
</div>

<!-- MODAL -->
<div id="product-modal">
  <div class="modal-content">
    <span class="close-modal" onclick="closeModal()">&times;</span>
    <img id="modal-image" src="" alt="">
    <h3 id="modal-name"></h3>
    <p id="modal-price"></p>
    <p id="modal-desc"></p>
    <label for="modal-size">Size:</label>
    <select id="modal-size">
      <option value="">Select size</option>
      <option value="6">6</option>
      <option value="7">7</option>
      <option value="8">8</option>
      <option value="9">9</option>
      <option value="10">10</option>
    </select>
    <button id="modal-add-to-cart">Add to Cart</button>
    <button class="promo-btn" onclick="showPromo(this)">Show Promo</button>
    <div class="promo-message">🎉 Get 10% off your next purchase!</div>
  </div>
</div>

<footer>
  &copy; <?= date('Y') ?> Luxe Heel Studio. All Rights Reserved.
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('mainContent').classList.toggle('shift');
}

// Floating dropdown
const dropdownToggle = document.querySelector('.dropdown-toggle');
const floatingDropdown = document.getElementById('floatingDropdown');
dropdownToggle.addEventListener('mouseenter', () => {
    floatingDropdown.style.top = dropdownToggle.offsetTop + 'px';
    floatingDropdown.style.left = dropdownToggle.offsetWidth + 'px';
    floatingDropdown.style.display = 'block';
});
dropdownToggle.addEventListener('mouseleave', () => {
    setTimeout(() => { if(!floatingDropdown.matches(':hover')) floatingDropdown.style.display='none'; }, 50);
});
floatingDropdown.addEventListener('mouseleave', ()=>{ floatingDropdown.style.display='none'; });

// Modal
function showModal(product){
    document.getElementById('modal-image').src = product.dataset.image;
    document.getElementById('modal-name').textContent = product.dataset.name;
    document.getElementById('modal-price').textContent = '₱' + parseFloat(product.dataset.price).toFixed(2);
    document.getElementById('modal-desc').textContent = product.dataset.description;
    document.getElementById('modal-size').value = '';
    document.getElementById('modal-add-to-cart').onclick = function(){
        addToCart(parseInt(product.dataset.id), 'modal-size');
    }
    document.getElementById('product-modal').style.display = 'flex';
}
function closeModal(){ document.getElementById('product-modal').style.display='none'; }

function addToCart(id, sizeSelectorId = null){
    if(!isLoggedIn){
        alert("You must log in first before adding items to your cart.");
        window.location.href = "login.php";
        return;
    }
    const sizeElm = document.getElementById(sizeSelectorId);
    if(sizeElm && !sizeElm.value){
        alert("Please select a size before adding to cart.");
        return;
    }
    const fd = new FormData();
    fd.append('action','add');
    fd.append('id',id);
    if(sizeElm && sizeElm.value) fd.append('size', sizeElm.value);
    fetch('cart_actions.php',{method:'POST', body:fd})
    .then(res=>res.json())
    .then(data=>{
        if(data.count!==undefined){
            const cartCountEl = document.getElementById('cart-count');
            cartCountEl.textContent = data.count;
            cartCountEl.classList.add('bump');
            setTimeout(()=> cartCountEl.classList.remove('bump'),300);
            window.location.reload();
        } else if(data.error){
            alert(data.error);
        }
    }).catch(err=>{
        alert("Could not add to cart. Try again.");
        console.error(err);
    });
}

function addToCartWithSize(id){ addToCart(id,'size-'+id); }
function showPromo(button){ const promo = $(button).next(".promo-message"); promo.stop(true,true).slideDown(500).delay(2000).slideUp(500); }

// Attach modal trigger
document.querySelectorAll('.product').forEach(el=>{
    el.addEventListener('click',()=> showModal(el));
});
</script>
</body>
</html>
