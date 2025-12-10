<?php  
session_start();
include 'db.php';

$user_name = $_SESSION['user_name'] ?? "Guest";

// Fetch categories for sidebar
$category_query = "SELECT * FROM categories";
$category_result = $conn->query($category_query);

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
<title>About | Sandal Haven</title>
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
  background: white;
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
  background:white;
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
.logout-btn:hover { background: dark !important; }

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
main {
  max-width: 900px;
  margin: 80px auto 80px auto; /* leave space for fixed header */
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 40px;
}
/* SHIFT MAIN CONTENT WHEN SIDEBAR IS OPEN */
.main-content.shift {
    margin-left: 250px; /* same width as sidebar */
}

/* ABOUT CONTENT */
.about-section, .contact-info {
  background: white;
  border-radius: 10px;
  padding: 25px;
  box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}
.about-section h2, .contact-info h2 { color: var(--dark); margin-bottom: 10px; }
.about-section p, .contact-info p { color: #555; line-height: 1.6; }

/* OWNER CARD */
.owner {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}
.owner img {
  width: 150px;
  height: 150px;
  object-fit: cover;
  border-radius: 50%;
  margin-bottom: 15px;
  box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}
.owner h3 { margin: 10px 0 5px 0; color: var(--dark); }
.owner p { margin: 3px 0; color: #666; }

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
    <!-- Circle Logo -->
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

    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="logout.php" class="logout-btn">🚪 Logout</a>
    <?php else: ?>
        <a href="login.php">🔑 Login</a>
    <?php endif; ?>
</div>

<!-- FLOATING DROPDOWN -->
<div class="floating-dropdown" id="floatingDropdown">
    <?php while ($row = $category_result->fetch_assoc()): ?>
        <a href="products.php?category_id=<?= $row['id'] ?>"><?= htmlspecialchars($row['name']) ?></a>
    <?php endwhile; ?>
</div>

<main>
  <div class="about-section">
    <h2>About Sandal Haven</h2>
    <p>Welcome to Sandal Haven! We provide stylish, comfortable, and affordable sandals for every occasion. Our mission is to help you step out in confidence with footwear that matches your style and lifestyle.</p>
    <p>Founded in 2024, Sandal Haven focuses on quality, comfort, and exceptional customer service. We believe the right pair of sandals can transform your day.</p>
  </div>

  <div class="contact-info">
    <h2>Contact Information</h2>
    <p>📞 +63 912 345 6789</p>
    <p>📧 sandalhaven@gmail.com</p>
    <p>📍 Brgy. 01, Jones, Isabela, Philippines</p>
    <p>🕒 Mon - Sat: 9:00 AM - 6:00 PM</p>
  </div>

  <div class="about-section">
    <h2>Owner</h2>
    <div class="owner">
      <img src="images/unnamed (1).jpg" alt="Owner Photo">
      <h3>Valerie Irin Vibal</h3>
      <p><strong>Founder & CEO</strong></p>
      <p>📍 Philippines</p>
      <p>📧 valerieirinvibal@gmail.com</p>
      <p>💬 “Empowering confidence, one step at a time.”</p>
    </div>
  </div>
</main>

<footer>
  &copy; <?= date('Y') ?> Sandal Haven. All Rights Reserved.
</footer>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
}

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
