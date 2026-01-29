<?php
require_once 'config/db.php';

try {
    $stmt = $pdo->query("SELECT DATABASE()");
    $dbName = $stmt->fetchColumn();
    
    echo "<div style='font-family: sans-serif; padding: 20px; background: #d1fae5; color: #065f46; border-radius: 8px; border: 1px solid #a7f3d0; max-width: 600px; margin: 50px auto; text-align: center;'>";
    echo "<h2 style='margin-top: 0;'>✅ Database Connected!</h2>";
    echo "<p>Successfully connected to MySQL database: <strong>$dbName</strong></p>";
    echo "<p>Host: localhost</p>";
    echo "</div>";
} catch (PDOException $e) {
    echo "<div style='font-family: sans-serif; padding: 20px; background: #fee2e2; color: #991b1b; border-radius: 8px; border: 1px solid #fecaca; max-width: 600px; margin: 50px auto; text-align: center;'>";
    echo "<h2 style='margin-top: 0;'>❌ Connection Failed</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "</div>";
}
?>
