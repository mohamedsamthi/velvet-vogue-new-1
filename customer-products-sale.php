<?php
session_start();

// === CUSTOMER LOGIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

$customer_id = $_SESSION['user_id'] ?? 'GUEST_' . time();

// === LOAD PRODUCTS ===
$products_file = __DIR__ . '/data/products.json';
$products = file_exists($products_file) ? json_decode(file_get_contents($products_file), true) ?? [] : [];

// Filter only SALE products (using `sale: true`)
$sale_products = array_filter($products, fn($p) => !empty($p['sale']));

// === SEARCH & FILTER ===
$search = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? 'all';

$filtered = array_filter($sale_products, function($p) use ($search, $category) {
    $matches_search = !$search || 
        stripos($p['name'] ?? '', $search) !== false || 
        stripos($p['description'] ?? '', $search) !== false;
    $matches_cat = $category === 'all' || ($p['category'] ?? '') === $category;
    return $matches_search && $matches_cat;
});

$categories = array_unique(array_filter(array_column($sale_products, 'category')));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FLASH SALE - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary: #6366f1; --success: #10b981; --warning: #f59e0b; --danger: #ef4444; --info: #3b82f6;
            --light: #f8fafc; --dark: #1e293b; --card: #ffffff; --border: #e2e8f0; --radius: 1rem;
            --sale: #dc2626; --gold: #fbbf24;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, #fff1f3 0%, #fce7f3 100%); 
            min-height: 100vh; 
        }

        /* NAVBAR */
        .navbar { 
            background: linear-gradient(135deg, var(--primary), #4f46e5); 
            padding: 1rem 0; box-shadow: 0 10px 30px rgba(99,102,241,0.2); position: sticky; top: 0; z-index: 1050; 
        }
        .nav-container { max-width: 1400px; margin: 0 auto; padding: 0 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; }
        .navbar-brand { color: white !important; font-weight: 800; font-size: 1.8rem; display: flex; align-items: center; gap: 0.5rem; text-decoration: none; }
        .navbar-brand i { color: var(--gold); }
        .nav-links a { color: white; margin: 0 0.8rem; font-weight: 600; text-decoration: none; transition: 0.3s; font-size: 0.95rem; }
        .nav-links a:hover { color: var(--gold); }
        .cart-icon { position: relative; }
        .cart-badge { 
            position: absolute; top: -8px; right: -8px; background: var(--danger); color: white; 
            font-size: 0.7rem; width: 18px; height: 18px; border-radius: 50%; display: flex; 
            align-items: center; justify-content: center; font-weight: 700; 
        }

        /* MAIN */
        .main-container { max-width: 1400px; margin: 2rem auto; padding: 0 1.5rem; }
        .page-header { text-align: center; margin-bottom: 2.5rem; }
        .page-title { font-size: 3rem; font-weight: 800; background: linear-gradient(135deg, #ec4899, #f43f5e); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .page-subtitle { color: #ec4899; font-weight: 600; font-size: 1.1rem; }

        /* FILTER BAR */
        .filter-bar { 
            background: var(--card); padding: 1.5rem; border-radius: var(--radius); 
            box-shadow: 0 4px 20px rgba(0,0,0,0.05); margin-bottom: 2rem; 
            display: flex; gap: 1rem; flex-wrap: wrap; align-items: end; 
        }
        .search-box { flex: 1; min-width: 250px; }
        .search-input { 
            width: 100%; padding: 0.75rem 1rem; border: 2px solid var(--border); 
            border-radius: 12px; font-size: 1rem; transition: 0.3s; 
        }
        .search-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(99,102,241,0.2); outline: none; }
        .filter-select { 
            padding: 0.75rem 1rem; border: 2px solid var(--border); border-radius: 12px; 
            min-width: 180px; font-size: 0.95rem; 
        }
        .btn-apply { background: var(--danger); color: white; border: none; padding: 0.75rem 1.5rem; border-radius: 12px; font-weight: 600; }

        /* PRODUCTS GRID */
        .products-grid { 
            display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); 
            gap: 1.8rem; 
        }
        .product-card { 
            background: var(--card); border-radius: var(--radius); overflow: hidden; 
            box-shadow: 0 8px 25px rgba(0,0,0,0.1); transition: all 0.3s; 
            border: 1px solid var(--border); position: relative; display: flex; flex-direction: column;
        }
        .product-card:hover { 
            transform: translateY(-12px); box-shadow: 0 20px 40px rgba(0,0,0,0.15); 
        }
        .sale-badge { 
            position: absolute; top: 1rem; left: 1rem; background: var(--sale); color: white; 
            padding: 0.4rem 0.8rem; border-radius: 50px; font-size: 0.78rem; font-weight: 700; 
            z-index: 2; animation: pulse 2s infinite;
        }
        @keyframes pulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.05); } }

        .product-image { height: 220px; overflow: hidden; }
        .product-image img { 
            width: 100%; height: 100%; object-fit: cover; transition: 0.5s; 
        }
        .product-card:hover .product-image img { transform: scale(1.1); }

        .product-body { padding: 1.5rem; flex-grow: 1; display: flex; flex-direction: column; }
        .product-name { 
            font-weight: 700; font-size: 1.1rem; color: var(--dark); margin-bottom: 0.5rem; 
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        }
        .product-price { 
            display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; margin-bottom: 1rem; 
        }
        .old-price { text-decoration: line-through; color: #94a3b8; font-size: 0.9rem; }
        .new-price { font-weight: 800; font-size: 1.3rem; color: var(--sale); }
        .discount { 
            background: #fee2e2; color: var(--sale); padding: 0.2rem 0.5rem; 
            border-radius: 6px; font-size: 0.8rem; font-weight: 600; 
        }
        .add-to-cart-btn { 
            width: 100%; background: var(--primary); color: white; border: none; 
            padding: 0.75rem; border-radius: 12px; font-weight: 600; cursor: pointer; 
            transition: 0.3s; margin-top: auto; 
        }
        .add-to-cart-btn:hover { background: #4f46e5; transform: translateY(-2px); }

        .empty-state { 
            text-align: center; padding: 4rem 2rem; grid-column: 1 / -1; 
        }
        .empty-icon { font-size: 4.5rem; color: #cbd5e1; margin-bottom: 1rem; }

        @media (max-width: 992px) {
            .nav-links { gap: 0.5rem; }
            .nav-links a { margin: 0 0.5rem; font-size: 0.9rem; }
        }
        @media (max-width: 768px) {
            .filter-bar { flex-direction: column; }
            .search-box, .filter-select { min-width: 100%; }
            .page-title { font-size: 2.3rem; }
            .products-grid { gap: 1.2rem; }
        }
        @media (max-width: 576px) {
            .navbar-brand { font-size: 1.5rem; }
            .page-title { font-size: 2rem; }
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="customer-dashboard.php" class="navbar-brand">
                <i class="fas fa-crown"></i> VELVET VOGUE
            </a>
            <div class="nav-links">
                <a href="customer-products.php">All Products</a>
                <a href="customer-categories.php">Categories</a>
                <a href="my-orders.php">My Orders</a>
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-badge" id="cartBadge">0</span>
                </a>
                <a href="profile.php">Profile</a>
                <a href="logout.php" class="text-white">Logout</a>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <div class="main-container">
        <div class="page-header">
            <h1 class="page-title">FLASH SALE</h1>
            <p class="page-subtitle">Up to 70% OFF – Limited Stock!</p>
        </div>

        <!-- FILTER BAR -->
        <div class="filter-bar">
            <div class="search-box">
                <input type="text" class="search-input" placeholder="Search sale items..." id="searchInput" 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <select class="filter-select" id="categoryFilter">
                <option value="all">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars(ucfirst($cat)); ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button class="btn-apply" onclick="applyFilter()">Apply Filter</button>
        </div>

        <!-- PRODUCTS GRID -->
        <div class="products-grid">
            <?php if (empty($filtered)): ?>
                <div class="empty-state">
                    <i class="fas fa-fire-slash empty-icon"></i>
                    <h3>No Sale Items Found</h3>
                    <p>Try adjusting your search or filters.</p>
                    <a href="customer-products-sale.php" class="btn btn-danger mt-3">Clear Filters</a>
                </div>
            <?php else: ?>
                <?php foreach ($filtered as $product): 
                    $old_price = floatval($product['price'] ?? 0);
                    $sale_price = floatval($product['sale_price'] ?? $old_price);
                    $discount = $old_price > $sale_price ? round((($old_price - $sale_price) / $old_price) * 100) : 0;
                    $img = $product['image'] ?? 'default.jpg';
                    $img_path = file_exists("uploads/products/$img") ? $img : 'default.jpg';
                ?>
                <div class="product-card">
                    <?php if ($discount > 0): ?>
                    <div class="sale-badge">SALE -<?php echo $discount; ?>%</div>
                    <?php endif; ?>
                    <div class="product-image">
                        <img src="uploads/products/<?php echo htmlspecialchars($img_path); ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             onerror="this.src='uploads/products/default.jpg'">
                    </div>
                    <div class="product-body">
                        <h5 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h5>
                        <div class="product-price">
                            <?php if ($discount > 0): ?>
                                <span class="old-price">$<?php echo number_format($old_price, 2); ?></span>
                                <span class="new-price">$<?php echo number_format($sale_price, 2); ?></span>
                                <span class="discount">Save <?php echo $discount; ?>%</span>
                            <?php else: ?>
                                <span class="new-price">$<?php echo number_format($sale_price, 2); ?></span>
                            <?php endif; ?>
                        </div>
                        <button class="add-to-cart-btn" 
                                data-product-id="<?php echo $product['id']; ?>"
                                data-product-name="<?php echo htmlspecialchars($product['name']); ?>"
                                data-product-price="<?php echo $sale_price; ?>"
                                data-product-image="<?php echo htmlspecialchars($img_path); ?>">
                            Add to Cart
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // === CART FUNCTIONS (Same as dashboard) ===
        function addToCart(p) {
            let cart = JSON.parse(localStorage.getItem('cart') || '[]');
            const ex = cart.find(i => i.productId === p.id);
            if (ex) ex.quantity++;
            else cart.push({ 
                productId: p.id, 
                productName: p.name, 
                productPrice: p.price, 
                productImage: p.image, 
                quantity: 1 
            });
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartBadge();
            Swal.fire({
                icon: 'success',
                title: 'Added!',
                text: p.name + ' added to cart',
                timer: 1500,
                showConfirmButton: false
            });
        }

        function updateCartBadge() {
            const cart = JSON.parse(localStorage.getItem('cart') || '[]');
            const count = cart.reduce((s,i) => s + i.quantity, 0);
            const badge = document.getElementById('cartBadge');
            badge.textContent = count;
            badge.style.display = count > 0 ? 'flex' : 'none';
        }

        function applyFilter() {
            const search = document.getElementById('searchInput').value.trim();
            const category = document.getElementById('categoryFilter').value;
            const params = new URLSearchParams();
            if (search) params.append('search', search);
            if (category !== 'all') params.append('category', category);
            location.href = 'customer-products-sale.php?' + params.toString();
        }

        // === EVENT LISTENERS ===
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

        document.getElementById('searchInput').addEventListener('keypress', e => {
            if (e.key === 'Enter') applyFilter();
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', updateCartBadge);
    </script>
</body>
</html>