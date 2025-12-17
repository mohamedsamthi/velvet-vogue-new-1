<?php
session_start();

// === LOGIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

// === LOAD PRODUCTS ===
$products_file = 'data/products.json';
$all_products = file_exists($products_file) ? json_decode(file_get_contents($products_file), true) ?? [] : [];

// === SEARCH AND FILTER ===
$search_query = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING) ?? '';
$category_filter = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_STRING) ?? '';

$filtered_products = $all_products;
if ($search_query) {
    $filtered_products = array_filter($filtered_products, fn($p) => 
        stripos($p['name'], $search_query) !== false || 
        stripos($p['description'], $search_query) !== false ||
        stripos($p['category'], $search_query) !== false
    );
}
if ($category_filter) {
    $filtered_products = array_filter($filtered_products, fn($p) => 
        strtolower($p['category']) === strtolower($category_filter)
    );
}

// Get unique categories for filter dropdown
$categories = array_unique(array_column($all_products, 'category'));

// === CUSTOMER DATA ===
$customer_name = $_SESSION['user_name'] ?? 'Customer';
$customer_email = $_SESSION['user_email'] ?? 'customer@example.com';
$customer_id = $_SESSION['user_id'] ?? 'GUEST_' . time();

$page_title = "All Products - Velvet Vogue";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c3e50; --secondary: #3498db; --accent: #f39c12; --success: #27ae60;
            --danger: #e74c3c; --gold-color: #f1c40f; --light: #f8f9fa; --dark: #1a252f;
            --sale: #e74c3c; --new-arrival: #3498db; --radius: 16px; --shadow: 0 8px 25px rgba(0,0,0,0.08);
            --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(to bottom, #f0f8ff, #f8f9fa); color: #333; min-height: 100vh; }
        .navbar { background: var(--primary); padding: 1rem 0; box-shadow: 0 4px 20px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 1050; }
        .nav-container { display: flex; align-items: center; justify-content: space-between; max-width: 1400px; margin: 0 auto; padding: 0 1rem; flex-wrap: wrap; gap: 1rem; }
        .navbar-brand { color: white !important; font-weight: 800; font-size: 1.8rem; display: flex; align-items: center; gap: 0.5rem; text-decoration: none; }
        .navbar-brand i { color: var(--gold-color); font-size: 1.6rem; }
        .search-box { display: flex; background: rgba(255,255,255,0.15); border-radius: 30px; overflow: hidden; width: 260px; max-width: 100%; }
        .search-input { border: none; background: transparent; color: white; padding: 0.65rem 1rem; width: 100%; }
        .search-input::placeholder { color: rgba(255,255,255,0.8); }
        .btn-search { background: var(--secondary); color: white; border: none; padding: 0.65rem 1.2rem; }
        .nav-links { display: flex; align-items: center; gap: 0.8rem; flex-wrap: wrap; }
        .btn-nav { background: transparent; border: 2px solid var(--secondary); color: white; padding: 0.55rem 1.1rem; border-radius: 30px; font-size: 0.88rem; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 0.5rem; }
        .btn-nav.sale { background: var(--sale); border-color: var(--sale); }
        .btn-message { background: linear-gradient(135deg, #8e44ad, #9b59b6); border: 2px solid #8e44ad; color: white; padding: 0.55rem 1.1rem; border-radius: 30px; font-size: 0.88rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem; cursor: pointer; }
        .btn-logout { background: var(--danger); border: 2px solid var(--danger); color: white; padding: 0.55rem 1.1rem; border-radius: 30px; font-size: 0.88rem; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 0.5rem; }
        .cart-badge { position: absolute; top: -8px; right: -8px; background: var(--danger); color: white; font-size: 0.68rem; width: 19px; height: 19px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; }
        .main-container { max-width: 1400px; margin: 2rem auto; padding: 0 1rem; }
        .filter-section { background: white; padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow); margin-bottom: 2rem; display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; }
        .filter-section select { padding: 0.5rem 1rem; border-radius: 8px; border: 1px solid var(--secondary); font-size: 0.95rem; color: var(--primary); background: var(--light); }
        .filter-section .btn-clear { background: var(--danger); color: white; border: none; padding: 0.5rem 1.5rem; border-radius: 8px; font-size: 0.95rem; font-weight: 600; }
        .section-title { text-align: center; margin-bottom: 2.5rem; }
        .section-title h2 { font-size: 2.4rem; font-weight: 800; background: linear-gradient(135deg, var(--primary), var(--secondary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 1.8rem; margin-bottom: 3rem; }
        .product-card { border: none; border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); background: white; position: relative; display: flex; flex-direction: column; }
        .product-img { height: 240px; object-fit: cover; width: 100%; }
        .badge-sale, .badge-new-arrival, .badge-featured { position: absolute; top: 14px; left: 14px; padding: 0.45rem 0.9rem; border-radius: 20px; font-size: 0.78rem; font-weight: 700; z-index: 2; }
        .badge-sale { background: var(--sale); color: white; }
        .badge-new-arrival { background: var(--new-arrival); color: white; }
        .badge-featured { background: var(--secondary); color: white; }
        .badge-stack { top: 50px; }
        .quick-view-btn { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(255,255,255,0.95); color: var(--primary); border: 2px solid var(--secondary); padding: 0.9rem 1.6rem; border-radius: 30px; font-weight: 700; opacity: 0; z-index: 3; }
        .product-card:hover .quick-view-btn { opacity: 1; }
        .product-body { padding: 1.4rem; display: flex; flex-direction: column; flex-grow: 1; }
        .product-title { font-weight: 700; font-size: 1.15rem; color: var(--primary); }
        .product-desc { color: #666; font-size: 0.88rem; flex-grow: 1; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .price { color: var(--accent); font-weight: 800; font-size: 1.35rem; }
        .add-to-cart-btn { background: var(--secondary); color: white; border: none; width: 42px; height: 42px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .footer { background: linear-gradient(135deg, var(--primary), var(--dark)); color: white; padding: 3rem 0 2rem; margin-top: 4rem; }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="nav-container">
        <a href="customer-dashboard.php" class="navbar-brand">
            <i class="fas fa-crown"></i> VELVET VOGUE
        </a>
        <div class="search-box">
            <form method="GET" action="customer-products.php" style="width:100%;display:flex;margin:0;">
                <input type="text" name="search" class="search-input" placeholder="Search fashion..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit" class="btn-search">Search</button>
            </form>
        </div>
        <div class="nav-links">
            <a href="customer-categories.php" class="btn-nav">Categories</a>
            <a href="customer-products.php" class="btn-nav">Products</a>
            <a href="customer-products-sale.php" class="btn-nav sale">SALE</a>
            <a href="cart.php" class="btn-nav position-relative">
                Cart
                <span class="cart-badge" id="cartBadge" style="display:none;">0</span>
            </a>
            <a href="profile.php" class="btn-nav">Profile</a>
            <button class="btn-message" onclick="openMessageModal()">Message</button>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>

<div class="main-container">
    <!-- FILTER -->
    <div class="filter-section">
        <form method="GET" action="customer-products.php" style="display:flex;gap:1rem;flex-wrap:wrap;">
            <select name="category" onchange="this.form.submit()">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category_filter === $cat ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($search_query || $category_filter): ?>
                <a href="customer-products.php" class="btn-clear">Clear Filters</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- TITLE -->
    <div class="section-title">
        <h2>All Products</h2>
        <p style="color:#666;">
            <?php
            if ($search_query) echo 'Search results for "' . htmlspecialchars($search_query) . '"';
            elseif ($category_filter) echo 'Products in "' . htmlspecialchars($category_filter) . '"';
            else echo 'Browse our full collection';
            ?>
        </p>
    </div>

    <!-- PRODUCT GRID -->
    <div class="product-grid">
        <?php if (empty($filtered_products)): ?>
            <div class="col-12 text-center py-5">
                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                <h4 class="text-muted">No products found</h4>
                <p class="text-muted">Try adjusting your search or filters.</p>
                <a href="customer-products.php" class="btn btn-primary mt-3">View All</a>
            </div>
        <?php else: foreach ($filtered_products as $p): ?>
            <div class="product-card">
                <?php
                $badges = [];
                if (!empty($p['featured'])) $badges[] = '<span class="badge-featured">FEATURED</span>';
                if (!empty($p['sale'])) $badges[] = '<span class="badge-sale' . (count($badges) > 0 ? ' badge-stack' : '') . '">SALE</span>';
                if (!empty($p['new_arrival'])) $badges[] = '<span class="badge-new-arrival' . (count($badges) > 0 ? ' badge-stack' : '') . '">NEW ARRIVAL</span>';
                echo implode('', $badges);
                ?>
                <!-- IMAGE FIXED HERE -->
                <img src="uploads/products/<?php echo htmlspecialchars($p['image'] ?? 'default.jpg'); ?>" 
                     class="product-img" 
                     alt="<?php echo htmlspecialchars($p['name']); ?>"
                     onerror="this.src='uploads/products/default.jpg'">
                <button class="quick-view-btn" onclick='showQuickView(<?php echo json_encode($p); ?>)'>
                    <i class="fas fa-eye"></i> Quick View
                </button>
                <div class="product-body">
                    <h5 class="product-title"><?php echo htmlspecialchars($p['name']); ?></h5>
                    <p class="product-desc"><?php echo substr(htmlspecialchars($p['description'] ?? ''), 0, 80); ?>...</p>
                    <div class="product-footer">
                        <span class="price">$<?php echo number_format($p['price'] ?? 0, 2); ?></span>
                        <button class="add-to-cart-btn"
                                data-product-id="<?php echo $p['id'] ?? ''; ?>"
                                data-product-name="<?php echo htmlspecialchars($p['name']); ?>"
                                data-product-price="<?php echo $p['price'] ?? 0; ?>"
                                data-product-image="<?php echo htmlspecialchars($p['image'] ?? 'default.jpg'); ?>">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<!-- FOOTER -->
<footer class="footer">
    <div class="container py-5">
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-4">
                <h4 class="text-white mb-3"><i class="fas fa-crown me-2" style="color: var(--gold-color);"></i> VELVET VOGUE</h4>
                <p class="text-light">Your premier destination for luxury fashion.</p>
            </div>
            <div class="col-lg-2 col-md-6 mb-4">
                <h5 class="text-white mb-3">SHOP</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="customer-products.php" class="text-light text-decoration-none">All Products</a></li>
                    <li class="mb-2"><a href="customer-categories.php" class="text-light text-decoration-none">Categories</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <h5 class="text-white mb-3">STORE INFO</h5>
                <ul class="list-unstyled text-light">
                    <li class="mb-3"><i class="fas fa-map-marker-alt me-2"></i> 123 Fashion Ave</li>
                    <li class="mb-3"><i class="fas fa-envelope me-2"></i> hello@velvetvogue.com</li>
                </ul>
            </div>
        </div>
        <hr class="bg-light opacity-50">
        <div class="text-center">
            <p class="text-light mb-0 small">&copy; 2025 Velvet Vogue. All rights reserved.</p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openMessageModal() {
    Swal.fire({
        title: 'Message to Admin',
        html: `<form id="msgForm"><div class="mb-3"><label>Order ID (Optional)</label><input type="text" name="order_id" class="form-control"></div><div class="mb-3"><label>Message</label><textarea name="message" class="form-control" rows="4" required></textarea></div><input type="hidden" name="send_message" value="1"></form>`,
        showCancelButton: true,
        confirmButtonText: 'Send',
        preConfirm: () => {
            const form = document.getElementById('msgForm');
            const msg = form.querySelector('[name="message"]').value.trim();
            if (!msg) { Swal.showValidationMessage('Enter message'); return false; }
            return new FormData(form);
        }
    }).then(r => {
        if (r.isConfirmed) {
            fetch('customer-dashboard.php', { method: 'POST', body: r.value }).then(() => location.reload());
        }
    });
}

function showQuickView(p) {
    Swal.fire({
        title: p.name,
        html: `<img src="uploads/products/${p.image || 'default.jpg'}" style="width:100%;max-width:300px;border-radius:15px;margin-bottom:1rem;">
               <p><strong>Price:</strong> $${p.price}</p>
               <p>${p.description}</p>`,
        showCancelButton: true,
        confirmButtonText: 'Add to Cart'
    }).then(r => { if (r.isConfirmed) addToCart(p); });
}

function addToCart(p) {
    let cart = JSON.parse(localStorage.getItem('cart') || '[]');
    const ex = cart.find(i => i.productId === p.id);
    if (ex) ex.quantity++; else cart.push({ productId: p.id, productName: p.name, productPrice: p.price, productImage: p.image || 'default.jpg', quantity: 1 });
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCart();
    Swal.fire('Added!', p.name + ' added to cart', 'success');
}

function updateCart() {
    const cart = JSON.parse(localStorage.getItem('cart') || '[]');
    const count = cart.reduce((s,i) => s + i.quantity, 0);
    const badge = document.getElementById('cartBadge');
    badge.textContent = count;
    badge.style.display = count > 0 ? 'flex' : 'none';
}

document.addEventListener('click', e => {
    if (e.target.closest('.add-to-cart-btn')) {
        const b = e.target.closest('.add-to-cart-btn');
        addToCart({
            id: b.dataset.productId,
            name: b.dataset.productName,
            price: parseFloat(b.dataset.productPrice),
            image: b.dataset.productImage
        });
    }
});

updateCart();
</script>
</body>
</html>