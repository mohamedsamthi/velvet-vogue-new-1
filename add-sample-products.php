<?php
// add-sample-products.php
session_start();

// Check if user is admin (optional)
// if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
//     header('Location: login.php');
//     exit;
// }

$products_file = 'data/products.json';

// Create directory and file if they don't exist
if (!is_dir('data')) {
    mkdir('data', 0777, true);
}
if (!file_exists($products_file)) {
    file_put_contents($products_file, '[]');
}

// Sample products data
$sample_products = [
    [
        'id' => 'prod_' . uniqid(),
        'name' => 'Classic White T-Shirt',
        'category' => 'Men',
        'description' => 'Premium cotton t-shirt for everyday wear. Comfortable and stylish design perfect for casual outings.',
        'price' => 29.99,
        'rating' => 4.5,
        'image' => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
        'stock' => 50,
        'featured' => true,
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'id' => 'prod_' . uniqid(),
        'name' => 'Designer Denim Jacket',
        'category' => 'Women', 
        'description' => 'Trendy denim jacket with modern fit. Perfect for casual outings and stylish looks.',
        'price' => 89.99,
        'rating' => 4.8,
        'image' => 'https://images.unsplash.com/photo-1551028719-00167b16eac5?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
        'stock' => 25,
        'featured' => true,
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'id' => 'prod_' . uniqid(),
        'name' => 'Summer Floral Dress',
        'category' => 'Women',
        'description' => 'Elegant summer floral dress with comfortable fit. Perfect for summer parties.',
        'price' => 79.99,
        'rating' => 4.6,
        'image' => 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
        'stock' => 30,
        'featured' => false,
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'id' => 'prod_' . uniqid(),
        'name' => 'Sports Sneakers',
        'category' => 'Footwear',
        'description' => 'Comfortable sports sneakers for daily wear and workouts. Lightweight and durable.',
        'price' => 69.99,
        'rating' => 4.5,
        'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
        'stock' => 40,
        'featured' => false,
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'id' => 'prod_' . uniqid(),
        'name' => 'Leather Handbag',
        'category' => 'Accessories',
        'description' => 'Genuine leather handbag with multiple compartments. Stylish and practical.',
        'price' => 129.99,
        'rating' => 4.7,
        'image' => 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
        'stock' => 15,
        'featured' => true,
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'id' => 'prod_' . uniqid(),
        'name' => 'Slim Fit Jeans',
        'category' => 'Men',
        'description' => 'Comfortable slim fit jeans with stretch material. Perfect for casual wear.',
        'price' => 59.99,
        'rating' => 4.4,
        'image' => 'https://images.unsplash.com/photo-1542272604-787c3835535d?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
        'stock' => 35,
        'featured' => false,
        'created_at' => date('Y-m-d H:i:s')
    ]
];

// Save sample products to JSON file
if (file_put_contents($products_file, json_encode($sample_products, JSON_PRETTY_PRINT))) {
    $message = "✅ " . count($sample_products) . " sample products added successfully!";
    $alert_type = "success";
} else {
    $message = "❌ Failed to add sample products!";
    $alert_type = "danger";
}

// Redirect back to setup page
header("Location: setup-products.php?message=" . urlencode($message) . "&type=" . $alert_type);
exit;
?>