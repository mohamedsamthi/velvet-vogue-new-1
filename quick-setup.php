<?php
// quick-setup.php
$data_dir = 'data';
$products_file = $data_dir . '/products.json';

// Create directory if not exists
if (!is_dir($data_dir)) {
    mkdir($data_dir, 0777, true);
    echo "📁 data directory created<br>";
}

// Create products.json file if not exists
if (!file_exists($products_file)) {
    file_put_contents($products_file, '[]');
    echo "📄 products.json file created<br>";
}

// Check if setup was successful
if (file_exists($products_file) && is_writable($products_file)) {
    echo "🎉 <strong>Setup Completed Successfully!</strong><br>";
    echo "✅ Your products JSON system is ready<br>";
    echo "📍 File: " . realpath($products_file) . "<br><br>";
    
    echo "<a href='admin-products.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>";
    echo "🚀 Go to Admin Panel";
    echo "</a>";
    
    echo "<a href='customer-dashboard.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>";
    echo "👀 View Customer Dashboard";
    echo "</a>";
} else {
    echo "❌ <strong>Setup Failed!</strong><br>";
    echo "Please check file permissions manually.";
}
?>