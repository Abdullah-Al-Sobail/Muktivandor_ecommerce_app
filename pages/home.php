<?php
// Get featured products
$stmt = $pdo->prepare("
    SELECT p.*, v.business_name as vendor_name, c.name as category_name 
    FROM products p 
    LEFT JOIN vendors v ON p.vendor_id = v.id 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'active' 
    ORDER BY p.created_at DESC 
    LIMIT 8
");
$stmt->execute();
$featured_products = $stmt->fetchAll();

// Get categories
$stmt = $pdo->prepare("SELECT * FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();
?>

<div class="hero-section bg-primary text-white py-5 mb-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold">Welcome to MultiVendor Marketplace</h1>
                <p class="lead">Discover amazing products from trusted vendors worldwide</p>
                <a href="index.php?page=products" class="btn btn-light btn-lg">Shop Now</a>
            </div>
            <div class="col-lg-6">
                <div class="d-flex justify-content-center">
                    <i class="fas fa-store display-1"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="text-center mb-4">Shop by Category</h2>
            <div class="row">
                <?php foreach ($categories as $category): ?>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <a href="index.php?page=products&category=<?php echo $category['id']; ?>" 
                       class="text-decoration-none">
                        <div class="card text-center h-100">
                            <div class="card-body">
                                <i class="fas fa-tag fa-2x text-primary mb-2"></i>
                                <h6 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h6>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <h2 class="text-center mb-4">Featured Products</h2>
            <div class="row">
                <?php if (empty($featured_products)): ?>
                <div class="col-12 text-center">
                    <p class="text-muted">No products available yet. <a href="index.php?page=vendor-register">Become a vendor</a> to start selling!</p>
                </div>
                <?php else: ?>
                    <?php foreach ($featured_products as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="card h-100">
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                <?php if ($product['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                         class="img-fluid" style="max-height: 180px;">
                                <?php else: ?>
                                    <i class="fas fa-image fa-3x text-muted"></i>
                                <?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="card-text flex-grow-1"><?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>...</p>
                                <div class="mt-auto">
                                    <p class="text-muted mb-1">by <?php echo htmlspecialchars($product['vendor_name'] ?: 'Unknown Vendor'); ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="h5 text-primary mb-0"><?php echo formatCurrency($product['price']); ?></span>
                                        <button class="btn btn-primary btn-sm add-to-cart" 
                                                data-product-id="<?php echo $product['id']; ?>">
                                            <i class="fas fa-cart-plus"></i> Add to Cart
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="row mt-5">
        <div class="col-12">
            <div class="text-center bg-light p-5 rounded">
                <h3>Want to start selling?</h3>
                <p class="lead">Join our marketplace and reach thousands of customers</p>
                <a href="index.php?page=vendor-register" class="btn btn-primary btn-lg">Become a Vendor</a>
            </div>
        </div>
    </div>
</div>