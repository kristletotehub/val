<?php  
session_start();
include 'db.php';

$user_name = $_SESSION['user_name'] ?? "Guest";

if (isset($_SESSION['welcome_msg'])) {
    echo "<script>alert('".$_SESSION['welcome_msg']."');</script>";
    unset($_SESSION['welcome_msg']); 
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sandal Haven | Home</title>
<style>
:root {
  --primary: #34495e;
  --secondary: #34495e;
  --accent: #ff6f61;
  --light: #f9f9f9;
  --dark: #333;
}

/* BODY */
body {
  margin: 0;
  font-family: Arial, sans-serif;
  background: var(--light);
}

/* HEADER */
.header {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 60px;
  background: linear-gradient(90deg, var(--primary), var(--secondary));
  color: white;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 20px;
  z-index: 1100;
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  box-sizing: border-box;
}
.header-left {
  display: flex;
  align-items: center;
}
.header-left h1 {
  margin: 0 0 0 20px;
  font-size: 20px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.header-right {
  display: flex;
  align-items: center;
  gap: 10px;
}
/* Circle Logo */
.circle-logo {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    margin-left: 10px;
    object-fit: cover;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}

/* SEARCH & CART in HEADER */
.search-form input {
  padding: 6px 12px;
  border: 2px solid var(--primary);
  border-radius: 20px;
  outline: none;
}
.search-form button {
  padding: 6px 12px;
  border: none;
  border-radius: 20px;
  background: var(--light);
  color: white;
  cursor: pointer;
  transition: 0.3s;
}
.search-form button:hover { background: var(--light); }

#cart-toggle {
  position: relative;
  padding: 6px 12px;
  border: none;
  border-radius: 20px;
  background: var(--light);
  color: white;
  cursor: pointer;
  transition: 0.3s;
  text-decoration: none;
}
#cart-toggle:hover { background: var(--light); }
#cart-count {
  background: red;
  color: white;
  border-radius: 50%;
  padding: 2px 6px;
  font-size: 12px;
  position: absolute;
  top: -5px;
  right: -5px;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    height: 100vh;
    background: #2c3e50;
    color: white;
    position: fixed;
    left: -250px;
    top: 0;
    padding-top: 60px;
    transition: left 0.3s;
    z-index: 1000;
    overflow-y: visible; /* allow dropdown to show */
}
.sidebar.active { left: 0; }

.sidebar a, .dropdown-toggle {
    display: block;
    padding: 14px 20px;
    color: white;
    text-decoration: none;
    font-size: 16px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    cursor: pointer;
}
.sidebar a:hover, .dropdown-toggle:hover { background: #34495e; }
.logout-btn {
    background: #333;
    color: white !important;
    text-align: center;
}
.logout-btn:hover { background: #34495e !important; }

/* FLOATING DROPDOWN */
.floating-dropdown {
    display: none;
    position: absolute;
    top: 0;
    left: 100%; /* right of sidebar */
    background: #34495e;
    padding: 10px 0;
    border-radius: 0 8px 8px 0;
    box-shadow: 2px 0 8px rgba(0,0,0,0.3);
    z-index: 1500;
    min-width: 200px;
}
.floating-dropdown a {
    display: block;
    padding: 10px 20px;
    color: white;
    text-decoration: none;
}
.floating-dropdown a:hover { background: #3d566e; }

/* MAIN CONTENT */
.main-content {
  margin-top: 60px;
  padding: 20px;
  transition: margin-left 0.3s;
}
.main-content.shift { margin-left: 250px; }

/* SLIDER */
.slider-container {
  position: relative;
  width: 400px;
  height: 500px;
  overflow: hidden;
  border-radius: 15px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.2);
  margin-bottom: 20px;
}
.slider {
  position: relative;
  width: 100%;
  height: 100%;
}
.slider img {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  object-fit: contain;
  background: #fff;
  opacity: 0;
  transition: opacity 1s ease;
}
.slider img.active { opacity: 1; z-index: 1; }

/* TAGLINE */
.tagline {
  max-width: 400px;
  font-size: 24px;
  font-weight: bold;
  color: var(--dark);
  line-height: 1.4;
}
.tagline span { color: var(--primary); }

/* FOOTER */
footer {
  position: fixed;
  bottom: 0;
  left: 0;
  width: 100%;
  background: var(--dark);
  color: white;
  text-align: center;
  padding: 10px 0;
  box-shadow: 0 -2px 5px rgba(0,0,0,0.1);
}

/* TOGGLE BUTTON */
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
  <div class="header-left">
    <div class="toggle-btn" onclick="toggleSidebar()">☰</div>
    <img src="images/logos.png" alt="Logo" class="circle-logo">
    <h1>Welcome, <?= htmlspecialchars($user_name) ?> 👋</h1>
    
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

    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="logout.php" class="logout-btn">🚪 Logout</a>
    <?php else: ?>
        <a href="login.php">🔑 Login</a>
    <?php endif; ?>
</div>

<!-- FLOATING DROPDOWN -->
<div class="floating-dropdown" id="floatingDropdown">
    <?php 
    $category_query = "SELECT * FROM categories";
    $category_result = $conn->query($category_query);
    while ($row = $category_result->fetch_assoc()): ?>
        <a href="products.php?category_id=<?= $row['id'] ?>"><?= htmlspecialchars($row['name']) ?></a>
    <?php endwhile; ?>
</div>

<!-- MAIN CONTENT -->
<div class="main-content" id="mainContent">
  <main style="display:flex; justify-content:center; align-items:center; flex-wrap:wrap; gap:40px; padding:20px;">
      <div class="slider-container">
        <div class="slider" id="slider">
          <img src="images/ver1.png" alt="Slide 1" class="active">
          <img src="images/lv1.png" alt="Slide 2">
          <img src="images/prada2.png" alt="Slide 3">
          <img src="images/lou1.png" alt="Slide 4">
          <img src="images/ver2.png" alt="Slide 5">
          <img src="images/lv2.png" alt="Slide 6">
          <img src="images/prada3.png" alt="Slide 7">
          <img src="images/lou2.png" alt="Slide 8">
          <img src="images/prada4.png" alt="Slide 9">
          <img src="images/lv4.png" alt="Slide 10">
        </div>
      </div>

      <div class="tagline">
        Step into <span>Comfort</span>, Walk with <span>Confidence</span> —  
        Discover your perfect pair only at <span>Luxe Heel Studio</span>.
      </div>
  </main>
</div>

<footer>
  &copy; <?= date('Y') ?> Luxe Heel Studio. All Rights Reserved.
</footer>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('mainContent').classList.toggle('shift');
}

// Slider
let currentSlide = 0;
const slides = document.querySelectorAll("#slider img");
const manualSlideCount = slides.length;
function showSlide(index) {
  slides.forEach((slide, i) => slide.classList.toggle("active", i === index));
}
setInterval(() => {
  currentSlide = (currentSlide + 1) % manualSlideCount;
  showSlide(currentSlide);
}, 3000);

// Floating dropdown hover
const dropdownToggle = document.querySelector('.dropdown-toggle');
const floatingDropdown = document.getElementById('floatingDropdown');

dropdownToggle.addEventListener('mouseenter', () => {
    floatingDropdown.style.top = dropdownToggle.offsetTop + 'px';
    floatingDropdown.style.left = dropdownToggle.offsetWidth + 'px';
    floatingDropdown.style.display = 'block';
});

dropdownToggle.addEventListener('mouseleave', () => {
    setTimeout(() => {
        if (!floatingDropdown.matches(':hover')) {
            floatingDropdown.style.display = 'none';
        }
    }, 50);
});

floatingDropdown.addEventListener('mouseleave', () => {
    floatingDropdown.style.display = 'none';
});
</script>
</body>
</html>
