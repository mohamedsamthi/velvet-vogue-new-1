<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
    <title>Order Success</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light text-center p-5">
    <div class="container">
        <h1 class="text-success mb-4">Order Placed Successfully!</h1>
        <p class="lead"><?= $_SESSION['success_message'] ?? 'Thank you for your order.' ?></p>
        <a href="products.php" class="btn btn-primary mt-3">Continue Shopping</a>
    </div>
</body>
</html>
<?php unset($_SESSION['success_message']); ?>