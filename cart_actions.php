<?php
session_start();
include 'db.php';

// Initialize cart if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$user_id = $_SESSION['user_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];

    if ($action === 'add' && isset($_POST['id'])) {
        $product_id = (int)$_POST['id'];
        $size = $_POST['size'] ?? null;
        $cart_key = $size ? $product_id . '_' . $size : $product_id;

        $_SESSION['cart'][$cart_key] = ($_SESSION['cart'][$cart_key] ?? 0) + 1;

        // Persist to DB if logged in
        if ($user_id) {
            $quantity = $_SESSION['cart'][$cart_key];
            $stmt = $conn->prepare("INSERT INTO user_cart (user_id, product_id, size, quantity) VALUES (?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE quantity = ?");
            $stmt->bind_param("iisii", $user_id, $product_id, $size, $quantity, $quantity);
            $stmt->execute();
        }

        echo json_encode(['count' => count($_SESSION['cart'])]);
        exit;

    } elseif ($action === 'remove' && isset($_POST['id'])) {
        $cart_key = $_POST['id'];
        if (isset($_SESSION['cart'][$cart_key])) unset($_SESSION['cart'][$cart_key]);

        // Remove from DB if logged in
        if ($user_id) {
            if (strpos($cart_key, '_') !== false) {
                list($p_id, $size) = explode('_', $cart_key);
            } else {
                $p_id = $cart_key;
                $size = null;
            }
            $stmt = $conn->prepare("DELETE FROM user_cart WHERE user_id = ? AND product_id = ? AND size <=> ?");
            $stmt->bind_param("iis", $user_id, $p_id, $size);
            $stmt->execute();
        }

        header('Location: cart.php');
        exit;

    } elseif ($action === 'update' && isset($_POST['id'], $_POST['quantity'])) {
        $cart_key = $_POST['id'];
        $quantity = max(1, (int)$_POST['quantity']);
        $_SESSION['cart'][$cart_key] = $quantity;

        // Update DB if logged in
        if ($user_id) {
            if (strpos($cart_key, '_') !== false) {
                list($p_id, $size) = explode('_', $cart_key);
            } else {
                $p_id = $cart_key;
                $size = null;
            }
            $stmt = $conn->prepare("INSERT INTO user_cart (user_id, product_id, size, quantity) VALUES (?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE quantity = ?");
            $stmt->bind_param("iisii", $user_id, $p_id, $size, $quantity, $quantity);
            $stmt->execute();
        }

        header('Location: cart.php');
        exit;

    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];

        // Clear DB if logged in
        if ($user_id) {
            $stmt = $conn->prepare("DELETE FROM user_cart WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
        }

        header('Location: cart.php');
        exit;
    }
}
?>
