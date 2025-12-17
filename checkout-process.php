<?php
session_start();
require_once 'db.php'; // PDO connection

// === SECURITY: Only accept JSON POST from checkout.php ===
header('Content-Type: application/json');

// Read raw POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items']) || !is_array($input['items'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid or missing order data.'
    ]);
    exit;
}

// === VALIDATE REQUIRED FIELDS ===
$required = ['order_id', 'customer_id', 'customer_name', 'customer_email', 'phone', 'shipping_address', 'payment_method', 'subtotal', 'shipping', 'total'];
foreach ($required as $field) {
    if (!isset($input[$field]) || $input[$field] === '') {
        echo json_encode([
            'success' => false,
            'message' => "Missing required field: $field"
        ]);
        exit;
    }
}

// === SANITIZE INPUT ===
$order_id         = trim($input['order_id']);
$customer_id      = trim($input['customer_id']);
$customer_name    = trim($input['customer_name']);
$customer_email   = trim($input['customer_email']);
$phone            = trim($input['phone']);
$shipping_address = trim($input['shipping_address']);
$payment_method   = strtolower(trim($input['payment_method']));
$subtotal         = (float)$input['subtotal'];
$shipping         = (float)$input['shipping'];
$total            = (float)$input['total'];

// Validate totals
if ($total !== round($subtotal + $shipping, 2)) {
    echo json_encode([
        'success' => false,
        'message' => 'Total amount mismatch.'
    ]);
    exit;
}

// Validate payment method
$valid_payments = ['bank', 'upi', 'cod'];
if (!in_array($payment_method, $valid_payments)) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid payment method.'
    ]);
    exit;
}

// === START TRANSACTION ===
try {
    $pdo->beginTransaction();

    // === INSERT INTO `orders` TABLE ===
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            order_id, customer_id, customer_name, customer_email, phone,
            shipping_address, payment_method, subtotal, shipping, total,
            status, created_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW()
        )
    ");

    $stmt->execute([
        $order_id,
        $customer_id,
        $customer_name,
        $customer_email,
        $phone,
        $shipping_address,
        $payment_method,
        $subtotal,
        $shipping,
        $total
    ]);

    // === INSERT INTO `order_items` TABLE ===
    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (
            order_id, product_id, product_name, product_image, quantity, price
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($input['items'] as $item) {
        $product_id     = $item['productId'] ?? $item['id'] ?? null;
        $product_name   = $item['productName'] ?? 'Unknown Product';
        $product_image  = $item['productImage'] ?? '';
        $quantity       = (int)($item['quantity'] ?? 1);
        $price          = (float)($item['productPrice'] ?? 0);

        if (!$product_id || $quantity <= 0 || $price <= 0) {
            throw new Exception("Invalid item data: " . json_encode($item));
        }

        $itemStmt->execute([
            $order_id,
            $product_id,
            $product_name,
            $product_image,
            $quantity,
            $price
        ]);
    }

    // === COMMIT TRANSACTION ===
    $pdo->commit();

    // === CLEAR CART FROM SESSION ===
    unset($_SESSION['cart']);

    // === SUCCESS RESPONSE ===
    echo json_encode([
        'success' => true,
        'order_id' => $order_id,
        'message' => 'Order placed successfully!',
        'status' => 'pending'
    ]);

} catch (Exception $e) {
    // === ROLLBACK ON ERROR ===
    $pdo->rollBack();

    // Log error (optional)
    error_log("Checkout Error: " . $e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => 'Failed to place order. Please try again.'
    ]);
}
?>