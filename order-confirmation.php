<?php
session_start();

// === CUSTOMER LOGIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || ($_SESSION['user_role'] ?? '') !== 'customer') {
    header('Location: login.php');
    exit;
}

// === DATA FILES ===
$orders_file = 'data/orders.json';

// Load JSON data
function loadJson($file) {
    if (!file_exists($file)) return [];
    $content = @file_get_contents($file);
    return $content === false ? [] : json_decode($content, true);
}

$orders = loadJson($orders_file);

// Get the latest order (assuming it's the last one added)
$latest_order = end($orders);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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

        body {
            background: var(--light-bg);
            color: var(--text-primary);
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
        }

        .main-content {
            padding: 2rem;
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
        }

        .confirmation-card {
            background: var(--card-bg);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            margin-top: 2rem;
        }

        .confirmation-icon {
            font-size: 3rem;
            color: var(--success-color);
            margin-bottom: 1rem;
        }

        .confirmation-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1rem;
        }

        .confirmation-text {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
        }

        .order-details {
            background: var(--light-bg);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            border-radius: 6px;
            transition: background-color 0.2s ease;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
            }
            .confirmation-card {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="main-content">
        <div class="confirmation-card">
            <i class="fas fa-check-circle confirmation-icon"></i>
            <h1 class="confirmation-title">Order Confirmed!</h1>
            <p class="confirmation-text">Thank you for your purchase. Your order has been placed successfully.</p>

            <?php if ($latest_order): ?>
                <div class="order-details">
                    <p><strong>Order ID:</strong> #<?php echo htmlspecialchars($latest_order['id']); ?></p>
                    <p><strong>Total Amount:</strong> $<?php echo number_format($latest_order['total_amount'], 2); ?></p>
                    <p><strong>Status:</strong> <?php echo ucfirst(htmlspecialchars($latest_order['status'])); ?></p>
                    <p><strong>Date:</strong> <?php echo date('M j, Y g:i A', strtotime($latest_order['order_date'])); ?></p>
                </div>
            <?php else: ?>
                <p class="confirmation-text">Order details not available.</p>
            <?php endif; ?>

            <a href="order.php" class="btn btn-primary">
                <i class="fas fa-list me-2"></i> View My Orders
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>