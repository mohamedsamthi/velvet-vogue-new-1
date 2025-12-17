<?php
session_start();

// === CUSTOMER LOGIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'customer') {
    header('Location: login.php');
    exit;
}

$customer_id = $_SESSION['user_id'] ?? '';
if (!$customer_id) {
    header('Location: login.php');
    exit;
}

// === LOAD CUSTOMERS ===
$customers_file = __DIR__ . '/data/customers.json';
$customers = file_exists($customers_file) ? json_decode(file_get_contents($customers_file), true) ?? [] : [];

$customer = null;
foreach ($customers as $c) {
    if ($c['id'] === $customer_id) {
        $customer = $c;
        break;
    }
}
if (!$customer) {
    header('Location: login.php');
    exit;
}

// === HANDLE FORM SUBMISSIONS ===
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // === AVATAR UPLOAD ===
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
        $file = $_FILES['avatar'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($ext, $allowed) && $file['size'] <= 2 * 1024 * 1024) {
            $upload_dir = __DIR__ . '/uploads/avatars/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $filename = $customer_id . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                $customer['avatar'] = $filename;
                foreach ($customers as &$c) {
                    if ($c['id'] === $customer_id) {
                        $c = $customer;
                        break;
                    }
                }
                file_put_contents($customers_file, json_encode($customers, JSON_PRETTY_PRINT));
                $message = 'Avatar updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Failed to upload avatar.';
                $message_type = 'danger';
            }
        } else {
            $message = 'Invalid file! JPG/PNG/GIF, max 2MB.';
            $message_type = 'danger';
        }
    }

    // === UPDATE PROFILE ===
    elseif (isset($_POST['update_profile'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (!$name || !$email) {
            $message = 'Name and Email are required!';
            $message_type = 'danger';
        } else {
            $customer['name'] = $name;
            $customer['email'] = $email;
            $customer['phone'] = $phone;
            $customer['address'] = $address;

            foreach ($customers as &$c) {
                if ($c['id'] === $customer_id) {
                    $c = $customer;
                    break;
                }
            }

            if (file_put_contents($customers_file, json_encode($customers, JSON_PRETTY_PRINT))) {
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $message = 'Profile updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Failed to save profile.';
                $message_type = 'danger';
            }
        }
    }

    // === CHANGE PASSWORD ===
    elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($current !== ($customer['password'] ?? '')) {
            $message = 'Current password is incorrect!';
            $message_type = 'danger';
        } elseif ($new !== $confirm) {
            $message = 'New passwords do not match!';
            $message_type = 'danger';
        } elseif (strlen($new) < 6) {
            $message = 'New password must be at least 6 characters!';
            $message_type = 'danger';
        } else {
            $customer['password'] = $new;
            foreach ($customers as &$c) {
                if ($c['id'] === $customer_id) {
                    $c = $customer;
                    break;
                }
            }
            if (file_put_contents($customers_file, json_encode($customers, JSON_PRETTY_PRINT))) {
                $message = 'Password changed successfully!';
                $message_type = 'success';
            } else {
                $message = 'Failed to change password.';
                $message_type = 'danger';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Velvet Vogue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary: #6f42c1; --success: #10b981; --warning: #f59e0b; --danger: #ef4444; --info: #3b82f6;
            --light: #f8fafc; --dark: #1e293b; --card: #ffffff; --border: #e2e8f0; --radius: 1rem;
            --bg-gradient: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: var(--bg-gradient); min-height: 100vh; }

        /* NAVBAR */
        .navbar {
            background: linear-gradient(135deg, #6f42c1, #5b21b6);
            padding: 1rem 0; box-shadow: 0 10px 30px rgba(111,66,193,0.2);
            position: sticky; top: 0; z-index: 1050;
        }
        .nav-container {
            max-width: 1400px; margin: 0 auto; padding: 0 1.5rem;
            display: flex; align-items: center; justify-content: space-between;
        }
        .navbar-brand {
            color: white !important; font-weight: 800; font-size: 1.8rem;
            display: flex; align-items: center; gap: 0.5rem; text-decoration: none;
        }
        .navbar-brand i { color: #fbbf24; }
        .btn-back {
            background: rgba(255,255,255,0.2); border: 2px solid rgba(255,255,255,0.3);
            color: white; padding: 0.6rem 1.3rem; border-radius: 50px; font-weight: 600;
            text-decoration: none; transition: all 0.3s;
        }
        .btn-back:hover { background: white; color: var(--primary); }

        /* MAIN */
        .main-container { max-width: 900px; margin: 2rem auto; padding: 0 1.5rem; }
        .profile-card {
            background: var(--card); border-radius: var(--radius);
            box-shadow: 0 10px 30px rgba(0,0,0,0.08); padding: 2rem; border: 1px solid var(--border);
        }
        .avatar-section { text-align: center; margin-bottom: 2rem; position: relative; }
        .avatar-img {
            width: 140px; height: 140px; border-radius: 50%; object-fit: cover;
            border: 5px solid var(--border); box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        .upload-btn {
            position: absolute; bottom: 10px; right: 35%; background: var(--primary);
            color: white; width: 40px; height: 40px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        .upload-btn:hover { background: #5b21b6; }
        .section-title {
            font-size: 1.5rem; font-weight: 700; color: var(--primary);
            margin: 2rem 0 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid var(--border);
        }
        .form-label { font-weight: 600; color: var(--dark); }
        .form-control {
            border: 2px solid var(--border); border-radius: 12px; padding: 0.75rem 1rem;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: var(--primary); box-shadow: 0 0 0 0.2rem rgba(111,66,193,0.25);
        }
        .btn-save {
            background: var(--success); color: white; padding: 0.75rem 2rem;
            border-radius: 12px; font-weight: 600; transition: all 0.3s;
        }
        .btn-save:hover { background: #059669; transform: translateY(-2px); }

        @media (max-width: 768px) {
            .main-container { padding: 0 1rem; margin: 1.5rem auto; }
            .upload-btn { right: 30%; }
            .btn-back { font-size: 0.9rem; padding: 0.5rem 1rem; }
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="customer-dashboard.php" class="navbar-brand">
                <i class="fas fa-crown"></i> VELVET VOGUE
            </a>
            <a href="customer-dashboard.php" class="btn-back">
                <i class="fas fa-arrow-left me-2"></i> Dashboard
            </a>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <div class="main-container">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show mt-3">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="profile-card">
            <!-- AVATAR -->
            <div class="avatar-section">
                <img src="uploads/avatars/<?php echo htmlspecialchars($customer['avatar'] ?? 'default.jpg'); ?>" 
                     alt="Avatar" class="avatar-img" id="avatarPreview">
                <form method="POST" enctype="multipart/form-data" id="avatarForm">
                    <label class="upload-btn" title="Change Avatar">
                        <i class="fas fa-camera"></i>
                        <input type="file" name="avatar" accept="image/*" onchange="uploadAvatar(this)" style="display:none;">
                    </label>
                </form>
                <h4 class="mt-3"><?php echo htmlspecialchars($customer['name']); ?></h4>
                <p class="text-muted"><?php echo htmlspecialchars($customer['email']); ?></p>
            </div>

            <!-- PROFILE FORM -->
            <form method="POST">
                <div class="section-title">Personal Information</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($customer['name']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Customer ID</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($customer['id']); ?>" disabled>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Shipping Address</label>
                        <textarea class="form-control" name="address" rows="3"><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" name="update_profile" class="btn btn-save">
                            <i class="fas fa-save me-2"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>

            <hr class="my-4">

            <!-- CHANGE PASSWORD -->
            <form method="POST">
                <div class="section-title">Change Password</div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Current Password</label>
                        <input type="password" class="form-control" name="current_password" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">New Password</label>
                        <input type="password" class="form-control" name="new_password" required minlength="6">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" name="confirm_password" required minlength="6">
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" name="change_password" class="btn btn-warning">
                            <i class="fas fa-key me-2"></i> Change Password
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function uploadAvatar(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('avatarPreview').src = e.target.result;
                };
                reader.readAsDataURL(file);

                const formData = new FormData();
                formData.append('avatar', file);

                fetch('', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(() => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'Avatar updated successfully!',
                        timer: 2000,
                        showConfirmButton: false
                    });
                })
                .catch(() => {
                    Swal.fire('Error', 'Failed to upload avatar.', 'error');
                });
            }
        }
    </script>
</body>
</html>