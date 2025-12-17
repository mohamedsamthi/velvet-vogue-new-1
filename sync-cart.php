<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $_SESSION['server_cart'] = $data['cart'];
    echo json_encode(['status' => 'synced']);
}
?>