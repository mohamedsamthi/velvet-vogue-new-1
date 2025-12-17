<?php
session_start();

// Redirect if already logged in as admin
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && $_SESSION['user_role'] === 'admin') {
    header('Location: admin.php');
    exit;
}

$error = '';

// Hardcoded Admin Credentials
$ADMIN_EMAIL = 'admin@velvetvogue.com';
$ADMIN_PASSWORD = 'admin123';

// Auto-create admin if not exists
$admin_file = 'data/admin.json';
if (!file_exists($admin_file)) {
    if (!is_dir('data')) mkdir('data', 0755, true);
    $admin_data = [
        'email' => $ADMIN_EMAIL,
        'password' => password_hash($ADMIN_PASSWORD, PASSWORD_DEFAULT),
        'role' => 'admin'
    ];
    file_put_contents($admin_file, json_encode($admin_data, JSON_PRETTY_PRINT));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if ($email && $password) {
        $admin_data = json_decode(file_get_contents($admin_file), true);

        if ($email === $admin_data['email'] && password_verify($password, $admin_data['password'])) {
            $_SESSION['logged_in'] = true;
            $_SESSION['user_role'] = 'admin';
            $_SESSION['user_email'] = $email;
            header('Location: admin.php');
            exit;
        } else {
            $error = 'Invalid admin credentials.';
        }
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
    <title>Admin Login - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #8e44ad;
            --secondary: #9b59b6;
            --dark: #2c3e50;
            --radius: 16px;
            --shadow: 0 8px 30px rgba(142, 68, 173, 0.2);
        }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #ffffffff, #8dd34bff);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .admin-card {
            background: white;
            padding: 2.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            max-width: 420px;
            width: 100%;
            position: relative;
            overflow: hidden;
        }
        .admin-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 6px;
            background: linear-gradient(90deg, #ffffffff, #3498db);
        }
        .admin-title {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary);
            text-align: center;
            margin-bottom: 0.5rem;
        }
        .admin-subtitle {
            color: #666;
            text-align: center;
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
        }
        .form-control {
            border-radius: 12px;
            padding: 0.75rem 1rem;
            border: 1px solid #e2e8f0;
        }
        .btn-admin {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.75rem;
            border-radius: 12px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
        }
        .btn-admin:hover {
            background: #732d91;
            transform: translateY(-2px);
        }
        .alert {
            border-radius: 12px;
            font-size: 0.9rem;
        }

        /* HIDDEN CREDENTIALS BOX */
        .credentials-box {
            background: white;
            border: 1px solid #ddd;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            color: #333;
            display: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .show-credentials {
            color: #0066cc;
            font-weight: 600;
            cursor: pointer;
            text-decoration: underline;
            font-size: 0.9rem;
        }
        .show-credentials:hover {
            color: #004499;
        }
        .back-link {
            color: #8e44ad;
            font-size: 0.9rem;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="admin-card">
        <h1 class="admin-title">Admin Login</h1>
        <p class="admin-subtitle">Velvet Vogue Management Panel</p>

       

        <!-- HIDDEN CREDENTIALS (WHITE BG) -->
        <div class="credentials-box" id="credentialsBox">
            <strong>Default Admin:</strong><br>
            <strong>Email:</strong> <code>admin@velvetvogue.com</code><br>
            <strong>Password:</strong> <code>admin123</code>
        </div>

        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="admin@velvetvogue.com" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" value="admin123" required>
            </div>
            <button type="submit" class="btn btn-admin">Login as Admin</button>
        </form>

        <!-- Back to Customer Login -->
        <div class="text-center mt-3">
            <a href="login.php" class="back-link">Customer Login</a>
        </div>
    </div>

    <!-- JS TO TOGGLE CREDENTIALS -->
    <script>
        function toggleCredentials() {
            const box = document.getElementById('credentialsBox');
            const link = document.querySelector('.show-credentials');
            if (box.style.display === 'none' || box.style.display === '') {
                box.style.display = 'block';
                link.textContent = 'Hide Credentials';
            } else {
                box.style.display = 'none';
                link.textContent = 'Show Login Credentials';
            }
        }
    </script>
</body>
</html>