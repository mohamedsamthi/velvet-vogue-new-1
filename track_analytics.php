<?php
// track_analytics.php
session_start();

$analytics_file = 'data/analytics.json';

// Create directory if not exists
if (!is_dir('data')) {
    mkdir('data', 0777, true);
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if ($input) {
    $action = $input['action'] ?? '';
    $product_id = $input['product_id'] ?? '';
    $product_name = $input['product_name'] ?? '';
    
    // Load existing analytics
    $analytics = [];
    if (file_exists($analytics_file)) {
        $analytics = json_decode(file_get_contents($analytics_file), true) ?? [];
    }
    
    // Initialize product analytics if not exists
    if (!isset($analytics[$product_id])) {
        $analytics[$product_id] = [
            'views' => 0,
            'cart_adds' => 0,
            'name' => $product_name
        ];
    }
    
    // Update analytics based on action
    switch ($action) {
        case 'product_view':
            $analytics[$product_id]['views']++;
            break;
        case 'cart_add':
            $analytics[$product_id]['cart_adds']++;
            break;
    }
    
    // Save updated analytics
    file_put_contents($analytics_file, json_encode($analytics, JSON_PRETTY_PRINT));
    
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'No data received']);
}
?>