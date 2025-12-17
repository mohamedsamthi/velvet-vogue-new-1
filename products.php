<?php
// Database configuration and functions - ALL IN ONE FILE
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'velvet_vogue');

// Create connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    $pdo = null; // Continue without database
}

// Sample data functions
function getAllProducts($pdo) {
    // Sample product data with different images
    return [
        [
            'ProductID' => 1,
            'ProductName' => 'Classic White T-Shirt',
            'CategoryID' => 1,
            'CategoryName' => 'Men',
            'Description' => 'Premium cotton t-shirt for everyday wear. Made from 100% organic cotton for maximum comfort.',
            'Size' => 'M,L,XL',
            'Color' => 'White',
            'Price' => 29.99,
            'StockQuantity' => 50,
            'IsFeatured' => true,
            'IsNewArrival' => false,
            'ImageURL' => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'
        ],
        [
            'ProductID' => 2,
            'ProductName' => 'Designer Denim Jacket',
            'CategoryID' => 2,
            'CategoryName' => 'Women', 
            'Description' => 'Trendy denim jacket for women with modern fit and style. Perfect for casual outings.',
            'Size' => 'S,M,L',
            'Color' => 'Blue',
            'Price' => 89.99,
            'StockQuantity' => 25,
            'IsFeatured' => true,
            'IsNewArrival' => true,
            'ImageURL' => 'https://images.unsplash.com/photo-1551028719-00167b16eac5?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'
        ],
        [
            'ProductID' => 3,
            'ProductName' => 'Leather Handbag',
            'CategoryID' => 3,
            'CategoryName' => 'Accessories',
            'Description' => 'Genuine leather handbag with multiple compartments. Elegant and practical.',
            'Size' => 'One Size',
            'Color' => 'Brown',
            'Price' => 129.99,
            'StockQuantity' => 15,
            'IsFeatured' => false,
            'IsNewArrival' => true,
            'ImageURL' => 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'
        ],
        [
            'ProductID' => 4,
            'ProductName' => 'Slim Fit Jeans',
            'CategoryID' => 1,
            'CategoryName' => 'Men',
            'Description' => 'Comfortable slim fit jeans with stretch fabric. Perfect for everyday wear.',
            'Size' => '30,32,34',
            'Color' => 'Black',
            'Price' => 59.99,
            'StockQuantity' => 40,
            'IsFeatured' => true,
            'IsNewArrival' => false,
            'ImageURL' => 'https://images.unsplash.com/photo-1542272604-787c3835535d?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'
        ],
        [
            'ProductID' => 5,
            'ProductName' => 'Summer Dress',
            'CategoryID' => 2,
            'CategoryName' => 'Women',
            'Description' => 'Elegant summer floral dress with lightweight fabric. Perfect for warm weather.',
            'Size' => 'S,M,L',
            'Color' => 'Floral',
            'Price' => 79.99,
            'StockQuantity' => 30,
            'IsFeatured' => false,
            'IsNewArrival' => true,
            'ImageURL' => 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'
        ],
        [
            'ProductID' => 6,
            'ProductName' => 'Sports Sneakers',
            'CategoryID' => 3,
            'CategoryName' => 'Accessories',
            'Description' => 'Comfortable sports sneakers with cushion technology. Ideal for active lifestyle.',
            'Size' => '8,9,10,11',
            'Color' => 'White',
            'Price' => 69.99,
            'StockQuantity' => 35,
            'IsFeatured' => true,
            'IsNewArrival' => false,
            'ImageURL' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'
        ],
        [
            'ProductID' => 7,
            'ProductName' => 'Winter Sweater',
            'CategoryID' => 2,
            'CategoryName' => 'Women',
            'Description' => 'Warm and cozy winter sweater with stylish design. Perfect for cold weather.',
            'Size' => 'S,M,L,XL',
            'Color' => 'Red',
            'Price' => 65.99,
            'StockQuantity' => 20,
            'IsFeatured' => true,
            'IsNewArrival' => false,
            'ImageURL' => 'https://images.unsplash.com/photo-1434389677669-e08b4cac3105?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'
        ],
        [
            'ProductID' => 8,
            'ProductName' => 'Formal Shirt',
            'CategoryID' => 1,
            'CategoryName' => 'Men',
            'Description' => 'Classic formal shirt for office wear and special occasions.',
            'Size' => 'M,L,XL',
            'Color' => 'Blue',
            'Price' => 45.99,
            'StockQuantity' => 60,
            'IsFeatured' => false,
            'IsNewArrival' => true,
            'ImageURL' => 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'
        ]
    ];
}

function getCategories($pdo) {
    return [
        ['CategoryID' => 1, 'CategoryName' => 'Men'],
        ['CategoryID' => 2, 'CategoryName' => 'Women'],
        ['CategoryID' => 3, 'CategoryName' => 'Accessories']
    ];
}

// Get all products and categories
$allProducts = getAllProducts($pdo);
$categories = getCategories($pdo);

// Filter handling
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : '';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$sortBy = isset($_GET['sort']) ? $_GET['sort'] : 'name';

// Filter products based on criteria
$filteredProducts = $allProducts;

// Category filter
if (!empty($categoryFilter)) {
    $filteredProducts = array_filter($filteredProducts, function($product) use ($categoryFilter) {
        return $product['CategoryID'] == $categoryFilter;
    });
}

// Search filter
if (!empty($searchQuery)) {
    $filteredProducts = array_filter($filteredProducts, function($product) use ($searchQuery) {
        return stripos($product['ProductName'], $searchQuery) !== false || 
               stripos($product['Description'], $searchQuery) !== false;
    });
}

// Sort products
usort($filteredProducts, function($a, $b) use ($sortBy) {
    switch ($sortBy) {
        case 'price_low':
            return $a['Price'] <=> $b['Price'];
        case 'price_high':
            return $b['Price'] <=> $a['Price'];
        case 'name':
        default:
            return $a['ProductName'] <=> $b['ProductName'];
    }
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #8B4513;
            --secondary-color: #D2B48C;
            --accent-color: #A52A2A;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 76px;
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .main-content {
            flex: 1;
        }
        
        .product-card {
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border-radius: 15px;
            overflow: hidden;
            background: white;
            height: 100%;
        }
        
        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 20px rgba(0,0,0,0.15);
        }
        
        .card-img-container {
            height: 250px;
            overflow: hidden;
            background: #f8f9fa;
        }
        
        .card-img-top {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .product-card:hover .card-img-top {
            transform: scale(1.1);
        }
        
        .price {
            color: var(--accent-color);
            font-weight: bold;
            font-size: 1.3rem;
        }
        
        .empty-state {
            padding: 4rem 1rem;
            text-align: center;
        }
        
        .section-title {
            color: #333;
            font-weight: bold;
            margin-bottom: 1rem;
            position: relative;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 3px;
            background: var(--primary-color);
        }
        
        .filter-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: none;
        }
        
        .btn-primary {
            background: var(--primary-color);
            border: none;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: var(--accent-color);
            transform: translateY(-2px);
        }
        
        .category-badge {
            background: var(--primary-color);
            color: white;
        }
        
        .social-links a {
            color: white;
            font-size: 1.2rem;
            transition: color 0.3s ease;
        }
        
        .social-links a:hover {
            color: var(--secondary-color);
        }
        
        .footer-section {
            background: #2c3e50;
            color: white;
            margin-top: auto;
        }
        
        .loading-spinner {
            display: none;
            text-align: center;
            padding: 2rem;
        }
        
        .product-details {
            padding: 15px;
            border-top: 1px solid #eee;
            background: #f8f9fa;
        }
        
        .view-details-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .view-details-btn:hover {
            background: var(--accent-color);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-crown me-2"></i>Velvet Vogue
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="products.php">
                            <i class="fas fa-shopping-bag me-1"></i>Products
                        </a>
                    </li>
                   
                </ul>
                <div class="d-flex">
                    <a href="login.php" class="btn btn-outline-light">
                        <i class="fas fa-user me-1"></i> Login
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="container mt-4">
            <!-- Page Header -->
            <div class="row mb-4">
                <div class="col-12 text-center">
                    <h1 class="display-5 section-title">Our Products Collection</h1>
                    <p class="lead text-muted">Discover our exclusive range of fashion items for every style</p>
                </div>
            </div>

            <!-- Filters and Search -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card filter-card">
                        <div class="card-body">
                            <form method="GET" action="products.php" class="row g-3 align-items-center">
                                <!-- Search -->
                                <div class="col-md-4">
                                    <label class="form-label small text-muted">Search Products</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="fas fa-search text-muted"></i>
                                        </span>
                                        <input type="text" name="search" class="form-control" 
                                               placeholder="What are you looking for?" value="<?php echo htmlspecialchars($searchQuery); ?>">
                                    </div>
                                </div>
                                
                                <!-- Category Filter -->
                                <div class="col-md-3">
                                    <label class="form-label small text-muted">Filter by Category</label>
                                    <select name="category" class="form-select" onchange="this.form.submit()">
                                        <option value="">All Categories</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['CategoryID']; ?>" 
                                                <?php echo ($categoryFilter == $category['CategoryID']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['CategoryName']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <!-- Sort By -->
                                <div class="col-md-3">
                                    <label class="form-label small text-muted">Sort by</label>
                                    <select name="sort" class="form-select" onchange="this.form.submit()">
                                        <option value="name" <?php echo ($sortBy == 'name') ? 'selected' : ''; ?>>Name A-Z</option>
                                        <option value="price_low" <?php echo ($sortBy == 'price_low') ? 'selected' : ''; ?>>Price: Low to High</option>
                                        <option value="price_high" <?php echo ($sortBy == 'price_high') ? 'selected' : ''; ?>>Price: High to Low</option>
                                    </select>
                                </div>
                                
                                <!-- Clear Filters -->
                                <div class="col-md-2">
                                    <label class="form-label small text-muted d-block">&nbsp;</label>
                                    <a href="products.php" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-times me-1"></i> Clear All
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Results Count -->
            <div class="row mb-3">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <p class="text-muted mb-0">
                            <i class="fas fa-list me-1"></i>
                            Showing <strong><?php echo count($filteredProducts); ?></strong> of <strong><?php echo count($allProducts); ?></strong> products
                            <?php if (!empty($searchQuery)): ?>
                                for "<strong><?php echo htmlspecialchars($searchQuery); ?></strong>"
                            <?php endif; ?>
                        </p>
                        <div class="category-badges">
                            <?php if (!empty($categoryFilter)): ?>
                                <?php 
                                $activeCategory = array_filter($categories, function($cat) use ($categoryFilter) {
                                    return $cat['CategoryID'] == $categoryFilter;
                                });
                                $activeCategory = reset($activeCategory);
                                ?>
                                <span class="badge category-badge">
                                    <i class="fas fa-filter me-1"></i>
                                    <?php echo htmlspecialchars($activeCategory['CategoryName']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Loading Spinner -->
            <div class="loading-spinner" id="loadingSpinner">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 text-muted">Loading products...</p>
            </div>

            <!-- Products Grid -->
            <div class="row" id="productsGrid">
                <?php if (!empty($filteredProducts)): ?>
                    <?php foreach ($filteredProducts as $product): ?>
                        <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                            <div class="card product-card h-100">
                                <!-- Product Image -->
                                <div class="card-img-container position-relative">
                                    <img src="<?php echo $product['ImageURL']; ?>" 
                                         class="card-img-top" alt="<?php echo htmlspecialchars($product['ProductName']); ?>"
                                         loading="lazy">
                                    
                                    <!-- Badges -->
                                    <div class="position-absolute top-0 start-0 p-2">
                                        <?php if ($product['IsNewArrival']): ?>
                                            <span class="badge bg-danger me-1">New</span>
                                        <?php endif; ?>
                                        <?php if ($product['IsFeatured']): ?>
                                            <span class="badge bg-warning">Featured</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Product Details -->
                                <div class="card-body d-flex flex-column">
                                    <h6 class="card-title fw-bold"><?php echo htmlspecialchars($product['ProductName']); ?></h6>
                                    <p class="card-text text-muted small flex-grow-1">
                                        <?php echo $product['Description']; ?>
                                    </p>
                                    
                                    <!-- Category -->
                                    <div class="mb-2">
                                        <span class="badge bg-light text-dark border">
                                            <i class="fas fa-tag me-1"></i>
                                            <?php echo htmlspecialchars($product['CategoryName']); ?>
                                        </span>
                                    </div>
                                    
                                    <!-- Size and Color -->
                                    <div class="mb-2">
                                        <?php if (!empty($product['Size'])): ?>
                                            <small class="text-muted d-block">
                                                <i class="fas fa-ruler me-1"></i>Size: <?php echo $product['Size']; ?>
                                            </small>
                                        <?php endif; ?>
                                        <?php if (!empty($product['Color'])): ?>
                                            <small class="text-muted d-block">
                                                <i class="fas fa-palette me-1"></i>Color: <?php echo $product['Color']; ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Price and Stock -->
                                    <div class="d-flex justify-content-between align-items-center mt-auto mb-2">
                                        <span class="price">$<?php echo number_format($product['Price'], 2); ?></span>
                                        
                                        <!-- Stock Status -->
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
                                    
                                    <!-- Product Details Section -->
                                    <div class="product-details mt-2">
                                        <button class="btn view-details-btn" 
                                                onclick="showProductDetails(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                                            <i class="fas fa-eye me-1"></i> View Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- No Products Found -->
                    <div class="col-12">
                        <div class="empty-state">
                            <i class="fas fa-search fa-4x text-muted mb-3"></i>
                            <h3>No Products Found</h3>
                            <p class="text-muted mb-4">We couldn't find any products matching your criteria.</p>
                            <a href="products.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-redo me-1"></i> View All Products
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer-section">
        <div class="container py-5">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <h5 class="text-white mb-3">
                        <i class="fas fa-crown me-2"></i>Velvet Vogue
                    </h5>
                    <p class="text-light">Your premier destination for trendy fashion and accessories. Elevate your style with our curated collection.</p>
                    <div class="social-links">
                        <a href="#" class="me-3" title="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="me-3" title="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="me-3" title="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="me-3" title="Pinterest">
                            <i class="fab fa-pinterest"></i>
                        </a>
                        <a href="#" title="YouTube">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5 class="text-white mb-3">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-light text-decoration-none">Home</a></li>
                        <li class="mb-2"><a href="products.php" class="text-light text-decoration-none">Products</a></li>
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">Categories</a></li>
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">About Us</a></li>
                        <li><a href="#" class="text-light text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="text-white mb-3">Customer Service</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">Shipping Information</a></li>
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">Returns & Exchanges</a></li>
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">Size Guide</a></li>
                        <li class="mb-2"><a href="#" class="text-light text-decoration-none">FAQs</a></li>
                        <li><a href="#" class="text-light text-decoration-none">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="text-white mb-3">Contact Info</h5>
                    <ul class="list-unstyled text-light">
                        <li class="mb-3">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            123 Fashion Street, Trendy City, TC 10001
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-phone me-2"></i>
                            +1 (555) 123-4567
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-envelope me-2"></i>
                            info@velvetvogue.com
                        </li>
                        <li>
                            <i class="fas fa-clock me-2"></i>
                            Mon-Fri: 9AM-6PM
                        </li>
                    </ul>
                </div>
            </div>
            
            <hr class="bg-light">
            
            <div class="row">
                <div class="col-md-6 text-center text-md-start">
                    <p class="text-light mb-0">
                        &copy; 2024 Velvet Vogue. All rights reserved.
                    </p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="text-light mb-0">
                        Designed with <i class="fas fa-heart text-danger"></i> for fashion lovers
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Product Details Modal -->
    <div class="modal fade" id="productDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Product Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="productDetailsContent">
                    <!-- Content will be loaded by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Velvet Vogue Products Page Loaded');
        
        // Simulate loading on filter changes
        const filterElements = document.querySelectorAll('select[name="category"], select[name="sort"]');
        filterElements.forEach(element => {
            element.addEventListener('change', simulateLoading);
        });
        
        function simulateLoading() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            const productsGrid = document.getElementById('productsGrid');
            
            loadingSpinner.style.display = 'block';
            productsGrid.style.opacity = '0.5';
            
            setTimeout(() => {
                loadingSpinner.style.display = 'none';
                productsGrid.style.opacity = '1';
            }, 1000);
        }
    });
    
    // Product Details Modal Function
    function showProductDetails(product) {
        const modalContent = document.getElementById('productDetailsContent');
        const modal = new bootstrap.Modal(document.getElementById('productDetailsModal'));
        
        const content = `
            <div class="row">
                <div class="col-md-6">
                    <img src="${product.ImageURL}" class="img-fluid rounded" alt="${product.ProductName}">
                </div>
                <div class="col-md-6">
                    <h3>${product.ProductName}</h3>
                    <p class="text-muted">${product.Description}</p>
                    
                    <div class="mb-3">
                        <span class="h4 text-primary">$${product.Price.toFixed(2)}</span>
                        <span class="badge bg-success ms-2">${product.CategoryName}</span>
                    </div>
                    
                    <div class="mb-3">
                        <strong>Size:</strong> ${product.Size}<br>
                        <strong>Color:</strong> ${product.Color}<br>
                        <strong>Stock:</strong> 
                        <span class="${product.StockQuantity > 0 ? 'text-success' : 'text-danger'}">
                            ${product.StockQuantity > 0 ? product.StockQuantity + ' items available' : 'Out of Stock'}
                        </span>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button class="btn btn-primary btn-lg" onclick="redirectToLogin()">
                            <i class="fas fa-shopping-bag me-2"></i>Purchase Now
                        </button>
                        <button class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            Continue Shopping
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        modalContent.innerHTML = content;
        modal.show();
    }
    
    function redirectToLogin() {
        window.location.href = 'login.php';
    }
    </script>
</body>
</html>