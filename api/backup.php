<?php
require_once '../config/db.php';

// Configuration
$filename = 'pos_db_backup_' . date('Y-m-d_H-i-s') . '.sql';
$tables = array();

// Get all tables
$stmt = $pdo->query('SHOW TABLES');
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    $tables[] = $row[0];
}

$sqlScript = "";

foreach ($tables as $table) {
    // Prepare SQLscript for creating table structure
    $stmt = $pdo->query('SHOW CREATE TABLE ' . $table);
    $row = $stmt->fetch(PDO::FETCH_NUM);
    $sqlScript .= "\n\n" . $row[1] . ";\n\n";

    // Prepare SQLscript for dumping data
    $stmt = $pdo->query('SELECT * FROM ' . $table);
    $columnCount = $stmt->columnCount();

    for ($i = 0; $i < $columnCount; $i++) {
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $sqlScript .= "INSERT INTO $table VALUES(";
            for ($j = 0; $j < $columnCount; $j++) {
                $row[$j] = $row[$j];

                if (isset($row[$j])) {
                    $sqlScript .= '"' . addslashes($row[$j]) . '"';
                } else {
                    $sqlScript .= '""';
                }
                if ($j < ($columnCount - 1)) {
                    $sqlScript .= ',';
                }
            }
            $sqlScript .= ");\n";
        }
    }
    $sqlScript .= "\n";
}

// Download the SQL backup file to the browser
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename=' . basename($filename));
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . strlen($sqlScript));
ob_clean();
flush();
echo $sqlScript;
exit;
?>
