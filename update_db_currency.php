<?php
require_once 'config/db.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS system_settings (
        setting_key VARCHAR(50) PRIMARY KEY,
        setting_value TEXT
    )";
    $pdo->exec($sql);
    
    // Insert default currency if not exists
    $stmt = $pdo->query("SELECT COUNT(*) FROM system_settings WHERE setting_key = 'currency_symbol'");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO system_settings (setting_key, setting_value) VALUES ('currency_symbol', '$')");
        echo "Default currency set to $.<br>";
    }

    echo "System settings table created/updated successfully.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
