<?php
header('Content-Type: application/json');

session_start();

// === LOGIN CHECK (Admin Only) ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (json_last_error() !== JSON_ERROR_NONE || !isset($input['index']) || !isset($input['status'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$index = intval($input['index']);
$new_status = trim($input['status']);

$orders_file = __DIR__ . '/data/orders.json';
if (!file_exists($orders_file)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Order file not found']);
    exit;
}

$orders = json_decode(file_get_contents($orders_file), true) ?? [];
if (!isset($orders[$index])) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

$orders[$index]['status'] = $new_status;
if (file_put_contents($orders_file, json_encode($orders, JSON_PRETTY_PRINT)) === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update order status']);
    exit;
}

http_response_code(200);
echo json_encode(['success' => true, 'message' => 'Order status updated']);
?>