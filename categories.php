<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Velvet Vogue</title>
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
            background-color: #f8f9fa;
            color: #333;
        }
        
        .navbar {
            background: #2c3e50;
            padding: 1rem 0;
        }
        
        .navbar-brand {
            color: white;
            font-weight: bold;
            font-size: 1.5rem;
        }
        
        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }
        
        .btn-back {
            background: transparent;
            border: 1px solid white;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .btn-back:hover {
            background: white;
            color: #2c3e50;
        }

        .categories-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .page-title {
            color: #2c3e50;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .page-subtitle {
            color: #666;
            font-size: 1.1rem;
        }
        
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .category-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 1px solid #e0e0e0;
        }
        
        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .category-image {
            height: 200px;
            background: linear-gradient(45deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            position: relative;
            overflow: hidden;
        }
        
        .category-content {
            padding: 1.5rem;
        }
        
        .category-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .category-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            line-height: 1.5;
        }
        
        .category-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e0e0e0;
        }
        
        .products-count {
            color: #3498db;
            font-weight: 600;
        }
        
        .btn-explore {
            background: #2c3e50;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .btn-explore:hover {
            background: #34495e;
            color: white;
        }
        
        .featured-section {
            margin-top: 4rem;
        }
        
        .section-title {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 2rem;
            font-size: 1.8rem;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .product-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        
        .product-icon {
            font-size: 2.5rem;
            color: #3498db;
            margin-bottom: 1rem;
        }
        
        .product-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .product-price {
            color: #e74c3c;
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        @media (max-width: 768px) {
            .categories-grid {
                grid-template-columns: 1fr;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
            
            .page-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation - Only VELVET VOGUE and Back Button -->
    <nav class="navbar">
        <div class="container">
            <div class="nav-container">
                <div class="navbar-brand">
                    <i class="fas fa-crown"></i> VELVET VOGUE
                </div>
                <a href="index.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
        </div>
    </nav>

    <div class="categories-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">🛍️ Our Categories</h1>
            <p class="page-subtitle">Discover our exclusive collection of premium fashion</p>
        </div>

        <!-- Categories Grid -->
        <div class="categories-grid">
            <!-- Men's Fashion -->
            <div class="category-card">
                <div class="category-image" style="background: linear-gradient(45deg, #3498db, #2980b9);">
                    <i class="fas fa-tshirt"></i>
                </div>
                <div class="category-content">
                    <h3 class="category-title">Men's Fashion</h3>
                    <p class="category-description">
                        Premium collection of men's clothing including shirts, trousers, 
                        formal wear, and casual outfits for every occasion.
                    </p>
                    <div class="category-stats">
                        <span class="products-count">🔄 150+ Products</span>
                        <a href="mens-fashion.php" class="btn-explore">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Women's Fashion -->
            <div class="category-card">
                <div class="category-image" style="background: linear-gradient(45deg, #e74c3c, #c0392b);">
                    <i class="fas fa-female"></i>
                </div>
                <div class="category-content">
                    <h3 class="category-title">Women's Fashion</h3>
                    <p class="category-description">
                        Elegant women's wear including dresses, tops, skirts, 
                        and ethnic wear for modern and traditional styles.
                    </p>
                    <div class="category-stats">
                        <span class="products-count">🔄 200+ Products</span>
                        <a href="womens-fashion.php" class="btn-explore">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Kids Fashion -->
            <div class="category-card">
                <div class="category-image" style="background: linear-gradient(45deg, #f39c12, #e67e22);">
                    <i class="fas fa-child"></i>
                </div>
                <div class="category-content">
                    <h3 class="category-title">Kids Fashion</h3>
                    <p class="category-description">
                        Adorable and comfortable clothing for kids of all ages. 
                        From infants to teenagers, we have it all.
                    </p>
                    <div class="category-stats">
                        <span class="products-count">🔄 80+ Products</span>
                        <a href="kids-fashion.php" class="btn-explore">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Accessories -->
            <div class="category-card">
                <div class="category-image" style="background: linear-gradient(45deg, #9b59b6, #8e44ad);">
                    <i class="fas fa-gem"></i>
                </div>
                <div class="category-content">
                    <h3 class="category-title">Accessories</h3>
                    <p class="category-description">
                        Complete your look with our premium accessories including 
                        jewelry, bags, watches, and fashion accessories.
                    </p>
                    <div class="category-stats">
                        <span class="products-count">🔄 120+ Products</span>
                        <a href="accessories.php" class="btn-explore">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Footwear -->
            <div class="category-card">
                <div class="category-image" style="background: linear-gradient(45deg, #27ae60, #219653);">
                    <i class="fas fa-shoe-prints"></i>
                </div>
                <div class="category-content">
                    <h3 class="category-title">Footwear</h3>
                    <p class="category-description">
                        Step out in style with our collection of premium footwear 
                        including sneakers, formal shoes, and casual footwear.
                    </p>
                    <div class="category-stats">
                        <span class="products-count">🔄 90+ Products</span>
                        <a href="footwear.php" class="btn-explore">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Ethnic Wear -->
            <div class="category-card">
                <div class="category-image" style="background: linear-gradient(45deg, #e67e22, #d35400);">
                    <i class="fas fa-palette"></i>
                </div>
                <div class="category-content">
                    <h3 class="category-title">Ethnic Wear</h3>
                    <p class="category-description">
                        Traditional and ethnic clothing including sarees, kurta sets, 
                        lehengas, and sherwanis for special occasions.
                    </p>
                    <div class="category-stats">
                        <span class="products-count">🔄 110+ Products</span>
                        <a href="ethnic-wear.php" class="btn-explore">
                            Explore <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Featured Products Section -->
        <div class="featured-section">
            <h2 class="section-title">⭐ Featured Products</h2>
            <div class="products-grid">
                <div class="product-card">
                    <div class="product-icon">
                        <i class="fas fa-tshirt"></i>
                    </div>
                    <h4 class="product-name">Premium Cotton T-Shirt</h4>
                    <div class="product-price">₹1,299</div>
                </div>
                
                <div class="product-card">
                    <div class="product-icon">
                        <i class="fas fa-vest"></i>
                    </div>
                    <h4 class="product-name">Designer Jeans</h4>
                    <div class="product-price">₹2,599</div>
                </div>
                
                <div class="product-card">
                    <div class="product-icon">
                        <i class="fas fa-shoe-prints"></i>
                    </div>
                    <h4 class="product-name">Casual Sneakers</h4>
                    <div class="product-price">₹3,499</div>
                </div>
                
                <div class="product-card">
                    <div class="product-icon">
                        <i class="fas fa-gem"></i>
                    </div>
                    <h4 class="product-name">Silver Necklace</h4>
                    <div class="product-price">₹1,899</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.category-card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.style.animation = 'fadeInUp 0.6s ease-out';
            });
            
            const style = document.createElement('style');
            style.textContent = `
                @keyframes fadeInUp {
                    from {
                        opacity: 0;
                        transform: translateY(30px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>