<?php
require_once '../config/db.php';

header('Content-Type: application/json');

// Get JSON input
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'No items in cart']);
    exit;
}

try {
    $pdo->beginTransaction();

    $totalAmount = 0;
    $totalProfit = 0;
    $saleItems = [];

    // Calculate totals and verify stock
    foreach ($data['items'] as $item) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$item['id']]);
        $product = $stmt->fetch();

        if (!$product) {
            throw new Exception("Product ID {$item['id']} not found");
        }

        if ($product['stock_quantity'] < $item['quantity']) {
            throw new Exception("Insufficient stock for {$product['name']}");
        }

        $price = $product['sell_price'];
        $cost = $product['buy_price'];
        $subtotal = $price * $item['quantity'];
        $profit = ($price - $cost) * $item['quantity'];

        $totalAmount += $subtotal;
        $totalProfit += $profit;

        $saleItems[] = [
            'product_id' => $product['id'],
            'quantity' => $item['quantity'],
            'price' => $price,
            'subtotal' => $subtotal,
            'profit' => $profit
        ];
    }

    $discount = isset($data['discount']) ? floatval($data['discount']) : 0;
    $paymentMethod = isset($data['payment_method']) ? $data['payment_method'] : 'Cash';
    
    // Recalculate total with discount
    $finalTotal = max(0, $totalAmount - $discount);

    // Insert Sale
    $stmt = $pdo->prepare("INSERT INTO sales (total_amount, profit, discount, payment_method) VALUES (?, ?, ?, ?)");
    $stmt->execute([$finalTotal, $totalProfit, $discount, $paymentMethod]);
    $saleId = $pdo->lastInsertId();

    // Insert Sale Items and Update Stock
    // Note: 'profit' column does not exist in sale_items table based on schema
    $stmtItem = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
    $stmtStock = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");

    foreach ($saleItems as $item) {
        $stmtItem->execute([
            $saleId,
            $item['product_id'],
            $item['quantity'],
            $item['price'],
            $item['subtotal']
        ]);

        $stmtStock->execute([$item['quantity'], $item['product_id']]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Sale completed successfully!', 'sale_id' => $saleId]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
