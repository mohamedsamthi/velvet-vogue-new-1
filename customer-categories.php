<?php
session_start();

// === AUTH CHECK (Optional for customers) ===
$logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$user_name = $logged_in ? htmlspecialchars($_SESSION['user_name'] ?? 'Guest') : 'Guest';

// === DATA FILES ===
$products_file = 'data/products.json';

// Create data folder
if (!is_dir('data')) {
    mkdir('data', 0777, true);
    error_log('Created data directory at ' . date('Y-m-d H:i:s T'));
}

// Initialize products file
if (!file_exists($products_file)) {
    file_put_contents($products_file, '[]');
    error_log('Initialized products.json at ' . date('Y-m-d H:i:s T'));
}

// Load products
$products = json_decode(file_get_contents($products_file), true) ?? [];
if (json_last_error() !== JSON_ERROR_NONE) {
    error_log('JSON Error: ' . json_last_error_msg());
    $products = [];
}

// === Extract unique categories with product count ===
$categories = [];
$category_counts = [];

foreach ($products as $product) {
    $cat = $product['category'] ?? 'Uncategorized';
    $in_stock = ($product['stock'] ?? 0) > 0;

    if ($in_stock) {
        $categories[$cat] = true;
        $category_counts[$cat] = ($category_counts[$cat] ?? 0) + 1;
    }
}
$categories = array_keys($categories);

// Sort alphabetically
sort($categories);

// === Sample Featured Products (can be dynamic later) ===
$featured_products = [
    ['name' => 'Premium Cotton T-Shirt', 'price' => 1299, 'icon' => 'fas fa-tshirt'],
    ['name' => 'Designer Jeans', 'price' => 2599, 'icon' => 'fas fa-vest'],
    ['name' => 'Casual Sneakers', 'price' => 3499, 'icon' => 'fas fa-shoe-prints'],
    ['name' => 'Silver Necklace', 'price' => 1899, 'icon' => 'fas fa-gem']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(to bottom, #f0f8ff, #f8f9fa);
            color: #333;
            min-height: 100vh;
        }
        
        .navbar {
            background: #2c3e50;
            padding: 1rem 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        .navbar-brand {
            color: white !important;
            font-weight: 800;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .navbar-brand i {
            color: #f1c40f;
        }

        .btn-back {
            background: transparent;
            border: 2px solid white;
            color: white;
            padding: 0.55rem 1.2rem;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-back:hover {
            background: white;
            color: #2c3e50;
            transform: translateY(-2px);
        }

        .categories-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .page-title {
            color: #2c3e50;
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        
        .page-subtitle {
            color: #666;
            font-size: 1.1rem;
        }
        
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .category-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 1px solid #e0e0e0;
            opacity: 0;
            transform: translateY(30px);
            animation: fadeInUp 0.6s ease-out forwards;
        }
        
        .category-card:nth-child(1) { animation-delay: 0.1s; }
        .category-card:nth-child(2) { animation-delay: 0.2s; }
        .category-card:nth-child(3) { animation-delay: 0.3s; }
        .category-card:nth-child(4) { animation-delay: 0.4s; }
        .category-card:nth-child(5) { animation-delay: 0.5s; }
        .category-card:nth-child(6) { animation-delay: 0.6s; }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .category-image {
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3.5rem;
            position: relative;
            overflow: hidden;
        }
        
        .category-image::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(135deg, rgba(0,0,0,0.1), rgba(0,0,0,0.3));
        }

        .category-content {
            padding: 1.5rem;
        }
        
        .category-title {
            font-size: 1.35rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .category-description {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 1rem;
            line-height: 1.6;
        }
        
        .category-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid #e0e0e0;
        }
        
        .products-count {
            color: #3498db;
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        .btn-explore {
            background: #2c3e50;
            color: white;
            border: none;
            padding: 0.55rem 1.1rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }
        
        .btn-explore:hover {
            background: #34495e;
            color: white;
            transform: translateY(-2px);
        }

        .featured-section {
            margin-top: 4rem;
            padding: 2rem 0;
            background: white;
            border-radius: 16px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .section-title {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 2rem;
            font-size: 1.9rem;
            font-weight: 700;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .product-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid #e0e0e0;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            background: white;
        }
        
        .product-icon {
            font-size: 2.8rem;
            color: #3498db;
            margin-bottom: 1rem;
        }
        
        .product-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        
        .product-price {
            color: #e74c3c;
            font-weight: bold;
            font-size: 1.2rem;
        }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .categories-grid, .products-grid {
                grid-template-columns: 1fr;
            }
            .page-title { font-size: 2.2rem; }
            .navbar-brand { font-size: 1.5rem; }
        }
    </style>
</head>
<body>

    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="customer-dashboard.php" class="navbar-brand">
                <i class="fas fa-crown"></i> VELVET VOGUE
            </a>
            <a href="customer-dashboard.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </nav>

    <div class="categories-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Our Categories</h1>
            <p class="page-subtitle">Discover our exclusive collection of premium fashion</p>
        </div>

        <!-- Dynamic Categories Grid -->
        <div class="categories-grid">
            <?php 
            $icon_map = [
                "men's clothing" => ['icon' => 'fas fa-tshirt', 'color' => '#3498db'],
                "women's clothing" => ['icon' => 'fas fa-female', 'color' => '#e74c3c'],
                "kids fashion" => ['icon' => 'fas fa-child', 'color' => '#f39c12'],
                "accessories" => ['icon' => 'fas fa-gem', 'color' => '#9b59b6'],
                "footwear" => ['icon' => 'fas fa-shoe-prints', 'color' => '#27ae60'],
                "ethnic wear" => ['icon' => 'fas fa-palette', 'color' => '#e67e22'],
            ];

            foreach ($categories as $cat): 
                $lower = strtolower($cat);
                $icon = $icon_map[$lower]['icon'] ?? 'fas fa-box';
                $color = $icon_map[$lower]['color'] ?? '#95a5a6';
                $count = $category_counts[$cat] ?? 0;
                $link = "customer-products.php?category=" . urlencode($cat);
            ?>
            <div class="category-card">
                <div class="category-image" style="background: linear-gradient(45deg, <?php echo $color; ?>, <?php echo adjustBrightness($color, -30); ?>);">
                    <i class="<?php echo $icon; ?>"></i>
                </div>
                <div class="category-content">
                    <h3 class="category-title"><?php echo htmlspecialchars($cat); ?></h3>
                    <p class="category-description">
                        Explore premium <?php echo strtolower($cat); ?> with the latest trends and designs.
                    </p>
                    <div class="category-stats">
                        <span class="products-count">🔄 <?php echo $count; ?>+ Products</span>
                        <a href="<?php echo $link; ?>" class="btn-explore">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($categories)): ?>
            <div class="text-center py-5 w-100">
                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                <h4>No categories available</h4>
                <p class="text-muted">Please check back later!</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Featured Products -->
        <div class="featured-section">
            <h2 class="section-title">Featured Products</h2>
            <div class="products-grid">
                <?php foreach ($featured_products as $fp): ?>
                <div class="product-card">
                    <div class="product-icon">
                        <i class="<?php echo $fp['icon']; ?>"></i>
                    </div>
                    <h4 class="product-name"><?php echo htmlspecialchars($fp['name']); ?></h4>
                    <div class="product-price">₹<?php echo number_format($fp['price']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Helper Function for Color -->
    <?php
    function adjustBrightness($hex, $adjust) {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $r = max(0, min(255, $r + $adjust));
        $g = max(0, min(255, $g + $adjust));
        $b = max(0, min(255, $b + $adjust));
        return sprintf("#%02x%02x%02x", $r, $g, $b);
    }
    ?>

    <script>
        // Optional: Add scroll reveal animation
        window.addEventListener('scroll', function() {
            document.querySelectorAll('.category-card, .product-card').forEach(el => {
                const rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight - 100) {
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }
            });
        });
    </script>
</body>
</html>