<?php
require_once '../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$sqlFile = '../install/database.sql';

if (!file_exists($sqlFile)) {
    echo json_encode(['success' => false, 'message' => 'Database file not found']);
    exit;
}

try {
    // Disable foreign key checks to allow dropping tables
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    // Get all tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Drop all tables
    foreach ($tables as $table) {
        $pdo->exec("DROP TABLE IF EXISTS `$table`");
    }

    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    // Read and execute SQL file
    $sql = file_get_contents($sqlFile);
    
    // Split SQL into individual queries (basic split by semicolon)
    // Note: This is a simple splitter and might fail with complex stored procedures or triggers containing semicolons
    // But for the provided database.sql it should be sufficient.
    // A more robust way is to use the PDO exec directly if it supports multiple queries, 
    // but typically it's safer to execute one by one or use a specific importer.
    // However, for this simple schema, PDO::exec($sql) might work if emulation is enabled or driver supports it.
    // Let's try executing the whole block first, as MySQL usually supports multiple statements.
    
    $pdo->exec($sql);

    echo json_encode(['success' => true, 'message' => 'Database reset successfully']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
