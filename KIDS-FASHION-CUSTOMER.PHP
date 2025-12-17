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
    header('Location: kids-fashion-customer.php');
    exit;
}

$isLoggedIn = $_SESSION['loggedin'];

// 🔥 KIDS FASHION PRODUCTS - FIXED WITH UNIQUE IMAGES & PROPER DATA
function getKidsProducts($pdo) {
    return [
        [
            'ProductID' => 21,
            'ProductName' => 'Colorful Kids T-Shirt',
            'Description' => 'Bright and colorful cotton t-shirt for kids with fun designs.',
            'Size' => '2-3Y,4-5Y,6-7Y',
            'Color' => 'Multi Color',
            'Price' => 19.99,
            'StockQuantity' => 40,
            'ImageURL' => 'https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'T-Shirts',
            'Rating' => 4.5
        ],
        [
            'ProductID' => 22,
            'ProductName' => 'Kids Denim Jeans',
            'Description' => 'Comfortable denim jeans for kids with stretchable fabric.',
            'Size' => '3-4Y,5-6Y,7-8Y',
            'Color' => 'Blue',
            'Price' => 29.99,
            'StockQuantity' => 35,
            'ImageURL' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Jeans',
            'Rating' => 4.3
        ],
        [
            'ProductID' => 23,
            'ProductName' => 'Kids Winter Jacket',
            'Description' => 'Warm and cozy winter jacket for kids with hood.',
            'Size' => '4-5Y,6-7Y,8-9Y',
            'Color' => 'Red',
            'Price' => 45.99,
            'StockQuantity' => 25,
            'ImageURL' => 'https://images.unsplash.com/photo-1516979187457-637a1ec45b07?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Jackets',
            'Rating' => 4.6
        ],
        [
            'ProductID' => 24,
            'ProductName' => 'Kids Party Dress',
            'Description' => 'Beautiful party dress for girls with frills and lace.',
            'Size' => '3-4Y,5-6Y,7-8Y',
            'Color' => 'Pink',
            'Price' => 39.99,
            'StockQuantity' => 30,
            'ImageURL' => 'https://images.unsplash.com/photo-1445205170230-053b83016050?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Dresses',
            'Rating' => 4.7
        ],
        [
            'ProductID' => 25,
            'ProductName' => 'Kids Sports Shoes',
            'Description' => 'Comfortable sports shoes for active kids.',
            'Size' => '8,9,10,11,12',
            'Color' => 'Blue',
            'Price' => 34.99,
            'StockQuantity' => 50,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Footwear',
            'Rating' => 4.4
        ],
        [
            'ProductID' => 26,
            'ProductName' => 'Kids Backpack',
            'Description' => 'Colorful backpack for school with multiple compartments.',
            'Size' => 'Small,Medium',
            'Color' => 'Multi Color',
            'Price' => 24.99,
            'StockQuantity' => 45,
            'ImageURL' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Bags',
            'Rating' => 4.5
        ],
        [
            'ProductID' => 27,
            'ProductName' => 'Kids Pajama Set',
            'Description' => 'Comfortable cotton pajama set for good night sleep.',
            'Size' => '2-3Y,4-5Y,6-7Y',
            'Color' => 'Blue',
            'Price' => 22.99,
            'StockQuantity' => 60,
            'ImageURL' => 'https://images.unsplash.com/photo-1581287053821-4b5a19ba4835?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Sleepwear',
            'Rating' => 4.3
        ],
        [
            'ProductID' => 28,
            'ProductName' => 'Kids Raincoat',
            'Description' => 'Waterproof raincoat with fun cartoon characters.',
            'Size' => '3-4Y,5-6Y,7-8Y',
            'Color' => 'Yellow',
            'Price' => 28.99,
            'StockQuantity' => 20,
            'ImageURL' => 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Outerwear',
            'Rating' => 4.2
        ],
        [
            'ProductID' => 29,
            'ProductName' => 'Kids Formal Shirt',
            'Description' => 'Smart formal shirt for special occasions.',
            'Size' => '4-5Y,6-7Y,8-9Y',
            'Color' => 'White',
            'Price' => 26.99,
            'StockQuantity' => 35,
            'ImageURL' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Formal Wear',
            'Rating' => 4.4
        ],
        [
            'ProductID' => 30,
            'ProductName' => 'Kids Sweater',
            'Description' => 'Warm and soft sweater for cold weather.',
            'Size' => '3-4Y,5-6Y,7-8Y',
            'Color' => 'Green',
            'Price' => 32.99,
            'StockQuantity' => 40,
            'ImageURL' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Sweaters',
            'Rating' => 4.5
        ]
    ];
}

$kidsProducts = getKidsProducts($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kids Fashion - Velvet Vogue | Customer Dashboard</title>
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
            background: linear-gradient(135deg, #00b894 0%, #00cec9 100%);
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

        .success-popup {
            position: fixed;
            top: 100px;
            right: 20px;
            z-index: 1050;
            min-width: 300px;
            animation: slideInRight 0.5s, slideOutRight 0.5s 2.5s forwards;
        }

        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="customer-dashboard.php">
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
                        <a class="nav-link" href="customer-dashboard.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="customer-categories.php">
                            <i class="fas fa-th-large me-1"></i>Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="mens-fashion-customer.php">
                            <i class="fas fa-male me-1"></i>Men's Fashion-customer
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="womens-fashion-customer.php">
                            <i class="fas fa-female me-1"></i>Women's Fashion
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="kids-fashion-customer.php">
                            <i class="fas fa-child me-1"></i>Kids Fashion
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-shopping-bag me-1"></i>Shop
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="customer-categories.php"><i class="fas fa-th-large me-2"></i>All Categories</a></li>
                            <li><a class="dropdown-item" href="accessories-customer.php"><i class="fas fa-gem me-2"></i>Accessories</a></li>
                            <li><a class="dropdown-item" href="footwear-customer.php"><i class="fas fa-shoe-prints me-2"></i>Footwear</a></li>
                            <li><a class="dropdown-item" href="ethnic-wear-customer.php"><i class="fas fa-tshirt me-2"></i>Ethnic Wear</a></li>
                        </ul>
                    </li>
                </ul>
                <div class="d-flex">
                    <!-- Always show Cart and User info for customers -->
                    <a href="cart.php" class="btn btn-outline-light me-2 position-relative">
                        <i class="fas fa-shopping-cart"></i> Cart 
                        <span class="badge bg-danger cart-counter position-absolute top-0 start-100 translate-middle">0</span>
                    </a>
                    <div class="dropdown">
                        <button class="btn btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i> <?php echo $_SESSION['user_name'] ?? 'Customer'; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="customer-profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="customer-orders.php"><i class="fas fa-shopping-bag me-2"></i>My Orders</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="kids-fashion-customer.php?logout=true"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1 class="hero-title">KIDS FASHION COLLECTION</h1>
            <p class="hero-subtitle">Adorable Styles for Your Little Ones</p>
            <a href="#productsSection" class="btn btn-light btn-lg">
                <i class="fas fa-arrow-down me-2"></i>EXPLORE COLLECTION
            </a>
        </div>
    </section>

    <!-- Welcome Message -->
    <section class="container">
        <div class="user-welcome">
            <h3><i class="fas fa-check-circle me-2"></i>Welcome Back, <?php echo $_SESSION['user_name'] ?? 'Customer'; ?>!</h3>
            <p class="lead mb-0">Browse our exclusive kids fashion collection and find perfect outfits for your children!</p>
        </div>
    </section>

    <!-- Products Section -->
    <section id="productsSection" class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12">
                    <h2 class="section-title display-4">KIDS COLLECTION</h2>
                    <p class="text-center text-muted lead">Adorable fashion items for children of all ages</p>
                </div>
            </div>
            
            <div class="row">
                <?php foreach ($kidsProducts as $product): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card product-card h-100">
                            <span class="category-badge"><?php echo htmlspecialchars($product['Category']); ?></span>
                            <div class="card-img-container">
                                <img src="<?php echo htmlspecialchars($product['ImageURL']); ?>" 
                                     class="card-img-top" alt="<?php echo htmlspecialchars($product['ProductName']); ?>"
                                     onerror="this.src='https://via.placeholder.com/500x280/00b894/ffffff?text=Kids+Fashion'">
                                <div class="product-overlay">
                                    <div class="action-buttons">
                                        <button class="btn btn-quick-view quick-view-btn" 
                                                data-product='<?php echo json_encode($product, JSON_HEX_APOS | JSON_HEX_QUOT); ?>'
                                                title="Quick View">
                                            <i class="fas fa-eye me-1"></i>QUICK VIEW
                                        </button>
                                        <button class="btn btn-add-cart add-to-cart-btn"
                                                data-product-id="<?php echo htmlspecialchars($product['ProductID']); ?>"
                                                data-product-name="<?php echo htmlspecialchars($product['ProductName']); ?>"
                                                data-product-price="<?php echo $product['Price']; ?>"
                                                data-product-image="<?php echo htmlspecialchars($product['ImageURL']); ?>"
                                                title="Add to Cart">
                                            <i class="fas fa-cart-plus me-1"></i>ADD TO CART
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title fw-bold"><?php echo htmlspecialchars($product['ProductName']); ?></h5>
                                <p class="card-text text-muted flex-grow-1"><?php echo htmlspecialchars($product['Description']); ?></p>
                                
                                <!-- Size and Color -->
                                <div class="mb-2">
                                    <small class="text-muted d-block">
                                        <i class="fas fa-ruler me-1"></i>Size: <?php echo htmlspecialchars($product['Size']); ?>
                                    </small>
                                    <small class="text-muted d-block">
                                        <i class="fas fa-palette me-1"></i>Color: <?php echo htmlspecialchars($product['Color']); ?>
                                    </small>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mt-auto">
                                    <div>
                                        <span class="price">$<?php echo number_format($product['Price'], 2); ?></span>
                                        <div class="rating mt-1">
                                            <?php 
                                            $rating = $product['Rating'];
                                            $fullStars = floor($rating);
                                            $hasHalfStar = $rating - $fullStars >= 0.5;
                                            ?>
                                            <?php for($i = 1; $i <= $fullStars; $i++): ?>
                                                <i class="fas fa-star text-warning"></i>
                                            <?php endfor; ?>
                                            <?php if($hasHalfStar): ?>
                                                <i class="fas fa-star-half-alt text-warning"></i>
                                            <?php endif; ?>
                                            <?php for($i = ceil($rating); $i <= 5; $i++): ?>
                                                <i class="far fa-star text-warning"></i>
                                            <?php endfor; ?>
                                            <small class="text-muted ms-1">(<?php echo $rating; ?>)</small>
                                        </div>
                                    </div>
                                    <?php if ($product['StockQuantity'] > 0): ?>
                                        <small class="text-success">
                                            <i class="fas fa-check-circle me-1"></i> 
                                            <?php echo $product['StockQuantity']; ?> In Stock
                                        </small>
                                    <?php else: ?>
                                        <small class="text-danger">
                                            <i class="fas fa-times-circle me-1"></i> Out of Stock
                                        </small>
                                    <?php endif; ?>
                                </div>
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
                        <li class="mb-2"><a href="customer-categories.php" class="text-light text-decoration-none">All Categories</a></li>
                        <li class="mb-2"><a href="mens-fashion-customer.php" class="text-light text-decoration-none">Men's Fashion</a></li>
                        <li class="mb-2"><a href="womens-fashion-customer.php" class="text-light text-decoration-none">Women's Fashion</a></li>
                        <li class="mb-2"><a href="kids-fashion-customer.php" class="text-light text-decoration-none">Kids Fashion</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="text-white mb-3">CATEGORIES</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="accessories-customer.php" class="text-light text-decoration-none">Accessories</a></li>
                        <li class="mb-2"><a href="footwear-customer.php" class="text-light text-decoration-none">Footwear</a></li>
                        <li class="mb-2"><a href="ethnic-wear-customer.php" class="text-light text-decoration-none">Ethnic Wear</a></li>
                        <li class="mb-2"><a href="customer-categories.php" class="text-light text-decoration-none">View All</a></li>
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
                    <h5 class="modal-title">
                        <i class="fas fa-eye me-2 text-primary"></i>Product Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="quickViewContent">
                    <!-- Content will be loaded by JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Continue Shopping
                    </button>
                    <button type="button" class="btn btn-primary add-to-cart-modal" id="modalAddToCart">
                        <i class="fas fa-cart-plus me-2"></i>Add to Cart
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Popup -->
    <div class="alert alert-success success-popup d-none" role="alert" id="successPopup">
        <i class="fas fa-check-circle me-2"></i>
        <span id="successMessage"></span>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Kids Fashion Customer Page Loaded');
        
        const quickViewModal = new bootstrap.Modal(document.getElementById('quickViewModal'));
        
        // Quick View functionality
        document.querySelectorAll('.quick-view-btn').forEach(button => {
            button.addEventListener('click', function() {
                const productData = this.getAttribute('data-product');
                const product = JSON.parse(productData);
                showQuickView(product);
            });
        });
        
        // Add to Cart functionality
        document.querySelectorAll('.add-to-cart-btn').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-product-id');
                const productName = this.getAttribute('data-product-name');
                const productPrice = parseFloat(this.getAttribute('data-product-price'));
                const productImage = this.getAttribute('data-product-image');
                
                addToCart(productId, productName, productPrice, productImage);
            });
        });
        
        function showQuickView(product) {
            const starsHtml = generateStars(product.Rating);
            const stockStatus = product.StockQuantity > 0 ? 
                `<span class="text-success"><i class="fas fa-check-circle me-1"></i>${product.StockQuantity} items available</span>` : 
                `<span class="text-danger"><i class="fas fa-times-circle me-1"></i>Out of Stock</span>`;
            
            const content = `
                <div class="row g-4">
                    <div class="col-md-5">
                        <div class="position-relative">
                            <img src="${product.ImageURL}" 
                                 class="img-fluid rounded-3 w-100" 
                                 alt="${product.ProductName}"
                                 style="height: 350px; object-fit: cover;"
                                 onerror="this.src='https://via.placeholder.com/400x350/00b894/ffffff?text=${encodeURIComponent(product.ProductName)}'">
                            <div class="position-absolute top-10 start-10">
                                <span class="badge bg-success">${product.Category}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <h3 class="fw-bold mb-3">${product.ProductName}</h3>
                        <p class="text-muted lead mb-4">${product.Description}</p>
                        
                        <div class="mb-4 p-3 bg-light rounded-3">
                            <div class="d-flex justify-content-between mb-3">
                                <span class="h4 fw-bold text-danger">$${product.Price.toFixed(2)}</span>
                                <div class="rating">${starsHtml}</div>
                            </div>
                            <hr>
                            <div class="row g-3">
                                <div class="col-6">
                                    <strong><i class="fas fa-ruler me-1"></i>Size:</strong><br>
                                    <small class="text-muted">${product.Size}</small>
                                </div>
                                <div class="col-6">
                                    <strong><i class="fas fa-palette me-1"></i>Color:</strong><br>
                                    <small class="text-muted">${product.Color}</small>
                                </div>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <strong>Stock:</strong>
                                ${stockStatus}
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            document.getElementById('quickViewContent').innerHTML = content;
            quickViewModal.show();
            
            // Setup modal add to cart button
            setupModalAddToCart(product);
        }
        
        function setupModalAddToCart(product) {
            const modalBtn = document.getElementById('modalAddToCart');
            modalBtn.onclick = function() {
                if (product.StockQuantity <= 0) {
                    showAlert('This product is currently out of stock!', 'danger');
                    return;
                }
                addToCart(
                    product.ProductID, 
                    product.ProductName, 
                    product.Price, 
                    product.ImageURL
                );
                quickViewModal.hide();
            };
        }
        
        function generateStars(rating) {
            let stars = '';
            const fullStars = Math.floor(rating);
            const hasHalfStar = rating % 1 >= 0.5;
            
            for(let i = 1; i <= 5; i++) {
                if(i <= fullStars) {
                    stars += '<i class="fas fa-star text-warning"></i>';
                } else if(i === fullStars + 1 && hasHalfStar) {
                    stars += '<i class="fas fa-star-half-alt text-warning"></i>';
                } else {
                    stars += '<i class="far fa-star text-warning"></i>';
                }
            }
            stars += `<span class="ms-1 text-muted fw-bold">(${rating})</span>`;
            return stars;
        }
        
        function addToCart(productId, productName, productPrice, productImage) {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            const existingItem = cart.find(item => item.productId == productId);
            
            if (existingItem) {
                existingItem.quantity += 1;
            } else {
                cart.push({
                    productId: productId,
                    productName: productName,
                    productPrice: productPrice,
                    productImage: productImage,
                    quantity: 1,
                    addedAt: new Date().toISOString()
                });
            }
            
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartCounter();
            
            // Show success popup
            showSuccessPopup(`"${productName}" added to cart successfully! 🛒`);
        }
        
        function updateCartCounter() {
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            const cartCounter = document.querySelector('.cart-counter');
            if (cartCounter) {
                const totalItems = cart.reduce((total, item) => total + item.quantity, 0);
                cartCounter.textContent = totalItems;
                cartCounter.style.display = totalItems > 0 ? 'block' : 'none';
            }
        }
        
        function showSuccessPopup(message) {
            const popup = document.getElementById('successPopup');
            const messageElement = document.getElementById('successMessage');
            
            messageElement.textContent = message;
            popup.classList.remove('d-none');
            
            setTimeout(() => {
                popup.classList.add('d-none');
            }, 3000);
        }
        
        // Initialize cart counter on page load
        updateCartCounter();
        
        // Smooth scroll for explore button
        document.querySelector('a[href="#productsSection"]').addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector('#productsSection').scrollIntoView({
                behavior: 'smooth'
            });
        });
        
        // Image error handling
        document.querySelectorAll('img').forEach(img => {
            img.onerror = function() {
                this.src = 'https://via.placeholder.com/500x280/00b894/ffffff?text=Image+Not+Found';
            };
        });
    });
    </script>
</body>
</html>