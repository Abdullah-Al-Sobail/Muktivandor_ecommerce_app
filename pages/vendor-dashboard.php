<?php
if (!isLoggedIn() || !isVendor()) {
    redirect('auth/login.php');
}

// Get vendor info
$stmt = $pdo->prepare("SELECT * FROM vendors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$vendor = $stmt->fetch();

if (!$vendor) {
    redirect('index.php?page=vendor-register');
}

// Handle product addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = (float) $_POST['price'];
    $quantity = (int) $_POST['quantity'];
    $category_id = (int) $_POST['category_id'];
    $image_url = sanitize($_POST['image_url']);
    
    if (!empty($name) && $price > 0) {
        $sku = generateSKU();
        $stmt = $pdo->prepare("
            INSERT INTO products (vendor_id, category_id, name, description, price, quantity, sku, image_url) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$vendor['id'], $category_id, $name, $description, $price, $quantity, $sku, $image_url])) {
            $success = "Product added successfully!";
        } else {
            $error = "Failed to add product.";
        }
    }
}

// Get vendor products
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.vendor_id = ? 
    ORDER BY p.created_at DESC
");
$stmt->execute([$vendor['id']]);
$products = $stmt->fetchAll();

// Get vendor stats
$stmt = $pdo->prepare("SELECT COUNT(*) as total_products FROM products WHERE vendor_id = ?");
$stmt->execute([$vendor['id']]);
$total_products = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) as total_orders 
    FROM order_items oi 
    JOIN orders o ON oi.order_id = o.id 
    WHERE oi.vendor_id = ? AND o.status != 'cancelled'
");
$stmt->execute([$vendor['id']]);
$total_orders = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT SUM(oi.price * oi.quantity) as total_sales 
    FROM order_items oi 
    JOIN orders o ON oi.order_id = o.id 
    WHERE oi.vendor_id = ? AND o.payment_status = 'completed'
");
$stmt->execute([$vendor['id']]);
$total_sales = $stmt->fetchColumn() ?: 0;

// Get categories for dropdown
$stmt = $pdo->prepare("SELECT * FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Vendor Dashboard</h1>
                <span class="badge bg-<?php echo $vendor['status'] === 'approved' ? 'success' : 'warning'; ?> fs-6">
                    Status: <?php echo ucfirst($vendor['status']); ?>
                </span>
            </div>
            
            <?php if (isset($success)): ?>
                <?php echo showAlert($success, 'success'); ?>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <?php echo showAlert($error, 'danger'); ?>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card dashboard-stats">
                        <div class="card-body text-center">
                            <i class="fas fa-box fa-2x mb-2"></i>
                            <h3><?php echo $total_products; ?></h3>
                            <p class="mb-0">Total Products</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card vendor-stats">
                        <div class="card-body text-center">
                            <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                            <h3><?php echo $total_orders; ?></h3>
                            <p class="mb-0">Total Orders</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card dashboard-stats">
                        <div class="card-body text-center">
                            <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                            <h3><?php echo formatCurrency($total_sales); ?></h3>
                            <p class="mb-0">Total Sales</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card vendor-stats">
                        <div class="card-body text-center">
                            <i class="fas fa-percentage fa-2x mb-2"></i>
                            <h3><?php echo $vendor['commission_rate']; ?>%</h3>
                            <p class="mb-0">Commission Rate</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Add Product Form -->
            <div class="row">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-plus"></i> Add New Product</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Product Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Category *</label>
                                    <select class="form-select" id="category_id" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>">
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="price" class="form-label">Price *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="price" name="price" 
                                               step="0.01" min="0" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="quantity" class="form-label">Quantity *</label>
                                    <input type="number" class="form-control" id="quantity" name="quantity" 
                                           min="0" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="image_url" class="form-label">Image URL</label>
                                    <input type="url" class="form-control" id="image_url" name="image_url"
                                           placeholder="https://example.com/image.jpg">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" 
                                              rows="3" placeholder="Product description..."></textarea>
                                </div>
                                
                                <button type="submit" name="add_product" class="btn btn-primary w-100">
                                    <i class="fas fa-plus"></i> Add Product
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Product List -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-list"></i> Your Products</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($products)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No products yet</h5>
                                    <p>Start by adding your first product!</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Category</th>
                                                <th>Price</th>
                                                <th>Stock</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($products as $product): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="me-3">
                                                            <?php if ($product['image_url']): ?>
                                                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                                                     class="rounded" style="width: 40px; height: 40px; object-fit: cover;">
                                                            <?php else: ?>
                                                                <div class="bg-light rounded d-flex align-items-center justify-content-center" 
                                                                     style="width: 40px; height: 40px;">
                                                                    <i class="fas fa-image text-muted"></i>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-0"><?php echo htmlspecialchars($product['name']); ?></h6>
                                                            <small class="text-muted">SKU: <?php echo htmlspecialchars($product['sku']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                                <td><?php echo formatCurrency($product['price']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $product['quantity'] > 0 ? 'success' : 'danger'; ?>">
                                                        <?php echo $product['quantity']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo $product['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                        <?php echo ucfirst($product['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button class="btn btn-outline-primary" 
                                                                onclick="editProduct(<?php echo $product['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-outline-danger" 
                                                                onclick="deleteProduct(<?php echo $product['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function editProduct(id) {
    // TODO: Implement edit functionality
    alert('Edit functionality coming soon!');
}

function deleteProduct(id) {
    if (confirm('Are you sure you want to delete this product?')) {
        // TODO: Implement delete functionality
        alert('Delete functionality coming soon!');
    }
}
</script>