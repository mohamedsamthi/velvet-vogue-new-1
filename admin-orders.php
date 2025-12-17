<?php
session_start();

// === ADMIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header('Location: admin-login.php');
    exit;
}

require_once 'db.php'; // PDO connection

// === HANDLE STATUS UPDATE ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $order_id = $input['order_id'] ?? '';
    $new_status = $input['status'] ?? '';

    $valid_statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    if (!$order_id || !in_array($new_status, $valid_statuses)) {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->execute([$new_status, $order_id]);

        // === REAL-TIME SIGNAL ===
        $signal_dir = __DIR__ . '/signals/';
        if (!is_dir($signal_dir)) mkdir($signal_dir, 0777, true);
        $signal_file = $signal_dir . "order_{$order_id}.json";
        file_put_contents($signal_file, json_encode([
            'order_id' => $order_id,
            'status' => $new_status,
            'updated_at' => date('c')
        ]));

        echo json_encode(['success' => true, 'message' => 'Status updated']);
    } catch (Exception $e) {
        error_log("Status Update Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit;
}

// === FETCH ORDERS ===
$status_filter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

$sql = "SELECT order_id, customer_name, customer_email, created_at, total, status FROM orders WHERE 1=1";
$params = [];

if ($status_filter && in_array($status_filter, ['pending','confirmed','processing','shipped','delivered','cancelled'])) {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}
if ($search) {
    $sql .= " AND (order_id LIKE ? OR customer_name LIKE ? OR customer_email LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like;
}
$sql .= " ORDER BY created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}

$page_title = "Admin Orders - Velvet Vogue";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary: #6f42c1; --success: #10b981; --warning: #f59e0b; --danger: #ef4444; --info: #3b82f6;
            --light: #f8fafc; --dark: #1e293b; --card: #ffffff; --border: #e2e8f0; --radius: 0.75rem;
            --bg: #f1f5f9; --text: #1e293b; --muted: #64748b; --shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            --pending: #f59e0b; --confirmed: #8b5cf6; --processing: #3b82f6; --shipped: #0ea5e9; --delivered: #10b981; --cancelled: #ef4444;
        }
        [data-theme="dark"] {
            --bg: #0f172a; --card: #1e293b; --text: #f1f5f9; --muted: #94a3b8; --border: #334155;
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.3);
        }
        [data-theme="dark"] body { background: var(--bg); color: var(--text); }
        [data-theme="dark"] .sidebar, [data-theme="dark"] .table-card,
        [data-theme="dark"] .table-light { background: var(--card); border-color: var(--border); }
        [data-theme="dark"] .text-muted, [data-theme="dark"] .table th { color: var(--muted) !important; }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); line-height: 1.6; }

        /* SIDEBAR */
        .sidebar {
            position: fixed; top: 0; left: 0; width: 280px; height: 100vh; background: var(--card);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); z-index: 1000; border-right: 1px solid var(--border);
            display: flex; flex-direction: column; transition: transform 0.3s ease;
        }
        .sidebar-header {
            padding: 2rem;
            background: linear-gradient(135deg, #6f42c1, #5b21b6);
            color: white; text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-header h5 {
            margin: 0;
            font-weight: 700;
            font-size: 1.5rem;
            letter-spacing: -0.5px;
        }
        .sidebar-header p {
            margin: 4px 0 0;
            font-size: 0.95rem;
            opacity: 0.9;
            font-weight: 400;
        }
        .sidebar-nav { padding: 1rem 0; flex: 1; }
        .nav-link {
            display: flex; align-items: center; padding: 0.875rem 1.5rem; color: #64748b;
            font-weight: 500; text-decoration: none; transition: all 0.3s; position: relative;
        }
        .nav-link i { width: 20px; margin-right: 0.75rem; font-size: 1.1rem; }
        .nav-link span { flex: 1; }
        .nav-link:hover, .nav-link.active { background: rgba(111,66,193,0.1); color: var(--primary); }
        .nav-link.active { font-weight: 600; border-left: 4px solid var(--primary); }

        /* MAIN CONTENT */
        .main-content { margin-left: 280px; padding: 2rem; transition: margin 0.3s; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
        .page-title { font-size: 1.875rem; font-weight: 800; color: var(--text); display: flex; align-items: center; gap: 0.75rem; }
        .header-actions { display: flex; gap: 0.5rem; align-items: center; }

        /* FILTER BAR */
        .filter-bar { display: flex; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
        .search-box { flex: 1; min-width: 200px; }
        .search-input {
            width: 100%; padding: 0.65rem 1rem; border: 1px solid var(--border); border-radius: 8px;
            font-size: 0.95rem; background: var(--card); color: var(--text);
        }
        .filter-select {
            padding: 0.65rem 1rem; border: 1px solid var(--border); border-radius: 8px;
            background: var(--card); color: var(--text);
        }

        /* TABLE */
        .table-card {
            background: var(--card); border-radius: var(--radius); box-shadow: var(--shadow);
            border: 1px solid var(--border); overflow: hidden; transition: all 0.3s ease;
        }
        .table { margin: 0; }
        .table thead th {
            background: var(--light); font-weight: 700; color: var(--primary); padding: 1rem;
            text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px;
        }
        .table td { padding: 1rem; vertical-align: middle; font-size: 0.9rem; }
        .table tbody tr:hover { background: rgba(111,66,193,0.05); transition: 0.2s; }
        .order-id { font-weight: 700; color: var(--primary); cursor: pointer; text-decoration: underline; }
        .total-amount { font-weight: 700; color: var(--warning); }
        .status-badge {
            padding: 0.35rem 0.75rem; border-radius: 50px; font-size: 0.75rem; font-weight: 600;
            text-transform: uppercase; color: white;
        }
        .status-pending { background: var(--pending); }
        .status-confirmed { background: var(--confirmed); }
        .status-processing { background: var(--processing); }
        .status-shipped { background: var(--shipped); }
        .status-delivered { background: var(--delivered); }
        .status-cancelled { background: var(--cancelled); }

        .status-select {
            padding: 0.4rem 0.8rem; border: 1px solid var(--border); border-radius: 8px;
            background: var(--card); color: var(--text); font-size: 0.85rem; font-weight: 600;
            cursor: pointer; transition: all 0.3s;
        }
        .status-select:hover { border-color: var(--primary); }
        .view-items-btn {
            background: var(--info); color: white; border: none; padding: 0.4rem 0.8rem;
            border-radius: 8px; font-size: 0.8rem; cursor: pointer;
        }
        .view-items-btn:hover { background: #2563eb; }

        /* RESPONSIVE */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); z-index: 1050; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0 !important; padding: 1rem; }
            .filter-bar { flex-direction: column; }
        }
    </style>
</head>
<body data-theme="light">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <!-- === VELVET VOGUE HEADER - SAME AS IMAGE === -->
        <div class="sidebar-header">
            <h5>Velvet Vogue</h5>
            <p>Admin Panel</p>
        </div>
        <!-- ========================================= -->

        <div class="sidebar-nav">
            <a href="admin.php" class="nav-link"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
            <a href="admin-products.php" class="nav-link"><i class="fas fa-box"></i><span>Products</span></a>
            <a href="admin-orders.php" class="nav-link active"><i class="fas fa-shopping-bag"></i><span>Orders</span></a>
            <a href="admin-customers.php" class="nav-link"><i class="fas fa-users"></i><span>Customers</span></a>
            <a href="messages.php" class="nav-link"><i class="fas fa-envelope"></i><span>Messages</span></a>
            <a href="admin-logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title"><i class="fas fa-shopping-bag"></i> Admin Orders</h1>
                <p class="text-muted">Manage and track all customer orders</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline-secondary btn-sm me-2 d-lg-none" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <button class="btn btn-outline-secondary btn-sm" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
                <button class="btn btn-primary btn-sm" onclick="location.reload()">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
        </div>

        <!-- FILTER & SEARCH -->
        <div class="filter-bar">
            <div class="search-box">
                <input type="text" class="search-input" placeholder="Search by Order ID, Name, Email..." 
                       value="<?php echo htmlspecialchars($search); ?>" 
                       onkeydown="if(event.key==='Enter') filterOrders()">
            </div>
            <select class="filter-select" onchange="filterOrders()">
                <option value="">All Status</option>
                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                <option value="shipped" <?php echo $status_filter === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>

        <!-- ORDERS TABLE -->
        <div class="table-card">
            <?php if (empty($orders)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No orders found</h4>
                    <p class="text-muted">Try adjusting your filters.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Items</th>
                                <th>Update</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr data-order-id="<?php echo htmlspecialchars($order['order_id']); ?>">
                                <td>
                                    <span class="order-id" onclick="window.open('order-tracking.php?order=<?php echo urlencode($order['order_id']); ?>', '_blank')">
                                        #<?php echo htmlspecialchars($order['order_id']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($order['customer_name']); ?><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($order['customer_email']); ?></small>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($order['created_at'])); ?><br>
                                    <small class="text-muted"><?php echo date('g:i A', strtotime($order['created_at'])); ?></small>
                                </td>
                                <td class="total-amount">$<?php echo number_format($order['total'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="view-items-btn" onclick="Swal.fire('Info', 'Items view coming soon!', 'info')">
                                        View
                                    </button>
                                </td>
                                <td>
                                    <select class="status-select" onchange="updateStatus('<?php echo $order['order_id']; ?>', this.value)">
                                        <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $order['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                        <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                        <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                        <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Theme Toggle
            const themeToggle = document.getElementById('themeToggle');
            const body = document.body;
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

            // Sidebar Toggle
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.querySelector('.sidebar');
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', () => {
                    sidebar.classList.toggle('open');
                });
            }
        });

        function filterOrders() {
            const search = document.querySelector('.search-input').value.trim();
            const status = document.querySelector('.filter-select').value;
            const params = new URLSearchParams();
            if (search) params.append('search', search);
            if (status) params.append('status', status);
            location.href = 'admin-orders.php?' + params.toString();
        }

        function updateStatus(order_id, status) {
            if (!order_id || !status) return;
            fetch('admin-orders.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ order_id, status })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Updated!', text: 'Order status updated.', timer: 1500, showConfirmButton: false });
                    const row = document.querySelector(`tr[data-order-id="${order_id}"]`);
                    if (row) {
                        const badge = row.querySelector('.status-badge');
                        badge.className = `status-badge status-${status}`;
                        badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                    }
                } else {
                    Swal.fire('Error', data.message || 'Update failed', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire('Error', 'Network error.', 'error');
            });
        }
    </script>
</body>
</html>