<?php
require_once '../config/db.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];
        $outlet_id = $_POST['outlet_id'] ?: null;

        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, outlet_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $password, $role, $outlet_id]);
            echo json_encode(['success' => true, 'message' => 'User added successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'list') {
        $stmt = $pdo->query("
            SELECT u.*, o.name as outlet_name 
            FROM users u 
            LEFT JOIN outlets o ON u.outlet_id = o.id 
            ORDER BY u.created_at DESC
        ");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}
?>
