<?php
if (!file_exists('config/db.php')) {
    header("Location: install/index.php");
    exit;
}
require_once 'config/db.php';
require_once 'includes/functions.php';
$pageTitle = "Dashboard";
require_once 'includes/header.php';

// Fetch stats
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $totalProducts = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM suppliers");
    $totalSuppliers = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT SUM(total_amount) FROM sales");
    $totalSales = $stmt->fetchColumn() ?: 0;

    $stmt = $pdo->query("SELECT SUM(profit) FROM sales");
    $totalProfit = $stmt->fetchColumn() ?: 0;

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<div class="dashboard-grid">
    <div class="stat-card">
        <h3><?= $totalProducts ?></h3>
        <p>Total Products</p>
    </div>
    <div class="stat-card">
        <h3><?= $totalSuppliers ?></h3>
        <p>Suppliers</p>
    </div>
    <div class="stat-card">
        <h3><?= formatCurrency($totalSales) ?></h3>
        <p>Total Sales</p>
    </div>
    <div class="stat-card">
        <h3><?= formatCurrency($totalProfit) ?></h3>
        <p>Total Profit</p>
    </div>
</div>

<div class="card" style="margin-top: 20px;">
    <div class="card-header">
        Recent Sales
    </div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Date</th>
                <th>Amount</th>
                <th>Profit</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt = $pdo->query("SELECT * FROM sales ORDER BY created_at DESC LIMIT 5");
            while ($row = $stmt->fetch()) {
                echo "<tr>
                    <td>#{$row['id']}</td>
                    <td>{$row['created_at']}</td>
                    <td>" . formatCurrency($row['total_amount']) . "</td>
                    <td>" . formatCurrency($row['profit']) . "</td>
                </tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
