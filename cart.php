<?php
session_start();
include 'db.php';
// --------------------
// Load persistent cart for logged-in users
// --------------------
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    // Fetch user's cart from database
    $db_cart = $conn->query("SELECT * FROM user_cart WHERE user_id = $user_id");

    // Reset session cart and populate from DB
    $_SESSION['cart'] = [];

    while ($row = $db_cart->fetch_assoc()) {
        $key = $row['product_id'] . ($row['size'] ? '_' . $row['size'] : '');
        $_SESSION['cart'][$key] = (int)$row['quantity'];
    }
} else {
    // If not logged in, make sure session cart exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
}

$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = [];
    $cart_map = [];

    foreach ($_SESSION['cart'] as $key => $qty) {
        if (strpos($key, '_') !== false) {
            list($product_id, $size) = explode('_', $key);
        } else {
            $product_id = $key;
            $size = null;
        }
        $ids[] = (int)$product_id;
        $cart_map[$key] = ['product_id' => (int)$product_id, 'size' => $size, 'quantity' => $qty];
    }

    $ids_str = implode(',', array_unique($ids));

    if ($ids_str) {
        $query = "SELECT * FROM products WHERE id IN ($ids_str)";
        $result = $conn->query($query);

        while ($row = $result->fetch_assoc()) {
            foreach ($cart_map as $key => $c) {
                if ($c['product_id'] == $row['id']) {
                    $row_copy = $row;
                    $row_copy['quantity'] = $c['quantity'];
                    $row_copy['size'] = $c['size'];
                    $row_copy['subtotal'] = (float)$row_copy['quantity'] * (float)$row_copy['price'];
;
                    $total += $row_copy['subtotal'];
                    $cart_items[$key] = $row_copy;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Your Cart - Sandal Haven</title>
<style>
body { font-family: Arial, sans-serif; background: #f9f9f9; margin:0; padding:20px;}
h1 { text-align:center; color:#ff6f61; margin-bottom:10px;}
.cart-table { width:100%; max-width:1200px; margin:auto; border-collapse: collapse;}
.cart-table th, .cart-table td { padding:10px; border-bottom:1px solid #ddd; text-align:center;}
.cart-table img { width:80px; height:auto; border-radius:5px;}
.cart-actions button { padding:5px 10px; margin:0 2px; cursor:pointer; border:none; border-radius:5px; background:#ff6f61; color:white;}
.cart-actions button:hover { background:#feb47b; }
.total { text-align:right; margin-top:20px; font-size:18px; font-weight:bold; max-width:1200px; margin:auto;}
.back { display:inline-block; text-decoration:none; padding:5px 0; color:#000; cursor:pointer; border:none; background:none; font-weight:bold;}
.back:hover { text-decoration:underline; }
.clear-cart { display:inline-block; text-decoration:none; padding:5px 10px; color:white; cursor:pointer; border:none; background:#ff6f61; border-radius:5px; font-weight:bold;}
.clear-cart:hover { background:#feb47b; text-decoration:none; }
.checkout-input, select { width: 98.3%; padding: 8px; margin-bottom: 10px; border: 1px solid #ccc; border-radius: 5px; background-color: #fff; transition: background-color 0.3s; }
select option { background-color: #fff; color: #000; }
</style>
</head>
<body>

<h1>My Shopping Cart</h1>
<a href="client_side.php" class="back">&larr; Back to Products</a>

<?php if(empty($cart_items)): ?>
    <p style="text-align:center; margin-top:20px;">Your cart is empty.</p>
<?php else: ?>
<table class="cart-table">
<tr>
<th>Product</th>
<th>Name</th>
<th>Size</th>
<th>Price</th>
<th>Quantity</th>
<th>Total</th>
<th>Remove</th>
</tr>
<?php foreach($cart_items as $key => $item): ?>
<tr>
<td>
<?php if(!empty($item['image'])): ?>
<img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
<?php else: ?>
No image
<?php endif; ?>
</td>

<td><?= htmlspecialchars($item['name']) ?></td>
<td><?= $item['size'] ?? '-' ?></td>
<td>₱<?= number_format($item['price'],2) ?></td>
<td>
<form method="POST" action="cart_actions.php" style="display:inline-block;">
<input type="hidden" name="id" value="<?= $key ?>">
<input type="hidden" name="action" value="update">
<input type="hidden" name="quantity" value="<?= max(1, $item['quantity'] - 1) ?>">
<button type="submit">-</button>
</form>
<span><?= $item['quantity'] ?></span>
<form method="POST" action="cart_actions.php" style="display:inline-block;">
<input type="hidden" name="id" value="<?= $key ?>">
<input type="hidden" name="action" value="update">
<input type="hidden" name="quantity" value="<?= $item['quantity'] + 1 ?>">
<button type="submit">+</button>
</form>
</td>
<td>₱<?= number_format($item['subtotal'],2) ?></td>
<td>
<form method="POST" action="cart_actions.php" style="display:inline-block;">
<input type="hidden" name="id" value="<?= $key ?>">
<input type="hidden" name="action" value="remove">
<button type="submit">X</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</table>

<div class="total">Grand Total: ₱<?= number_format($total,2) ?></div>

<form method="POST" action="cart_actions.php" style="margin-top:10px; text-align:left;">
<input type="hidden" name="action" value="clear">
<button type="submit" class="clear-cart">Clear Cart</button>
</form>

<h2 style="margin-top:30px; text-align:center;">Checkout Details</h2>
<form action="summary.php" method="POST" style="max-width:1200px; margin:20px auto; background:#fff; padding:20px; border-radius:10px; box-shadow:0 0 10px rgba(0,0,0,0.1);">
<label>Full Name:</label><br>
<input type="text" name="fullname" required class="checkout-input"><br>

<div style="display: flex; gap: 20px; margin-bottom: 10px;">
<div style="flex: 1;">
<label>Province:</label><br>
<select name="province" required>
<option value="">-- Province of Isabela --</option>
<option value="Alicia">Alicia</option>
<option value="Angadanan">Angadanan</option>
<option value="Aurora">Aurora</option>
<option value="Benito Soliven">Benito Soliven</option>
<option value="Burgos">Burgos</option>
<option value="Cabagan">Cabagan</option>
<option value="Cabatuan">Cabatuan</option>
<option value="Cordon">Cordon</option>
<option value="Delfin Albano">Delfin Albano</option>
<option value="Dinapigue">Dinapigue</option>
<option value="Divilacan">Divilacan</option>
<option value="Echague">Echague</option>
<option value="Gamu">Gamu</option>
<option value="Jones">Jones</option>
<option value="Luna">Luna</option>
<option value="Maconacon">Maconacon</option>
<option value="Mallig">Mallig</option>
<option value="Naguilian">Naguilian</option>
<option value="Palanan">Palanan</option>
<option value="Quezon">Quezon</option>
<option value="Quirino">Quirino</option>
<option value="Ramon">Ramon</option>
<option value="Reina Mercedes">Reina Mercedes</option>
<option value="Roxas">Roxas</option>
<option value="San Agustin">San Agustin</option>
<option value="San Guillermo">San Guillermo</option>
<option value="San Isidro">San Isidro</option>
<option value="San Manuel">San Manuel</option>
<option value="San Mariano">San Mariano</option>
<option value="San Mateo">San Mateo</option>
<option value="San Pablo">San Pablo</option>
<option value="Santa Maria">Santa Maria</option>
<option value="Santo Tomas">Santo Tomas</option>
<option value="Tumauini">Tumauini</option>
<!-- Cities of Isabela -->
<option value="Cauayan City">Cauayan City</option>
<option value="Ilagan City">Ilagan City</option>
<option value="Santiago City">Santiago City</option>
</select>
</div>
<div style="flex: 1;">
<label>Barangay:</label><br>
<select name="barangay" required>
<option value="">-- Select Barangay --</option>
<option value="Abulan">Abulan</option>
<option value="Addalam">Addalam</option>
<option value="Arubub">Arubub</option>
<option value="Bannawag">Bannawag</option>
<option value="Bantay">Bantay</option>
<option value="Barangay I (Poblacion – Centro)">Barangay I (Poblacion – Centro)</option>
<option value="Barangay II (Poblacion – Centro)">Barangay II (Poblacion – Centro)</option>
<option value="Barangcuag">Barangcuag</option>
<option value="Dalibubon">Dalibubon</option>
<option value="Daligan">Daligan</option>
<option value="Diarao">Diarao</option>
<option value="Dibuluan">Dibuluan</option>
<option value="Dicamay I">Dicamay I</option>
<option value="Dicamay II">Dicamay II</option>
<option value="Dipangit">Dipangit</option>
<option value="Disimpit">Disimpit</option>
<option value="Divinan">Divinan</option>
<option value="Dumawing">Dumawing</option>
<option value="Fugu">Fugu</option>
<option value="Lacab">Lacab</option>
<option value="Linamanan">Linamanan</option>
<option value="Linomot">Linomot</option>
<option value="Malannit">Malannit</option>
<option value="Minuri">Minuri</option>
<option value="Namnama">Namnama</option>
<option value="Napaliong">Napaliong</option>
<option value="Palagao">Palagao</option>
<option value="Papan Este">Papan Este</option>
<option value="Papan Weste">Papan Weste</option>
<option value="Payac">Payac</option>
<option value="Pongpongan">Pongpongan</option>
<option value="San Antonio">San Antonio</option>
<option value="San Isidro">San Isidro</option>
<option value="San Jose">San Jose</option>
<option value="San Roque">San Roque</option>
<option value="San Sebastian">San Sebastian</option>
<option value="San Vicente">San Vicente</option>
<option value="Santa Isabel">Santa Isabel</option>
<option value="Santo Domingo">Santo Domingo</option>
<option value="Tupax">Tupax</option>
<option value="Usol">Usol</option>
<option value="Villa Bello">Villa Bello</option>
</select>
</div>
</div>

<label>Street Address:</label><br>
<input type="text" name="street" required class="checkout-input"><br>

<div style="text-align:center; margin-top:15px;">
<button type="submit" style="background:#ff6f61; color:white; padding:10px 20px; border:none; border-radius:5px; cursor:pointer;"> Proceed to Checkout </button>
</div>
</form>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(document).ready(function(){
$(".checkout-input, select").on("mouseenter", function(){
$(this).css("background-color", "#ffd9d9ff");
}).on("mouseleave", function(){
if ($(this).val().trim() === "") { $(this).css("background-color", "#fff"); }
});
$(".checkout-input[type='text']").on("input", function(){
if ($(this).val().trim() !== "") { $(this).css("background-color", "#ffd9d9ff"); }
else { $(this).css("background-color", "#fff"); }
});
$("select").on("change", function(){
if ($(this).val().trim() !== "") { $(this).css("background-color", "#ffd9d9ff"); }
else { $(this).css("background-color", "#fff"); }
});
});
</script>

<?php endif; ?>
</body>
</html>
