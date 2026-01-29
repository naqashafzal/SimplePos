<?php
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['backup_file'])) {
    
    $file = $_FILES['backup_file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        die("Upload failed with error code " . $file['error']);
    }

    $sql = file_get_contents($file['tmp_name']);
    
    try {
        // Disable foreign key checks to allow dropping tables
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        
        // Get all tables and drop them
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $pdo->exec("DROP TABLE IF EXISTS $table");
        }

        // Execute the SQL file
        $pdo->exec($sql);
        
        // Re-enable foreign key checks
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

        echo "<script>alert('Database restored successfully!'); window.location.href = '../settings.php';</script>";
        
    } catch (PDOException $e) {
        die("Error restoring database: " . $e->getMessage());
    }

} else {
    header("Location: ../settings.php");
}
?>
