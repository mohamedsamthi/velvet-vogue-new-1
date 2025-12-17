<?php
session_start();

// === ADMIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$admin_name = $_SESSION['user_name'] ?? 'Admin';

// === DATA FILES ===
$products_file = 'data/products.json';
$orders_file = 'data/orders.json';
$customers_file = 'data/customers.json';
$messages_file = 'data/messages.json';
$subs_file = 'data/subscriptions.json';

// Create data folder
if (!is_dir('data')) mkdir('data', 0777, true);

// Initialize files
foreach ([$products_file, $orders_file, $customers_file, $messages_file, $subs_file] as $f) {
    if (!file_exists($f)) file_put_contents($f, '[]');
}

// Load data
$products = json_decode(file_get_contents($products_file), true) ?? [];
$orders_array = json_decode(file_get_contents($orders_file), true) ?? [];
$customers = json_decode(file_get_contents($customers_file), true) ?? [];
$messages = json_decode(file_get_contents($messages_file), true) ?? [];
$subs = json_decode(file_get_contents($subs_file), true) ?? [];

// === HELPER: Get Order Date ===
function getOrderDate($order) {
    return $order['timestamp'] ?? $order['order_date'] ?? 'now';
}

// === REVENUE & STATS ===
$total_revenue = array_sum(array_map(fn($o) => floatval($o['total'] ?? 0), $orders_array));

$prev_start = strtotime('-60 days');
$prev_end = strtotime('-30 days');
$prev_month_revenue = 0;
foreach ($orders_array as $o) {
    $ts = strtotime(getOrderDate($o));
    if ($ts >= $prev_start && $ts < $prev_end) {
        $prev_month_revenue += floatval($o['total'] ?? 0);
    }
}
$revenue_change = $prev_month_revenue > 0 ? round(100 * ($total_revenue - $prev_month_revenue) / $prev_month_revenue, 1) : 0;
$revenue_change_class = $revenue_change >= 0 ? 'text-success' : 'text-danger';
$revenue_change_icon = $revenue_change >= 0 ? 'fa-arrow-up' : 'fa-arrow-down';

// Order Status Counts
$status_counts = ['pending' => 0, 'processing' => 0, 'shipped' => 0, 'delivered' => 0, 'cancelled' => 0, 'confirmed' => 0];
foreach ($orders_array as $o) {
    $status = strtolower($o['status'] ?? 'pending');
    if (isset($status_counts[$status])) $status_counts[$status]++;
}
$total_orders_count = array_sum($status_counts);

// Unread Messages
$unread_messages = count(array_filter($messages, fn($m) => ($m['from'] ?? '') === 'customer' && empty($m['read'])));

// Recent Orders
usort($orders_array, fn($a, $b) => strtotime(getOrderDate($b)) <=> strtotime(getOrderDate($a)));
$recent_orders = array_slice($orders_array, 0, 7);

// Map customer names
$customer_map = [];
foreach ($customers as $c) {
    if (!empty($c['id'])) $customer_map[$c['id']] = $c['name'] ?? 'Unknown';
    if (!empty($c['email'])) $customer_map[$c['email']] = $c['name'] ?? 'Unknown';
}
foreach ($recent_orders as &$order) {
    $name = 'Unknown';
    if (!empty($order['customer_id']) && isset($customer_map[$order['customer_id']])) {
        $name = $customer_map[$order['customer_id']];
    } elseif (!empty($order['customer_email']) && isset($customer_map[$order['customer_email']])) {
        $name = $customer_map[$order['customer_email']];
    } elseif (!empty($order['customer_name'])) {
        $name = $order['customer_name'];
    }
    $order['customer_name'] = $name;
    $order['display_id'] = $order['order_id'] ?? ('ORD_' . substr(md5($order['timestamp'] ?? uniqid()), 0, 6));
}

// === SALES DATA FOR CHART (7 DAYS) ===
$sales_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('M j', strtotime($date));
    $daily_sales = 0;
    foreach ($orders_array as $o) {
        if (date('Y-m-d', strtotime(getOrderDate($o))) === $date) {
            $daily_sales += floatval($o['total'] ?? 0);
        }
    }
    $sales_data[] = ['date' => $label, 'sales' => $daily_sales];
}
$chart_labels = array_column($sales_data, 'date');
$chart_values = array_column($sales_data, 'sales');

// === SUBSCRIBER NOTIFICATION ===
$new_subs = array_filter($subs, fn($s) => empty($s['notified']));
if (!empty($new_subs)) {
    echo "<script>
        Swal.fire({icon: 'info', title: 'New Subscribers!', text: '" . count($new_subs) . " new email(s) subscribed.', confirmButtonText: 'OK'});
    </script>";
    foreach ($subs as &$s) {
        if (empty($s['notified'])) $s['notified'] = true;
    }
    file_put_contents($subs_file, json_encode($subs, JSON_PRETTY_PRINT));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6f42c1; --success: #10b981; --warning: #f59e0b; --danger: #dc2626; --info: #3b82f6;
            --light: #f8fafc; --dark: #1e293b; --card: #ffffff; --border: #e2e8f0; --radius: 0.75rem;
            --bg: #f1f5f9; --text: #1e293b; --muted: #64748b; --shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        [data-theme="dark"] {
            --bg: #0f172a; --card: #1e293b; --text: #f1f5f9; --muted: #94a3b8; --border: #334155;
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.3);
        }
        [data-theme="dark"] body { background: var(--bg); color: var(--text); }
        [data-theme="dark"] .sidebar, [data-theme="dark"] .stat-card,
        [data-theme="dark"] .chart-card, [data-theme="dark"] .table-card,
        [data-theme="dark"] .notification-bell {
            background: var(--card); border-color: var(--border); box-shadow: var(--shadow);
        }
        [data-theme="dark"] .text-muted, [data-theme="dark"] .table th { color: var(--muted) !important; }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); line-height: 1.6; }

        /* SIDEBAR */
        .sidebar { position: fixed; top: 0; left: 0; width: 280px; height: 100vh; background: var(--card);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); z-index: 1000; border-right: 1px solid var(--border);
            display: flex; flex-direction: column; transition: transform 0.3s ease; }
        .sidebar-header { 
            padding: 2rem; 
            background: linear-gradient(135deg, #6f42c1, #5b21b6); 
            color: white; text-align: center; 
        }
        .sidebar-header h3 { margin: 0; font-weight: 800; font-size: 1.5rem; }
        .sidebar-header p { margin: 0.5rem 0 0; opacity: 0.9; font-size: 0.9rem; }
        .sidebar-nav { padding: 1rem 0; flex: 1; }
        .nav-link { display: flex; align-items: center; padding: 0.875rem 1.5rem; color: #64748b;
            font-weight: 500; text-decoration: none; transition: all 0.3s; position: relative; }
        .nav-link i { width: 20px; margin-right: 0.75rem; font-size: 1.1rem; }
        .nav-link span { flex: 1; }
        .unread-badge { background: var(--danger); color: white; font-size: 0.65rem; width: 20px; height: 20px;
            border-radius: 50%; display: flex; align-items: center; justify-content: center; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.1); } }
        .nav-link:hover, .nav-link.active { background: rgba(111,66,193,0.1); color: var(--primary); }
        .nav-link.active { font-weight: 600; }

        /* MAIN CONTENT */
        .main-content { margin-left: 280px; padding: 2rem; transition: margin 0.3s; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .page-title { font-size: 1.875rem; font-weight: 800; color: var(--text); display: flex; align-items: center; gap: 0.75rem; }
        .header-actions { display: flex; gap: 0.5rem; align-items: center; }

        /* STATS CARDS */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: var(--card); padding: 1.75rem; border-radius: var(--radius); box-shadow: var(--shadow);
            border: 1px solid var(--border); position: relative; overflow: hidden; transition: all 0.3s ease; }
        .stat-card:hover { transform: translateY(-8px); }
        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--info)); }
        .stat-icon { width: 56px; height: 56px; border-radius: 50%; display: flex; align-items: center;
            justify-content: center; font-size: 1.5rem; color: white; margin-bottom: 1rem; }
        .stat-icon.revenue { background: linear-gradient(135deg, #10b981, #059669); }
        .stat-icon.orders { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        .stat-icon.customers { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .stat-icon.products { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
        .stat-value { font-size: 2rem; font-weight: 800; color: var(--text); margin-bottom: 0.25rem; }
        .stat-label { color: var(--muted); font-size: 0.95rem; font-weight: 500; }
        .stat-change { font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 0.25rem; margin-top: 0.5rem; }

        /* CHART CARD */
        .chart-card { background: var(--card); border-radius: var(--radius); box-shadow: var(--shadow);
            border: 1px solid var(--border); overflow: hidden; transition: all 0.3s ease; }
        .chart-header { padding: 1.5rem; border-bottom: 1px solid var(--border);
            display: flex; justify-content: space-between; align-items: center; background: #f8fafc; }
        .chart-title { font-size: 1.2rem; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 0.5rem; }
        .chart-container { position: relative; height: 320px; padding: 1rem; }

        /* DONUT CHART */
        .donut-container { position: relative; width: 200px; height: 200px; margin: 0 auto; }
        .donut-chart { transform: rotate(-90deg); }
        .donut-segment { fill: none; stroke-width: 32; stroke-linecap: round; }
        .donut-center { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; }
        .donut-total { font-size: 2.2rem; font-weight: 800; color: var(--primary); }
        .donut-label { color: var(--muted); font-size: 0.9rem; }
        .donut-legend { display: flex; flex-wrap: wrap; justify-content: center; gap: 0.8rem; margin-top: 1.2rem; }
        .legend-item { display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; font-weight: 500; }
        .legend-color { width: 12px; height: 12px; border-radius: 50%; }

        /* TABLE */
        .table-card { background: var(--card); border-radius: var(--radius); box-shadow: var(--shadow);
            border: 1px solid var(--border); overflow: hidden; transition: all 0.3s ease; }
        .table-header { padding: 1.5rem; border-bottom: 1px solid var(--border);
            display: flex; justify-content: space-between; align-items: center; background: #f8fafc; }
        .table-title { font-size: 1.2rem; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 0.5rem; }
        .table-container { overflow-x: auto; }
        .table th { font-weight: 600; color: var(--muted); padding: 1rem; font-size: 0.925rem; }
        .table td { padding: 1rem; vertical-align: middle; font-size: 0.925rem; }

        /* STATUS BADGE - CORRECT COLORS */
        .status-badge {
            padding: 0.35rem 0.75rem; border-radius: 50px; font-size: 0.75rem; font-weight: 600;
            text-transform: uppercase; color: white; display: inline-block;
        }
        .status-badge[data-status="pending"] { background: var(--warning); }
        .status-badge[data-status="processing"] { background: var(--info); }
        .status-badge[data-status="shipped"] { background: #8b5cf6; }
        .status-badge[data-status="delivered"] { background: var(--success); }
        .status-badge[data-status="cancelled"] { background: var(--danger); }
        .status-badge[data-status="confirmed"] { background: var(--primary); }

        
        /* RESPONSIVE */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); z-index: 1050; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0 !important; }
            .header-actions { flex-wrap: wrap; }
        }
    </style>
</head>
<body data-theme="light">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3>Velvet Vogue</h3>
            <p>Admin Panel</p>
        </div>
        <div class="sidebar-nav">
            <a href="admin.php" class="nav-link active"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
            <a href="admin-products.php" class="nav-link"><i class="fas fa-box"></i><span>Products</span></a>
            <a href="admin-orders.php" class="nav-link"><i class="fas fa-shopping-bag"></i><span>Orders</span></a>
            <a href="admin-customers.php" class="nav-link"><i class="fas fa-users"></i><span>Customers</span></a>
            <a href="messages.php" class="nav-link" id="messagesLink">
                <i class="fas fa-envelope"></i><span>Messages</span>
                <?php if ($unread_messages > 0): ?>
                    <span class="unread-badge"><?php echo $unread_messages > 99 ? '99+' : $unread_messages; ?></span>
                <?php endif; ?>
            </a>
            <a href="admin-logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Dashboard</h1>
                <p class="text-muted">Welcome back, <?php echo htmlspecialchars($admin_name); ?>!</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline-secondary btn-sm me-2 d-lg-none" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <button class="btn btn-outline-secondary btn-sm" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
                <button class="btn btn-primary btn-sm" onclick="location.reload()">Refresh</button>
            </div>
        </div>

        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon revenue"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-value">$<?php echo number_format($total_revenue, 2); ?></div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-change <?php echo $revenue_change_class; ?>">
                    <i class="fas <?php echo $revenue_change_icon; ?>"></i> <?php echo abs($revenue_change); ?>%
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orders"><i class="fas fa-shopping-bag"></i></div>
                <div class="stat-value"><?php echo $total_orders_count; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon customers"><i class="fas fa-users"></i></div>
                <div class="stat-value"><?php echo count($customers); ?></div>
                <div class="stat-label">Total Customers</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon products"><i class="fas fa-boxes"></i></div>
                <div class="stat-value"><?php echo count($products); ?></div>
                <div class="stat-label">Total Products</div>
            </div>
        </div>

        <!-- CHART + DONUT -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="chart-card">
                    <div class="chart-header"><h5 class="chart-title">Sales Overview (Last 7 Days)</h5></div>
                    <div class="chart-container"><canvas id="salesChart"></canvas></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="chart-card p-4 text-center">
                    <h5 class="chart-title">Order Status</h5>
                    <div class="donut-container">
                        <svg class="donut-chart" width="200" height="200" viewBox="0 0 200 200">
                            <circle cx="100" cy="100" r="84" fill="none" stroke="#e5e7eb" stroke-width="32"></circle>
                            <?php
                            $statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled', 'confirmed'];
                            $colors = ['#f59e0b', '#3b82f6', '#8b5cf6', '#10b981', '#dc2626', '#6f42c1'];
                            $circumference = 2 * M_PI * 84;
                            $offset = 0;
                            foreach ($statuses as $i => $status):
                                $count = $status_counts[$status] ?? 0;
                                $percentage = $total_orders_count > 0 ? $count / $total_orders_count : 0;
                                $dash = $circumference * $percentage;
                                if ($dash > 0):
                            ?>
                            <circle class="donut-segment" cx="100" cy="100" r="84"
                                    stroke="<?php echo $colors[$i]; ?>"
                                    stroke-dasharray="<?php echo $dash; ?> <?php echo $circumference; ?>"
                                    stroke-dashoffset="<?php echo -$offset; ?>"></circle>
                            <?php $offset += $dash; endif; endforeach; ?>
                        </svg>
                        <div class="donut-center">
                            <div class="donut-total"><?php echo $total_orders_count; ?></div>
                            <div class="donut-label">Total Orders</div>
                        </div>
                    </div>
                    <div class="donut-legend row g-2 justify-content-center mt-3">
                        <?php foreach ($statuses as $i => $status): 
                            $count = $status_counts[$status] ?? 0;
                            if ($count > 0):
                        ?>
                            <div class="legend-item col-6 d-flex align-items-center gap-2">
                                <div class="legend-color" style="background: <?php echo $colors[$i]; ?>"></div>
                                <span class="small"><?php echo ucfirst($status); ?> (<?php echo $count; ?>)</span>
                            </div>
                        <?php endif; endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- RECENT ORDERS -->
        <div class="table-card">
            <div class="table-header">
                <h5 class="table-title">Recent Orders</h5>
                <a href="admin-orders.php" class="btn btn-outline-primary btn-sm">View All</a>
            </div>
            <div class="table-container">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_orders as $order): ?>
                        <tr>
                            <td><strong class="text-primary">#<?php echo htmlspecialchars($order['display_id']); ?></strong></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td><strong>$<?php echo number_format($order['total'] ?? 0, 2); ?></strong></td>
                            <td>
                                <span class="status-badge" data-status="<?php echo strtolower($order['status'] ?? 'pending'); ?>">
                                    <?php echo ucfirst($order['status'] ?? 'pending'); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime(getOrderDate($order))); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    

    <!-- CHART JS -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const ctx = document.getElementById('salesChart');
            if (ctx) {
                new Chart(ctx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($chart_labels); ?>,
                        datasets: [{
                            label: 'Daily Sales ($)',
                            data: <?php echo json_encode($chart_values); ?>,
                            borderColor: '#6f42c1',
                            backgroundColor: 'rgba(111, 66, 193, 0.1)',
                            fill: true,
                            tension: 0.4,
                            borderWidth: 3,
                            pointRadius: 5,
                            pointBackgroundColor: '#6f42c1'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, ticks: { callback: v => '$' + v } }
                        }
                    }
                });
            }
        });
    </script>

    <!-- THEME & SIDEBAR TOGGLE -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const themeToggle = document.getElementById('themeToggle');
            const sidebarToggle = document.getElementById('sidebarToggle');
            const body = document.body;
            const sidebar = document.querySelector('.sidebar');

            const savedTheme = localStorage.getItem('theme') || 'light';
            body.setAttribute('data-theme', savedTheme);
            themeToggle.innerHTML = savedTheme === 'dark' ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';

            themeToggle.addEventListener('click', () => {
                const current = body.getAttribute('data-theme');
                const newTheme = current === 'dark' ? 'light' : 'dark';
                body.setAttribute('data-theme', newTheme);
                localStorage.setItem('theme', newTheme);
                themeToggle.innerHTML = newTheme === 'dark' ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
            });

            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', () => {
                    sidebar.classList.toggle('open');
                });
            }
        });
    </script>

    <!-- NOTIFICATIONS -->
    <script>
        let notifications = [], lastCheck = localStorage.getItem('lastNotifCheck') || new Date().toISOString();

        async function fetchNotifications() {
            try {
                const res = await fetch('data/orders.json?' + Date.now());
                const orders = await res.json();
                const newOrders = orders.filter(o => {
                    const ts = o.timestamp || o.order_date;
                    return ts && new Date(ts) > new Date(lastCheck);
                });
                newOrders.forEach(o => {
                    notifications.unshift({
                        title: 'New Order',
                        msg: `#${o.order_id || 'ORD_XXX'} by ${o.customer_name || 'Customer'}`,
                        time: o.timestamp || o.order_date
                    });
                });
                if (newOrders.length > 0) {
                    lastCheck = new Date().toISOString();
                    localStorage.setItem('lastNotifCheck', lastCheck);
                }
                updateBell();
            } catch (e) { console.error(e); }
        }

        function updateBell() {
            const count = notifications.length;
            const badge = document.getElementById('notificationCount');
            badge.textContent = count > 99 ? '99+' : count;
            badge.style.display = count > 0 ? 'flex' : 'none';
        }

        document.getElementById('notificationBell').addEventListener('click', () => {
            if (!notifications.length) return Swal.fire('No Notifications', '', 'info');
            let html = '<div style="max-height:400px;overflow-y:auto;">';
            notifications.forEach(n => {
                html += `<div class="p-3 border-bottom"><strong>${n.title}</strong>
                         <small class="float-end">${new Date(n.time).toLocaleTimeString()}</small>
                         <div class="small text-muted">${n.msg}</div></div>`;
            });
            html += '</div>';
            Swal.fire({ title: `Notifications (${notifications.length})`, html, width: 500, showCloseButton: true });
        });

        setInterval(fetchNotifications, 30000);
        fetchNotifications();
    </script>
</body>
</html>