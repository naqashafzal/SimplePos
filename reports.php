<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
$pageTitle = "Reports & Analytics";
require_once 'includes/header.php';

// Date Filter
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

try {
    // Sales & Profit Summary
    $stmt = $pdo->prepare("SELECT 
        COUNT(*) as total_transactions,
        SUM(total_amount) as total_revenue,
        SUM(profit) as total_profit
        FROM sales 
        WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$startDate, $endDate]);
    $summary = $stmt->fetch();

    // Daily Sales Chart Data (Simplified for Table)
    $stmt = $pdo->prepare("SELECT 
        DATE(created_at) as date, 
        SUM(total_amount) as revenue, 
        SUM(profit) as profit 
        FROM sales 
        WHERE DATE(created_at) BETWEEN ? AND ? 
        GROUP BY DATE(created_at) 
        ORDER BY date DESC");
    $stmt->execute([$startDate, $endDate]);
    $dailySales = $stmt->fetchAll();

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<div class="card">
    <div class="card-header">Filter Reports</div>
    <form method="GET" style="display: flex; gap: 15px; align-items: flex-end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label>Start Date</label>
            <input type="date" name="start_date" class="form-control" value="<?= $startDate ?>">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label>End Date</label>
            <input type="date" name="end_date" class="form-control" value="<?= $endDate ?>">
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<div class="dashboard-grid">
    <div class="stat-card">
        <h3><?= $summary['total_transactions'] ?? 0 ?></h3>
        <p>Transactions</p>
    </div>
    <div class="stat-card">
        <h3><?= formatCurrency($summary['total_revenue'] ?? 0) ?></h3>
        <p>Total Revenue</p>
    </div>
    <div class="stat-card">
        <h3 style="color: #2ecc71;"><?= formatCurrency($summary['total_profit'] ?? 0) ?></h3>
        <p>Total Profit</p>
    </div>
</div>

<div class="card" style="margin-top: 20px;">
    <div class="card-header">Daily Performance</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Revenue</th>
                <th>Profit</th>
                <th>Margin</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($dailySales as $day): 
                $margin = ($day['revenue'] > 0) ? ($day['profit'] / $day['revenue']) * 100 : 0;
            ?>
                <tr>
                    <td><?= $day['date'] ?></td>
                    <td><?= formatCurrency($day['revenue']) ?></td>
                    <td><?= formatCurrency($day['profit']) ?></td>
                    <td><?= number_format($margin, 1) ?>%</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
