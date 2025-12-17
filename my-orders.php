<?php
session_start();

// === CUSTOMER LOGIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

$customer_id = $_SESSION['user_id'] ?? 'GUEST_' . time();
require_once 'db.php';

// === FETCH ORDERS (Customer View Only) ===
$stmt = $pdo->prepare("
    SELECT o.*, 
           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.order_id) as item_count
    FROM orders o 
    WHERE o.customer_id = ? 
    ORDER BY o.created_at DESC
");
$stmt->execute([$customer_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c3e50; --secondary: #3498db; --success: #27ae60; --warning: #f39c12; --danger: #e74c3c;
            --gold: #f1c40f; --light: #f8f9fa; --dark: #1a252f; --radius: 16px; --shadow: 0 8px 25px rgba(0,0,0,0.08);
        }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(to bottom, #f0f8ff, #f8f9fa); min-height: 100vh; padding: 2rem 0; }
        .container { max-width: 1100px; }
        .page-header { text-align: center; margin-bottom: 2.5rem; }
        .page-header h2 { font-weight: 800; font-size: 2.4rem; background: linear-gradient(135deg, var(--primary), var(--secondary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .page-header p { color: #666; font-size: 1.1rem; }

        .order-card { border-radius: var(--radius); box-shadow: var(--shadow); margin-bottom: 1.8rem; overflow: hidden; transition: 0.3s; background: white; }
        .order-card:hover { transform: translateY(-6px); box-shadow: 0 15px 35px rgba(0,0,0,0.12); }

        .order-header { padding: 1.3rem 1.6rem; cursor: pointer; border-bottom: 1px solid #eef2f7; background: #fdfdfd; }
        .order-header h5 { margin: 0; font-weight: 700; color: var(--primary); font-size: 1.15rem; }
        .order-meta { font-size: 0.92rem; color: #666; margin-top: 0.3rem; }

        .status-badge { padding: 0.4rem 0.9rem; border-radius: 50px; font-size: 0.82rem; font-weight: 600; text-transform: uppercase; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d1fae5; color: #065f46; }
        .status-processing { background: #dbeafe; color: #1e40af; }
        .status-shipped { background: #d1ecf1; color: #0c5460; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        .track-btn {
            padding: 0.55rem 1.1rem; border-radius: 30px; font-weight: 600; font-size: 0.9rem;
            display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none;
            transition: all 0.3s ease; min-width: 140px; justify-content: center;
        }
        .track-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(0,0,0,0.15); }
        .track-btn.pending, .track-btn.confirmed, .track-btn.processing { background: var(--warning); color: white; }
        .track-btn.shipped { background: var(--secondary); color: white; }
        .track-btn.delivered { background: var(--success); color: white; cursor: default; }
        .track-btn.cancelled { background: var(--danger); color: white; cursor: default; }

        .order-body { padding: 1.6rem; background: #f8f9fa; display: none; }
        .order-body.show { display: block; }

        .item-row { display: flex; align-items: center; padding: 0.8rem 0; border-bottom: 1px dashed #ddd; }
        .item-row:last-child { border-bottom: none; }
        .item-img { width: 65px; height: 65px; object-fit: cover; border-radius: 10px; margin-right: 1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .item-details { flex: 1; }
        .item-name { font-weight: 600; color: var(--primary); font-size: 1rem; }
        .item-price { color: var(--success); font-weight: 700; }

        .summary-row { display: flex; justify-content: space-between; margin: 0.8rem 0; font-size: 0.98rem; }
        .total-row { font-size: 1.15rem; font-weight: 800; color: var(--primary); }

        .empty-state { text-align: center; padding: 5rem 1.5rem; background: white; border-radius: var(--radius); box-shadow: var(--shadow); }
        .empty-state i { font-size: 4.5rem; color: #ddd; margin-bottom: 1.2rem; }
        .btn-shop { background: var(--secondary); color: white; padding: 0.8rem 2.2rem; border-radius: 30px; font-weight: 600; text-decoration: none; display: inline-block; margin-top: 1rem; }
        .btn-shop:hover { background: #2980b9; transform: translateY(-3px); }

        @media (max-width: 768px) {
            .order-header { flex-direction: column; text-align: left; }
            .track-btn { width: 100%; margin-top: 1rem; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="page-header">
        <h2>My Orders</h2>
        <p>Track your fashion journey with ease</p>
    </div>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-bag"></i>
            <h4>No orders yet!</h4>
            <p>Start shopping and track your style.</p>
            <a href="customer-products.php" class="btn-shop">Shop Now</a>
        </div>
    <?php else: ?>
        <div id="ordersAccordion">
            <?php foreach ($orders as $index => $order): 
                $status = strtolower($order['status'] ?? 'pending');
            ?>
                <div class="order-card">
                    <div class="order-header d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#collapse<?= $index ?>">
                        <div>
                            <h5>Order #<?= htmlspecialchars($order['order_id']) ?></h5>
                            <div class="order-meta">
                                <?= date('M j, Y \a\t g:i A', strtotime($order['created_at'])) ?> 
                                • <?= $order['item_count'] ?> item<?= $order['item_count'] > 1 ? 's' : '' ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="status-badge status-<?= $status ?>"><?= ucfirst($status) ?></span>
                            <h5 class="mt-1">$<?= number_format($order['total'], 2) ?></h5>
                        </div>
                    </div>

                    <div class="collapse order-body" id="collapse<?= $index ?>">
                        <!-- TRACK BUTTON (VIEW ONLY) -->
                        <div class="text-end mb-3">
                            <a href="order-tracking.php?order=<?= urlencode($order['order_id']) ?>" 
                               class="track-btn <?= $status ?>">
                                <i class="fas fa-truck"></i>
                                <?= $status === 'pending' ? 'Awaiting Confirmation' : 
                                   ($status === 'confirmed' ? 'Processing' : 
                                   ($status === 'processing' ? 'Preparing to Ship' : 
                                   ($status === 'shipped' ? 'In Transit' : 
                                   ($status === 'delivered' ? 'Delivered' : 'Cancelled')))) ?>
                            </a>
                        </div>

                        <!-- ORDER ITEMS -->
                        <?php
                        $itemStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
                        $itemStmt->execute([$order['order_id']]);
                        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        <div class="items-list">
                            <?php foreach ($items as $item): ?>
                                <div class="item-row">
                                    <img src="uploads/products/<?= htmlspecialchars($item['product_image']) ?>" 
                                         alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                         class="item-img" 
                                         onerror="this.src='uploads/products/default.jpg'">
                                    <div class="item-details">
                                        <div class="item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                                        <small class="text-muted">Qty: <?= $item['quantity'] ?></small>
                                    </div>
                                    <div class="item-price">$<?= number_format($item['price'] * $item['quantity'], 2) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <hr>

                        <!-- SUMMARY -->
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>$<?= number_format($order['subtotal'], 2) ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span><?= $order['shipping'] == 0 ? 'Free' : '$' . number_format($order['shipping'], 2) ?></span>
                        </div>
                        <div class="summary-row total-row">
                            <strong>Total</strong>
                            <strong class="text-success">$<?= number_format($order['total'], 2) ?></strong>
                        </div>

                        <hr>

                        <!-- CUSTOMER INFO -->
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <small class="text-muted">Payment Method</small>
                                <p class="mb-1"><strong><?= ucfirst(str_replace('_', ' ', $order['payment_method'])) ?></strong></p>
                            </div>
                            <div class="col-md-6">
                                <small class="text-muted">Deliver To</small>
                                <p class="mb-1"><strong><?= htmlspecialchars($order['customer_name']) ?></strong></p>
                                <p class="mb-0 small"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
                                <p class="mb-0 small"><i class="fas fa-phone"></i> <?= htmlspecialchars($order['phone']) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Auto-expand first order
    document.addEventListener('DOMContentLoaded', () => {
        const first = document.querySelector('.collapse');
        if (first) new bootstrap.Collapse(first, { toggle: false }).show();
    });
</script>
</body>
</html>