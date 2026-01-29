<?php
require_once 'config/db.php';

echo "<h2>Database Update Script</h2>";

try {
    // 1. Create Outlets Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `outlets` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(100) NOT NULL,
        `address` text DEFAULT NULL,
        `phone` varchar(20) DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    echo "Checked/Created 'outlets' table.<br>";

    // 2. Create Users Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `username` varchar(50) NOT NULL,
        `password` varchar(255) NOT NULL,
        `role` enum('admin','cashier') NOT NULL DEFAULT 'cashier',
        `outlet_id` int(11) DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `username` (`username`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    echo "Checked/Created 'users' table.<br>";

    // 3. Create System Settings Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `system_settings` (
        `setting_key` varchar(50) NOT NULL,
        `setting_value` text DEFAULT NULL,
        PRIMARY KEY (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    echo "Checked/Created 'system_settings' table.<br>";

    // 4. Update Sales Table (Add Columns)
    $columns = $pdo->query("SHOW COLUMNS FROM sales")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('discount', $columns)) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN discount decimal(10,2) DEFAULT 0.00 AFTER total_amount");
        echo "Added 'discount' column to sales.<br>";
    }
    
    if (!in_array('payment_method', $columns)) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN payment_method varchar(50) DEFAULT 'Cash' AFTER discount");
        echo "Added 'payment_method' column to sales.<br>";
    }

    if (!in_array('profit', $columns)) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN profit decimal(10,2) NOT NULL DEFAULT 0.00 AFTER payment_method");
        echo "Added 'profit' column to sales.<br>";
    }

    // 5. Insert Default Settings if missing
    $stmt = $pdo->prepare("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
    $stmt->execute(['currency_symbol', '$']);
    $stmt->execute(['company_name', 'My POS System']);
    echo "Checked/Inserted default settings.<br>";

    // 6. Insert Default Admin User if no users exist
    $userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($userCount == 0) {
        $pass = password_hash('password', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->execute(['admin', $pass, 'admin']);
        echo "Created default admin user (admin/password).<br>";
    }

    echo "<h3 style='color: green;'>Database Update Completed Successfully!</h3>";
    echo "<a href='index.php'>Go to Dashboard</a>";

} catch (PDOException $e) {
    echo "<h3 style='color: red;'>Error: " . $e->getMessage() . "</h3>";
}
?>
