<?php
session_start();
include 'db.php';

// ---- CUSTOMER ID ----
$customer_id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;

// Redirect if cart is empty
if (empty($_SESSION['cart'])) {
    echo "<script>alert('Cart is empty!'); window.location='client_side.php';</script>";
    exit();
}

// Process checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullname = $_POST['fullname'];
    $province = $_POST['province'];
    $barangay = $_POST['barangay'];
    $street = $_POST['street'];

    // Extract cart data
    $cart = $_SESSION['cart'];
    $ids = [];
    $cart_map = [];
    $total = 0;

    foreach ($cart as $key => $qty) {
        if (strpos($key, '_') !== false) {
            list($product_id, $size) = explode('_', $key);
        } else {
            $product_id = $key;
            $size = null;
        }
        $ids[] = (int)$product_id;

        $cart_map[$key] = [
            'product_id' => (int)$product_id,
            'size'       => $size,
            'quantity'   => $qty
        ];
    }

    $ids_str = implode(',', array_unique($ids));
    $items = [];

    // Fetch products
    if ($ids_str) {
        $query = "SELECT * FROM products WHERE id IN ($ids_str)";
        $result = $conn->query($query);

        while ($row = $result->fetch_assoc()) {
            foreach ($cart_map as $key => $c) {
                if ($row['id'] == $c['product_id']) {

                    // subtractable stock check
                    if ($c['quantity'] > $row['quantity']) {
                        echo "<script>alert('Not enough stock for {$row['name']}'); window.location='client_side.php';</script>";
                        exit();
                    }

                    $row_copy = $row;
                    $row_copy['quantity'] = $c['quantity'];
                    $row_copy['size']     = $c['size'];
                    $row_copy['subtotal'] = $row['price'] * $c['quantity'];

                    $total += $row_copy['subtotal'];
                    $items[$key] = $row_copy;
                }
            }
        }
    }

    // ---- INSERT into orders ----
    date_default_timezone_set('Asia/Manila');
    $order_date = date("Y-m-d H:i:s");

    $stmt = $conn->prepare("
        INSERT INTO orders (customer_id, fullname, province, barangay, street, grand_total, order_date)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param("issssds", 
        $customer_id,
        $fullname,
        $province,
        $barangay,
        $street,
        $total,
        $order_date
    );

    $stmt->execute();
    $order_id = $stmt->insert_id;

    // ---- INSERT each item into order_items ----
    $stmt_items = $conn->prepare("
        INSERT INTO order_items 
        (order_id, customer_id, product_name, quantity, size, price, grand_total)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($items as $item) {
        $product_name = $item['name'];
        $quantity     = $item['quantity'];
        $size         = $item['size'];
        $price        = $item['price'];
        $item_total   = $item['subtotal'];

        $stmt_items->bind_param(
            "iisissd",
            $order_id,
            $customer_id,
            $product_name,
            $quantity,
            $size,
            $price,
            $item_total
        );

        $stmt_items->execute();
    }

    /* ----------------------------------------
       DECREASE STOCK FROM PRODUCTS TABLE
    ---------------------------------------- */
    foreach ($items as $item) {
        $pid = $item['id'];
        $qty_bought = $item['quantity'];

        $update_stock = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
        $update_stock->bind_param("ii", $qty_bought, $pid);
        $update_stock->execute();
    }
    /* ---------------------------------------- */

    // ---- CLEAR CART ----
    $_SESSION['cart'] = [];

    if ($customer_id) {
        $stmt_clear = $conn->prepare("DELETE FROM user_cart WHERE user_id = ?");
        $stmt_clear->bind_param("i", $customer_id);
        $stmt_clear->execute();
    }

} else {
    echo "<script>alert('Invalid access'); window.location='client_side.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Order Summary</title>
<style>
body { font-family: Arial; background:#f9f9f9; margin:0; padding:20px; }
.container { background:white; width:90%; max-width:1200px; margin:auto; padding:25px; border-radius:15px; box-shadow:0 0 15px rgba(0,0,0,0.1); }
h1 { text-align:center; color:#ff6f61; font-size:38px; }
h2 { text-align:center; margin-top:-10px; }
table { width:100%; border-collapse:collapse; margin-top:20px; }
th, td { padding:12px; text-align:center; border-bottom:1px solid #ddd; }
img { width:90px; border-radius:10px; }
.btn { background:#ff6f61; padding:12px 25px; color:white; text-decoration:none; border-radius:10px; display:inline-block; margin-top:20px; }
.btn:hover { background:#ff8f7d; }
</style>
</head>
<body>

<div class="container">
    <h1>✔ Order Summary</h1>
    <h2>Customer Details</h2>

    <p><strong>Full Name:</strong> <?= htmlspecialchars($fullname) ?></p>
    <p><strong>Province:</strong> <?= htmlspecialchars($province) ?></p>
    <p><strong>Barangay:</strong> <?= htmlspecialchars($barangay) ?></p>
    <p><strong>Street Address:</strong> <?= htmlspecialchars($street) ?></p>

   <table>
    <tr>
        <th>Image</th>
        <th>Product</th>
        <th>Size</th>
        <th>Quantity</th>
        <th>Price</th>
        <th>Total</th>
    </tr>

    <?php foreach ($items as $item): ?>
    <tr>
        <td>
        <?php if(!empty($item['image'])): ?>
            <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
        <?php else: ?>
            No image
        <?php endif; ?>
        </td>
        <td><?= htmlspecialchars($item['name']) ?></td>
        <td><?= htmlspecialchars($item['size'] ?? '-') ?></td>
        <td><?= (int)$item['quantity'] ?></td>
        <td>₱<?= number_format($item['price'],2) ?></td>
        <td>₱<?= number_format($item['subtotal'],2) ?></td>
    </tr>
    <?php endforeach; ?>
</table>


    <h2 style="text-align:right; margin-top:20px;">Grand Total: <strong>₱<?= number_format($total,2) ?></strong></h2>

    <div style="text-align:center;">
        <a href="#" class="btn" onclick="alert('Order Successfully Placed!'); window.location='client_side.php';">
            Checkout Order
        </a>
        <a href="client_side.php" class="btn" style="background:#ff8f7d;">Back To Shop</a>
    </div>

</div>

</body>
</html>
