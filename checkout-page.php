<?php
session_start();

// === CUSTOMER LOGIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

$customer_name  = $_SESSION['user_name'] ?? 'Customer';
$customer_email = $_SESSION['user_email'] ?? 'customer@example.com';
$customer_id    = $_SESSION['user_id'] ?? 'GUEST_' . time();

// === GET CART FROM POST (from cart.php) ===
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['cart_items'])) {
    header('Location: cart.php');
    exit;
}

$cart_items = json_decode($_POST['cart_items'], true);
$total      = floatval($_POST['total'] ?? 0);

if (empty($cart_items) || $total <= 0) {
    header('Location: cart.php');
    exit;
}

// === RECALCULATE TOTALS (Security) ===
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['productPrice'] * $item['quantity'];
}
$shipping = $subtotal >= 99 ? 0 : 9.99;
$grand_total = $subtotal + $shipping;

// Validate total
if (abs($grand_total - $total) > 0.01) {
    die('Total mismatch. Please try again.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c3e50; --secondary: #3498db; --success: #27ae60; --danger: #e74c3c;
            --gold: #f1c40f; --light: #f8f9fa; --dark: #1a252f; --radius: 16px; --shadow: 0 8px 25px rgba(0,0,0,0.08);
        }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(to bottom, #f0f8ff, #f8f9fa); min-height: 100vh; }
        .checkout-container { max-width: 1000px; margin: 2rem auto; padding: 0 1rem; }
        .card { border-radius: var(--radius); box-shadow: var(--shadow); }
        .form-control, .form-select { border-radius: 12px; padding: 0.75rem 1rem; }
        .payment-option { cursor: pointer; transition: 0.3s; border: 2px solid #ddd; border-radius: 12px; padding: 1rem; margin-bottom: 1rem; }
        .payment-option.active { border-color: var(--secondary); background: #eef5ff; }
        .payment-option i { font-size: 1.5rem; margin-right: 0.5rem; }
        .order-summary { background: #f8f9fa; padding: 1.5rem; border-radius: 12px; }
        .item-row { display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.95rem; }
        .btn-place-order { background: var(--success); color: white; font-weight: 700; padding: 0.8rem 2rem; border-radius: 30px; font-size: 1.1rem; }
        .btn-place-order:hover { background: #219653; transform: translateY(-2px); }
        .btn-place-order:disabled { background: #95a5a6; cursor: not-allowed; }
    </style>
</head>
<body>

<div class="checkout-container">
    <div class="text-center mb-4">
        <h2 class="fw-bold">Checkout</h2>
        <p class="text-muted">Complete your order in a few steps</p>
    </div>

    <div class="row g-4">
        <!-- LEFT: FORM -->
        <div class="col-lg-8">
            <div class="card p-4">
                <h5 class="mb-4">Customer Details</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($customer_name) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" value="<?= htmlspecialchars($customer_email) ?>" readonly>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                        <input type="tel" id="phone" class="form-control" placeholder="+91 9876543210" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Shipping Address <span class="text-danger">*</span></label>
                        <textarea id="address" class="form-control" rows="3" placeholder="123 Main St, Apt 4B, Mumbai, Maharashtra 400001" required></textarea>
                    </div>
                </div>

                <hr class="my-4">

                <h5 class="mb-3">Payment Method</h5>
                <div class="payment-option active" data-method="bank">
                    <i class="fas fa-university text-primary"></i>
                    <strong>Bank Transfer</strong><br>
                    <small>Pay via Net Banking, Debit/Credit Card</small>
                </div>
                <div class="payment-option" data-method="upi">
                    <i class="fas fa-qrcode text-success"></i>
                    <strong>UPI</strong><br>
                    <small>Pay using Google Pay, PhonePe, BHIM</small>
                </div>
                <div class="payment-option" data-method="cod">
                    <i class="fas fa-money-bill-wave text-warning"></i>
                    <strong>Cash on Delivery</strong><br>
                    <small>Pay when you receive</small>
                </div>
                <input type="hidden" id="paymentMethod" value="bank">
            </div>
        </div>

        <!-- RIGHT: SUMMARY -->
        <div class="col-lg-4">
            <div class="card p-4">
                <h5 class="mb-3">Order Summary</h5>
                <div class="order-summary">
                    <?php foreach ($cart_items as $item): 
                        $line_total = $item['productPrice'] * $item['quantity'];
                    ?>
                    <div class="item-row">
                        <span><?= htmlspecialchars($item['productName']) ?> × <?= $item['quantity'] ?></span>
                        <span>$<?= number_format($line_total, 2) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <hr>
                    <div class="item-row">
                        <span>Subtotal</span>
                        <strong>$<?= number_format($subtotal, 2) ?></strong>
                    </div>
                    <div class="item-row">
                        <span>Shipping</span>
                        <strong><?= $shipping == 0 ? 'Free' : '$' . number_format($shipping, 2) ?></strong>
                    </div>
                    <div class="item-row mt-3 fs-5">
                        <strong>Total</strong>
                        <strong class="text-success">$<?= number_format($grand_total, 2) ?></strong>
                    </div>
                </div>

                <button class="btn btn-place-order w-100 mt-4" id="placeOrderBtn" onclick="placeOrder()">
                    <i class="fas fa-lock me-2"></i> Place Order
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Payment selection
    document.querySelectorAll('.payment-option').forEach(el => {
        el.addEventListener('click', () => {
            document.querySelectorAll('.payment-option').forEach(e => e.classList.remove('active'));
            el.classList.add('active');
            document.getElementById('paymentMethod').value = el.dataset.method;
        });
    });

    function placeOrder() {
        const phone = document.getElementById('phone').value.trim();
        const address = document.getElementById('address').value.trim();
        const payment = document.getElementById('paymentMethod').value;
        const btn = document.getElementById('placeOrderBtn');

        if (!phone || !address) {
            Swal.fire('Error!', 'Please fill all required fields.', 'error');
            return;
        }

        if (!/^\+?\d{10,15}$/.test(phone.replace(/\s/g, ''))) {
            Swal.fire('Invalid!', 'Enter a valid phone number.', 'error');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

        const order = {
            order_id: 'ORD_' + Date.now().toString(36).toUpperCase(),
            customer_id: '<?= $customer_id ?>',
            customer_name: '<?= addslashes($customer_name) ?>',
            customer_email: '<?= addslashes($customer_email) ?>',
            phone: phone,
            shipping_address: address,
            payment_method: payment,
            items: <?= json_encode(array_values($cart_items)) ?>,
            subtotal: <?= $subtotal ?>,
            shipping: <?= $shipping ?>,
            total: <?= $grand_total ?>,
            status: 'pending'
        };

        fetch('checkout-process.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(order)
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                localStorage.removeItem('cart');
                Swal.fire({
                    icon: 'success',
                    title: 'Order Confirmed!',
                    html: `<p><strong>Order ID:</strong> ${data.order_id}</p><p>Status: <strong>PENDING</strong></p>`,
                    confirmButtonText: 'Track Order'
                }).then(() => {
                    window.location.href = 'my-orders.php';
                });
            } else {
                Swal.fire('Error!', data.message || 'Failed to place order.', 'error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-lock me-2"></i> Place Order';
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire('Error!', 'Network error. Try again.', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-lock me-2"></i> Place Order';
        });
    }
</script>
</body>
</html>