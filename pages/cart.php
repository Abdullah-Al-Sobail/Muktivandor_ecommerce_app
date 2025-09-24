<?php
$cart_items = [];
$total = 0;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    $product_ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
    
    $stmt = $pdo->prepare("
        SELECT p.*, v.business_name as vendor_name 
        FROM products p 
        LEFT JOIN vendors v ON p.vendor_id = v.id 
        WHERE p.id IN ($placeholders)
    ");
    $stmt->execute($product_ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($products as $product) {
        $quantity = $_SESSION['cart'][$product['id']];
        $subtotal = $product['price'] * $quantity;
        $total += $subtotal;
        
        $cart_items[] = [
            'product' => $product,
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
    }
}
?>

<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <h1>Shopping Cart</h1>
            
            <?php if (empty($cart_items)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                    <h3 class="text-muted">Your cart is empty</h3>
                    <p>Start shopping to add items to your cart.</p>
                    <a href="index.php?page=products" class="btn btn-primary">Continue Shopping</a>
                </div>
            <?php else: ?>
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-body">
                                <?php foreach ($cart_items as $item): ?>
                                <div class="row align-items-center border-bottom py-3">
                                    <div class="col-md-2">
                                        <div class="bg-light d-flex align-items-center justify-content-center" 
                                             style="height: 80px; width: 80px;">
                                            <?php if ($item['product']['image_url']): ?>
                                                <img src="<?php echo htmlspecialchars($item['product']['image_url']); ?>" 
                                                     alt="<?php echo htmlspecialchars($item['product']['name']); ?>" 
                                                     class="img-fluid" style="max-height: 70px;">
                                            <?php else: ?>
                                                <i class="fas fa-image text-muted"></i>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <h6><?php echo htmlspecialchars($item['product']['name']); ?></h6>
                                        <p class="text-muted mb-0">
                                            by <?php echo htmlspecialchars($item['product']['vendor_name']); ?>
                                        </p>
                                        <small class="text-primary"><?php echo formatCurrency($item['product']['price']); ?></small>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="input-group">
                                            <input type="number" class="form-control update-quantity" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   min="0" max="<?php echo $item['product']['quantity']; ?>"
                                                   data-product-id="<?php echo $item['product']['id']; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <strong><?php echo formatCurrency($item['subtotal']); ?></strong>
                                    </div>
                                    <div class="col-md-1">
                                        <button class="btn btn-sm btn-outline-danger remove-from-cart" 
                                                data-product-id="<?php echo $item['product']['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Order Summary</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Subtotal:</span>
                                    <span class="cart-total"><?php echo formatCurrency($total); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Shipping:</span>
                                    <span>Free</span>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between mb-3">
                                    <strong>Total:</strong>
                                    <strong class="cart-total"><?php echo formatCurrency($total); ?></strong>
                                </div>
                                
                                <?php if (isLoggedIn()): ?>
                                    <a href="index.php?page=checkout" class="btn btn-primary w-100 mb-2">
                                        Proceed to Checkout
                                    </a>
                                <?php else: ?>
                                    <a href="auth/login.php" class="btn btn-primary w-100 mb-2">
                                        Login to Checkout
                                    </a>
                                <?php endif; ?>
                                
                                <a href="index.php?page=products" class="btn btn-outline-secondary w-100">
                                    Continue Shopping
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>