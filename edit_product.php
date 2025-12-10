<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Missing product ID.");
}
$id = (int)$_GET['id'];

// FETCH PRODUCT
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
if (!$product) die("Product not found");

// FETCH CATEGORIES
$cats = $conn->query("SELECT id, name FROM categories");

// UPDATE PRODUCT
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name']);
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];
    $category_id = (int)$_POST['category_id'];
    $description = trim($_POST['description']);

    $image_path = $product['image'];

    if (!empty($_FILES['image']['name'])) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('p_') . "." . $ext;
        $destDir = __DIR__ . "/uploads/";
        if (!is_dir($destDir)) mkdir($destDir);

        $dest = $destDir . $filename;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
            if ($product['image'] && file_exists(__DIR__ . "/" . $product['image'])) {
                unlink(__DIR__ . "/" . $product['image']);
            }
            $image_path = "uploads/" . $filename;
        }
    }

    $update = $conn->prepare(
        "UPDATE products 
         SET name=?, description=?, category_id=?, price=?, quantity=?, image=? 
         WHERE id=?"
    );
    $update->bind_param("ssiddsi", $name, $description, $category_id, $price, $quantity, $image_path, $id);
    $update->execute();

    header("Location: manage_products.php");
    exit;
}
?>

<!doctype html>
<html>
<head>
    <title>Edit Product</title>
    <style>
        body { font-family: Arial; padding: 18px; }
        label { display:block; margin:6px 0; }
        img { max-width:120px; margin:8px 0; display:block; }
    </style>
</head>
<body>

<h2>Edit Product</h2>
<a href="manage_products.php">← Back</a>

<form method="post" enctype="multipart/form-data">

    <label>Name:
        <input name="name" value="<?= htmlspecialchars($product['name']) ?>" required>
    </label>

    <label>Price:
        <input type="number" step="0.01" name="price" value="<?= $product['price'] ?>" required>
    </label>

    <label>Quantity:
        <input type="number" name="quantity" value="<?= $product['quantity'] ?>" required>
    </label>

    <label>Category:
        <select name="category_id" required>
            <?php while ($c = $cats->fetch_assoc()): ?>
                <option value="<?= $c['id'] ?>" <?= $c['id']==$product['category_id']?'selected':'' ?>>
                    <?= htmlspecialchars($c['name']) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </label>

    <label>Description:
        <textarea name="description" rows="4"><?= htmlspecialchars($product['description']) ?></textarea>
    </label>

    <label>Current Image:</label>
    <img src="<?= $product['image'] ?>">

    <label>Change Image:
        <input type="file" name="image" accept="image/*">
    </label>

    <button type="submit">Save Changes</button>
</form>

</body>
</html>
