<?php
// Database configuration and functions
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'velvet_vogue');

// Create connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    $pdo = null;
}

// Start session and check login status
session_start();
if (!isset($_SESSION['loggedin'])) {
    $_SESSION['loggedin'] = false;
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: footwear.php');
    exit;
}

$isLoggedIn = $_SESSION['loggedin'];

// Footwear Products Data
function getFootwearProducts($pdo) {
    return [
        [
            'ProductID' => 41,
            'ProductName' => 'Classic Leather Boots',
            'Description' => 'Premium leather boots with comfortable sole and stylish design.',
            'Size' => '7,8,9,10,11',
            'Color' => 'Brown',
            'Price' => 89.99,
            'StockQuantity' => 30,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Boots',
            'Rating' => 4.6
        ],
        [
            'ProductID' => 42,
            'ProductName' => 'Running Sneakers',
            'Description' => 'Lightweight running sneakers with cushion technology for maximum comfort.',
            'Size' => '8,9,10,11,12',
            'Color' => 'White',
            'Price' => 69.99,
            'StockQuantity' => 45,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Sneakers',
            'Rating' => 4.5
        ],
        [
            'ProductID' => 43,
            'ProductName' => 'Formal Oxford Shoes',
            'Description' => 'Elegant oxford shoes perfect for formal occasions and office wear.',
            'Size' => '7,8,9,10,11',
            'Color' => 'Black',
            'Price' => 79.99,
            'StockQuantity' => 25,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Formal Shoes',
            'Rating' => 4.7
        ],
        [
            'ProductID' => 44,
            'ProductName' => 'Casual Loafers',
            'Description' => 'Comfortable loafers for casual outings and everyday wear.',
            'Size' => '8,9,10,11',
            'Color' => 'Tan',
            'Price' => 59.99,
            'StockQuantity' => 35,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Loafers',
            'Rating' => 4.4
        ],
        [
            'ProductID' => 45,
            'ProductName' => 'Designer High Heels',
            'Description' => 'Stylish high heels with comfortable padding and elegant design.',
            'Size' => '6,7,8,9',
            'Color' => 'Red',
            'Price' => 74.99,
            'StockQuantity' => 20,
            'ImageURL' => 'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Heels',
            'Rating' => 4.6
        ],
        [
            'ProductID' => 46,
            'ProductName' => 'Sports Sandals',
            'Description' => 'Durable sports sandals with adjustable straps and comfortable footbed.',
            'Size' => '7,8,9,10,11',
            'Color' => 'Blue',
            'Price' => 34.99,
            'StockQuantity' => 50,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Sandals',
            'Rating' => 4.3
        ],
        [
            'ProductID' => 47,
            'ProductName' => 'Winter Boots',
            'Description' => 'Warm winter boots with insulation and waterproof technology.',
            'Size' => '7,8,9,10,11',
            'Color' => 'Black',
            'Price' => 99.99,
            'StockQuantity' => 15,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Winter Boots',
            'Rating' => 4.8
        ],
        [
            'ProductID' => 48,
            'ProductName' => 'Canvas Sneakers',
            'Description' => 'Lightweight canvas sneakers perfect for casual everyday wear.',
            'Size' => '8,9,10,11,12',
            'Color' => 'White',
            'Price' => 44.99,
            'StockQuantity' => 40,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Sneakers',
            'Rating' => 4.4
        ],
        [
            'ProductID' => 49,
            'ProductName' => 'Dress Shoes',
            'Description' => 'Classic dress shoes with polished finish for formal events.',
            'Size' => '7,8,9,10,11',
            'Color' => 'Brown',
            'Price' => 84.99,
            'StockQuantity' => 22,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Formal Shoes',
            'Rating' => 4.7
        ],
        [
            'ProductID' => 50,
            'ProductName' => 'Comfort Slip-ons',
            'Description' => 'Easy slip-on shoes with memory foam for all-day comfort.',
            'Size' => '8,9,10,11',
            'Color' => 'Navy',
            'Price' => 49.99,
            'StockQuantity' => 38,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Casual Shoes',
            'Rating' => 4.5
        ]
    ];
}

$footwearProducts = getFootwearProducts($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Footwear - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #8B4513;
            --secondary-color: #D2B48C;
            --accent-color: #A52A2A;
            --gold-color: #FFD700;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 76px;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        
        .hero-section {
            background: linear-gradient(135deg, #ff7e5f 0%, #feb47b 100%);
            color: white;
            padding: 100px 0;
            text-align: center;
            margin-bottom: 50px;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }
        
        .hero-subtitle {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        
        .product-card {
            border: none;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transition: all 0.4s ease;
            border-radius: 20px;
            overflow: hidden;
            background: white;
            height: 100%;
        }
        
        .product-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .card-img-container {
            height: 280px;
            overflow: hidden;
            position: relative;
        }
        
        .card-img-top {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        
        .product-card:hover .card-img-top {
            transform: scale(1.1);
        }
        
        .product-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(139, 69, 19, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .product-card:hover .product-overlay {
            opacity: 1;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-direction: column;
            width: 80%;
        }
        
        .btn-quick-view {
            background: white;
            color: var(--primary-color);
            border: 2px solid white;
            padding: 12px 20px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-quick-view:hover {
            background: transparent;
            color: white;
            transform: translateY(-2px);
        }
        
        .btn-add-cart {
            background: var(--gold-color);
            color: #333;
            border: 2px solid var(--gold-color);
            padding: 12px 20px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-add-cart:hover {
            background: transparent;
            color: var(--gold-color);
            transform: translateY(-2px);
        }
        
        .price {
            color: var(--accent-color);
            font-weight: bold;
            font-size: 1.4rem;
        }
        
        .section-title {
            color: #2c3e50;
            font-weight: bold;
            margin-bottom: 2rem;
            position: relative;
            text-align: center;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
            border-radius: 2px;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(139, 69, 19, 0.3);
        }
        
        .category-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--primary-color);
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .rating {
            color: var(--gold-color);
            font-size: 0.9rem;
        }
        
        .social-links a {
            color: white;
            font-size: 1.3rem;
            transition: all 0.3s ease;
        }
        
        .social-links a:hover {
            color: var(--secondary-color);
            transform: translateY(-3px);
        }
        
        footer {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            margin-top: 80px;
        }
        
        .cart-counter {
            font-size: 0.7rem;
            padding: 0.25em 0.4em;
        }
        
        .login-prompt {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            margin: 50px 0;
        }
        
        .user-welcome {
            background: linear-gradient(135deg, #00b09b 0%, #96c93d 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            margin: 30px 0;
        }
        
        .dropdown-menu {
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .dropdown-item {
            padding: 10px 15px;
            transition: all 0.3s ease;
        }
        
        .dropdown-item:hover {
            background: var(--primary-color);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-crown me-2" style="color: var(--gold-color);"></i>
                <span style="background: linear-gradient(45deg, #FFD700, #D2B48C); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-weight: bold;">
                    VELVET VOGUE
                </span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">
                            <i class="fas fa-shopping-bag me-1"></i>All Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="mens-fashion.php">
                            <i class="fas fa-male me-1"></i>Men's Fashion
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="womens-fashion.php">
                            <i class="fas fa-female me-1"></i>Women's Fashion
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kids-fashion.php">
                            <i class="fas fa-child me-1"></i>Kids Fashion
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-th-large me-1"></i>More Categories
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="accessories.php"><i class="fas fa-gem me-2"></i>Accessories</a></li>
                            <li><a class="dropdown-item active" href="footwear.php"><i class="fas fa-shoe-prints me-2"></i>Footwear</a></li>
                            <li><a class="dropdown-item" href="ethnic-wear.php"><i class="fas fa-tshirt me-2"></i>Ethnic Wear</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="categories.php"><i class="fas fa-grid me-2"></i>View All Categories</a></li>
                        </ul>
                    </li>
                </ul>
                <div class="d-flex">
                    <?php if ($isLoggedIn): ?>
                        <!-- Show Cart and User info when logged in -->
                        <a href="cart.php" class="btn btn-outline-light me-2 position-relative">
                            <i class="fas fa-shopping-cart"></i> Cart 
                            <span class="badge bg-danger cart-counter position-absolute top-0 start-100 translate-middle">0</span>
                        </a>
                        <div class="dropdown">
                            <button class="btn btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i> <?php echo $_SESSION['user_name'] ?? 'User'; ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#"><i class="fas fa-user me-2"></i>Profile</a></li>
                                <li><a class="dropdown-item" href="#"><i class="fas fa-shopping-bag me-2"></i>Orders</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="footwear.php?logout=true"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <!-- Show Login when not logged in -->
                        <a href="login.php?from=footwear" class="btn btn-outline-light">
                            <i class="fas fa-user me-1"></i> Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1 class="hero-title">FOOTWEAR COLLECTION</h1>
            <p class="hero-subtitle">Step in Style with Our Premium Footwear</p>
            <a href="#productsSection" class="btn btn-light btn-lg">
                <i class="fas fa-arrow-down me-2"></i>EXPLORE COLLECTION
            </a>
        </div>
    </section>

    <!-- Welcome Message (Show only when logged in) -->
    <?php if ($isLoggedIn): ?>
    <section class="container">
        <div class="user-welcome">
            <h3><i class="fas fa-check-circle me-2"></i>Welcome, <?php echo $_SESSION['user_name'] ?? 'User'; ?>!</h3>
            <p class="lead mb-0">You now have full access to shopping features. Start adding items to your cart!</p>
        </div>
    </section>
    <?php endif; ?>

    <!-- Login Prompt (Show only when not logged in) -->
    <?php if (!$isLoggedIn): ?>
    <section class="container">
        <div class="login-prompt">
            <h3><i class="fas fa-lock me-2"></i>Login Required</h3>
            <p class="lead">Please login to access shopping features and add items to cart</p>
            <a href="login.php?from=footwear" class="btn btn-light btn-lg">
                <i class="fas fa-sign-in-alt me-2"></i>LOGIN NOW
            </a>
        </div>
    </section>
    <?php endif; ?>

    <!-- Products Section -->
    <section id="productsSection" class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12">
                    <h2 class="section-title display-4">FOOTWEAR COLLECTION</h2>
                    <p class="text-center text-muted lead">Comfortable and stylish footwear for every occasion</p>
                </div>
            </div>
            
            <div class="row">
                <?php foreach ($footwearProducts as $product): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card product-card h-100">
                            <span class="category-badge"><?php echo $product['Category']; ?></span>
                            <div class="card-img-container">
                                <img src="<?php echo $product['ImageURL']; ?>" 
                                     class="card-img-top" alt="<?php echo $product['ProductName']; ?>">
                                <?php if ($isLoggedIn): ?>
                                <div class="product-overlay">
                                    <div class="action-buttons">
                                        <button class="btn btn-quick-view quick-view-btn" 
                                                data-product='<?php echo json_encode($product); ?>'>
                                            <i class="fas fa-eye me-1"></i>QUICK VIEW
                                        </button>
                                        <button class="btn btn-add-cart add-to-cart-btn"
                                                data-product-id="<?php echo $product['ProductID']; ?>"
                                                data-product-name="<?php echo htmlspecialchars($product['ProductName']); ?>"
                                                data-product-price="<?php echo $product['Price']; ?>">
                                            <i class="fas fa-cart-plus me-1"></i>ADD TO CART
                                        </button>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title fw-bold"><?php echo $product['ProductName']; ?></h5>
                                <p class="card-text text-muted flex-grow-1"><?php echo $product['Description']; ?></p>
                                
                                <!-- Size and Color -->
                                <div class="mb-2">
                                    <small class="text-muted d-block">
                                        <i class="fas fa-ruler me-1"></i>Size: <?php echo $product['Size']; ?>
                                    </small>
                                    <small class="text-muted d-block">
                                        <i class="fas fa-palette me-1"></i>Color: <?php echo $product['Color']; ?>
                                    </small>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mt-auto">
                                    <div>
                                        <span class="price">$<?php echo $product['Price']; ?></span>
                                        <div class="rating">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star<?php echo $i <= floor($product['Rating']) ? '' : '-half-alt'; ?>"></i>
                                            <?php endfor; ?>
                                            <small class="text-muted">(<?php echo $product['Rating']; ?>)</small>
                                        </div>
                                    </div>
                                    <?php if ($product['StockQuantity'] > 0): ?>
                                        <small class="text-success">
                                            <i class="fas fa-check-circle me-1"></i> In Stock
                                        </small>
                                    <?php else: ?>
                                        <small class="text-danger">
                                            <i class="fas fa-times-circle me-1"></i> Out of Stock
                                        </small>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Show login prompt for Add to Cart when not logged in -->
                                <?php if (!$isLoggedIn): ?>
                                <div class="mt-3">
                                    <button class="btn btn-outline-secondary w-100" onclick="redirectToLogin()">
                                        <i class="fas fa-lock me-1"></i>Login to Add to Cart
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container py-5">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <h4 class="text-white mb-3">
                        <i class="fas fa-crown me-2" style="color: var(--gold-color);"></i>
                        VELVET VOGUE
                    </h4>
                    <p class="text-light">Your premier destination for luxury fashion and accessories. Experience elegance redefined with our curated collections.</p>
                    <div class="social-links">
                        <a href="#" class="me-3" title="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="me-3" title="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="me-3" title="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5 class="text-white mb-3">SHOP</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="products.php" class="text-light text-decoration-none">All Products</a></li>
                        <li class="mb-2"><a href="mens-fashion.php" class="text-light text-decoration-none">Men's Fashion</a></li>
                        <li class="mb-2"><a href="womens-fashion.php" class="text-light text-decoration-none">Women's Fashion</a></li>
                        <li class="mb-2"><a href="kids-fashion.php" class="text-light text-decoration-none">Kids Fashion</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="text-white mb-3">CATEGORIES</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="accessories.php" class="text-light text-decoration-none">Accessories</a></li>
                        <li class="mb-2"><a href="footwear.php" class="text-light text-decoration-none">Footwear</a></li>
                        <li class="mb-2"><a href="ethnic-wear.php" class="text-light text-decoration-none">Ethnic Wear</a></li>
                        <li class="mb-2"><a href="categories.php" class="text-light text-decoration-none">View All</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="text-white mb-3">STORE INFO</h5>
                    <ul class="list-unstyled text-light">
                        <li class="mb-3">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            123 Fashion Avenue, Style District
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-phone me-2"></i>
                            +1 (555) 123-4567
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-envelope me-2"></i>
                            hello@velvetvogue.com
                        </li>
                    </ul>
                </div>
            </div>
            
            <hr class="bg-light">
            
            <div class="row">
                <div class="col-md-6 text-center text-md-start">
                    <p class="text-light mb-0">
                        &copy; 2024 Velvet Vogue. Crafted with <i class="fas fa-heart text-danger"></i> for fashion lovers.
                    </p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="text-light mb-0">
                        Premium Fashion Destination
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Quick View Modal -->
    <div class="modal fade" id="quickViewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Product Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="quickViewContent">
                    <!-- Content will be loaded by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Footwear Page Loaded');
        
        const quickViewModal = new bootstrap.Modal(document.getElementById('quickViewModal'));
        const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
        
        // Quick View functionality (works for all users)
        document.querySelectorAll('.quick-view-btn').forEach(button => {
            button.addEventListener('click', function() {
                const product = JSON.parse(this.getAttribute('data-product'));
                showQuickView(product);
            });
        });
        
        // Add to Cart functionality (only when logged in)
        document.querySelectorAll('.add-to-cart-btn').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-product-id');
                const productName = this.getAttribute('data-product-name');
                const productPrice = this.getAttribute('data-product-price');
                
                addToCart(productId, productName, productPrice);
            });
        });
        
        function showQuickView(product) {
            const content = `
                <div class="row">
                    <div class="col-md-6">
                        <img src="${product.ImageURL}" class="img-fluid rounded" alt="${product.ProductName}">
                    </div>
                    <div class="col-md-6">
                        <h3>${product.ProductName}</h3>
                        <p class="text-muted">${product.Description}</p>
                        <div class="mb-3">
                            <span class="h4 text-primary">$${product.Price}</span>
                            <span class="badge bg-success ms-2">${product.Category}</span>
                        </div>
                        <div class="mb-3">
                            <strong>Size:</strong> ${product.Size}<br>
                            <strong>Color:</strong> ${product.Color}<br>
                            <strong>Stock:</strong> 
                            <span class="${product.StockQuantity > 0 ? 'text-success' : 'text-danger'}">
                                ${product.StockQuantity > 0 ? product.StockQuantity + ' items available' : 'Out of Stock'}
                            </span>
                        </div>
                        <div class="rating mb-3">
                            ${generateStars(product.Rating)}
                            <span class="text-muted">(${product.Rating})</span>
                        </div>
                        <div class="d-grid gap-2">
                            ${isLoggedIn ? `
                            <button class="btn btn-primary btn-lg add-to-cart-modal"
                                    data-product-id="${product.ProductID}"
                                    data-product-name="${product.ProductName}"
                                    data-product-price="${product.Price}">
                                <i class="fas fa-cart-plus me-2"></i>ADD TO CART
                            </button>
                            ` : `
                            <a href="login.php?from=footwear" class="btn btn-primary btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>LOGIN TO PURCHASE
                            </a>
                            `}
                            <button class="btn btn-outline-secondary" data-bs-dismiss="modal">
                                Continue Shopping
                            </button>
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('quickViewContent').innerHTML = content;
            quickViewModal.show();
            
            // Re-attach event listener for add to cart in modal
            const modalAddToCartBtn = document.querySelector('#quickViewContent .add-to-cart-modal');
            if (modalAddToCartBtn) {
                modalAddToCartBtn.addEventListener('click', function() {
                    const productId = this.getAttribute('data-product-id');
                    const productName = this.getAttribute('data-product-name');
                    const productPrice = this.getAttribute('data-product-price');
                    addToCart(productId, productName, productPrice);
                    quickViewModal.hide();
                });
            }
        }
        
        function generateStars(rating) {
            let stars = '';
            for(let i = 1; i <= 5; i++) {
                if(i <= Math.floor(rating)) {
                    stars += '<i class="fas fa-star text-warning"></i>';
                } else if(i === Math.ceil(rating) && !Number.isInteger(rating)) {
                    stars += '<i class="fas fa-star-half-alt text-warning"></i>';
                } else {
                    stars += '<i class="far fa-star text-warning"></i>';
                }
            }
            return stars;
        }
        
        function addToCart(productId, productName, productPrice) {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            const existingItem = cart.find(item => item.productId === productId);
            
            if (existingItem) {
                existingItem.quantity += 1;
            } else {
                cart.push({
                    productId: productId,
                    productName: productName,
                    productPrice: parseFloat(productPrice),
                    quantity: 1,
                    addedAt: new Date().toISOString()
                });
            }
            
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartCounter();
            
            showAlert('"' + productName + '" added to cart!', 'success');
        }
        
        function updateCartCounter() {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            const cartCounter = document.querySelector('.cart-counter');
            if (cartCounter) {
                const totalItems = cart.reduce((total, item) => total + item.quantity, 0);
                cartCounter.textContent = totalItems;
            }
        }
        
        function showAlert(message, type) {
            const existingAlerts = document.querySelectorAll('.alert');
            existingAlerts.forEach(alert => alert.remove());
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            alertDiv.style.cssText = 'top: 100px; right: 20px; z-index: 1050; min-width: 300px;';
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(alertDiv);
            
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.parentNode.removeChild(alertDiv);
                }
            }, 3000);
        }
        
        function redirectToLogin() {
            window.location.href = 'login.php?from=footwear';
        }
        
        // Initialize cart counter
        updateCartCounter();
        
        // Smooth scroll for explore button
        document.querySelector('a[href="#productsSection"]').addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector('#productsSection').scrollIntoView({
                behavior: 'smooth'
            });
        });
    });
    </script>
</body>
</html>