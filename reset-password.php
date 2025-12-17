<?php
session_start();

// Check if user came from forgot password
if (!isset($_SESSION['reset_email'])) {
    header('Location: forgot-password.php');
    exit;
}

// Check if token is expired (1 hour)
if (time() > $_SESSION['reset_expiry']) {
    session_unset();
    session_destroy();
    header('Location: forgot-password.php?error=expired');
    exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($new_password) || empty($confirm_password)) {
        $error = 'Please fill in all fields!';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match!';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters long!';
    } else {
        // In real application, update password in database
        // For demo, we'll just show success message
        
        $success = 'Password reset successfully! You can now login with your new password.';
        
        // Clear reset session
        unset($_SESSION['reset_email']);
        unset($_SESSION['reset_token']);
        unset($_SESSION['reset_expiry']);
        
        header('refresh:3;url=login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .reset-container {
            width: 100%;
            max-width: 450px;
        }
        
        .reset-card {
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e0e0e0;
            overflow: hidden;
        }
        
        .reset-header {
            background: #ffffff;
            color: #333;
            padding: 30px 20px;
            text-align: center;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .brand-logo {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
            color: #2c3e50;
        }
        
        .brand-subtitle {
            color: #666;
            font-size: 14px;
        }
        
        .reset-body {
            padding: 30px 25px;
        }
        
        .user-email {
            background: #e8f4fd;
            border-radius: 6px;
            padding: 10px 15px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
            color: #2c3e50;
        }
        
        .form-control {
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 12px 15px;
            font-size: 14px;
            transition: all 0.3s ease;
            margin-bottom: 15px;
            width: 100%;
        }
        
        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.1);
            outline: none;
        }
        
        .btn-reset {
            background: #27ae60;
            border: none;
            padding: 12px;
            border-radius: 6px;
            font-weight: 600;
            color: white;
            width: 100%;
            font-size: 14px;
            transition: all 0.3s ease;
            margin: 10px 0;
            cursor: pointer;
        }
        
        .btn-reset:hover {
            background: #219653;
        }
        
        .input-icon {
            position: relative;
            width: 100%;
        }
        
        .input-icon i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 14px;
        }
        
        .input-icon .form-control {
            padding-left: 40px;
        }
        
        .password-strength {
            height: 4px;
            border-radius: 2px;
            margin: -10px 0 15px 0;
            background: #e9ecef;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
        }
        
        .strength-weak { background: #e74c3c; width: 33%; }
        .strength-medium { background: #f39c12; width: 66%; }
        .strength-strong { background: #27ae60; width: 100%; }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        
        .login-link p {
            color: #666;
            font-size: 13px;
            margin-bottom: 10px;
        }
        
        .btn-login {
            background: #ffffff;
            border: 1px solid #3498db;
            color: #3498db;
            padding: 8px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .btn-login:hover {
            background: #3498db;
            color: white;
        }
        
        .alert {
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 13px;
            border: 1px solid transparent;
        }
        
        .alert-success {
            background: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
        }
        
        .alert-danger {
            background: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
        }
        
        @media (max-width: 480px) {
            .reset-container {
                max-width: 100%;
            }
            
            .reset-body {
                padding: 20px 15px;
            }
            
            .reset-header {
                padding: 20px 15px;
            }
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-card">
            <!-- Header -->
            <div class="reset-header">
                <div class="brand-logo">
                    <i class="fas fa-crown"></i> VELVET VOGUE
                </div>
                <div class="brand-subtitle">Create New Password</div>
            </div>
            
            <!-- Reset Password Form -->
            <div class="reset-body">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                    <div class="text-center">
                        <p>Redirecting to login page...</p>
                    </div>
                <?php else: ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <!-- User Email Display -->
                <div class="user-email">
                    <i class="fas fa-user-circle"></i> 
                    Resetting password for: <?php echo $_SESSION['reset_email']; ?>
                </div>
                
                <form method="POST" action="reset-password.php" id="resetForm">
                    <!-- New Password -->
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control" name="new_password" 
                               placeholder="New password (min 6 characters)" id="newPassword" required minlength="6">
                    </div>
                    
                    <!-- Password Strength -->
                    <div class="password-strength">
                        <div class="strength-bar" id="passwordStrength"></div>
                    </div>
                    
                    <!-- Confirm Password -->
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control" name="confirm_password" 
                               placeholder="Confirm new password" id="confirmPassword" required minlength="6">
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="btn-reset">
                        <i class="fas fa-key"></i> Reset Password
                    </button>
                </form>
                
                <?php endif; ?>
                
                <!-- Login Link -->
                <div class="login-link">
                    <p>Remember your password?</p>
                    <a href="login.php" class="btn-login">
                        Back to Login
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const newPasswordInput = document.getElementById('newPassword');
            const confirmPasswordInput = document.getElementById('confirmPassword');
            const strengthBar = document.getElementById('passwordStrength');
            const form = document.getElementById('resetForm');
            
            if (newPasswordInput && strengthBar) {
                // Password strength indicator
                newPasswordInput.addEventListener('input', function() {
                    const password = this.value;
                    let strength = 0;
                    
                    if (password.length >= 6) strength += 1;
                    if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 1;
                    if (password.match(/\d/)) strength += 1;
                    if (password.match(/[^a-zA-Z\d]/)) strength += 1;
                    
                    strengthBar.className = 'strength-bar';
                    if (password.length > 0) {
                        if (strength <= 1) strengthBar.classList.add('strength-weak');
                        else if (strength <= 2) strengthBar.classList.add('strength-medium');
                        else strengthBar.classList.add('strength-strong');
                    }
                });
                
                // Password confirmation check
                confirmPasswordInput.addEventListener('input', function() {
                    if (this.value !== newPasswordInput.value) {
                        this.style.borderColor = '#e74c3c';
                    } else {
                        this.style.borderColor = '#27ae60';
                    }
                });
            }
            
            // Form submission
            if (form) {
                const submitBtn = form.querySelector('button[type="submit"]');
                
                form.addEventListener('submit', function() {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Resetting...';
                    submitBtn.disabled = true;
                });
            }
        });
    </script>
</body>
</html>