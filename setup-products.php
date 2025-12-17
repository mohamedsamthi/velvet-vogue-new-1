<?php
// setup-products.php
session_start();

// Check if user is admin (optional - remove this check if you want anyone to run it)
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // header('Location: login.php');
    // exit;
}

$page_title = "Setup Products JSON";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .setup-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .status-item {
            padding: 15px;
            border-left: 4px solid #28a745;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .status-item.error {
            border-left-color: #dc3545;
            background: #f8d7da;
        }
        .status-item.warning {
            border-left-color: #ffc107;
            background: #fff3cd;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="setup-card">
                    <div class="card-header">
                        <h2><i class="fas fa-crown me-2"></i>Velvet Vogue</h2>
                        <p class="mb-0">Products JSON System Setup</p>
                    </div>
                    <div class="card-body p-4">
                        <h4 class="mb-4">Setup Progress</h4>
                        
                        <?php
                        // Configuration
                        $data_dir = 'data';
                        $products_file = $data_dir . '/products.json';
                        $success = true;
                        $messages = [];

                        echo '<div class="mb-4">';

                        // Step 1: Create data directory
                        echo '<h5>Step 1: Creating Data Directory</h5>';
                        if (!is_dir($data_dir)) {
                            if (mkdir($data_dir, 0777, true)) {
                                echo '<div class="status-item">';
                                echo '<i class="fas fa-check-circle text-success me-2"></i>';
                                echo '✅ data directory created successfully!';
                                echo '</div>';
                                $messages[] = "Data directory created";
                            } else {
                                echo '<div class="status-item error">';
                                echo '<i class="fas fa-times-circle text-danger me-2"></i>';
                                echo '❌ Failed to create data directory!';
                                echo '</div>';
                                $messages[] = "Failed to create data directory";
                                $success = false;
                            }
                        } else {
                            echo '<div class="status-item">';
                            echo '<i class="fas fa-info-circle text-info me-2"></i>';
                            echo '✅ data directory already exists!';
                            echo '</div>';
                            $messages[] = "Data directory exists";
                        }

                        // Step 2: Create products.json file
                        echo '<h5 class="mt-4">Step 2: Creating Products JSON File</h5>';
                        if (!file_exists($products_file)) {
                            $initial_data = json_encode([], JSON_PRETTY_PRINT);
                            if (file_put_contents($products_file, $initial_data)) {
                                echo '<div class="status-item">';
                                echo '<i class="fas fa-check-circle text-success me-2"></i>';
                                echo '✅ products.json file created successfully!';
                                echo '</div>';
                                $messages[] = "Products JSON file created";
                            } else {
                                echo '<div class="status-item error">';
                                echo '<i class="fas fa-times-circle text-danger me-2"></i>';
                                echo '❌ Failed to create products.json file!';
                                echo '</div>';
                                $messages[] = "Failed to create products JSON file";
                                $success = false;
                            }
                        } else {
                            echo '<div class="status-item">';
                            echo '<i class="fas fa-info-circle text-info me-2"></i>';
                            echo '✅ products.json file already exists!';
                            echo '</div>';
                            $messages[] = "Products JSON file exists";
                        }

                        // Step 3: Check file permissions
                        echo '<h5 class="mt-4">Step 3: Checking File Permissions</h5>';
                        if (file_exists($products_file)) {
                            if (is_writable($products_file)) {
                                echo '<div class="status-item">';
                                echo '<i class="fas fa-check-circle text-success me-2"></i>';
                                echo '✅ products.json is writable!';
                                echo '</div>';
                                $messages[] = "File is writable";
                            } else {
                                echo '<div class="status-item warning">';
                                echo '<i class="fas fa-exclamation-triangle text-warning me-2"></i>';
                                echo '⚠️ products.json is not writable! Please check file permissions.';
                                echo '</div>';
                                $messages[] = "File is not writable";
                                $success = false;
                            }
                            
                            // Show file path
                            echo '<div class="status-item">';
                            echo '<i class="fas fa-folder me-2"></i>';
                            echo '<strong>File Location:</strong> ' . realpath($products_file);
                            echo '</div>';
                        }

                        echo '</div>';

                        // Final Result
                        if ($success) {
                            echo '<div class="alert alert-success">';
                            echo '<h4><i class="fas fa-party-horn me-2"></i>Setup Completed Successfully!</h4>';
                            echo '<p class="mb-2">Your products JSON system is ready to use.</p>';
                            echo '<small>You can now add products through the admin panel.</small>';
                            echo '</div>';
                            
                            echo '<div class="d-grid gap-2 d-md-flex justify-content-md-center mt-4">';
                            echo '<a href="admin-products.php" class="btn btn-success btn-lg me-md-3">';
                            echo '<i class="fas fa-box me-2"></i>Go to Products Management';
                            echo '</a>';
                            echo '<a href="customer-dashboard.php" class="btn btn-primary btn-lg">';
                            echo '<i class="fas fa-eye me-2"></i>View Customer Dashboard';
                            echo '</a>';
                            echo '</div>';
                        } else {
                            echo '<div class="alert alert-danger">';
                            echo '<h4><i class="fas fa-exclamation-triangle me-2"></i>Setup Failed!</h4>';
                            echo '<p>Please check file permissions and try again.</p>';
                            echo '</div>';
                            
                            echo '<div class="d-grid gap-2 d-md-flex justify-content-md-center mt-4">';
                            echo '<a href="setup-products.php" class="btn btn-warning btn-lg">';
                            echo '<i class="fas fa-redo me-2"></i>Try Again';
                            echo '</a>';
                            echo '</div>';
                        }

                        // Show current file content (if exists)
                        if (file_exists($products_file)) {
                            $current_content = file_get_contents($products_file);
                            $products_count = count(json_decode($current_content, true) ?? []);
                            
                            echo '<div class="mt-4">';
                            echo '<h5>Current Status</h5>';
                            echo '<div class="status-item">';
                            echo '<i class="fas fa-database me-2"></i>';
                            echo '<strong>Products in JSON:</strong> ' . $products_count . ' products';
                            echo '</div>';
                            
                            if ($products_count === 0) {
                                echo '<div class="alert alert-info mt-3">';
                                echo '<i class="fas fa-info-circle me-2"></i>';
                                echo 'No products found. You can add sample products below.';
                                echo '</div>';
                            }
                            echo '</div>';
                        }
                        ?>
                        
                        <!-- Add Sample Products Section -->
                        <div class="mt-5">
                            <div class="card">
                                <div class="card-header bg-warning text-dark">
                                    <h5 class="mb-0">
                                        <i class="fas fa-plus-circle me-2"></i>
                                        Add Sample Products
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <p>Add sample products to test your system:</p>
                                    <form method="POST" action="add-sample-products.php">
                                        <button type="submit" class="btn btn-warning btn-lg">
                                            <i class="fas fa-star me-2"></i>Add Sample Products
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>