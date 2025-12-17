<?php
session_start();

// Store user info before destroying session (for goodbye message)
$user_name = $_SESSION['user_name'] ?? 'Guest';

// Destroy all session data
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logged Out - Velvet Vogue</title>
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
        
        .logout-container {
            width: 100%;
            max-width: 500px;
            text-align: center;
        }
        
        .logout-card {
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            border: 1px solid #e0e0e0;
            padding: 3rem 2rem;
        }
        
        .logout-icon {
            font-size: 4rem;
            color: #3498db;
            margin-bottom: 1.5rem;
        }
        
        .logout-title {
            color: #2c3e50;
            margin-bottom: 1rem;
            font-size: 1.8rem;
        }
        
        .logout-message {
            color: #666;
            margin-bottom: 2rem;
            font-size: 1.1rem;
            line-height: 1.6;
        }
        
        .user-name {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background: #2c3e50;
            color: white;
        }
        
        .btn-primary:hover {
            background: #34495e;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid #3498db;
            color: #3498db;
        }
        
        .btn-outline:hover {
            background: #3498db;
            color: white;
        }
        
        .countdown {
            margin-top: 2rem;
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .security-note {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid #3498db;
        }
        
        .security-note i {
            color: #3498db;
            margin-right: 0.5rem;
        }
        
        @media (max-width: 480px) {
            .logout-card {
                padding: 2rem 1.5rem;
            }
            
            .logout-title {
                font-size: 1.5rem;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="logout-container">
        <div class="logout-card">
            <!-- Logout Icon -->
            <div class="logout-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            
            <!-- Title -->
            <h1 class="logout-title">You've Been Logged Out</h1>
            
            <!-- Message -->
            <div class="logout-message">
                Goodbye, <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>!<br>
                You have been successfully signed out of your Velvet Vogue account.
            </div>
            
            <!-- Security Note -->
            <div class="security-note">
                <i class="fas fa-shield-alt"></i>
                <strong>Security Notice:</strong> For your safety, we've cleared your session data.
            </div>
            
            <!-- Action Buttons -->
            <div class="btn-group">
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Sign In Again
                </a>
                <a href="index.php" class="btn btn-outline">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            </div>
            
            <!-- Auto Redirect Countdown -->
            <div class="countdown" id="countdown">
                Redirecting to login page in <span id="countdown-number">5</span> seconds...
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto redirect countdown
            let countdown = 5;
            const countdownElement = document.getElementById('countdown-number');
            const countdownContainer = document.getElementById('countdown');
            
            const countdownInterval = setInterval(function() {
                countdown--;
                countdownElement.textContent = countdown;
                
                if (countdown <= 0) {
                    clearInterval(countdownInterval);
                    window.location.href = 'login.php';
                }
            }, 1000);
            
            // Cancel auto redirect if user interacts
            document.addEventListener('click', function() {
                clearInterval(countdownInterval);
                countdownContainer.innerHTML = '<i class="fas fa-info-circle"></i> Auto redirect cancelled. Click the buttons above to navigate.';
                countdownContainer.style.color = '#e74c3c';
            });
            
            // Keyboard shortcut to go back to login
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    window.location.href = 'login.php';
                }
                if (e.key === 'Escape') {
                    window.location.href = 'index.php';
                }
            });
        });
    </script>
</body>
</html>