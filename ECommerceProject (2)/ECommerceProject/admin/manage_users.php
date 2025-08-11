<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

require '../includes/config.php';
require '../classes/User.php';

$userObj = new User($pdo);

// 1) Delete
if (isset($_GET['delete'])) {
    $userObj->delete((int)$_GET['delete']);
    header("Location: manage_users.php");
    exit;
}

// 2) Edit?
$editUser = null;
if (isset($_GET['edit'])) {
    $editUser = $userObj->getById((int)$_GET['edit']);
    if (!$editUser) die("User not found.");
}

// 3) Create / Update
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $address  = trim($_POST['address']);
    $phone    = trim($_POST['phone']);
    $email    = trim($_POST['email']);
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    $password = trim($_POST['password']);

    $isUpdate = !empty($_POST['user_id']);

    if ($isUpdate) {
        $userObj->update(
            (int)$_POST['user_id'],
            $name, $address, $phone, $email,
            $is_admin,
            $password ?: null
        );
    } else {
        if (empty($password)) {
            $error = "Password is required for new users.";
        } else {
            $userObj->create($name, $password, $address, $phone, $email, $is_admin);
        }
    }

    if (!$error) {
        header("Location: manage_users.php");
        exit;
    }
}

// 4) Fetch all
$users = $userObj->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Users</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <h2>Manage Users</h2>
  <p><a href="admin_index.php" class="btn btn-add">&larr; Back to Admin Panel</a></p>

  <form method="POST" action="manage_users.php" class="admin-form">
    <h3><?php echo $editUser ? 'Edit' : 'Add'; ?> User</h3>
    <?php if ($error): ?>
      <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <input type="hidden" name="user_id" value="<?= $editUser['id'] ?? '' ?>">

    <label>
      Name:<br>
      <input type="text" name="name" required
             value="<?= htmlspecialchars($editUser['name'] ?? '') ?>">
    </label>

    <label>
      Address:<br>
      <input type="text" name="address" required
             value="<?= htmlspecialchars($editUser['address'] ?? '') ?>">
    </label>

    <label>
      Phone:<br>
      <input type="text" name="phone" required
             value="<?= htmlspecialchars($editUser['phone'] ?? '') ?>">
    </label>

    <label>
      Email:<br>
      <input type="email" name="email" required
             value="<?= htmlspecialchars($editUser['email'] ?? '') ?>">
    </label>

    <label>
      Password:
      <?php if ($editUser): ?>
        <small>(leave blank to keep current)</small>
      <?php endif; ?><br>
      <input type="password" name="password" <?= $editUser ? '' : 'required' ?>>
    </label>

    <label>
      <input type="checkbox" name="is_admin"
             <?= ($editUser['is_admin'] ?? 0) ? 'checked' : '' ?>>
      Is Admin
    </label>

    <button type="submit" class="btn btn-save">
      <?= $editUser ? 'Update User' : 'Create User' ?>
    </button>
    <?php if ($editUser): ?>
      <a href="manage_users.php" class="btn btn-cancel">Cancel</a>
    <?php endif; ?>
  </form>

  <h3>Existing Users</h3>
  <table class="admin-table">
    <thead>
      <tr>
        <th>ID</th><th>Name</th><th>Address</th><th>Phone</th>
        <th>Email</th><th>Admin?</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><?= $u['id'] ?></td>
        <td><?= htmlspecialchars($u['name']) ?></td>
        <td><?= htmlspecialchars($u['address']) ?></td>
        <td><?= htmlspecialchars($u['phone']) ?></td>
        <td><?= htmlspecialchars($u['email']) ?></td>
        <td><?= $u['is_admin'] ? 'Yes' : 'No' ?></td>
        <td>
          <a href="manage_users.php?edit=<?= $u['id'] ?>" class="btn btn-edit">Edit</a>
          <a href="manage_users.php?delete=<?= $u['id'] ?>"
             class="btn btn-delete"
             onclick="return confirm('Delete this user?');">
            Delete
          </a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>
