<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.php');
    exit;
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'velvet_vogue');

// Create connection
$pdo = null;
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    // Continue without database connection
}

$customer_name = $_SESSION['user_name'] ?? 'Customer';
$customer_email = $_SESSION['user_email'] ?? 'customer@example.com';

// Check what tables exist and get real data
$orders = [];
$usingRealData = false;

if ($pdo) {
    try {
        // Check which tables exist
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $hasOrdersTable = in_array('orders', $tables);
        $hasProductsTable = in_array('products', $tables);
        
        if ($hasOrdersTable) {
            // Try to get real orders
            $query = "SELECT * FROM orders WHERE customer_id = ? OR customer_email = ? ORDER BY order_date DESC";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$customer_name, $customer_email]);
            $dbOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($dbOrders)) {
                $orders = $dbOrders;
                $usingRealData = true;
            }
        }
    } catch(PDOException $e) {
        // Continue with sample data
    }
}

// If no real orders found, use sample data
if (empty($orders)) {
    $orders = getSampleOrders();
}

function getSampleOrders() {
    return [
        [
            'order_id' => 'VV20241215001',
            'order_date' => '2024-12-15',
            'status' => 'Delivered',
            'total_amount' => 129.99,
            'items' => [
                ['product_name' => 'Designer Denim Jacket', 'quantity' => 1, 'price' => 89.99],
                ['product_name' => 'Classic White T-Shirt', 'quantity' => 2, 'price' => 20.00]
            ],
            'shipping_address' => '123 Main St, Chennai, Tamil Nadu 600001',
            'payment_method' => 'Credit Card'
        ],
        [
            'order_id' => 'VV20241210002',
            'order_date' => '2024-12-10',
            'status' => 'Processing',
            'total_amount' => 59.99,
            'items' => [
                ['product_name' => 'Slim Fit Jeans', 'quantity' => 1, 'price' => 59.99]
            ],
            'shipping_address' => '123 Main St, Chennai, Tamil Nadu 600001',
            'payment_method' => 'UPI'
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History - Velvet Vogue</title>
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
            background-color: #f8f9fa;
            padding-top: 80px;
        }
        
        .order-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            border: none;
            overflow: hidden;
        }
        
        .order-header {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            color: white;
            padding: 1.5rem;
        }
        
        .order-body {
            padding: 1.5rem;
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        .status-delivered { background: #28a745; color: white; }
        .status-shipped { background: #17a2b8; color: white; }
        .status-processing { background: #ffc107; color: black; }
        .status-pending { background: #6c757d; color: white; }
        
        .btn-primary {
            background: var(--primary-color);
            border: none;
        }
        
        .btn-primary:hover {
            background: var(--accent-color);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="customer-dashboard.php">
                <i class="fas fa-crown me-2"></i>Velvet Vogue
            </a>
            <div class="navbar-nav ms-auto">
                <a href="customer-dashboard.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="display-5 fw-bold text-dark">Order History</h1>
                <p class="text-muted">Customer: <?php echo htmlspecialchars($customer_name); ?></p>
                
                <?php if (!$usingRealData): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Showing sample order data. Real orders will appear here after purchases.
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($orders)): ?>
            <div class="row">
                <div class="col-12">
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <h5 class="mb-1">Order #<?php echo htmlspecialchars($order['order_id']); ?></h5>
                                        <p class="mb-0">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo date('F j, Y', strtotime($order['order_date'])); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6 text-md-end">
                                        <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                            <?php echo $order['status']; ?>
                                        </span>
                                        <h4 class="mb-0 mt-2">$<?php echo number_format($order['total_amount'], 2); ?></h4>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="order-body">
                                <?php if (isset($order['items'])): ?>
                                    <div class="mb-4">
                                        <h6 class="fw-bold mb-3">Order Items</h6>
                                        <?php foreach ($order['items'] as $item): ?>
                                            <div class="row border-bottom py-2">
                                                <div class="col-md-6">
                                                    <p class="mb-1 fw-bold"><?php echo $item['product_name']; ?></p>
                                                </div>
                                                <div class="col-md-3">
                                                    <p class="mb-1">Qty: <?php echo $item['quantity']; ?></p>
                                                </div>
                                                <div class="col-md-3 text-end">
                                                    <p class="mb-0 fw-bold">$<?php echo number_format($item['price'], 2); ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="fw-bold mb-2">Shipping Address</h6>
                                        <p class="text-muted"><?php echo $order['shipping_address'] ?? '123 Main St, Chennai'; ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="fw-bold mb-2">Payment Method</h6>
                                        <p class="text-muted">
                                            <i class="fas fa-credit-card me-2"></i>
                                            <?php echo $order['payment_method'] ?? 'Credit Card'; ?>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-2 mt-3">
                                    <button class="btn btn-primary">
                                        <i class="fas fa-eye me-1"></i> View Details
                                    </button>
                                    <button class="btn btn-outline-secondary">
                                        <i class="fas fa-print me-1"></i> Print Invoice
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-shopping-bag fa-4x text-muted mb-3"></i>
                <h3>No Orders Yet</h3>
                <p class="text-muted mb-4">Start shopping to see your orders here</p>
                <a href="customer-products.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-shopping-bag me-2"></i> Start Shopping
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>