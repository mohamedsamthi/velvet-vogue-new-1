<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

$order_id = $_GET['order_id'] ?? '';
if (!$order_id) {
    header('Location: my-orders.php');
    exit;
}

$orders_file = __DIR__ . '/data/orders.json';
$all_orders = file_exists($orders_file) ? json_decode(file_get_contents($orders_file), true) ?? [] : [];

$order = null;
foreach ($all_orders as $o) {
    $id = $o['customer_id'] . '_' . strtotime($o['order_date']);
    if ($id === $order_id && $o['customer_id'] === ($_SESSION['user_id'] ?? '')) {
        $order = $o;
        break;
    }
}

if (!$order) {
    header('Location: my-orders.php');
    exit;
}

$status = strtolower($order['status'] ?? 'pending');
$progress = $status === 'delivered' ? 100 : ($status === 'shipped' ? 66 : 33);

$timeline = [
    'pending' => ['icon' => 'fas fa-clock', 'color' => '#f59e0b', 'text' => 'Order Placed', 'desc' => 'Your order has been received'],
    'shipped' => ['icon' => 'fas fa-truck', 'color' => '#3b82f6', 'text' => 'Shipped', 'desc' => 'Your order is on the way'],
    'delivered' => ['icon' => 'fas fa-check-circle', 'color' => '#10b981', 'text' => 'Delivered', 'desc' => 'Order delivered successfully']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order #<?php echo htmlspecialchars($order_id); ?> - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #6366f1; --success: #10b981; --warning: #f59e0b; --info: #3b82f6; --light: #f8fafc; --dark: #1e293b; --card: #ffffff; --border: #e2e8f0; --radius: 1rem; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); min-height: 100vh; }

        .navbar { background: linear-gradient(135deg, var(--primary), #4f46e5); padding: 1rem 0; box-shadow: 0 10px 30px rgba(99,102,241,0.2); }
        .nav-container { max-width: 1400px; margin: 0 auto; padding: 0 1.5rem; display: flex; align-items: center; justify-content: space-between; }
        .navbar-brand { color: white !important; font-weight: 800; font-size: 1.8rem; display: flex; align-items: center; gap: 0.5rem; text-decoration: none; }
        .navbar-brand i { color: #fbbf24; }
        .btn-back { background: rgba(255,255,255,0.2); border: 2px solid rgba(255,255,255,0.3); color: white; padding: 0.6rem 1.3rem; border-radius: 50px; font-weight: 600; text-decoration: none; }
        .btn-back:hover { background: white; color: var(--primary); }

        .main-container { max-width: 1000px; margin: 2rem auto; padding: 0 1.5rem; }
        .track-card { background: var(--card); border-radius: var(--radius); box-shadow: 0 10px 30px rgba(0,0,0,0.08); padding: 2rem; border: 1px solid var(--border); }
        .order-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem; }
        .order-id { font-size: 1.5rem; font-weight: 800; color: var(--primary); }
        .status-badge { padding: 0.5rem 1rem; border-radius: 50px; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; color: white; }
        .status-pending { background: var(--warning); }
        .status-shipped { background: var(--info); }
        .status-delivered { background: var(--success); }

        .progress-container { height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden; margin: 2rem 0; }
        .progress-bar { height: 100%; background: linear-gradient(90deg, var(--warning), var(--info), var(--success)); transition: width 1s ease; }

        .timeline { display: flex; justify-content: space-between; position: relative; margin: 2rem 0; }
        .timeline::before { content: ''; position: absolute; top: 20px; left: 0; right: 0; height: 4px; background: #e2e8f0; z-index: 1; }
        .timeline-item { flex: 1; text-align: center; position: relative; z-index: 2; }
        .timeline-icon { width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem; font-size: 1.2rem; color: white; transition: all 0.3s; }
        .timeline-text { font-weight: 600; font-size: 0.9rem; }
        .timeline-desc { font-size: 0.8rem; color: #64748b; margin-top: 0.25rem; }

        .order-items { background: var(--light); border-radius: 12px; padding: 1.5rem; margin-top: 2rem; }
        .item-row { display: flex; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--border); }
        .item-row:last-child { border: none; }

        @media (max-width: 768px) {
            .main-container { padding: 0 1rem; margin: 1.5rem auto; }
            .order-header { flex-direction: column; text-align: center; }
            .timeline { flex-direction: column; gap: 1.5rem; }
            .timeline::before { display: none; }
            .timeline-item { text-align: left; display: flex; gap: 1rem; }
            .timeline-icon { margin: 0; }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="nav-container">
            <a href="customer-dashboard.php" class="navbar-brand">
                <i class="fas fa-crown"></i> VELVET VOGUE
            </a>
            <a href="my-orders.php" class="btn-back">
                <i class="fas fa-arrow-left me-2"></i> Back to Orders
            </a>
        </div>
    </nav>

    <div class="main-container">
        <div class="track-card">
            <div class="order-header">
                <div>
                    <h2 class="order-id">#<?php echo htmlspecialchars($order_id); ?></h2>
                    <p class="text-muted">Placed on <?php echo date('M j, Y \a\t g:i A', strtotime($order['order_date'])); ?></p>
                </div>
                <span class="status-badge status-<?php echo $status; ?>">
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </div>

            <div class="progress-container">
                <div class="progress-bar" style="width: <?php echo $progress; ?>%"></div>
            </div>

            <div class="timeline">
                <?php foreach ($timeline as $key => $step): 
                    $active = in_array($key, ['pending', 'shipped', 'delivered']) && 
                              ($status === 'delivered' || $status === 'shipped' && $key !== 'delivered' || $status === 'pending' && $key === 'pending');
                ?>
                <div class="timeline-item">
                    <div class="timeline-icon" style="background: <?php echo $active ? $step['color'] : '#e2e8f0'; ?>">
                        <i class="<?php echo $step['icon']; ?>"></i>
                    </div>
                    <div class="timeline-text"><?php echo $step['text']; ?></div>
                    <div class="timeline-desc"><?php echo $step['desc']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="order-items">
                <h5 class="mb-3"><i class="fas fa-box me-2"></i> Order Items</h5>
                <?php foreach ($order['items'] ?? [] as $item): ?>
                <div class="item-row">
                    <div>
                        <strong><?php echo htmlspecialchars($item['productName']); ?></strong> × <?php echo $item['quantity']; ?>
                    </div>
                    <div>$<?php echo number_format($item['productPrice'] * $item['quantity'], 2); ?></div>
                </div>
                <?php endforeach; ?>
                <div class="item-row fw-bold">
                    <div>Total</div>
                    <div class="text-success">$<?php echo number_format($order['total'], 2); ?></div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>