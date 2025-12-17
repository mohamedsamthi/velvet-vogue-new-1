<?php
// Database configuration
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

// Sample data functions
function getFeaturedProducts($pdo) {
    return [
        [
            'ProductID' => 1,
            'ProductName' => 'Classic White T-Shirt',
            'Description' => 'Premium cotton t-shirt for everyday wear. Made from 100% organic cotton.',
            'Price' => 29.99,
            'ImageURL' => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Men',
            'Rating' => 4.5
        ],
        [
            'ProductID' => 2,
            'ProductName' => 'Designer Denim Jacket', 
            'Description' => 'Trendy denim jacket for women with modern fit and style.',
            'Price' => 89.99,
            'ImageURL' => 'https://images.unsplash.com/photo-1551028719-00167b16eac5?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Women',
            'Rating' => 4.8
        ],
        [
            'ProductID' => 3,
            'ProductName' => 'Slim Fit Jeans',
            'Description' => 'Comfortable slim fit jeans with stretch fabric.',
            'Price' => 59.99,
            'ImageURL' => 'https://images.unsplash.com/photo-1542272604-787c3835535d?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Men',
            'Rating' => 4.3
        ],
        [
            'ProductID' => 4,
            'ProductName' => 'Leather Handbag',
            'Description' => 'Genuine leather handbag with multiple compartments.',
            'Price' => 129.99,
            'ImageURL' => 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Accessories',
            'Rating' => 4.7
        ]
    ];
}

function getNewArrivals($pdo) {
    return [
        [
            'ProductID' => 5,
            'ProductName' => 'Summer Dress',
            'Description' => 'Elegant summer floral dress with lightweight fabric.',
            'Price' => 79.99,
            'ImageURL' => 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Women',
            'Rating' => 4.6
        ],
        [
            'ProductID' => 6,
            'ProductName' => 'Sports Sneakers',
            'Description' => 'Comfortable sports sneakers with cushion technology.',
            'Price' => 69.99,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Accessories',
            'Rating' => 4.4
        ],
        [
            'ProductID' => 7,
            'ProductName' => 'Winter Sweater',
            'Description' => 'Warm and cozy winter sweater with stylish design.',
            'Price' => 65.99,
            'ImageURL' => 'https://images.unsplash.com/photo-1434389677669-e08b4cac3105?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Women',
            'Rating' => 4.5
        ],
        [
            'ProductID' => 8,
            'ProductName' => 'Formal Shirt',
            'Description' => 'Classic formal shirt for office wear and special occasions.',
            'Price' => 45.99,
            'ImageURL' => 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
            'Category' => 'Men',
            'Rating' => 4.2
        ]
    ];
}

// Get data
$featuredProducts = getFeaturedProducts($pdo);
$newArrivals = getNewArrivals($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Velvet Vogue - Premium Fashion Destination</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6f42c1; --secondary: #5b21b6; --accent: #e0a0a0; --gold: #fbbf24;
            --dark: #1e293b; --light: #f8fafc; --border: #e2e8f0; --radius: 1rem;
            --bg-gradient: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-gradient);
            padding-top: 76px;
            color: var(--dark);
        }

        /* NAVBAR */
        .navbar {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            box-shadow: 0 10px 30px rgba(111,66,193,0.2);
            position: fixed; top: 0; width: 100%; z-index: 1050;
        }
        .navbar-brand {
            font-weight: 800; font-size: 1.8rem; color: white !important;
            display: flex; align-items: center; gap: 0.5rem;
        }
        .navbar-brand i { color: var(--gold); }
        .nav-link {
            color: rgba(255,255,255,0.9) !important; font-weight: 500;
            transition: all 0.3s;
        }
        .nav-link:hover, .nav-link.active { color: var(--gold) !important; }
        .btn-login {
            background: rgba(255,255,255,0.2); border: 2px solid rgba(255,255,255,0.3);
            color: white; padding: 0.5rem 1.2rem; border-radius: 50px; font-weight: 600;
            transition: all 0.3s;
        }
        .btn-login:hover {
            background: white; color: var(--primary); transform: translateY(-2px);
        }

        /* HERO */
        .hero-section {
            height: 80vh; position: relative; overflow: hidden;
            border-radius: 0 0 var(--radius) var(--radius);
        }
        .hero-image {
            width: 100%; height: 100%; object-fit: cover;
            filter: brightness(0.7);
        }
        .hero-content {
            position: absolute; top: 50%; left: 50%;
            transform: translate(-50%, -50%); text-align: center; color: white;
            width: 100%; padding: 0 1rem;
        }
        .hero-title {
            font-size: 4rem; font-weight: 800;
            background: linear-gradient(45deg, var(--gold), #ffffff);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            text-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }
        .hero-subtitle {
            font-size: 1.5rem; margin: 1rem 0 2rem; opacity: 0.95;
        }
        .btn-explore {
            background: var(--gold); color: #333; padding: 1rem 2.5rem;
            border-radius: 50px; font-weight: 600; font-size: 1.1rem;
            box-shadow: 0 8px 20px rgba(251,191,36,0.3);
            transition: all 0.3s;
        }
        .btn-explore:hover {
            background: #f59e0b; transform: translateY(-3px); color: white;
        }

        /* PROMO BANNER */
        .promo-banner {
            background: linear-gradient(135deg, #8b5cf6 0%, #6f42c1 100%);
            color: white; padding: 3rem 0; margin: 3rem 0; border-radius: var(--radius);
        }
        .feature-icon {
            font-size: 2.5rem; background: linear-gradient(45deg, var(--gold), #ffffff);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
        }

        /* SECTION TITLE */
        .section-title {
            font-size: 2.5rem; font-weight: 800; color: var(--dark);
            text-align: center; margin-bottom: 3rem; position: relative;
        }
        .section-title::after {
            content: ''; position: absolute; bottom: -15px; left: 50%;
            transform: translateX(-50%); width: 100px; height: 5px;
            background: linear-gradient(45deg, var(--primary), var(--gold));
            border-radius: 3px;
        }

        /* PRODUCT CARD */
        .product-card {
            background: white; border-radius: var(--radius); overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08); transition: all 0.4s ease;
            border: 1px solid var(--border); height: 100%;
        }
        .product-card:hover {
            transform: translateY(-12px); box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        .card-img-container {
            height: 280px; overflow: hidden; position: relative;
        }
        .card-img-top {
            width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s ease;
        }
        .product-card:hover .card-img-top { transform: scale(1.1); }
        .category-badge {
            position: absolute; top: 15px; left: 15px;
            background: var(--primary); color: white; padding: 0.4rem 0.8rem;
            border-radius: 50px; font-size: 0.8rem; font-weight: 600;
        }
        .badge-new {
            position: absolute; top: 15px; right: 15px;
            background: #dc2626; color: white; padding: 0.4rem 0.8rem;
            border-radius: 50px; font-size: 0.8rem; font-weight: 600;
        }
        .product-overlay {
            position: absolute; inset: 0; background: rgba(111,66,193,0.9);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; transition: opacity 0.3s ease;
        }
        .product-card:hover .product-overlay { opacity: 1; }
        .action-buttons {
            display: flex; gap: 0.75rem;
        }
        .btn-quick-view, .btn-buy-now {
            padding: 0.75rem 1.5rem; border-radius: 50px; font-weight: 600;
            transition: all 0.3s; font-size: 0.9rem;
        }
        .btn-quick-view {
            background: white; color: var(--primary); border: 2px solid white;
        }
        .btn-quick-view:hover {
            background: transparent; color: white;
        }
        .btn-buy-now {
            background: var(--gold); color: #333; border: 2px solid var(--gold);
        }
        .btn-buy-now:hover {
            background: transparent; color: var(--gold);
        }
        .price {
            color: var(--primary); font-weight: 700; font-size: 1.4rem;
        }
        .rating {
            color: var(--gold); font-size: 0.9rem;
        }

        /* SALE BANNER */
        .sale-banner {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: white; padding: 3rem 0; border-radius: var(--radius); text-align: center;
        }

        /* FOOTER */
        footer {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white; margin-top: 5rem;
        }
        .footer-brand {
            font-weight: 800; font-size: 1.8rem; color: white;
            display: flex; align-items: center; gap: 0.5rem;
        }
        .footer-brand i { color: var(--gold); }
        .social-links a {
            color: white; font-size: 1.4rem; transition: all 0.3s;
        }
        .social-links a:hover { color: var(--gold); transform: translateY(-3px); }

        /* MODAL */
        .quick-view-modal img {
            border-radius: var(--radius); margin-bottom: 1.5rem;
        }

        /* ALERT */
        .custom-alert {
            position: fixed; top: 100px; right: 20px; z-index: 1100;
            min-width: 300px; border-radius: var(--radius); box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        @media (max-width: 768px) {
            .hero-title { font-size: 2.5rem; }
            .hero-subtitle { font-size: 1.2rem; }
            .section-title { font-size: 2rem; }
            .product-card { margin-bottom: 1.5rem; }
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-crown"></i> VELVET VOGUE
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="products.php">Products</a></li>
                    <li class="nav-item"><a class="nav-link" href="categories.php">Categories</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">About</a></li>
                </ul>
                <a href="login.php" class="btn btn-login">
                    <i class="fas fa-user me-1"></i> Login
                </a>
            </div>
        </div>
    </nav>

    <!-- HERO BANNER -->
    <section class="hero-section">
        <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80" 
             class="hero-image" alt="Fashion Collection">
        <div class="hero-content">
            <h1 class="hero-title">ELEVATE YOUR STYLE</h1>
            <p class="hero-subtitle">Discover Premium Fashion Collections</p>
            <a href="categories.php" class="btn btn-explore">
                <i class="fas fa-arrow-right me-2"></i> EXPLORE COLLECTION
            </a>
        </div>
    </section>

    <!-- PROMO BANNER -->
    <section class="promo-banner">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3"><div class="feature-icon"><i class="fas fa-shipping-fast"></i></div><h5>FREE SHIPPING</h5><p>On orders over $100</p></div>
                <div class="col-md-3"><div class="feature-icon"><i class="fas fa-undo-alt"></i></div><h5>30-DAY RETURNS</h5><p>Money-back guarantee</p></div>
                <div class="col-md-3"><div class="feature-icon"><i class="fas fa-lock"></i></div><h5>SECURE PAYMENT</h5><p>Safe and encrypted</p></div>
                <div class="col-md-3"><div class="feature-icon"><i class="fas fa-award"></i></div><h5>PREMIUM QUALITY</h5><p>Luxury materials</p></div>
            </div>
        </div>
    </section>

    <!-- FEATURED PRODUCTS -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title">TRENDING NOW</h2>
            <div class="row">
                <?php foreach ($featuredProducts as $product): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="product-card">
                        <span class="category-badge"><?php echo $product['Category']; ?></span>
                        <div class="card-img-container">
                            <img src="<?php echo $product['ImageURL']; ?>" class="card-img-top" alt="<?php echo $product['ProductName']; ?>">
                            <div class="product-overlay">
                                <div class="action-buttons">
                                    <button class="btn btn-quick-view quick-view-btn" data-product='<?php echo json_encode($product); ?>'>
                                        <i class="fas fa-eye me-1"></i> QUICK VIEW
                                    </button>
                                    <button class="btn btn-buy-now buy-now-btn"
                                            data-id="<?php echo $product['ProductID']; ?>"
                                            data-name="<?php echo htmlspecialchars($product['ProductName']); ?>"
                                            data-price="<?php echo $product['Price']; ?>">
                                        <i class="fas fa-bolt me-1"></i> BUY NOW
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <h5 class="card-title fw-bold"><?php echo $product['ProductName']; ?></h5>
                            <p class="card-text text-muted small"><?php echo $product['Description']; ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="price">$<?php echo $product['Price']; ?></span>
                                    <div class="rating mt-1">
                                        <?php for($i=1;$i<=5;$i++): ?>
                                            <i class="fas fa-star<?php echo $i <= floor($product['Rating']) ? '' : ($i == ceil($product['Rating']) && !is_int($product['Rating']) ? '-half-alt' : '-o'); ?>"></i>
                                        <?php endfor; ?>
                                        <small class="text-muted">(<?php echo $product['Rating']; ?>)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- SALE BANNER -->
    <section class="sale-banner">
        <div class="container">
            <h3 class="display-5 fw-bold">SUMMER SALE</h3>
            <p class="lead">UP TO 50% OFF ON SELECTED ITEMS</p>
            <a href="categories.php" class="btn btn-light btn-lg">
                <i class="fas fa-fire me-2"></i> SHOP SALE
            </a>
        </div>
    </section>

    <!-- NEW ARRIVALS -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title">NEW ARRIVALS</h2>
            <div class="row">
                <?php foreach ($newArrivals as $product): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="product-card">
                        <span class="badge-new">NEW</span>
                        <span class="category-badge"><?php echo $product['Category']; ?></span>
                        <div class="card-img-container">
                            <img src="<?php echo $product['ImageURL']; ?>" class="card-img-top" alt="<?php echo $product['ProductName']; ?>">
                            <div class="product-overlay">
                                <div class="action-buttons">
                                    <button class="btn btn-quick-view quick-view-btn" data-product='<?php echo json_encode($product); ?>'>
                                        <i class="fas fa-eye me-1"></i> QUICK VIEW
                                    </button>
                                    <button class="btn btn-buy-now buy-now-btn"
                                            data-id="<?php echo $product['ProductID']; ?>"
                                            data-name="<?php echo htmlspecialchars($product['ProductName']); ?>"
                                            data-price="<?php echo $product['Price']; ?>">
                                        <i class="fas fa-bolt me-1"></i> BUY NOW
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <h5 class="card-title fw-bold"><?php echo $product['ProductName']; ?></h5>
                            <p class="card-text text-muted small"><?php echo $product['Description']; ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="price">$<?php echo $product['Price']; ?></span>
                                    <div class="rating mt-1">
                                        <?php for($i=1;$i<=5;$i++): ?>
                                            <i class="fas fa-star<?php echo $i <= floor($product['Rating']) ? '' : ($i == ceil($product['Rating']) && !is_int($product['Rating']) ? '-half-alt' : '-o'); ?>"></i>
                                        <?php endfor; ?>
                                        <small class="text-muted">(<?php echo $product['Rating']; ?>)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h4 class="footer-brand"><i class="fas fa-crown"></i> VELVET VOGUE</h4>
                    <p class="text-light">Your premier destination for luxury fashion and accessories. Experience elegance redefined.</p>
                    <div class="social-links">
                        <a href="#" class="me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-pinterest"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 mb-4">
                    <h5 class="text-white mb-3">SHOP</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="products.php" class="text-light text-decoration-none">All Products</a></li>
                        <li class="mb-2"><a href="categories.php" class="text-light text-decoration-none">Categories</a></li>
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">Best Sellers</a></li>
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">Sale Items</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 mb-4">
                    <h5 class="text-white mb-3">CUSTOMER CARE</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">Contact Us</a></li>
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">Shipping Info</a></li>
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">Returns</a></li>
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">Size Guide</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 mb-4">
                    <h5 class="text-white mb-3">STORE INFO</h5>
                    <ul class="list-unstyled text-light">
                        <li class="mb-3"><i class="fas fa-map-marker-alt me-2"></i>123 Fashion Avenue, Style District</li>
                        <li class="mb-3"><i class="fas fa-phone me-2"></i>+1 (555) 123-4567</li>
                        <li class="mb-3"><i class="fas fa-envelope me-2"></i>hello@velvetvogue.com</li>
                        <li><i class="fas fa-clock me-2"></i>Mon-Sun: 10AM-8PM</li>
                    </ul>
                </div>
            </div>
            <hr class="bg-light">
            <div class="text-center text-light">
                <p>&copy; 2025 Velvet Vogue. Crafted with <i class="fas fa-heart text-danger"></i> for fashion lovers.</p>
            </div>
        </div>
    </footer>

    <!-- QUICK VIEW MODAL -->
    <div class="modal fade" id="quickViewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Product Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="quickViewContent"></div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = new bootstrap.Modal(document.getElementById('quickViewModal'));

            // Quick View
            document.querySelectorAll('.quick-view-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const product = JSON.parse(this.getAttribute('data-product'));
                    document.getElementById('quickViewContent').innerHTML = `
                        <div class="row">
                            <div class="col-md-6">
                                <img src="${product.ImageURL}" class="img-fluid quick-view-modal" alt="${product.ProductName}">
                            </div>
                            <div class="col-md-6">
                                <h3>${product.ProductName}</h3>
                                <p class="text-muted">${product.Description}</p>
                                <div class="mb-3">
                                    <span class="h4 text-primary">$${product.Price}</span>
                                    <span class="badge bg-success ms-2">${product.Category}</span>
                                </div>
                                <div class="rating mb-3">
                                    ${generateStars(product.Rating)}
                                    <span class="text-muted">(${product.Rating})</span>
                                </div>
                                <button class="btn btn-buy-now w-100 buy-now-btn"
                                        data-id="${product.ProductID}"
                                        data-name="${product.ProductName}"
                                        data-price="${product.Price}">
                                    <i class="fas fa-bolt me-2"></i> BUY NOW
                                </button>
                            </div>
                        </div>
                    `;
                    modal.show();
                });
            });

            // Buy Now - Redirect to login
            document.addEventListener('click', function(e) {
                if (e.target.closest('.buy-now-btn')) {
                    const btn = e.target.closest('.buy-now-btn');
                    const name = btn.getAttribute('data-name');
                    showAlert(`"${name}" added to cart! Redirecting to login...`, 'success');
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 1500);
                }
            });

            function generateStars(rating) {
                let stars = '';
                for(let i = 1; i <= 5; i++) {
                    if(i <= Math.floor(rating)) stars += '<i class="fas fa-star text-warning"></i>';
                    else if(i === Math.ceil(rating) && !Number.isInteger(rating)) stars += '<i class="fas fa-star-half-alt text-warning"></i>';
                    else stars += '<i class="far fa-star text-warning"></i>';
                }
                return stars;
            }

            function showAlert(message, type) {
                const alert = document.createElement('div');
                alert.className = `alert alert-${type} custom-alert`;
                alert.innerHTML = `<i class="fas fa-check-circle me-2"></i>${message}<button type="button" class="btn-close float-end" onclick="this.parentElement.remove()"></button>`;
                document.body.appendChild(alert);
                setTimeout(() => alert.remove(), 3000);
            }
        });
    </script>
</body>
</html>