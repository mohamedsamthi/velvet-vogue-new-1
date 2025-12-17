<?php
session_start();

// === ADMIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header('Location: admin-login.php');
    exit;
}

$admin_name = $_SESSION['user_name'] ?? 'Admin';

// === DATA FILES ===
$customers_file = 'data/customers.json';
$orders_file = 'data/orders.json';

// Create data folder
if (!is_dir('data')) mkdir('data', 0777, true);

// Initialize files
foreach ([$customers_file, $orders_file] as $f) {
    if (!file_exists($f)) file_put_contents($f, '[]');
}

// Load data
$customers = json_decode(file_get_contents($customers_file), true) ?? [];
$orders = json_decode(file_get_contents($orders_file), true) ?? [];

// === CALCULATE SPENT & ORDERS ===
$customer_spent = [];
$customer_orders = [];
foreach ($orders as $o) {
    $cid = $o['customer_id'] ?? $o['customer_email'] ?? null;
    if ($cid) {
        $customer_spent[$cid] = ($customer_spent[$cid] ?? 0) + floatval($o['total'] ?? 0);
        $customer_orders[$cid] = ($customer_orders[$cid] ?? 0) + 1;
    }
}

// Enhance customers
foreach ($customers as &$c) {
    $key = $c['id'] ?? $c['email'] ?? null;
    $c['spent'] = $customer_spent[$key] ?? 0;
    $c['order_count'] = $customer_orders[$key] ?? 0;
    $c['status'] = $c['status'] ?? 'active';
    $c['verified'] = !empty($c['verified']);
}
unset($c);

// === HANDLE ACTIONS ===
if ($_POST['action'] ?? '' === 'toggle_status' && !empty($_POST['customer_id'])) {
    $cid = $_POST['customer_id'];
    foreach ($customers as &$c) {
        if (($c['id'] ?? '') === $cid || ($c['email'] ?? '') === $cid) {
            $c['status'] = $c['status'] === 'active' ? 'inactive' : 'active';
            break;
        }
    }
    file_put_contents($customers_file, json_encode($customers, JSON_PRETTY_PRINT));
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'new_status' => $c['status']]);
    exit;
}

if ($_POST['action'] ?? '' === 'delete' && !empty($_POST['customer_id'])) {
    $cid = $_POST['customer_id'];
    $customers = array_filter($customers, fn($c) => ($c['id'] ?? '') !== $cid && ($c['email'] ?? '') !== $cid);
    $customers = array_values($customers);
    file_put_contents($customers_file, json_encode($customers, JSON_PRETTY_PRINT));
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

// === STATS ===
$total_customers = count($customers);
$active_customers = count(array_filter($customers, fn($c) => $c['status'] === 'active'));
$inactive_customers = count(array_filter($customers, fn($c) => $c['status'] === 'inactive'));
$verified_customers = count(array_filter($customers, fn($c) => $c['verified']));
$total_revenue = array_sum($customer_spent);

// === FILTER & SEARCH ===
$filter_status = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$filtered = $customers;
if ($filter_status !== 'all') {
    $filtered = array_filter($filtered, fn($c) => $c['status'] === $filter_status);
}
if ($search !== '') {
    $filtered = array_filter($filtered, fn($c) =>
        stripos($c['name'] ?? '', $search) !== false ||
        stripos($c['email'] ?? '', $search) !== false ||
        stripos($c['id'] ?? '', $search) !== false
    );
}

// === EXPORT CSV ===
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=customers_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Name', 'Email', 'Phone', 'Orders', 'Spent ($)', 'Status', 'Verified', 'Joined']);
    foreach ($filtered as $c) {
        fputcsv($output, [
            $c['id'] ?? 'N/A',
            $c['name'] ?? 'Unknown',
            $c['email'] ?? 'N/A',
            $c['phone'] ?? 'N/A',
            $c['order_count'] ?? 0,
            number_format($c['spent'] ?? 0, 2),
            ucfirst($c['status'] ?? 'active'),
            $c['verified'] ? 'Yes' : 'No',
            $c['joined'] ?? 'N/A'
        ]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
        [data-theme="dark"] .table-card { background: var(--card); border-color: var(--border); }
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
            font-weight: 500; text-decoration: none; transition: all 0.3s;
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

        /* STATS */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .stat-card {
            background: var(--card); padding: 1.25rem; border-radius: var(--radius); box-shadow: var(--shadow);
            border: 1px solid var(--border); text-align: center; transition: all 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-4px); }
        .stat-icon { font-size: 1.8rem; margin-bottom: 0.5rem; }
        .stat-value { font-size: 1.5rem; font-weight: 700; color: var(--text); }
        .stat-label { font-size: 0.85rem; color: var(--muted); }

        /* FILTER BAR */
        .filter-bar { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; margin-bottom: 1.5rem; }
        .search-box { position: relative; flex: 1; min-width: 250px; }
        .search-box input {
            width: 100%; padding: 0.65rem 1rem 0.65rem 2.5rem; border: 1px solid var(--border);
            border-radius: 0.5rem; font-size: 0.9rem; background: var(--card); color: var(--text);
        }
        .search-box i { position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: var(--muted); }
        .filter-select, .export-btn { height: 42px; }

        /* TABLE */
        .table-card {
            background: var(--card); border-radius: var(--radius); box-shadow: var(--shadow);
            border: 1px solid var(--border); overflow: hidden; transition: all 0.3s ease;
        }
        .table-container { overflow-x: auto; }
        .table th {
            font-weight: 600; color: var(--muted); padding: 1rem; font-size: 0.9rem;
            border-bottom: 1px solid var(--border); background: var(--light);
        }
        .table td { padding: 1rem; vertical-align: middle; font-size: 0.9rem; }
        .table tbody tr:hover { background: rgba(111,66,193,0.05); }
        .customer-info { display: flex; align-items: center; gap: 0.75rem; }
        .avatar {
            width: 40px; height: 40px; border-radius: 50%; background: var(--primary); color: white;
            display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.8rem;
        }
        .customer-meta { font-size: 0.8rem; color: var(--muted); }
        .status-badge {
            padding: 0.3rem 0.6rem; border-radius: 50px; font-size: 0.7rem; font-weight: 600;
            text-transform: uppercase; cursor: pointer; transition: all 0.2s;
        }
        .status-active { background: #d1fae5; color: #065f46; }
        .status-inactive { background: #fee2e2; color: #991b1b; }
        .verified-badge {
            display: inline-block; width: 18px; height: 18px; background: #fef3c7; color: #92400e;
            border-radius: 50%; text-align: center; font-size: 0.7rem; line-height: 18px; margin-left: 0.25rem;
        }
        .action-btn {
            width: 36px; height: 36px; border-radius: 0.5rem; display: inline-flex; align-items: center;
            justify-content: center; font-size: 0.95rem; transition: all 0.2s; margin: 0 0.25rem; cursor: pointer;
        }
        .action-btn.view { background: #dbeafe; color: #1e40af; }
        .action-btn.delete { background: #fee2e2; color: #991b1b; }
        .action-btn:hover { transform: scale(1.1); }

        /* RESPONSIVE */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); z-index: 1050; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0 !important; padding: 1rem; }
            .filter-bar { flex-direction: column; align-items: stretch; }
            .search-box { min-width: 100%; }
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
            <a href="admin-orders.php" class="nav-link"><i class="fas fa-shopping-bag"></i><span>Orders</span></a>
            <a href="admin-customers.php" class="nav-link active"><i class="fas fa-users"></i><span>Customers</span></a>
            <a href="messages.php" class="nav-link"><i class="fas fa-envelope"></i><span>Messages</span></a>
            <a href="admin-logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title"><i class="fas fa-users"></i> Manage Customers</h1>
                <p class="text-muted">Welcome back, <?php echo htmlspecialchars($admin_name); ?>!</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline-secondary btn-sm me-2 d-lg-none" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <button class="btn btn-outline-secondary btn-sm" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
                <a href="?export=1&status=<?php echo $filter_status; ?>&search=<?php echo urlencode($search); ?>" 
                   class="btn btn-success btn-sm">
                    <i class="fas fa-download"></i> Export CSV
                </a>
            </div>
        </div>

        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon text-primary"><i class="fas fa-users"></i></div>
                <div class="stat-value"><?php echo $total_customers; ?></div>
                <div class="stat-label">Total Customers</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon text-success"><i class="fas fa-user-check"></i></div>
                <div class="stat-value"><?php echo $active_customers; ?></div>
                <div class="stat-label">Active</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon text-danger"><i class="fas fa-user-slash"></i></div>
                <div class="stat-value"><?php echo $inactive_customers; ?></div>
                <div class="stat-label">Inactive</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon text-warning"><i class="fas fa-shield-alt"></i></div>
                <div class="stat-value"><?php echo $verified_customers; ?></div>
                <div class="stat-label">Verified</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon text-success"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-value">$<?php echo number_format($total_revenue, 2); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>

        <!-- FILTER BAR -->
        <div class="filter-bar">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search ID, Name, Email..." id="searchInput" 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <select class="form-select filter-select" id="statusFilter">
                <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $filter_status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>

        <!-- TABLE -->
        <div class="table-card">
            <div class="table-container">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Orders</th>
                            <th>Spent</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filtered as $c): ?>
                        <tr data-customer-id="<?php echo htmlspecialchars($c['id'] ?? $c['email']); ?>">
                            <td>
                                <div class="customer-info">
                                    <div class="avatar">
                                        <?php echo strtoupper(substr($c['name'] ?? 'U', 0, 2)); ?>
                                    </div>
                                    <div>
                                        <strong><?php echo htmlspecialchars($c['name'] ?? 'Unknown'); ?></strong>
                                        <div class="customer-meta">ID: <?php echo htmlspecialchars($c['id'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($c['email'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($c['phone'] ?? 'N/A'); ?></td>
                            <td><strong class="text-primary"><?php echo $c['order_count']; ?></strong></td>
                            <td><strong class="text-success">$<?php echo number_format($c['spent'], 2); ?></strong></td>
                            <td>
                                <span class="status-badge <?php echo $c['status'] === 'active' ? 'status-active' : 'status-inactive'; ?>"
                                      onclick="toggleStatus(this, '<?php echo htmlspecialchars($c['id'] ?? $c['email']); ?>')">
                                    <?php echo ucfirst($c['status']); ?>
                                </span>
                                <?php if (!$c['verified']): ?>
                                    <span class="verified-badge" title="Unverified"><i class="fas fa-exclamation-triangle"></i></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="action-btn view" title="View Details"
                                        onclick="viewCustomer('<?php echo htmlspecialchars($c['id'] ?? $c['email']); ?>')">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="action-btn delete" title="Delete Customer"
                                        onclick="deleteCustomer(this, '<?php echo htmlspecialchars($c['id'] ?? $c['email']); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($filtered)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-users-slash fa-3x mb-3 d-block"></i>
                                No customers found. Try adjusting your filters.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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

            // Live Filter
            document.getElementById('searchInput').addEventListener('input', filterTable);
            document.getElementById('statusFilter').addEventListener('change', filterTable);

            function filterTable() {
                const search = document.getElementById('searchInput').value.trim();
                const status = document.getElementById('statusFilter').value;
                const url = new URL(window.location);
                if (search) url.searchParams.set('search', search); else url.searchParams.delete('search');
                if (status && status !== 'all') url.searchParams.set('status', status); else url.searchParams.delete('status');
                window.location = url;
            }
        });

        // Toggle Status
        async function toggleStatus(el, cid) {
            const res = await fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=toggle_status&customer_id=' + encodeURIComponent(cid)
            });
            const data = await res.json();
            if (data.success) {
                const isActive = data.new_status === 'active';
                el.textContent = isActive ? 'Active' : 'Inactive';
                el.className = 'status-badge ' + (isActive ? 'status-active' : 'status-inactive');
            }
        }

        // Delete Customer
        async function deleteCustomer(btn, cid) {
            const row = btn.closest('tr');
            Swal.fire({
                title: 'Delete Customer?',
                text: "This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete!',
                cancelButtonText: 'Cancel'
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const res = await fetch('', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'action=delete&customer_id=' + encodeURIComponent(cid)
                    });
                    const data = await res.json();
                    if (data.success) {
                        row.remove();
                        Swal.fire({ icon: 'success', title: 'Deleted!', text: 'Customer removed.', timer: 1500, showConfirmButton: false });
                    } else {
                        Swal.fire('Error', 'Failed to delete.', 'error');
                    }
                }
            });
        }

        // View Customer (Placeholder)
        function viewCustomer(cid) {
            Swal.fire({
                title: 'Customer Details',
                html: `<p><strong>ID:</strong> ${cid}</p><p>Full profile coming soon...</p>`,
                icon: 'info'
            });
        }
    </script>
</body>
</html>