<?php
session_start();

// === CUSTOMER LOGIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || ($_SESSION['user_role'] ?? '') !== 'customer') {
    header('Location: login.php');
    exit;
}

require_once 'utils.php'; // Include utils.php

// === DATA FILES ===
$orders_file = 'data/orders.json';
$products_file = 'data/products.json';

// Load data
$orders = loadJson($orders_file);
$products = loadJson($products_file);

// Product map for fast lookup
$productMap = [];
foreach ($products as $p) {
    if (isset($p['id']) && !empty($p['id'])) {
        $productMap[$p['id']] = [
            'name' => htmlspecialchars($p['name'] ?? 'Unknown Product'),
            'image' => $p['image'] ?? 'https://via.placeholder.com/48x48/6b7280/ffffff?text=P'
        ];
    }
}

// === FILTER ORDERS BY CUSTOMER ===
$customer_email = $_SESSION['customer_email'] ?? ''; // Assuming customer email is stored in session
$filtered_orders = array_filter($orders, function($order) use ($customer_email) {
    return isset($order['customer_email']) && $order['customer_email'] === $customer_email;
});

// Sort by date descending
usort($filtered_orders, function($a, $b) {
    $dateA = isset($a['order_date']) ? strtotime($a['order_date']) : 0;
    $dateB = isset($b['order_date']) ? strtotime($b['order_date']) : 0;
    return $dateB - $dateA;
});

// === PAGINATION ===
$per_page = 10;
$total_orders = count($filtered_orders);
$total_pages = max(1, ceil($total_orders / $per_page));
$page = max(1, min($total_pages, intval($_GET['page'] ?? 1)));
$offset = ($page - 1) * $per_page;
$paginated_orders = array_slice($filtered_orders, $offset, $per_page);

$page_title = "My Orders - Velvet Vogue";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
            --light-bg: #f8fafc;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
        }

        body { background: var(--light-bg); color: var(--text-primary); font-family: 'Inter', sans-serif; }
        .main-content { padding: 2rem; }
        .page-header { background: var(--card-bg); padding: 2rem; border-radius: 12px; box-shadow: var(--shadow-md); border: 1px solid var(--border-color); margin-bottom: 2rem; }
        .page-title { font-size: 2rem; font-weight: 700; color: var(--text-primary); margin: 0 0 0.5rem 0; }
        .page-subtitle { color: var(--text-secondary); font-size: 1rem; margin: 0; }
        .orders-table { background: var(--card-bg); border-radius: 12px; box-shadow: var(--shadow-md); border: 1px solid var(--border-color); overflow: hidden; }
        .table { margin: 0; font-size: 0.875rem; }
        .table thead th { background: #f8fafc; border: none; font-weight: 600; color: var(--text-primary); padding: 1.25rem 1.5rem; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .table tbody td { padding: 1.25rem 1.5rem; border-color: var(--border-color); vertical-align: middle; }
        .table tbody tr:hover { background: #f8fafc; }
        .order-image { width: 48px; height: 48px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-color); }
        .status-badge { padding: 0.375rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-processing { background: #dbeafe; color: #1e40af; }
        .badge-shipped { background: #cffafe; color: #0f766e; }
        .badge-delivered { background: #dcfce7; color: #166534; }
        .badge-cancelled { background: #fee2e2; color: #991b1b; }
        .badge-confirmed { background: #d1fae5; color: #065f46; }
        .action-btn { padding: 0.375rem 0.75rem; font-size: 0.875rem; border-radius: 6px; margin: 0 2px; }
        .loading { display: inline-block; width: 20px; height: 20px; border: 2px solid #f3f3f3; border-top: 2px solid var(--primary-color); border-radius: 50%; animation: spin 1s linear infinite; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        @media (max-width: 768px) { .main-content { padding: 1rem; } }
    </style>
</head>
<body>
    <div class="main-content">
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col">
                    <h1 class="page-title"><i class="fas fa-shopping-bag me-3 text-primary"></i> My Orders</h1>
                    <p class="page-subtitle">View your order history</p>
                </div>
                <div class="col-auto">
                    <a href="logout.php" class="btn btn-outline-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </div>
            </div>
        </div>

        <div class="orders-table">
            <?php if (empty($paginated_orders)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No orders found</h5>
                    <p class="text-muted">You haven't placed any orders yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Items</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paginated_orders as $order): ?>
                                <?php
                                $order_id = htmlspecialchars($order['id'] ?? 'N/A');
                                $status = $order['status'] ?? 'pending';
                                $order_date = $order['order_date'] ?? 'now';
                                $total_amount = floatval($order['total_amount'] ?? 0);

                                $productName = 'Unknown Product';
                                $productImage = 'https://via.placeholder.com/48x48/6b7280/ffffff?text=P';
                                $itemCount = 0;

                                if (!empty($order['items']) && is_array($order['items'])) {
                                    $itemCount = count($order['items']);
                                    $firstItem = $order['items'][0];
                                    $productId = $firstItem['product_id'] ?? $firstItem['id'] ?? null;
                                    if ($productId && isset($productMap[$productId])) {
                                        $productName = $productMap[$productId]['name'];
                                        $productImage = htmlspecialchars($productMap[$productId]['image']);
                                    } elseif (isset($firstItem['name'])) {
                                        $productName = htmlspecialchars($firstItem['name']);
                                        $productImage = htmlspecialchars($firstItem['image'] ?? $productImage);
                                    }
                                }
                                ?>
                                <tr data-order-id="<?php echo $order_id; ?>">
                                    <td><strong class="text-primary">#<?php echo $order_id; ?></strong></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo $productImage; ?>" 
                                                 class="order-image me-2" 
                                                 title="<?php echo $productName; ?>" 
                                                 onerror="this.src='https://via.placeholder.com/48x48/6b7280/ffffff?text=P'">
                                            <div>
                                                <strong><?php echo $productName; ?></strong><br>
                                                <small class="text-muted">
                                                    <?php echo $itemCount; ?> item<?php echo $itemCount > 1 ? 's' : ''; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><strong>$<?php echo number_format($total_amount, 2); ?></strong></td>
                                    <td>
                                        <span class="status-badge badge-<?php echo htmlspecialchars($status); ?>">
                                            <?php echo ucfirst(htmlspecialchars($status)); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo date('M j, Y', strtotime($order_date)); ?><br>
                                        <small class="text-muted"><?php echo date('g:i A', strtotime($order_date)); ?></small>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary action-btn view-order" title="View Details">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <?php if ($total_pages > 1): ?>
                    <div class="d-flex justify-content-between align-items-center p-3 border-top">
                        <div class="text-muted small">
                            Showing <?php echo min($offset + 1, $total_orders); ?> to <?php echo min($offset + $per_page, $total_orders); ?> of <?php echo $total_orders; ?> orders
                        </div>
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <?php 
                                $queryParams = http_build_query([]);
                                ?>
                                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo max(1, $page - 1); ?>&<?php echo $queryParams; ?>">Previous</a>
                                </li>
                                <?php 
                                $startPage = max(1, $page - 2);
                                $endPage = min($total_pages, $page + 2);
                                for ($i = $startPage; $i <= $endPage; $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo $queryParams; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo min($total_pages, $page + 1); ?>&<?php echo $queryParams; ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Button state management
        function setButtonLoading(btn, loading) {
            if (loading) {
                btn.innerHTML = '<span class="loading"></span>';
                btn.disabled = true;
            } else {
                btn.innerHTML = btn.dataset.originalHtml || '<i class="fas fa-eye"></i> View';
                btn.disabled = false;
            }
        }

        // Save original button HTML
        document.querySelectorAll('.action-btn').forEach(btn => {
            btn.dataset.originalHtml = btn.innerHTML;
        });

        // === VIEW ORDER ===
        document.querySelectorAll('.view-order').forEach(btn => {
            btn.addEventListener('click', async function() {
                const orderId = this.closest('tr').dataset.orderId;
                const originalHtml = this.innerHTML;
                setButtonLoading(this, true);

                try {
                    const formData = new FormData();
                    formData.append('action', 'view');
                    formData.append('order_id', orderId);

                    const response = await fetch('admin-orders.php', {
                        method: 'POST',
                        body: formData
                    });

                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }

                    const data = await response.json();

                    if (data.success) {
                        const order = data.data;
                        let itemsHtml = '';

                        if (order.items && order.items.length > 0) {
                            order.items.forEach(item => {
                                const itemTotal = (item.price * item.quantity).toFixed(2);
                                itemsHtml += `
                                    <li class="mb-1">
                                        <strong>${item.name}</strong> × ${item.quantity} 
                                        <span class="float-end">$${itemTotal}</span>
                                    </li>
                                `;
                            });
                        } else {
                            itemsHtml = '<li class="text-muted">No items found</li>';
                        }

                        const statusBadgeClass = `badge badge-${order.status}`;
                        const statusText = order.status.charAt(0).toUpperCase() + order.status.slice(1);

                        Swal.fire({
                            title: `Order #${order.id}`,
                            html: `
                                <div class="text-start">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Date:</strong><br>${new Date(order.order_date).toLocaleString()}</p>
                                            <p><strong>Status:</strong><br><span class="status-badge ${statusBadgeClass}">${statusText}</span></p>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Order Items:</h6>
                                            <ul class="list-unstyled small">${itemsHtml}</ul>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="row text-end">
                                        <div class="col-sm-6">
                                            <p class="mb-1"><strong>Subtotal:</strong> $${order.subtotal.toFixed(2)}</p>
                                            <p class="mb-1"><strong>Tax:</strong> $${order.tax.toFixed(2)}</p>
                                            <p class="mb-3"><strong>Shipping:</strong> $${order.shipping.toFixed(2)}</p>
                                        </div>
                                        <div class="col-sm-6">
                                            <h5 class="text-primary"><strong>Total: $${order.total_amount.toFixed(2)}</strong></h5>
                                        </div>
                                    </div>
                                </div>
                            `,
                            width: 700,
                            showCloseButton: true,
                            confirmButtonText: 'Close'
                        });
                    } else {
                        Swal.fire('Error', data.message || 'Failed to load order details', 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load order details. Please try again.', 'error');
                } finally {
                    setButtonLoading(this, false);
                    this.innerHTML = originalHtml;
                }
            });
        });
    </script>
</body>
</html>