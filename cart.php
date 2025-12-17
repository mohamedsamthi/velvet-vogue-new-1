<?php
session_start();

// === CUSTOMER LOGIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

$customer_name = $_SESSION['user_name'] ?? 'Customer';
$customer_email = $_SESSION['user_email'] ?? 'customer@example.com';
$customer_id = $_SESSION['user_id'] ?? 'GUEST_' . time();

$page_title = "Cart - Velvet Vogue";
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
            --primary: #2c3e50; --secondary: #3498db; --accent: #f39c12; --success: #27ae60; --danger: #e74c3c;
            --gold-color: #f1c40f; --light: #f8f9fa; --dark: #1a252f; --sale: #e74c3c;
            --radius: 16px; --shadow: 0 8px 25px rgba(0,0,0,0.08); --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(to bottom, #f0f8ff, #f8f9fa); 
            color: #333; 
            line-height: 1.6; 
            min-height: 100vh;
        }

        /* NAVBAR */
        .navbar {
            background: var(--primary);
            padding: 1rem 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1050;
        }
        .nav-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .navbar-brand {
            color: white !important;
            font-weight: 800;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: var(--transition);
        }
        .navbar-brand:hover { transform: scale(1.05); }
        .navbar-brand i { color: var(--gold-color); font-size: 1.6rem; }

        .search-box {
            display: flex;
            background: rgba(255,255,255,0.15);
            border-radius: 30px;
            overflow: hidden;
            border: 2px solid transparent;
            transition: var(--transition);
            width: 260px;
            max-width: 100%;
        }
        .search-box:focus-within {
            background: white;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        .search-input {
            border: none;
            background: transparent;
            color: white;
            padding: 0.65rem 1rem;
            width: 100%;
            font-size: 0.95rem;
        }
        .search-input::placeholder { color: rgba(255, 255, 255, 0.7); }
        .search-input:focus { outline: none; color: var(--primary); }
        .btn-search {
            background: var(--secondary);
            color: white;
            border: none;
            padding: 0.65rem 1.2rem;
            font-size: 0.95rem;
            transition: var(--transition);
        }
        .btn-search:hover { background: #2980b9; }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            flex-wrap: wrap;
        }
        .btn-nav {
            background: transparent;
            border: 2px solid var(--secondary);
            color: white;
            padding: 0.55rem 1.1rem;
            border-radius: 30px;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
            white-space: nowrap;
        }
        .btn-nav:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52,152,219,0.3);
        }
        .btn-nav.sale {
            background: var(--sale);
            border-color: var(--sale);
            animation: pulse 2s infinite;
        }
        .btn-nav.sale:hover {
            background: #c0392b;
            transform: translateY(-2px) scale(1.05);
        }

        .btn-message {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
            border: 2px solid #8e44ad;
            color: white;
            padding: 0.55rem 1.1rem;
            border-radius: 30px;
            font-size: 0.88rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: var(--transition);
        }
        .btn-message:hover {
            background: #8e44ad;
            transform: translateY(-2px);
        }

        .btn-logout {
            background: var(--danger);
            border: 2px solid var(--danger);
            color: white;
            padding: 0.55rem 1.1rem;
            border-radius: 30px;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
        }
        .btn-logout:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger);
            color: white;
            font-size: 0.68rem;
            width: 19px;
            height: 19px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        /* MAIN */
        .main-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .section-title {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        .section-title h2 {
            font-size: 2.4rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .cart-table {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 1.5rem;
            margin-bottom: 2rem;
            overflow-x: auto;
        }
        .cart-table table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 1rem;
        }
        .cart-table th, .cart-table td {
            padding: 1rem;
            text-align: left;
            vertical-align: middle;
        }
        .cart-table th {
            background: var(--light);
            font-weight: 700;
            color: var(--primary);
            border-bottom: 2px solid var(--secondary);
        }
        .cart-table td {
            background: rgba(255,255,255,0.95);
            transition: var(--transition);
        }
        .cart-table tr:hover td {
            background: rgba(255,255,255,0.98);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .cart-item-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--light);
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .quantity-btn {
            background: var(--secondary);
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: var(--transition);
            cursor: pointer;
        }
        .quantity-btn:hover {
            background: #2980b9;
            transform: scale(1.1);
        }
        .quantity-input {
            width: 60px;
            padding: 0.3rem;
            text-align: center;
            border: 1px solid var(--secondary);
            border-radius: 8px;
            font-size: 0.95rem;
        }

        .remove-btn {
            background: var(--danger);
            color: white;
            border: none;
            padding: 0.4rem 1rem;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            transition: var(--transition);
        }
        .remove-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .cart-summary {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 1.5rem;
            text-align: right;
        }
        .cart-summary p {
            margin-bottom: 0.8rem;
            font-size: 1.1rem;
            color: var(--primary);
        }
        .cart-summary .total {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--accent);
        }
        .checkout-btn {
            background: var(--success);
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 30px;
            font-size: 1rem;
            font-weight: 700;
            transition: var(--transition);
            width: 100%;
            margin-top: 1rem;
        }
        .checkout-btn:hover {
            background: #219653;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39,174,96,0.3);
        }
        .checkout-btn:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
        }

        .empty-cart {
            text-align: center;
            padding: 3rem 1rem;
            color: #666;
        }
        .empty-cart i {
            font-size: 3.5rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        .footer {
            background: linear-gradient(135deg, var(--primary), var(--dark));
            color: white;
            padding: 3rem 0 2rem;
            margin-top: 4rem;
        }
        .footer .container { max-width: 1400px; }
        .footer h4, .footer h5 {
            font-weight: 700;
            margin-bottom: 1rem;
            position: relative;
            font-size: 1.15rem;
        }
        .footer h4::after, .footer h5::after {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 0;
            width: 40px;
            height: 3px;
            background: var(--gold-color);
            border-radius: 2px;
        }
        .footer a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: var(--transition);
            font-size: 0.92rem;
            display: block;
            margin-bottom: 0.5rem;
        }
        .footer a:hover {
            color: var(--gold-color);
            transform: translateX(4px);
        }
        .social-links a {
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            font-size: 0.95rem;
            transition: var(--transition);
            margin-right: 0.5rem;
        }
        .social-links a:hover {
            background: var(--gold-color);
            color: var(--primary);
            transform: translateY(-3px);
        }
        .footer hr {
            border-color: rgba(255,255,255,0.15);
            margin: 2rem 0;
        }
        .footer .text-light { font-size: 0.9rem; }

        @keyframes pulse {
            0%,100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        @media (max-width: 992px) {
            .nav-container { flex-direction: column; gap: 1rem; }
            .search-box { width: 100%; max-width: 320px; }
            .nav-links { justify-content: center; width: 100%; }
        }
        @media (max-width: 768px) {
            .section-title h2 { font-size: 2.2rem; }
            .cart-table { padding: 1rem; }
            .cart-table th, .cart-table td { padding: 0.75rem; font-size: 0.9rem; }
        }
        @media (max-width: 576px) {
            .navbar-brand { font-size: 1.5rem; }
            .section-title h2 { font-size: 1.9rem; }
            .checkout-btn { font-size: 0.95rem; }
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

        <div class="search-box">
            <form method="GET" action="customer-products.php" style="width:100%;display:flex;margin:0;">
                <input type="text" name="search" class="search-input" placeholder="Search fashion..." id="searchInput">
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
    <div class="section-title">
        <h2>Your Cart</h2>
        <p style="color:#666;">Review your items and proceed to checkout.</p>
    </div>

    <div class="cart-table">
        <table id="cartTable">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Total</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="cartItems"></tbody>
        </table>

        <div id="emptyCartMsg" class="empty-cart" style="display:none;">
            <i class="fas fa-shopping-cart"></i>
            <h4>Your cart is empty!</h4>
            <p>Start adding items from the store.</p>
            <a href="customer-products.php" class="btn btn-primary mt-3">Shop Now</a>
        </div>
    </div>

    <div class="cart-summary">
        <p>Subtotal: $<span id="subtotal">0.00</span></p>
        <p>Shipping: <span id="shipping">Free</span> (on orders over $99)</p>
        <p class="total">Total: $<span id="total">0.00</span></p>
        <button class="checkout-btn" id="checkoutBtn" onclick="proceedToCheckout()" disabled>Proceed to Checkout</button>
    </div>
</div>

<!-- FOOTER -->
<footer class="footer">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <h4 class="text-white mb-3">
                    <i class="fas fa-crown me-2" style="color: var(--gold-color);"></i>
                    VELVET VOGUE
                </h4>
                <p class="text-light">Your premier destination for luxury fashion and accessories.</p>
                <div class="social-links">
                    <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" title="Pinterest"><i class="fab fa-pinterest"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-6">
                <h5 class="text-white mb-3">SHOP</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="customer-products.php" class="text-light text-decoration-none">All Products</a></li>
                    <li class="mb-2"><a href="customer-categories.php" class="text-light text-decoration-none">Categories</a></li>
                    <li class="mb-2"><a href="customer-products-sale.php" class="text-light text-decoration-none">Sale Items</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6">
                <h5 class="text-white mb-3">CUSTOMER CARE</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="#" class="text-light text-decoration-none">Contact Us</a></li>
                    <li class="mb-2"><a href="#" class="text-light text-decoration-none">Shipping Info</a></li>
                    <li class="mb-2"><a href="#" class="text-light text-decoration-none">Returns</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6">
                <h5 class="text-white mb-3">STORE INFO</h5>
                <ul class="list-unstyled text-light">
                    <li class="mb-3"><i class="fas fa-map-marker-alt"></i> 123 Fashion Ave, NY</li>
                    <li class="mb-3"><i class="fas fa-phone"></i> +1 (555) 123-4567</li>
                    <li class="mb-3"><i class="fas fa-envelope"></i> hello@velvetvogue.com</li>
                    <li><i class="fas fa-clock"></i> Mon-Sun: 10AM-8PM</li>
                </ul>
            </div>
        </div>
        <hr class="bg-light opacity-50">
        <div class="row align-items-center text-center text-md-start">
            <div class="col-md-6">
                <p class="text-light mb-0">© 2025 Velvet Vogue. Crafted with <i class="fas fa-heart text-danger"></i> for fashion lovers.</p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="text-light mb-0">Premium Fashion Destination</p>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // === CART FUNCTIONS ===
    function updateCart() {
        const cart = JSON.parse(localStorage.getItem('cart') || '[]');
        const tbody = document.getElementById('cartItems');
        const emptyMsg = document.getElementById('emptyCartMsg');
        const subtotalEl = document.getElementById('subtotal');
        const totalEl = document.getElementById('total');
        const badge = document.getElementById('cartBadge');
        const checkoutBtn = document.getElementById('checkoutBtn');

        if (cart.length === 0) {
            tbody.innerHTML = '';
            emptyMsg.style.display = 'block';
            subtotalEl.textContent = '0.00';
            totalEl.textContent = '0.00';
            badge.style.display = 'none';
            checkoutBtn.disabled = true;
            return;
        }

        emptyMsg.style.display = 'none';
        tbody.innerHTML = '';
        let subtotal = 0;

        cart.forEach(item => {
            const itemTotal = item.productPrice * item.quantity;
            subtotal += itemTotal;

            const row = document.createElement('tr');
            row.innerHTML = `
                <td>
                    <img src="uploads/products/${item.productImage}" alt="${item.productName}" class="cart-item-img" onerror="this.src='uploads/products/default.jpg'">
                    <span class="ms-2">${item.productName}</span>
                </td>
                <td>$ ${item.productPrice.toFixed(2)}</td>
                <td>
                    <div class="quantity-control">
                        <button class="quantity-btn" onclick="updateQuantity('${item.productId}', -1)">-</button>
                        <input type="number" class="quantity-input" value="${item.quantity}" min="1" onchange="updateQuantity('${item.productId}', this.value)">
                        <button class="quantity-btn" onclick="updateQuantity('${item.productId}', 1)">+</button>
                    </div>
                </td>
                <td>$ ${itemTotal.toFixed(2)}</td>
                <td>
                    <button class="remove-btn" onclick="removeItem('${item.productId}')">
                        Remove
                    </button>
                </td>
            `;
            tbody.appendChild(row);
        });

        const shipping = subtotal >= 99 ? 0 : 9.99;
        const total = subtotal + shipping;

        subtotalEl.textContent = subtotal.toFixed(2);
        document.getElementById('shipping').textContent = shipping === 0 ? 'Free' : '$' + shipping.toFixed(2);
        totalEl.textContent = total.toFixed(2);

        const itemCount = cart.reduce((s, i) => s + i.quantity, 0);
        badge.textContent = itemCount;
        badge.style.display = 'flex';
        checkoutBtn.disabled = false;
    }

    function updateQuantity(id, change) {
        let cart = JSON.parse(localStorage.getItem('cart') || '[]');
        const item = cart.find(i => i.productId === id);
        if (item) {
            if (typeof change === 'number') {
                item.quantity = Math.max(1, item.quantity + change);
            } else {
                item.quantity = Math.max(1, parseInt(change) || 1);
            }
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCart();
        }
    }

    function removeItem(id) {
        let cart = JSON.parse(localStorage.getItem('cart') || '[]');
        cart = cart.filter(i => i.productId !== id);
        localStorage.setItem('cart', JSON.stringify(cart));
        updateCart();
        Swal.fire('Removed!', 'Item removed from cart.', 'success');
    }

    // === PROCEED TO CHECKOUT (POST METHOD - SECURE) ===
    function proceedToCheckout() {
        const cart = JSON.parse(localStorage.getItem('cart') || '[]');
        if (cart.length === 0) {
            Swal.fire('Error!', 'Your cart is empty.', 'error');
            return;
        }

        const subtotal = parseFloat(document.getElementById('subtotal').textContent);
        const shipping = subtotal >= 99 ? 0 : 9.99;
        const total = subtotal + shipping;

        // Create form and submit via POST
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'checkout-page.php';
        form.style.display = 'none';

        const itemsInput = document.createElement('input');
        itemsInput.name = 'cart_items';
        itemsInput.value = JSON.stringify(cart);
        form.appendChild(itemsInput);

        const totalInput = document.createElement('input');
        totalInput.name = 'total';
        totalInput.value = total.toFixed(2);
        form.appendChild(totalInput);

        document.body.appendChild(form);
        form.submit();
    }

    function openMessageModal() {
        Swal.fire({
            title: 'Message to Admin',
            html: `
                <form id="msgForm">
                    <div class="mb-3 text-start">
                        <label class="form-label">Order ID (Optional)</label>
                        <input type="text" name="order_id" class="form-control" placeholder="e.g., ORD_ABC123">
                    </div>
                    <div class="mb-3 text-start">
                        <label class="form-label">Message</label>
                        <textarea name="message" class="form-control" rows="4" required></textarea>
                    </div>
                </form>
            `,
            showCancelButton: true,
            confirmButtonText: 'Send Message',
            preConfirm: () => {
                const form = document.getElementById('msgForm');
                const message = form.querySelector('[name="message"]').value.trim();
                if (!message) {
                    Swal.showValidationMessage('Please write a message');
                    return false;
                }
                return new FormData(form);
            }
        }).then(result => {
            if (result.isConfirmed) {
                fetch('customer-dashboard.php', {
                    method: 'POST',
                    body: result.value
                }).then(() => {
                    Swal.fire('Sent!', 'Your message has been sent to admin.', 'success');
                });
            }
        });
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', updateCart);
</script>
</body>
</html>