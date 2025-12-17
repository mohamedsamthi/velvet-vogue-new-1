<?php
session_start();

// === LOGIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

// === SUBSCRIPTION LOGIC ===
$subscription_success = false;
$already_subscribed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subscribe'])) {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $subs_file = 'data/subscriptions.json';
        if (!is_dir('data')) mkdir('data', 0755, true);
        
        $subs = file_exists($subs_file) ? json_decode(file_get_contents($subs_file), true) ?? [] : [];
        
        $exists = false;
        foreach ($subs as $s) {
            if ($s['email'] === $email) {
                $exists = true;
                break;
            }
        }

        if (!$exists) {
            $subs[] = [
                'email' => $email,
                'timestamp' => date('c'),
                'source' => 'footer',
                'notified' => false
            ];
            file_put_contents($subs_file, json_encode($subs, JSON_PRETTY_PRINT));
            $subscription_success = true;
        } else {
            $already_subscribed = true;
        }
    }
}

// === LOAD PRODUCTS ===
$products_file = 'data/products.json';
$all_products = file_exists($products_file) ? json_decode(file_get_contents($products_file), true) ?? [] : [];

// Filter products
$featuredProducts = array_slice(array_filter($all_products, fn($p) => !empty($p['featured'])), 0, 8);
$saleProducts = array_slice(array_filter($all_products, fn($p) => !empty($p['sale'])), 0, 8);
$newArrivalProducts = array_slice(array_filter($all_products, fn($p) => !empty($p['new_arrival'])), 0, 8);

// === CUSTOMER DATA ===
$customer_name = $_SESSION['user_name'] ?? 'Customer';
$customer_email = $_SESSION['user_email'] ?? 'customer@example.com';
$customer_id = $_SESSION['user_id'] ?? null;

// === TOTAL ORDERS & SPENT ===
$orders_file = 'data/orders.json';
$total_orders = 0;
$total_spent = 0.0;
$join_date = date('Y-m-d');

if (file_exists($orders_file)) {
    $orders = json_decode(file_get_contents($orders_file), true) ?? [];
    foreach ($orders as $order) {
        $matches = false;
        if (isset($order['customer_email']) && $order['customer_email'] === $customer_email) {
            $matches = true;
        } elseif (isset($order['customer_name']) && $order['customer_name'] === $customer_name) {
            $matches = true;
        } elseif (isset($order['customer_id']) && $customer_id && $order['customer_id'] == $customer_id) {
            $matches = true;
        }

        if ($matches) {
            $total_orders++;
            $total_spent += floatval($order['total'] ?? 0);
        }
    }
}

// === JOIN DATE FROM CUSTOMERS.JSON OR FIRST ORDER ===
$customers_file = 'data/customers.json';
if (file_exists($customers_file)) {
    $customers = json_decode(file_get_contents($customers_file), true) ?? [];
    foreach ($customers as $c) {
        if (($c['email'] ?? '') === $customer_email || ($c['id'] ?? '') == $customer_id) {
            $join_date = $c['registration_date'] ?? $join_date;
            break;
        }
    }
} else {
    if ($total_orders > 0) {
        $first_order = null;
        foreach ($orders as $o) {
            if ((isset($o['customer_email']) && $o['customer_email'] === $customer_email) ||
                (isset($o['customer_name']) && $o['customer_name'] === $customer_name)) {
                if (!$first_order || $o['timestamp'] < $first_order['timestamp']) {
                    $first_order = $o;
                }
            }
        }
        if ($first_order) {
            $join_date = date('Y-m-d', strtotime($first_order['timestamp']));
        }
    }
}

$wishlist_count = rand(3, 12);

// === MESSAGES SYSTEM ===
$messages_file = 'data/messages.json';
if (!is_dir('data')) mkdir('data', 0755, true);
if (!file_exists($messages_file)) file_put_contents($messages_file, '[]');

$message_sent = false;
$reply_sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $message = trim($_POST['message'] ?? '');
    $order_id = $_POST['order_id'] ?? 'N/A';
    if ($message) {
        $messages = json_decode(file_get_contents($messages_file), true) ?? [];
        $messages[] = [
            'id' => uniqid('msg_'),
            'from' => 'customer',
            'customer_id' => $customer_id,
            'customer_name' => $customer_name,
            'customer_email' => $customer_email,
            'order_id' => $order_id,
            'message' => $message,
            'timestamp' => date('c'),
            'read' => false,
            'replies' => []
        ];
        file_put_contents($messages_file, json_encode($messages, JSON_PRETTY_PRINT));
        $message_sent = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'])) {
    $msg_id = $_POST['msg_id'] ?? '';
    $reply = trim($_POST['reply'] ?? '');
    if ($msg_id && $reply) {
        $messages = json_decode(file_get_contents($messages_file), true) ?? [];
        foreach ($messages as &$msg) {
            if ($msg['id'] === $msg_id && 
                ($msg['customer_email'] === $customer_email || $msg['customer_name'] === $customer_name)) {
                $msg['replies'][] = [
                    'from' => 'admin',
                    'message' => $reply,
                    'timestamp' => date('c')
                ];
                $msg['read'] = true;
                break;
            }
        }
        file_put_contents($messages_file, json_encode($messages, JSON_PRETTY_PRINT));
        $reply_sent = true;
    }
}

// === PLACE ORDER LOGIC ===
$order_placed = false;
$order_id = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order_now'])) {
    $cart = json_decode($_POST['cart_data'] ?? '[]', true);
    if (!empty($cart)) {
        $subtotal = array_sum(array_map(fn($i) => $i['productPrice'] * $i['quantity'], $cart));
        $tax = $subtotal * 0.08;
        $shipping = $subtotal >= 99 ? 0 : 9.99;
        $total = $subtotal + $tax + $shipping;

        $order_id = 'ORD_' . strtoupper(substr(uniqid(), -6));
        $orders_file = 'data/orders.json';
        if (!is_dir('data')) mkdir('data', 0755, true);

        $orders = file_exists($orders_file) ? json_decode(file_get_contents($orders_file), true) ?? [] : [];
        $orders[] = [
            'order_id' => $order_id,
            'customer_id' => $customer_id,
            'customer_name' => $customer_name,
            'customer_email' => $customer_email,
            'items' => $cart,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'shipping' => $shipping,
            'total' => $total,
            'address' => 'Pending Address (Checkout Required)',
            'payment_method' => 'Cash on Delivery',
            'status' => 'confirmed',
            'timestamp' => date('c')
        ];
        file_put_contents($orders_file, json_encode($orders, JSON_PRETTY_PRINT));

        $order_placed = true;
    }
}

$page_title = "Customer Dashboard - Velvet Vogue";

// === PASS ALL PRODUCTS TO JS (SAFE) ===
$js_products = json_encode($all_products, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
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
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #f39c12;
            --success: #27ae60;
            --danger: #e74c3c;
            --gold-color: #f1c40f;
            --light: #f8f9fa;
            --dark: #1a252f;
            --sale: #e74c3c;
            --new-arrival: #3498db;
            --radius: 16px;
            --shadow: 0 8px 25px rgba(0,0,0,0.08);
            --transition: all 0.3s ease;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(to bottom, #f0f8ff, #f8f9fa);
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
        }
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
        .navbar-brand:hover {
            transform: scale(1.05);
        }
        .navbar-brand i {
            color: var(--gold-color);
            font-size: 1.6rem;
        }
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
        .search-input::placeholder {
            color: rgba(255, 255, 255, 0.9);
        }
        .search-input:focus {
            outline: none;
            color: var(--primary);
        }
        .btn-search {
            background: var(--secondary);
            color: white;
            border: none;
            padding: 0.65rem 1.2rem;
            font-size: 0.95rem;
            transition: var(--transition);
            cursor: pointer;
        }
        .btn-search:hover {
            background: #2980b9;
        }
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
            border: none;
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
        .main-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        .welcome-card {
            background: linear-gradient(135deg, white 0%, #1a79d8ff 100%);
            border-radius: var(--radius);
            padding: 2.8rem;
            text-align: center;
            box-shadow: var(--shadow);
            margin-bottom: 2.5rem;
            position: relative;
            overflow: hidden;
        }
        .welcome-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: linear-gradient(90deg, var(--secondary), var(--accent));
        }
        .welcome-title {
            font-size: 2.6rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.6rem;
        }
        .welcome-subtitle {
            color: #080808ff;
            font-size: 1.15rem;
            margin-bottom: 1.2rem;
        }
        .btn-view-orders {
            background: var(--success);
            color: white;
            border: none;
            padding: 0.9rem 2.5rem;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            text-decoration: none;
            transition: var(--transition);
            box-shadow: 0 6px 18px rgba(39,174,96,0.3);
            min-width: 220px;
            justify-content: center;
            cursor: pointer;
        }
        .btn-view-orders:hover {
            background: #16a085;
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(39,174,96,0.4);
        }
        .welcome-img {
            width: 100%;
            max-width: 900px;
            height: 320px;
            object-fit: cover;
            border-radius: 16px;
            margin: 1.8rem auto 0;
            display: block;
            box-shadow: 0 12px 30px rgba(0,0,0,0.12);
            transition: var(--transition);
        }
        .welcome-img:hover {
            transform: scale(1.02);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.6rem;
            margin-bottom: 2.5rem;
        }
        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: var(--radius);
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border-top: 4px solid var(--secondary);
        }
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.12);
        }
        .stat-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 1.2rem;
            background: linear-gradient(135deg, var(--secondary), #2980b9);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.7rem;
            box-shadow: 0 6px 15px rgba(52,152,219,0.3);
        }
        .stat-num {
            font-size: 2.1rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 0.4rem;
        }
        .stat-label {
            color: #666;
            font-weight: 500;
            font-size: 0.95rem;
        }
        .cart-summary {
            background: white;
            padding: 2.2rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 2.5rem;
            border-left: 5px solid var(--success);
        }
        .cart-header {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin-bottom: 1.6rem;
            color: var(--primary);
            font-weight: 700;
            font-size: 1.4rem;
        }
        .empty-cart {
            background: #e3f2fd;
            color: #1565c0;
            padding: 1.2rem;
            border-radius: 12px;
            text-align: center;
            font-size: 1.05rem;
            display: none;
        }
        .cart-total {
            background: linear-gradient(135deg, var(--success), #1f9954ff);
            color: white;
            padding: 1.6rem;
            border-radius: 14px;
            text-align: center;
            box-shadow: 0 8px 20px rgba(39,174,96,0.25);
        }
        .cart-total h4 {
            font-size: 1.35rem;
            font-weight: 800;
            margin-bottom: 0.4rem;
        }
        .cart-total p {
            margin: 0;
            font-size: 0.95rem;
            opacity: 0.9;
        }
        .btn-order {
            background: linear-gradient(135deg, var(--danger), #c0392b);
            border: none;
            color: white;
            padding: 1.1rem 2rem;
            border-radius: 50px;
            font-weight: 700;
            width: 100%;
            margin-top: 1rem;
            transition: var(--transition);
            font-size: 1.1rem;
            box-shadow: 0 6px 18px rgba(231,76,60,0.3);
            cursor: pointer;
        }
        .btn-order:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(231,76,60,0.4);
        }
        .btn-order:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        .promo-section {
            margin: 2.5rem 0;
            padding: 3rem 0;
            background: linear-gradient(135deg, var(--sale), #e74c3c);
            border-radius: 20px;
            overflow: hidden;
            position: relative;
        }
        .promo-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><circle cx="50" cy="50" r="2" fill="rgba(255,255,255,0.1)"/></svg>') repeat;
            opacity: 0.3;
        }
        .promo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.8rem;
            position: relative;
            z-index: 1;
        }
        .promo-card {
            background: rgba(255, 255, 255, 0.96);
            border-radius: 20px;
            padding: 2.2rem;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        .promo-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        .promo-card.live::after {
            content: 'LIVE';
            position: absolute;
            top: 12px;
            right: 12px;
            background: var(--sale);
            color: white;
            padding: 0.4rem 0.9rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 900;
        }
        .promo-icon {
            font-size: 3.6rem;
            background: linear-gradient(135deg, var(--sale), #2b91c0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1.2rem;
        }
        .promo-title {
            font-weight: 900;
            color: var(--primary);
            font-size: 1.4rem;
            margin-bottom: 0.8rem;
        }
        .discount-badge {
            background: linear-gradient(135deg, var(--gold-color), #e67e22);
            color: white;
            padding: 0.8rem 2.2rem;
            border-radius: 50px;
            font-weight: 900;
            display: inline-block;
            margin: 1rem 0;
            font-size: 1.6rem;
            box-shadow: 0 6px 15px rgba(241,196,15,0.3);
        }
        .promo-text {
            color: #555;
            font-size: 0.95rem;
            margin-bottom: 1.2rem;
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
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
            gap: 1.8rem;
            margin-bottom: 3rem;
        }
        .product-card {
            border: none;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            background: white;
            height: 100%;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .product-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        .product-img {
            height: 240px;
            object-fit: cover;
            transition: transform 0.4s;
            width: 100%;
        }
        .product-card:hover .product-img {
            transform: scale(1.1);
        }
        .badge-sale, .badge-new-arrival, .badge-featured {
            position: absolute;
            top: 14px;
            left: 14px;
            color: white;
            padding: 0.45rem 0.9rem;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 700;
            z-index: 2;
        }
        .badge-sale {
            background: var(--sale);
        }
        .badge-new-arrival {
            background: var(--new-arrival);
        }
        .badge-featured {
            background: var(--secondary);
        }
        .product-body {
            padding: 1.4rem;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .product-title {
            font-weight: 700;
            font-size: 1.15rem;
            margin-bottom: 0.6rem;
            color: var(--primary);
            flex-grow: 0;
        }
        .product-desc {
            color: #666;
            font-size: 0.88rem;
            margin-bottom: 1rem;
            flex-grow: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        .product-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
        }
        .price {
            color: var(--accent);
            font-weight: 800;
            font-size: 1.35rem;
        }
        .add-to-cart-btn {
            background: var(--secondary);
            color: white;
            border: none;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            transition: var(--transition);
            box-shadow: 0 4px 12px rgba(52,152,219,0.3);
            cursor: pointer;
        }
        .add-to-cart-btn:hover {
            background: #2980b9;
            transform: scale(1.1);
        }

        /* === NEW: CART POP-UP === */
        .cart-popup {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            background: #fff;
            border-radius: 20px;
        }
        .cart-popup img {
            max-width: 180px;
            border-radius: 12px;
        }
        .cart-popup .price {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--accent);
        }
        .size-btn, .color-swatch {
            padding: .4rem .8rem;
            border: 2px solid #ddd;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
        }
        .size-btn.active, .color-swatch.active {
            border-color: var(--success);
            background: #e8f5e9;
        }
        .color-swatch {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-block;
        }

        /* === FOOTER REDESIGN === */
        .footer {
            background: linear-gradient(135deg, #1a1a2e, #16213e);
            color: var(--light);
            padding: 3rem 0 1.5rem;
            margin-top: 4rem;
        }
        .footer .gold {
            color: var(--gold-color);
        }
        .footer .subscribe-box {
            background: rgba(255,255,255,.08);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 15px;
        }

        /* === ANIMATIONS === */
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        @keyframes badgePulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }
        #cartBadge {
            animation: badgePulse .6s ease-out;
        }

        /* === RESPONSIVE === */
        @media (max-width: 992px) {
            .nav-container { flex-direction: column; gap: 1rem; }
            .search-box { width: 100%; max-width: 320px; }
            .nav-links { justify-content: center; width: 100%; }
        }
        @media (max-width: 768px) {
            .welcome-title { font-size: 2.2rem; }
            .welcome-img { height: 240px; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .product-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 576px) {
            .welcome-title { font-size: 1.9rem; }
            .btn-nav, .btn-message, .btn-logout { font-size: 0.82rem; padding: 0.45rem 0.9rem; }
            .product-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr; }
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
            <button class="btn-message" onclick="openMessageModal()">
                <i class="fas fa-envelope"></i> Messages
            </button>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>

<div class="main-container">
    <!-- WELCOME -->
    <div class="welcome-card">
        <h1 class="welcome-title">Welcome Back, <?php echo htmlspecialchars($customer_name); ?>!</h1>
        <p class="welcome-subtitle">Discover luxury fashion curated just for you</p>

        <div class="text-center mb-4">
            <a href="my-orders.php" class="btn-view-orders">
                <i class="fas fa-shopping-bag"></i> View Orders
            </a>
        </div>

        <img src="pexels-willoworld-3768005.jpg" alt="Fashion" class="welcome-img" onerror="this.src='https://via.placeholder.com/900x320?text=Fashion+Banner'">
    </div>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-shopping-bag"></i></div>
            <div class="stat-num"><?php echo $total_orders; ?></div>
            <div class="stat-label">Total Orders</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
            <div class="stat-num">$<?php echo number_format($total_spent, 2); ?></div>
            <div class="stat-label">Total Spent</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-heart"></i></div>
            <div class="stat-num"><?php echo $wishlist_count; ?></div>
            <div class="stat-label">Wishlist</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
            <div class="stat-num">Member</div>
            <div class="stat-label">Since <?php echo date('M Y', strtotime($join_date)); ?></div>
        </div>
    </div>

    <!-- CART SUMMARY -->
    <div class="cart-summary">
        <div class="cart-header">
            <i class="fas fa-cart-plus"></i> Cart Summary
        </div>
        <div class="cart-content">
            <div class="empty-cart" id="emptyCartMsg">Your cart is empty. Start shopping!</div>
            <div class="cart-total">
                <h4>Total: $<span id="cartTotal">0.00</span></h4>
                <p id="cartItems">0 items</p>
                <button class="btn-order" id="placeOrderBtn" onclick="placeOrder()" disabled>Place Order Now</button>
            </div>
        </div>
    </div>

    <!-- PROMOTIONS -->
    <div class="promo-section">
        <div class="container">
            <div class="promo-grid">
                <div class="promo-card live">
                    <div class="promo-icon"><i class="fas fa-fire"></i></div>
                    <h3 class="promo-title">FLASH SALE</h3>
                    <div class="discount-badge">70% OFF</div>
                    <p class="promo-text">Limited time! 100+ items on sale</p>
                    <a href="customer-products-sale.php" class="btn btn-danger mt-2">SHOP NOW</a>
                </div>
                <div class="promo-card">
                    <div class="promo-icon"><i class="fas fa-truck"></i></div>
                    <h3 class="promo-title">FREE SHIPPING</h3>
                    <div class="discount-badge" style="background:linear-gradient(135deg,#27ae60,#219653);">FREE</div>
                    <p class="promo-text">On orders over $99</p>
                </div>
                <div class="promo-card">
                    <div class="promo-icon"><i class="fas fa-gift"></i></div>
                    <h3 class="promo-title">FREE GIFT</h3>
                    <div class="discount-badge" style="background:linear-gradient(135deg,#f39c12,#e67e22);">GIFT</div>
                    <p class="promo-text">With purchase over $199</p>
                </div>
            </div>
        </div>
    </div>

    <!-- SALE PRODUCTS -->
    <?php if (!empty($saleProducts)): ?>
        <div class="section-title">
            <h2>SALE</h2>
            <p style="color:#666;">Grab these amazing deals before they're gone!</p>
        </div>
        <div class="product-grid">
            <?php foreach ($saleProducts as $p): 
                $img = $p['image'] ?? 'default.jpg';
                $img_path = file_exists("uploads/products/$img") ? $img : 'default.jpg';
            ?>
                <div class="product-card">
                    <span class="badge-sale">SALE</span>
                    <img src="uploads/products/<?php echo htmlspecialchars($img_path); ?>" 
                         class="product-img" 
                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                         onerror="this.src='uploads/products/default.jpg'">
                    <div class="product-body">
                        <h5 class="product-title"><?php echo htmlspecialchars($p['name']); ?></h5>
                        <p class="product-desc"><?php echo substr(htmlspecialchars($p['description'] ?? ''), 0, 80); ?>...</p>
                        <div class="product-footer">
                            <span class="price">$<?php echo number_format($p['price'], 2); ?></span>
                            <button class="add-to-cart-btn" data-product-id="<?php echo $p['id']; ?>">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- NEW ARRIVALS -->
    <?php if (!empty($newArrivalProducts)): ?>
        <div class="section-title">
            <h2>NEW ARRIVALS</h2>
            <p style="color:#666;">Explore our latest fashion additions</p>
        </div>
        <div class="product-grid">
            <?php foreach ($newArrivalProducts as $p): 
                $img = $p['image'] ?? 'default.jpg';
                $img_path = file_exists("uploads/products/$img") ? $img : 'default.jpg';
            ?>
                <div class="product-card">
                    <span class="badge-new-arrival">NEW</span>
                    <img src="uploads/products/<?php echo htmlspecialchars($img_path); ?>" 
                         class="product-img" 
                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                         onerror="this.src='uploads/products/default.jpg'">
                    <div class="product-body">
                        <h5 class="product-title"><?php echo htmlspecialchars($p['name']); ?></h5>
                        <p class="product-desc"><?php echo substr(htmlspecialchars($p['description'] ?? ''), 0, 80); ?>...</p>
                        <div class="product-footer">
                            <span class="price">$<?php echo number_format($p['price'], 2); ?></span>
                            <button class="add-to-cart-btn" data-product-id="<?php echo $p['id']; ?>">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- TRENDING NOW -->
    <div class="section-title">
        <h2>TRENDING NOW</h2>
        <p style="color:#666;">Most loved by our customers</p>
    </div>
    <div class="product-grid">
        <?php if (empty($featuredProducts)): ?>
            <div class="col-12 text-center py-5">
                <h4 class="text-muted">No products available</h4>
                <a href="customer-products.php" class="btn btn-primary mt-3">Browse All</a>
            </div>
        <?php else: foreach ($featuredProducts as $p): 
            $img = $p['image'] ?? 'default.jpg';
            $img_path = file_exists("uploads/products/$img") ? $img : 'default.jpg';
        ?>
            <div class="product-card">
                <span class="badge-featured">FEATURED</span>
                <img src="uploads/products/<?php echo htmlspecialchars($img_path); ?>" 
                     class="product-img" 
                     alt="<?php echo htmlspecialchars($p['name']); ?>"
                     onerror="this.src='uploads/products/default.jpg'">
                <div class="product-body">
                    <h5 class="product-title"><?php echo htmlspecialchars($p['name']); ?></h5>
                    <p class="product-desc"><?php echo substr(htmlspecialchars($p['description'] ?? ''), 0, 80); ?>...</p>
                    <div class="product-footer">
                        <span class="price">$<?php echo number_format($p['price'], 2); ?></span>
                        <button class="add-to-cart-btn" data-product-id="<?php echo $p['id']; ?>">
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
        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <h4 class="text-white mb-3">
                    <i class="fas fa-crown me-2 gold"></i>
                    VELVET VOGUE
                </h4>
                <p class="text-light small">Your premier destination for luxury fashion and accessories.</p>
                <div class="social-links d-flex gap-2 mt-3">
                    <a href="#" class="text-white" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-white" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="text-white" title="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-white" title="Pinterest"><i class="fab fa-pinterest"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6 col-sm-6">
                <h5 class="text-white mb-3">SHOP</h5>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="customer-products.php" class="text-light text-decoration-none">All Products</a></li>
                    <li class="mb-2"><a href="customer-categories.php" class="text-light text-decoration-none">Categories</a></li>
                    <li class="mb-2"><a href="customer-products-sale.php" class="text-light text-decoration-none">Sale Items</a></li>
                    <li class="mb-2"><a href="#" class="text-light text-decoration-none">New Arrivals</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-6 col-sm-6">
                <h5 class="text-white mb-3">CUSTOMER CARE</h5>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="#" class="text-light text-decoration-none">Contact Us</a></li>
                    <li class="mb-2"><a href="#" class="text-light text-decoration-none">Shipping Info</a></li>
                    <li class="mb-2"><a href="#" class="text-light text-decoration-none">Returns</a></li>
                    <li class="mb-2"><a href="#" class="text-light text-decoration-none">Size Guide</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-6 col-sm-6">
                <h5 class="text-white mb-3">STORE INFO</h5>
                <ul class="list-unstyled text-light small">
                    <li class="mb-3 d-flex align-items-start gap-2">
                        <i class="fas fa-map-marker-alt mt-1"></i>
                        <span>123 Fashion Ave<br>New York, NY 10001</span>
                    </li>
                    <li class="mb-3 d-flex align-items-center gap-2">
                        <i class="fas fa-phone"></i> +1 (555) 123-4567
                    </li>
                    <li class="mb-3 d-flex align-items-center gap-2">
                        <i class="fas fa-envelope"></i> hello@velvetvogue.com
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i class="fas fa-clock"></i> Mon-Sun: 10AM-8PM
                    </li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="subscribe-box p-4 rounded-3">
                    <h5 class="text-white mb-3 text-center gold">
                        <i class="fas fa-gift me-2"></i> Subscribe Now
                    </h5>
                    <p class="text-light small text-center mb-3">Get 10% OFF your first order!</p>

                    <form method="POST" class="d-flex flex-column gap-2">
                        <input type="email" name="email" class="form-control form-control-sm rounded-pill px-3 py-2" placeholder="Enter your email" required>
                        <button type="submit" name="subscribe" class="btn btn-warning btn-sm rounded-pill fw-bold text-dark d-flex align-items-center justify-content-center gap-2">
                            Subscribe
                        </button>
                    </form>

                    <?php if ($subscription_success): ?>
                        <div class="text-success small mt-2 text-center">Subscribed!</div>
                    <?php elseif ($already_subscribed): ?>
                        <div class="text-danger small mt-2 text-center">Already subscribed!</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <hr class="bg-light opacity-50 my-4">
        <div class="row align-items-center text-center text-md-start">
            <div class="col-md-6">
                <p class="text-light mb-0 small">
                    © 2025 Velvet Vogue. Crafted with <i class="fas fa-heart text-danger"></i> for fashion lovers.
                </p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="text-light mb-0 small">Premium Fashion Destination</p>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const ALL_PRODUCTS = <?php echo $js_products; ?>;

    // Cart helpers
    const cartKey = 'cart';
    function getCart() { 
        try {
            return JSON.parse(localStorage.getItem(cartKey) || '[]');
        } catch(e) {
            return [];
        }
    }
    function saveCart(c) { 
        localStorage.setItem(cartKey, JSON.stringify(c)); 
    }

    function updateUI() {
        const cart = getCart();
        const total = cart.reduce((s,i) => s + (i.productPrice || 0) * (i.quantity || 0), 0);
        const count = cart.reduce((s,i) => s + (i.quantity || 0), 0);

        $('#cartTotal').text(total.toFixed(2));
        $('#cartItems').text(`${count} item${count === 1 ? '' : 's'}`);
        const badge = $('#cartBadge');
        badge.text(count).toggle(count > 0);
        $('#placeOrderBtn').prop('disabled', count === 0);
        $('#emptyCartMsg').toggle(count === 0);
    }

    function quickAdd(product) {
        const sizes = product.sizes || [];
        const colors = product.colors || [];

        let sizeHtml = sizes.length
            ? `<div class="d-flex gap-2 flex-wrap justify-content-center mb-3">
                 ${sizes.map(s => `<button type="button" class="size-btn" data-val="${s}">${s}</button>`).join('')}
               </div>`
            : '<p class="text-muted mb-3">No sizes available</p>';

        let colorHtml = colors.length
            ? `<div class="d-flex gap-2 flex-wrap justify-content-center mb-3">
                 ${colors.map(c => `<div class="color-swatch" data-val="${c}" style="background:${c};" title="${c}"></div>`).join('')}
               </div>`
            : '<p class="text-muted mb-3">No colours available</p>';

        Swal.fire({
            title: product.name,
            html: `
                <div class="cart-popup">
                    <img src="uploads/products/${product.image || 'default.jpg'}" 
                         onerror="this.src='uploads/products/default.jpg'" 
                         alt="${product.name}">
                    <div class="price">$${(product.price || 0).toFixed(2)}</div>
                    ${sizeHtml}
                    ${colorHtml}
                    <button id="addNowBtn" class="btn btn-success w-100">
                        <i class="fas fa-cart-plus me-2"></i> Add to Cart
                    </button>
                </div>`,
            showConfirmButton: false,
            width: '460px',
            didOpen: () => {
                let selSize = null, selColor = null;
                
                // Size selection
                $('.size-btn').on('click', function () {
                    $('.size-btn').removeClass('active');
                    $(this).addClass('active');
                    selSize = $(this).data('val');
                });
                
                // Color selection
                $('.color-swatch').on('click', function () {
                    $('.color-swatch').removeClass('active');
                    $(this).addClass('active');
                    selColor = $(this).data('val');
                });

                // Add to cart button
                $('#addNowBtn').on('click', () => {
                    if (sizes.length && !selSize) {
                        Swal.fire('Size Required', 'Please select a size.', 'warning');
                        return;
                    }
                    if (colors.length && !selColor) {
                        Swal.fire('Colour Required', 'Please select a colour.', 'warning');
                        return;
                    }

                    const cart = getCart();
                    const key = `${product.id}_${selSize || 'none'}_${selColor || 'none'}`;
                    const existing = cart.find(i => i.key === key);
                    
                    if (existing) {
                        existing.quantity++;
                    } else {
                        cart.push({
                            productId: product.id,
                            productName: product.name,
                            productPrice: product.price,
                            productImage: product.image || 'default.jpg',
                            size: selSize || null,
                            color: selColor || null,
                            quantity: 1,
                            key: key
                        });
                    }
                    
                    saveCart(cart);
                    updateUI();
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Added to Cart!',
                        text: `${product.name} has been added to your cart`,
                        timer: 1500,
                        showConfirmButton: false
                    });
                });
            }
        });
    }

    // Event delegation for add to cart buttons
    $(document).on('click', '.add-to-cart-btn', function () {
        const id = $(this).data('product-id');
        const prod = ALL_PRODUCTS.find(p => p.id == id);
        if (prod) {
            quickAdd({
                id: prod.id,
                name: prod.name || 'Product',
                price: prod.price || 0,
                image: prod.image || 'default.jpg',
                sizes: prod.sizes || [],
                colors: prod.colors || []
            });
        } else {
            Swal.fire('Error', 'Product not found!', 'error');
        }
    });

    function placeOrder() {
        const cart = getCart();
        if (!cart.length) {
            Swal.fire('Empty Cart', 'Please add items to your cart first!', 'warning');
            return;
        }

        // Create form to submit order
        const form = $('<form>', {
            method: 'POST',
            action: '',
            style: 'display: none;'
        });
        
        form.append(`<input type="hidden" name="place_order_now" value="1">`);
        form.append(`<input type="hidden" name="cart_data" value='${JSON.stringify(cart)}'>`);
        
        $('body').append(form);
        form.submit();
    }

    function openMessageModal() {
        const messages = <?php 
            $all = file_exists($messages_file) ? json_decode(file_get_contents($messages_file), true) : [];
            $filtered = array_filter($all, fn($m) => 
                ($m['customer_email'] ?? '') === $customer_email || 
                ($m['customer_name'] ?? '') === $customer_name
            );
            echo json_encode(array_values($filtered));
        ?>;

        let html = `<div style="max-height:400px;overflow-y:auto;padding:10px;">`;
        if (messages.length === 0) {
            html += `<p class="text-center text-muted">No messages yet. Start a conversation!</p>`;
        } else {
            messages.forEach(msg => {
                const time = new Date(msg.timestamp).toLocaleString();
                html += `<div style="border:1px solid #ddd;border-radius:12px;padding:12px;margin-bottom:12px;background:#fff;">
                            <small class="text-muted">${time} | Order: ${msg.order_id || 'N/A'}</small>
                            <p><strong>You:</strong> ${msg.message || ''}</p>`;
                if (msg.replies && msg.replies.length > 0) {
                    msg.replies.forEach(r => {
                        const rtime = new Date(r.timestamp).toLocaleString();
                        html += `<div style="background:#f8f9fa;padding:8px;border-radius:8px;margin-top:8px;">
                                    <small>${rtime}</small>
                                    <p><strong>Admin Reply:</strong> ${r.message}</p>
                                </div>`;
                    });
                }
                html += `<form method="POST" style="margin-top:8px;">
                            <input type="hidden" name="msg_id" value="${msg.id}">
                            <div class="input-group input-group-sm">
                                <input type="text" name="reply" class="form-control" placeholder="Reply to admin..." required>
                                <button type="submit" name="reply_message" class="btn btn-primary btn-sm">
                                    <i class="fas fa-reply"></i>
                                </button>
                            </div>
                        </form></div>`;
            });
        }
        html += `</div>
                <hr>
                <form method="POST">
                    <div class="mb-2">
                        <input type="text" name="order_id" class="form-control form-control-sm" placeholder="Order ID (optional)">
                    </div>
                    <div class="mb-2">
                        <textarea name="message" class="form-control" rows="3" placeholder="Type your message..." required></textarea>
                    </div>
                    <button type="submit" name="send_message" class="btn btn-success w-100">
                        <i class="fas fa-paper-plane me-2"></i> Send Message
                    </button>
                </form>`;

        Swal.fire({
            title: '<i class="fas fa-envelope me-2"></i> Messages with Admin',
            html: html,
            width: '700px',
            showConfirmButton: false,
            showCloseButton: true
        });
    }

    // Initialize on document ready
    $(document).ready(function() {
        updateUI();

        <?php if ($message_sent): ?>
        Swal.fire({
            icon: 'success',
            title: 'Message Sent!',
            text: 'Your message has been sent to admin.',
            timer: 2000,
            showConfirmButton: false
        });
        <?php endif; ?>

        <?php if ($reply_sent): ?>
        Swal.fire({
            icon: 'success',
            title: 'Reply Sent!',
            text: 'Your reply has been sent successfully.',
            timer: 2000,
            showConfirmButton: false
        });
        <?php endif; ?>

        <?php if ($order_placed): ?>
        localStorage.removeItem('cart');
        updateUI();
        Swal.fire({
            icon: 'success',
            title: 'Order Placed Successfully!',
            html: `<p><strong>Order ID:</strong> <span style="color:#27ae60;font-weight:800;"><?php echo $order_id; ?></span></p>
                  <p>Thank you, <strong><?php echo htmlspecialchars($customer_name); ?></strong>!</p>
                  <p class="small text-muted">You will receive a confirmation email shortly.</p>`,
            confirmButtonText: 'Track Order',
            showCancelButton: true,
            cancelButtonText: 'Continue Shopping'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'order-tracking.php?order=<?php echo $order_id; ?>';
            }
        });
        <?php endif; ?>
    });
</script>
</body>
</html>