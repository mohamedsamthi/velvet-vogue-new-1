<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && $_SESSION['user_role'] === 'customer') {
    header('Location: customer-dashboard.php');
    exit;
}

$error = '';

// Only process if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // === SAFE INPUT HANDLING (NO WARNINGS) ===
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    // === VALIDATE INPUT ===
    if ($email && $password) {
        $customers_file = 'data/customers.json';

        // Create data folder if not exists
        if (!is_dir('data')) {
            mkdir('data', 0755, true);
        }

        if (file_exists($customers_file)) {
            $customers = json_decode(file_get_contents($customers_file), true) ?? [];

            foreach ($customers as $c) {
                if ($c['email'] === $email && password_verify($password, $c['password'])) {
                    // LOGIN SUCCESS
                    $_SESSION['logged_in'] = true;
                    $_SESSION['user_role'] = 'customer';
                    $_SESSION['user_id'] = $c['id'];
                    $_SESSION['user_name'] = $c['name'];
                    $_SESSION['user_email'] = $c['email'];
                    header('Location: customer-dashboard.php');
                    exit;
                }
            }
        }
        $error = 'Invalid email or password.';
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --light: #f8f9fa;
            --radius: 16px;
            --shadow: 0 8px 25px rgba(0,0,0,0.08);
        }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(to bottom, #f0f8ff, #f8f9fa);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .login-card {
            background: white;
            padding: 2.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            max-width: 420px;
            width: 100%;
        }
        .login-title {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary);
            text-align: center;
            margin-bottom: 0.5rem;
        }
        .form-control {
            border-radius: 12px;
            padding: 0.75rem 1rem;
            border: 1px solid #e2e8f0;
        }
        .btn-login {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.75rem;
            border-radius: 12px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            background: #1a252f;
            transform: translateY(-2px);
        }
        .links {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.9rem;
        }
        .links a {
            color: var(--secondary);
            text-decoration: none;
        }
        .links a:hover {
            text-decoration: underline;
        }
        .alert {
            border-radius: 12px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <h1 class="login-title">Welcome Back</h1>
        <p class="text-muted text-center mb-4">Log in to your Velvet Vogue account</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required placeholder="you@example.com">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-login">Login</button>
        </form>

        <div class="links">
            <a href="register.php">Create an account</a> | 
            <a href="forgot-password.php">Forgot password?</a>
        </div>
    </div>
</body>
</html>