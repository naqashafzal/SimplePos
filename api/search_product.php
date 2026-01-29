<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$query = $_GET['q'] ?? '';
$category = $_GET['category'] ?? '';

try {
    $sql = "SELECT * FROM products WHERE (name LIKE ? OR sku LIKE ?)";
    $params = ["%$query%", "%$query%"];

    if (!empty($category)) {
        $sql .= " AND category_id = ?";
        $params[] = $category;
    }

    $sql .= " LIMIT 50";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
    echo json_encode($products);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
