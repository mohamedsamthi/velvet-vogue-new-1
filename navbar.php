<nav class="navbar sticky-top" style="background:var(--primary);box-shadow:0 4px 20px rgba(0,0,0,0.1);">
    <div class="container-fluid px-4">
        <a href="customer-dashboard.php" class="navbar-brand text-white fs-4 fw-bold d-flex align-items-center gap-2">
            Crown VELVET VOGUE
        </a>
        <form method="GET" action="customer-products.php" class="d-flex mx-auto" style="max-width:400px;">
            <input type="text" name="search" class="form-control rounded-pill-start" placeholder="Search...">
            <button class="btn btn-outline-light rounded-pill-end">Search</button>
        </form>
        <div class="d-flex gap-2">
            <a href="customer-categories.php" class="btn btn-outline-light">Categories</a>
            <a href="customer-products.php" class="btn btn-outline-light">Products</a>
            <a href="customer-products-sale.php" class="btn btn-danger">SALE</a>
            <a href="cart.php" class="btn btn-outline-light position-relative">Cart <span id="cartBadge" class="badge bg-danger" style="display:none;">0</span></a>
            <button class="btn btn-outline-light" onclick="openMessageModal()">Messages</button>
            <a href="logout.php" class="btn btn-danger">Logout</a>
        </div>
    </div>
</nav>