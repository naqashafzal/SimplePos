<?php
require_once 'config/db.php';

try {
    $pdo->exec("ALTER TABLE sales ADD COLUMN discount DECIMAL(10,2) DEFAULT 0.00");
    echo "Added discount column.<br>";
} catch (PDOException $e) {
    echo "Discount column might already exist: " . $e->getMessage() . "<br>";
}

try {
    $pdo->exec("ALTER TABLE sales ADD COLUMN payment_method VARCHAR(50) DEFAULT 'Cash'");
    echo "Added payment_method column.<br>";
} catch (PDOException $e) {
    echo "Payment method column might already exist: " . $e->getMessage() . "<br>";
}

echo "Database update complete.";
?>
