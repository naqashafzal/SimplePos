<?php
require_once 'config/db.php';
$pageTitle = "Manage Categories";
require_once 'includes/header.php';

// Handle Add Category
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->execute([$name]);
            $message = '<div class="alert success">Category added successfully!</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert error">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: categories.php");
    exit;
}
?>

<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">Add New Category</div>
        <?= $message ?>
        <form method="POST" action="">
            <div class="form-group">
                <label>Category Name</label>
                <input type="text" name="name" class="form-control" required placeholder="e.g. Electronics, Groceries">
            </div>
            <button type="submit" name="add_category" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Category
            </button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">Category List</div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $stmt = $pdo->query("SELECT * FROM categories ORDER BY id DESC");
                while ($row = $stmt->fetch()) {
                    echo "<tr>
                        <td>{$row['id']}</td>
                        <td>{$row['name']}</td>
                        <td>
                            <a href='categories.php?delete={$row['id']}' class='btn btn-danger' style='padding: 5px 10px; font-size: 0.8rem;' onclick='return confirm(\"Delete this category?\")'>
                                <i class='fas fa-trash'></i>
                            </a>
                        </td>
                    </tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
