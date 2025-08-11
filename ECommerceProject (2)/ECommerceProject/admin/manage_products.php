<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

require '../includes/config.php';
require '../classes/Product.php';

$productObj = new Product($pdo);

// 1) Handle deletion
if (isset($_GET['delete'])) {
    $productObj->delete((int)$_GET['delete']);
    header("Location: manage_products.php");
    exit;
}

// 2) Load for editing if requested
$editProduct = null;
if (isset($_GET['edit'])) {
    $editProduct = $productObj->getById((int)$_GET['edit']);
    if (!$editProduct) {
        die("Product not found.");
    }
}

// 3) Handle form submission (create or update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price       = (float)$_POST['price'];
    $category    = trim($_POST['category']);
    $isUpdate    = !empty($_POST['product_id']);

    // Prepare upload directory
    $uploadDir = __DIR__ . '/../assets/images/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Determine image filename
    $imageName = '';
    if (!empty($_FILES['image']['tmp_name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext       = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $imageName = uniqid('prod_', true) . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName);
    } elseif ($isUpdate) {
        $existing  = $productObj->getById((int)$_POST['product_id']);
        $imageName = $existing['image'];
    }

    // Call create() or update()
    if ($isUpdate) {
        $productObj->update(
            (int)$_POST['product_id'],
            $name,
            $description,
            $price,
            $imageName,
            $category
        );
    } else {
        $productObj->create(
            $name,
            $description,
            $price,
            $imageName,
            $category
        );
    }

    header("Location: manage_products.php");
    exit;
}

// 4) Fetch all products for display
$products = $productObj->readAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Products</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="admin-container">
    <header class="admin-header">
      <h2>Manage Products</h2>
    </header>

    <!-- Back to Admin Panel button -->
    <p>
      <a href="admin_index.php" class="btn btn-cancel">
        &larr; Back to Admin Panel
      </a>
    </p>

    <form method="POST" action="manage_products.php"
          enctype="multipart/form-data"
          class="admin-form">
      <h3><?php echo $editProduct ? 'Edit' : 'Add'; ?> Product</h3>
      <input type="hidden" name="product_id"
             value="<?php echo $editProduct['id'] ?? ''; ?>">

      <label>
        Name:<br>
        <input type="text" name="name" required
               value="<?php echo htmlspecialchars($editProduct['name'] ?? ''); ?>">
      </label>

      <label>
        Description:<br>
        <textarea name="description" rows="4"><?php
          echo htmlspecialchars($editProduct['description'] ?? '');
        ?></textarea>
      </label>

      <label>
        Price:<br>
        <input type="number" step="0.01" name="price" required
               value="<?php echo isset($editProduct)
                   ? number_format($editProduct['price'], 2)
                   : ''; ?>">
      </label>

      <label>
        Category:<br>
        <input type="text" name="category"
               value="<?php echo htmlspecialchars($editProduct['category'] ?? ''); ?>">
      </label>

      <?php if (!empty($editProduct['image'])): ?>
        <label>
          Current Image:<br>
          <img src="../assets/images/<?php
               echo htmlspecialchars($editProduct['image']);
             ?>"
               alt="Current Image"
               style="max-width:120px;">
        </label>
      <?php endif; ?>

      <label>
        <?php echo $editProduct ? 'Change' : 'Upload'; ?> Image:<br>
        <input type="file" name="image" accept="image/*">
      </label>

      <button type="submit" class="btn btn-save">
        <?php echo $editProduct ? 'Update Product' : 'Add Product'; ?>
      </button>
      <?php if ($editProduct): ?>
        <a href="manage_products.php" class="btn btn-cancel">Cancel</a>
      <?php endif; ?>
    </form>

    <h3>Product List</h3>
    <table class="admin-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Image</th>
          <th>Price</th>
          <th>Category</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><?php echo $p['id']; ?></td>
          <td><?php echo htmlspecialchars($p['name']); ?></td>
          <td>
            <?php if ($p['image']): ?>
              <img src="../assets/images/<?php
                   echo htmlspecialchars($p['image']);
                 ?>"
                   alt="<?php echo htmlspecialchars($p['name']); ?>"
                   style="max-width:80px;">
            <?php endif; ?>
          </td>
          <td>$<?php echo number_format($p['price'], 2); ?></td>
          <td><?php echo htmlspecialchars($p['category']); ?></td>
          <td>
            <a href="manage_products.php?edit=<?php echo $p['id']; ?>"
               class="btn btn-edit">Edit</a>
            <a href="manage_products.php?delete=<?php echo $p['id']; ?>"
               class="btn btn-delete"
               onclick="return confirm('Delete this product?');">
              Delete
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>
