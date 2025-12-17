<?php
session_start();

// === ADMIN CHECK ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header('Location: admin-login.php');
    exit;
}

$products_file = 'data/products.json';
$upload_dir = 'uploads/products/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

// Load products
$products = file_exists($products_file) ? json_decode(file_get_contents($products_file), true) : [];
if (!is_array($products)) $products = [];

// Get product ID from URL
$edit_id = $_GET['id'] ?? null;
$product = null;
if ($edit_id !== null) {
    foreach ($products as $p) {
        if (($p['id'] ?? '') === $edit_id) {
            $product = $p;
            break;
        }
    }
}

// Handle form submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $sale_price = floatval($_POST['sale_price'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    $sizes = $_POST['sizes'] ?? [];
    $colors = $_POST['colors'] ?? [];
    $featured = isset($_POST['featured']) ? 1 : 0;
    $sale = isset($_POST['sale']) ? 1 : 0;
    $new_arrival = isset($_POST['new_arrival']) ? 1 : 0;
    $image = $product['image'] ?? 'default.jpg';

    // Validate sizes and colors
    $valid_sizes = ['S', 'M', 'L', 'XL'];
    $sizes = array_filter($sizes, fn($s) => in_array($s, $valid_sizes));
    $colors = array_filter($colors, fn($c) => preg_match('/^#[a-f0-9]{6}$/i', $c));

    // Image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $file = $_FILES['image'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed) && $file['size'] <= 5 * 1024 * 1024) {
            $filename = uniqid('prod_') . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                $image = $filename;
                if (!empty($product['image']) && $product['image'] !== 'default.jpg' && file_exists($upload_dir . $product['image'])) {
                    unlink($upload_dir . $product['image']);
                }
            }
        }
    }

    $new_product = [
        'id' => $edit_id ?? uniqid('prod_'),
        'name' => $name,
        'price' => $price,
        'sale_price' => $sale_price,
        'category' => $category,
        'description' => $description,
        'stock' => $stock,
        'sizes' => $sizes,
        'colors' => $colors,
        'image' => $image,
        'featured' => $featured,
        'sale' => $sale,
        'new_arrival' => $new_arrival,
        'added_date' => $edit_id ? ($product['added_date'] ?? date('c')) : date('c')
    ];

    if ($edit_id) {
        foreach ($products as &$p) {
            if ($p['id'] === $edit_id) {
                $p = $new_product;
                break;
            }
        }
        $message = "<div class='alert alert-success'>Product updated successfully!</div>";
    } else {
        $products[] = $new_product;
        $message = "<div class='alert alert-success'>Product added successfully!</div>";
    }

    file_put_contents($products_file, json_encode($products, JSON_PRETTY_PRINT));
    if (!$edit_id) {
        header("Location: admin-edit-product.php?id=" . $new_product['id']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_id ? 'Edit' : 'Add'; ?> Product - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1; --success: #10b981; --danger: #ef4444; --warning: #f59e0b;
            --dark: #1e293b; --light: #f8fafc; --border: #e2e8f0; --radius: 0.75rem;
        }
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; color: var(--dark); }
        .main-content { margin-left: 280px; padding: 2rem; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .page-title { font-size: 1.75rem; font-weight: 700; color: var(--dark); }
        .card { border-radius: var(--radius); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border: 1px solid var(--border); }
        .form-control, .form-select { border-radius: 0.5rem; }
        .btn-primary { background: var(--primary); border: none; }
        .btn-danger { background: var(--danger); border: none; }
        .image-upload {
            border: 2px dashed #ccc;
            border-radius: 1rem;
            padding: 2rem;
            text-align: center;
            background: #fafafa;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        .image-upload:hover { border-color: var(--primary); background: #f0f4ff; }
        .image-upload.dragover { border-color: var(--primary); background: #e0e7ff; }
        .image-preview {
            max-width: 100%; max-height: 200px; object-fit: contain; margin-top: 1rem; border-radius: 0.75rem;
        }
        .form-check-label small { display: block; color: #666; font-size: 0.8rem; }
        .sidebar {
            position: fixed; top: 0; left: 0; width: 280px; height: 100vh; background: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); z-index: 1000; border-right: 1px solid var(--border);
        }
        .sidebar-header { padding: 2rem; background: linear-gradient(135deg, var(--primary), #4f46e5); color: white; text-align: center; }
        .sidebar-header h3 { margin: 0; font-weight: 800; }
        .nav-link { padding: 0.875rem 1.5rem; color: #64748b; font-weight: 500; }
        .nav-link:hover, .nav-link.active { background: rgba(99,102,241,0.1); color: var(--primary); }
        .nav-link.active { font-weight: 600; }
        .color-swatch {
            width: 32px; height: 32px; border-radius: 50%; border: 2px solid #ddd; cursor: pointer; margin: 0 5px;
            display: inline-block; transition: transform 0.2s;
        }
        .color-swatch:hover { transform: scale(1.1); }
        .color-swatch.selected { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(99,102,241,0.3); }
        .size-badge {
            display: inline-block; padding: 0.35rem 0.75rem; margin: 0 0.25rem;
            background: #e2e8f0; color: #64748b; border-radius: 0.5rem; font-size: 0.875rem;
            cursor: pointer; transition: all 0.2s;
        }
        .size-badge.selected { background: var(--primary); color: white; }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3>Velvet Vogue</h3>
            <p>Admin Panel</p>
        </div>
        <div class="p-3">
            <a href="admin.php" class="nav-link"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
            <a href="admin-products.php" class="nav-link active"><i class="fas fa-box me-2"></i> Products</a>
            <a href="admin-orders.php" class="nav-link"><i class="fas fa-shopping-bag me-2"></i> Orders</a>
            <a href="admin-customers.php" class="nav-link"><i class="fas fa-users me-2"></i> Customers</a>
            <a href="admin-logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-edit me-2"></i>
                <?php echo $edit_id ? 'Edit Product' : 'Add New Product'; ?>
            </h1>
            <a href="admin-products.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Products
            </a>
        </div>

        <?php echo $message; ?>

        <div class="card">
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data" id="productForm">
                    <div class="row g-4">
                        <!-- Left: Form -->
                        <div class="col-lg-8">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Product Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                                    <select name="category" class="form-select" required>
                                        <option value="">Select Category</option>
                                        <option value="Men" <?php echo ($product['category'] ?? '') === 'Men' ? 'selected' : ''; ?>>Men</option>
                                        <option value="Women" <?php echo ($product['category'] ?? '') === 'Women' ? 'selected' : ''; ?>>Women</option>
                                        <option value="Kids" <?php echo ($product['category'] ?? '') === 'Kids' ? 'selected' : ''; ?>>Kids</option>
                                        <option value="Accessories" <?php echo ($product['category'] ?? '') === 'Accessories' ? 'selected' : ''; ?>>Accessories</option>
                                        <option value="Footwear" <?php echo ($product['category'] ?? '') === 'Footwear' ? 'selected' : ''; ?>>Footwear</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
                                <textarea name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Regular Price ($) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="price" class="form-control" value="<?php echo $product['price'] ?? '0.00'; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Sale Price ($) <small class="text-muted">(Optional)</small></label>
                                    <input type="number" step="0.01" name="sale_price" class="form-control" value="<?php echo $product['sale_price'] ?? '0.00'; ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Stock Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="stock" class="form-control" value="<?php echo $product['stock'] ?? '0'; ?>" required>
                            </div>

                            <!-- SIZES -->
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Available Sizes <span class="text-danger">*</span></label>
                                <div class="d-flex gap-2 flex-wrap">
                                    <?php foreach (['S', 'M', 'L', 'XL'] as $size): ?>
                                        <span class="size-badge <?php echo in_array($size, $product['sizes'] ?? []) ? 'selected' : ''; ?>" 
                                              onclick="toggleSize(this, '<?php echo $size; ?>')">
                                            <?php echo $size; ?>
                                        </span>
                                        <input type="hidden" name="sizes[]" value="<?php echo in_array($size, $product['sizes'] ?? []) ? $size : ''; ?>">
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- COLORS -->
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Available Colors</label>
                                <div class="d-flex align-items-center gap-3 flex-wrap">
                                    <div>
                                        <input type="color" id="colorPicker" class="form-control form-control-color" value="#ff0000">
                                        <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addColor()">Add Color</button>
                                    </div>
                                    <div id="colorContainer" class="d-flex gap-2 flex-wrap">
                                        <?php foreach ($product['colors'] ?? [] as $color): ?>
                                            <div class="color-swatch selected" style="background-color: <?php echo $color; ?>;" 
                                                 onclick="removeColor(this)" title="Click to remove">
                                                <input type="hidden" name="colors[]" value="<?php echo $color; ?>">
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- STATUS CHECKBOXES -->
                            <div class="row mt-4">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="featured" id="featured" 
                                               <?php echo (!empty($product['featured']) && $product['featured'] == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="featured">
                                            <i class="fas fa-star text-warning"></i> <strong>Mark as Featured</strong>
                                            <small>Product will appear in TRENDING NOW section</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="sale" id="sale" 
                                               <?php echo (!empty($product['sale']) && $product['sale'] == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="sale">
                                            <i class="fas fa-tag text-danger"></i> <strong>Mark as Sale Product</strong>
                                            <small>Will appear in SALE section</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="new_arrival" id="new_arrival" 
                                               <?php echo (!empty($product['new_arrival']) && $product['new_arrival'] == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="new_arrival">
                                            <i class="fas fa-sparkles text-info"></i> <strong>Mark as New Arrival</strong>
                                            <small>Will appear in NEW ARRIVALS section</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Image Upload -->
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold">Product Image</label>
                            <div class="image-upload" id="dropZone">
                                <input type="file" name="image" id="imageInput" accept="image/*" style="display: none;">
                                <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                                <p class="mb-1"><strong>Click to upload</strong></p>
                                <p class="text-muted small">JPG, PNG, GIF, WEBP (Max 5MB)</p>
                                <?php if (!empty($product['image']) && $product['image'] !== 'default.jpg'): ?>
                                    <img src="uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                                         class="image-preview" id="preview" alt="Preview">
                                <?php else: ?>
                                    <img class="image-preview" id="preview" src="" alt="Preview" style="display: none;">
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-save me-1"></i>
                            <?php echo $edit_id ? 'Update Product' : 'Add Product'; ?>
                        </button>
                        <?php if ($edit_id): ?>
                            <a href="admin-products.php?delete=<?php echo urlencode($edit_id); ?>" 
                               class="btn btn-danger px-4" 
                               onclick="return confirm('Delete this product permanently?')">
                                <i class="fas fa-trash me-1"></i> Delete
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- IMAGE UPLOAD & SIZE/COLOR JS -->
    <script>
        // Image Upload
        const dropZone = document.getElementById('dropZone');
        const imageInput = document.getElementById('imageInput');
        const preview = document.getElementById('preview');

        dropZone.addEventListener('click', () => imageInput.click());
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });
        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length) {
                imageInput.files = files;
                handleFile(files[0]);
            }
        });

        imageInput.addEventListener('change', () => {
            if (imageInput.files.length) {
                handleFile(imageInput.files[0]);
            }
        });

        function handleFile(file) {
            const reader = new FileReader();
            reader.onload = () => {
                preview.src = reader.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }

        // Size Toggle
        function toggleSize(el, size) {
            const input = el.nextElementSibling;
            if (el.classList.contains('selected')) {
                el.classList.remove('selected');
                input.value = '';
            } else {
                el.classList.add('selected');
                input.value = size;
            }
        }

        // Color Management
        function addColor() {
            const color = document.getElementById('colorPicker').value;
            const container = document.getElementById('colorContainer');
            const existing = Array.from(container.querySelectorAll('input')).map(i => i.value);
            if (existing.includes(color)) return;

            const swatch = document.createElement('div');
            swatch.className = 'color-swatch selected';
            swatch.style.backgroundColor = color;
            swatch.title = 'Click to remove';
            swatch.onclick = () => removeColor(swatch);

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'colors[]';
            input.value = color;

            swatch.appendChild(input);
            container.appendChild(swatch);
        }

        function removeColor(swatch) {
            swatch.remove();
        }
    </script>
</body>
</html>