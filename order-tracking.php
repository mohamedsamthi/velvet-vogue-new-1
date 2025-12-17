<?php
session_start();

// === CUSTOMER LOGIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

$customer_id = $_SESSION['user_id'] ?? 'GUEST_' . time();
require_once 'db.php'; // PDO connection

// === GET ORDER ID FROM URL ===
$order_id = $_GET['order'] ?? '';
if (!$order_id) {
    die('<div class="alert alert-danger text-center">Invalid Order ID</div>');
}

// === FETCH ORDER & ITEMS ===
try {
    $stmt = $pdo->prepare("
        SELECT o.*, 
               (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.order_id) as item_count
        FROM orders o 
        WHERE o.order_id = ? AND o.customer_id = ?
    ");
    $stmt->execute([$order_id, $customer_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $error = 'Order not found or access denied';
    } else {
        // Fetch items
        $itemStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $itemStmt->execute([$order_id]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    error_log("Order Tracking Error: " . $e->getMessage());
    $error = 'Database error. Please try again later.';
}

$status = strtolower($order['status'] ?? 'pending');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order #<?= htmlspecialchars($order_id) ?> - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary: #2c3e50; --secondary: #3498db; --success: #27ae60; --warning: #f39c12; --danger: #e74c3c;
            --gold: #f1c40f; --light: #f8f9fa; --dark: #1a252f; --radius: 16px; --shadow: 0 8px 25px rgba(0,0,0,0.08);
            --pending: #f59e0b; --confirmed: #8b5cf6; --processing: #3b82f6; --shipped: #0ea5e9; --delivered: #10b981; --cancelled: #ef4444;
        }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(to bottom, #f0f8ff, #f8f9fa); min-height: 100vh; padding: 2rem 0; }
        .container { max-width: 900px; }
        .page-header { text-align: center; margin-bottom: 3rem; }
        .page-header h2 { font-weight: 800; font-size: 2.2rem; color: var(--primary); }
        .order-id { color: var(--secondary); font-size: 1.3rem; margin-bottom: 0.5rem; }

        /* STATUS BADGE */
        .status-badge { padding: 0.5rem 1rem; border-radius: 50px; font-size: 0.9rem; font-weight: 600; text-transform: uppercase; color: white; }
        .status-pending { background: var(--pending); }
        .status-confirmed { background: var(--confirmed); }
        .status-processing { background: var(--processing); }
        .status-shipped { background: var(--shipped); }
        .status-delivered { background: var(--delivered); }
        .status-cancelled { background: var(--cancelled); }

        /* TRACKING STEPS */
        .tracking-steps { position: relative; margin: 3rem 0; }
        .tracking-steps::before {
            content: ''; position: absolute; top: 50%; left: 0; right: 0; height: 4px; background: #e0e0e0; z-index: 1;
        }
        .step { position: relative; z-index: 2; text-align: center; flex: 1; }
        .step-icon { width: 60px; height: 60px; margin: 0 auto 0.8rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: white; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .step-icon.pending { background: #e0e0e0; }
        .step-icon.current { background: var(--secondary); animation: pulse 1.5s infinite; }
        .step-icon.completed { background: var(--success); }
        .step-title { font-weight: 600; font-size: 0.9rem; color: var(--primary); }
        .step-desc { font-size: 0.8rem; color: #666; margin-top: 0.2rem; }

        /* ORDER DETAILS */
        .order-details { background: white; border-radius: var(--radius); padding: 2rem; box-shadow: var(--shadow); margin-bottom: 2rem; }
        .details-row { display: flex; justify-content: space-between; align-items: center; padding: 0.8rem 0; border-bottom: 1px solid #eee; }
        .details-row:last-child { border-bottom: none; }
        .details-row strong { color: var(--primary); }

        /* ITEMS TABLE */
        .items-table { width: 100%; margin-top: 1rem; }
        .items-table th, .items-table td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #eee; }
        .items-table th { background: #f8f9fa; font-weight: 600; color: var(--primary); }
        .item-img { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; }

        /* BUTTONS */
        .btn-back { background: var(--primary); color: white; padding: 0.6rem 1.5rem; border-radius: 25px; font-weight: 600; text-decoration: none; display: inline-block; transition: all 0.3s; }
        .btn-back:hover { background: #1a252f; transform: translateY(-2px); }
        .btn-shop { background: var(--secondary); color: white; padding: 0.75rem 1.5rem; border-radius: 25px; font-weight: 600; text-decoration: none; display: inline-block; transition: all 0.3s; }
        .btn-shop:hover { background: #2980b9; transform: translateY(-2px); }

        .empty-state { text-align: center; padding: 4rem 2rem; background: white; border-radius: var(--radius); box-shadow: var(--shadow); margin-bottom: 2rem; }
        .empty-state i { font-size: 4rem; color: #ddd; margin-bottom: 1rem; }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="page-header">
        <h2>Track Order #<span class="order-id"><?= htmlspecialchars($order_id) ?></span></h2>
        <p class="text-muted">Real-time tracking of your order</p>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger text-center">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <div class="text-center">
            <a href="my-orders.php" class="btn-back">
                <i class="fas fa-arrow-left me-2"></i> Back to Orders
            </a>
        </div>
    <?php elseif ($order): ?>
        <!-- STATUS BADGE -->
        <div class="text-center mb-4">
            <span class="status-badge status-<?= $status ?>" id="statusBadge">
                <?= ucfirst($status) ?>
            </span>
        </div>

        <!-- TRACKING STEPS -->
        <div class="tracking-steps">
            <div class="row">
                <div class="col step" id="step-pending">
                    <div class="step-icon <?= in_array($status, ['pending','confirmed','processing','shipped','delivered']) ? 'completed' : 'current' ?>">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="step-title">Pending</div>
                    <div class="step-desc">Order Placed</div>
                </div>
                <div class="col step" id="step-confirmed">
                    <div class="step-icon <?= in_array($status, ['confirmed','processing','shipped','delivered']) ? 'completed' : ($status === 'pending' ? 'pending' : 'current') ?>">
                        <i class="fas fa-check"></i>
                    </div>
                    <div class="step-title">Confirmed</div>
                    <div class="step-desc">Payment Verified</div>
                </div>
                <div class="col step" id="step-processing">
                    <div class="step-icon <?= in_array($status, ['processing','shipped','delivered']) ? 'completed' : ($status === 'pending' || $status === 'confirmed' ? 'pending' : 'current') ?>">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <div class="step-title">Processing</div>
                    <div class="step-desc">Packing Items</div>
                </div>
                <div class="col step" id="step-shipped">
                    <div class="step-icon <?= in_array($status, ['shipped','delivered']) ? 'completed' : 'pending' ?>">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="step-title">Shipped</div>
                    <div class="step-desc">On the Way</div>
                </div>
                <div class="col step" id="step-delivered">
                    <div class="step-icon <?= $status === 'delivered' ? 'completed' : 'pending' ?>">
                        <i class="fas fa-home"></i>
                    </div>
                    <div class="step-title">Delivered</div>
                    <div class="step-desc">Arrived</div>
                </div>
            </div>
        </div>

        <!-- ORDER DETAILS -->
        <div class="order-details">
            <h5>Order Information</h5>
            <div class="details-row">
                <span>Order ID</span>
                <strong>#<?= htmlspecialchars($order_id) ?></strong>
            </div>
            <div class="details-row">
                <span>Placed On</span>
                <strong><?= date('M j, Y \a\t g:i A', strtotime($order['created_at'])) ?></strong>
            </div>
            <div class="details-row">
                <span>Payment Method</span>
                <strong><?= ucfirst($order['payment_method']) ?></strong>
            </div>

            <h5 class="mt-4">Shipping Address</h5>
            <div class="details-row">
                <span>Recipient</span>
                <strong><?= htmlspecialchars($order['customer_name']) ?></strong>
            </div>
            <div class="details-row">
                <span>Address</span>
                <strong><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></strong>
            </div>
            <div class="details-row">
                <span>Phone</span>
                <strong><?= htmlspecialchars($order['phone']) ?></strong>
            </div>

            <h5 class="mt-4">Order Items (<?= count($items) ?>)</h5>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="uploads/products/<?= htmlspecialchars($item['product_image']) ?>" 
                                         alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                         class="item-img me-3"
                                         onerror="this.src='uploads/products/default.jpg'">
                                    <div><?= htmlspecialchars($item['product_name']) ?></div>
                                </div>
                            </td>
                            <td><?= $item['quantity'] ?></td>
                            <td>$<?= number_format($item['price'], 2) ?></td>
                            <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- SUMMARY -->
            <div class="mt-4 pt-3 border-top">
                <div class="d-flex justify-content-between mb-2">
                    <span>Subtotal</span>
                    <span>$<?= number_format($order['subtotal'], 2) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Shipping</span>
                    <span><?= $order['shipping'] == 0 ? 'Free' : '$' . number_format($order['shipping'], 2) ?></span>
                </div>
                <div class="d-flex justify-content-between fs-5">
                    <strong>Total</strong>
                    <strong class="text-success">$<?= number_format($order['total'], 2) ?></strong>
                </div>
            </div>

            <!-- BUTTONS -->
            <div class="text-end mt-4">
                <a href="my-orders.php" class="btn-back me-2">
                    <i class="fas fa-arrow-left me-2"></i> My Orders
                </a>
                <a href="customer-dashboard.php" class="btn-shop">
                    <i class="fas fa-home me-2"></i> Continue Shopping
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // === REAL-TIME STATUS UPDATE (NO RELOAD) ===
    const orderId = '<?= $order_id ?>';
    let currentStatus = '<?= $status ?>';
    let lastCheck = Date.now();

    function updateStep(status) {
        // Update badge
        const badge = document.getElementById('statusBadge');
        if (badge) {
            badge.className = `status-badge status-${status}`;
            badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
        }

        // Update steps
        const steps = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
        steps.forEach((s, i) => {
            const step = document.getElementById(`step-${s}`);
            if (!step) return;
            const icon = step.querySelector('.step-icon');
            if (s === status) {
                icon.className = 'step-icon current';
            } else if (steps.indexOf(s) < steps.indexOf(status)) {
                icon.className = 'step-icon completed';
            } else {
                icon.className = 'step-icon pending';
            }
        });

        currentStatus = status;
    }

    function checkStatus() {
        fetch(`signals/order_${orderId}.json?t=` + Date.now())
            .then(r => r.ok ? r.json() : null)
            .then(data => {
                if (data && data.status && data.status !== currentStatus) {
                    updateStep(data.status);
                    Swal.fire({
                        icon: 'success',
                        title: 'Status Updated!',
                        text: `Your order is now: ${data.status.toUpperCase()}`,
                        timer: 3000,
                        showConfirmButton: false
                    });
                }
            })
            .catch(() => {});
    }

    // Poll every 5 seconds
    setInterval(checkStatus, 5000);
    checkStatus();
</script>
</body>
</html>