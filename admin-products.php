<?php
session_start();

// === ADMIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header('Location: admin-login.php');
    exit;
}

$products_file = 'data/products.json';
$upload_dir = 'uploads/products/';

// Create folders if not exist
if (!is_dir('data')) mkdir('data', 0777, true);
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

// Load products
$products = file_exists($products_file) ? json_decode(file_get_contents($products_file), true) : [];
if (!is_array($products)) $products = [];

// === AJAX TOGGLE HANDLER (Featured / Sale / New) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle') {
    $id = $_POST['id'] ?? '';
    $field = $_POST['field'] ?? '';
    $value = ($_POST['value'] ?? 0) ? 1 : 0;

    if ($id && in_array($field, ['featured', 'sale', 'new_arrival'])) {
        foreach ($products as &$p) {
            if (($p['id'] ?? '') === $id) {
                $p[$field] = $value;
                break;
            }
        }
        file_put_contents($products_file, json_encode($products, JSON_PRETTY_PRINT));
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }
    echo json_encode(['success' => false]);
    exit;
}

// === DELETE PRODUCT VIA GET ===
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    $deleted_image = '';
    $products = array_filter($products, function($p) use ($delete_id, &$deleted_image) {
        if (($p['id'] ?? '') === $delete_id) {
            $deleted_image = $p['image'] ?? '';
            return false;
        }
        return true;
    });
    $products = array_values($products);
    file_put_contents($products_file, json_encode($products, JSON_PRETTY_PRINT));

    // Delete image
    if (!empty($deleted_image) && $deleted_image !== 'default.jpg') {
        $img_path = $upload_dir . $deleted_image;
        if (file_exists($img_path)) unlink($img_path);
    }
    header('Location: admin-products.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Velvet Vogue Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6f42c1; --success: #10b981; --danger: #dc2626; --warning: #f59e0b; --info: #3b82f6;
            --dark: #1e293b; --light: #f8fafc; --border: #e2e8f0; --radius: 0.75rem;
            --bg: #f1f5f9; --card: #ffffff; --text: #1e293b; --muted: #64748b; --shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        [data-theme="dark"] {
            --bg: #0f172a; --card: #1e293b; --text: #f1f5f9; --muted: #94a3b8; --border: #334155;
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.3);
        }
        [data-theme="dark"] body { background: var(--bg); color: var(--text); }
        [data-theme="dark"] .sidebar, [data-theme="dark"] .card,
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
            font-weight: 500; text-decoration: none; transition: all 0.3s;
        }
        .nav-link i { width: 20px; margin-right: 0.75rem; font-size: 1.1rem; }
        .nav-link span { flex: 1; }
        .nav-link:hover, .nav-link.active { background: rgba(111,66,193,0.1); color: var(--primary); }
        .nav-link.active { font-weight: 600; border-left: 4px solid var(--primary); }

        /* MAIN CONTENT */
        .main-content { margin-left: 280px; padding: 2rem; transition: margin 0.3s; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .page-title { font-size: 1.875rem; font-weight: 800; color: var(--text); display: flex; align-items: center; gap: 0.75rem; }
        .header-actions { display: flex; gap: 0.5rem; align-items: center; }

        /* CARD */
        .card {
            background: var(--card); border-radius: var(--radius); box-shadow: var(--shadow);
            border: 1px solid var(--border); overflow: hidden; transition: all 0.3s ease;
        }
        .card:hover { transform: translateY(-4px); }

        /* TABLE */
        .table { margin: 0; }
        .product-thumb {
            width: 50px; height: 50px; object-fit: cover; border-radius: 0.5rem; border: 1px solid var(--border);
        }
        .badge { font-size: 0.75rem; padding: 0.35rem 0.65rem; }
        .form-check-input { cursor: pointer; }
        .form-check-label { font-size: 0.8rem; color: #555; }
        .btn-sm i { font-size: 0.9rem; }

        /* RESPONSIVE */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); z-index: 1050; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0 !important; }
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
            <a href="admin-products.php" class="nav-link active"><i class="fas fa-box"></i><span>Products</span></a>
            <a href="admin-orders.php" class="nav-link"><i class="fas fa-shopping-bag"></i><span>Orders</span></a>
            <a href="admin-customers.php" class="nav-link"><i class="fas fa-users"></i><span>Customers</span></a>
            <a href="messages.php" class="nav-link"><i class="fas fa-envelope"></i><span>Messages</span></a>
            <a href="admin-logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-box"></i> Manage Products
                </h1>
                <p class="text-muted">Total: <?php echo count($products); ?> products</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline-secondary btn-sm me-2 d-lg-none" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <button class="btn btn-outline-secondary btn-sm" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
                <a href="admin-edit-product.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Add Product
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?php echo $upload_dir . htmlspecialchars($product['image'] ?? 'default.jpg'); ?>" 
                                             class="product-thumb" alt="<?php echo htmlspecialchars($product['name'] ?? ''); ?>">
                                        <div>
                                            <strong><?php echo htmlspecialchars($product['name'] ?? 'Unnamed'); ?></strong><br>
                                            <small class="text-muted">ID: <?php echo htmlspecialchars($product['id'] ?? 'N/A'); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><strong>$<?php echo number_format($product['price'] ?? 0, 2); ?></strong></td>
                                <td>
                                    <span class="badge bg-<?php echo ($product['stock'] ?? 0) > 0 ? 'success' : 'danger'; ?>">
                                        <?php echo ($product['stock'] ?? 0) > 0 ? ($product['stock'] . ' In Stock') : 'Out of Stock'; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($product['category'] ?? 'Uncategorized'); ?></td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input featured-toggle" type="checkbox" 
                                               data-id="<?php echo $product['id']; ?>" 
                                               <?php echo (!empty($product['featured']) && $product['featured'] == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label small">Featured</label>
                                    </div>
                                    <div class="form-check form-switch mt-1">
                                        <input class="form-check-input sale-toggle" type="checkbox" 
                                               data-id="<?php echo $product['id']; ?>" 
                                               <?php echo (!empty($product['sale']) && $product['sale'] == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label small">On Sale</label>
                                    </div>
                                    <div class="form-check form-switch mt-1">
                                        <input class="form-check-input new-toggle" type="checkbox" 
                                               data-id="<?php echo $product['id']; ?>" 
                                               <?php echo (!empty($product['new_arrival']) && $product['new_arrival'] == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label small">New</label>
                                    </div>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="admin-edit-product.php?id=<?php echo urlencode($product['id']); ?>" 
                                           class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger delete-product" 
                                                data-id="<?php echo $product['id']; ?>" 
                                                data-name="<?php echo htmlspecialchars($product['name'] ?? ''); ?>" 
                                                title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fas fa-box-open fa-3x mb-3 d-block"></i>
                                    No products found. <a href="admin-edit-product.php" class="text-primary">Add your first product</a>.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- DELETE CONFIRM MODAL -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-danger"><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to <strong>permanently delete</strong> this product?<br>
                    <span id="deleteProductName" class="text-primary fw-bold"></span>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDelete" class="btn btn-danger">Delete Product</a>
                </div>
            </div>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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

            // Toggle Switches (AJAX)
            document.querySelectorAll('.featured-toggle, .sale-toggle, .new-toggle').forEach(toggle => {
                toggle.addEventListener('change', function() {
                    const id = this.dataset.id;
                    const field = this.classList.contains('featured-toggle') ? 'featured' :
                                  this.classList.contains('sale-toggle') ? 'sale' : 'new_arrival';
                    const value = this.checked ? 1 : 0;

                    fetch('', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=toggle&id=${encodeURIComponent(id)}&field=${field}&value=${value}`
                    });
                });
            });

            // Delete Modal
            document.querySelectorAll('.delete-product').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    const name = this.dataset.name || 'this product';
                    document.getElementById('deleteProductName').textContent = name;
                    document.getElementById('confirmDelete').href = `admin-products.php?delete=${encodeURIComponent(id)}`;
                    new bootstrap.Modal(document.getElementById('deleteModal')).show();
                });
            });
        });
    </script>
</body>
</html>