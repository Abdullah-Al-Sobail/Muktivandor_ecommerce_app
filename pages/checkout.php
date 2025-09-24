<?php
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    redirect('index.php?page=cart');
}

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $shipping_address = sanitize($_POST['shipping_address']);
    
    if (empty($shipping_address)) {
        $error = "Shipping address is required";
    } else {
        // Calculate total and get cart items
        $cart_total = getCartTotal($pdo);
        $product_ids = array_keys($_SESSION['cart']);
        $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
        
        $stmt = $pdo->prepare("
            SELECT p.*, v.id as vendor_id, v.commission_rate 
            FROM products p 
            LEFT JOIN vendors v ON p.vendor_id = v.id 
            WHERE p.id IN ($placeholders)
        ");
        $stmt->execute($product_ids);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        try {
            $pdo->beginTransaction();
            
            // Create order
            $stmt = $pdo->prepare("
                INSERT INTO orders (user_id, total_amount, shipping_address, status, payment_status) 
                VALUES (?, ?, ?, 'pending', 'pending')
            ");
            $stmt->execute([$_SESSION['user_id'], $cart_total, $shipping_address]);
            $order_id = $pdo->lastInsertId();
            
            // Add order items
            foreach ($products as $product) {
                $quantity = $_SESSION['cart'][$product['id']];
                $item_total = $product['price'] * $quantity;
                $commission = calculateCommission($item_total, $product['commission_rate'] ?: 5);
                
                $stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, vendor_id, quantity, price, commission_amount) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$order_id, $product['id'], $product['vendor_id'], $quantity, $product['price'], $commission]);
                
                // Update product quantity
                $stmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
                $stmt->execute([$quantity, $product['id']]);
            }
            
            $pdo->commit();
            
            // Clear cart
            unset($_SESSION['cart']);
            
            // Simulate payment processing
            $stmt = $pdo->prepare("UPDATE orders SET status = 'completed', payment_status = 'completed' WHERE id = ?");
            $stmt->execute([$order_id]);
            
            $success = "Order placed successfully! Order ID: #$order_id";
            
        } catch (Exception $e) {
            $pdo->rollback();
            $error = "Failed to place order. Please try again.";
        }
    }
}

// Get cart items for display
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
            <h1>Checkout</h1>
            
            <?php if (isset($success)): ?>
                <div class="row">
                    <div class="col-md-8 mx-auto">
                        <?php echo showAlert($success, 'success'); ?>
                        <div class="text-center">
                            <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                            <h3>Thank you for your order!</h3>
                            <p>Your order has been placed successfully and will be processed shortly.</p>
                            <a href="index.php" class="btn btn-primary">Continue Shopping</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php if (isset($error)): ?>
                    <?php echo showAlert($error, 'danger'); ?>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5>Shipping Information</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label for="shipping_address" class="form-label">Shipping Address *</label>
                                        <textarea class="form-control" id="shipping_address" name="shipping_address" 
                                                  rows="4" required placeholder="Enter your complete shipping address..."></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="payment_method" class="form-label">Payment Method</label>
                                            <select class="form-select" id="payment_method" name="payment_method">
                                                <option value="credit_card">Credit Card</option>
                                                <option value="paypal">PayPal</option>
                                                <option value="bank_transfer">Bank Transfer</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="delivery_option" class="form-label">Delivery Option</label>
                                            <select class="form-select" id="delivery_option" name="delivery_option">
                                                <option value="standard">Standard Delivery (3-5 days)</option>
                                                <option value="express">Express Delivery (1-2 days)</option>
                                                <option value="overnight">Overnight Delivery</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i>
                                        <strong>Note:</strong> This is a demo checkout. No real payment will be processed.
                                    </div>
                                    
                                    <button type="submit" name="place_order" class="btn btn-success w-100">
                                        <i class="fas fa-credit-card"></i> Place Order - <?php echo formatCurrency($total); ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Order Summary</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($cart_items as $item): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($item['product']['name']); ?></h6>
                                        <small class="text-muted">
                                            Qty: <?php echo $item['quantity']; ?> × <?php echo formatCurrency($item['product']['price']); ?>
                                        </small>
                                    </div>
                                    <span><?php echo formatCurrency($item['subtotal']); ?></span>
                                </div>
                                <?php endforeach; ?>
                                
                                <hr>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Subtotal:</span>
                                    <span><?php echo formatCurrency($total); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Shipping:</span>
                                    <span class="text-success">Free</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Tax:</span>
                                    <span>$0.00</span>
                                </div>
                                
                                <hr>
                                
                                <div class="d-flex justify-content-between">
                                    <strong>Total:</strong>
                                    <strong><?php echo formatCurrency($total); ?></strong>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card mt-3">
                            <div class="card-body">
                                <h6><i class="fas fa-shield-alt text-success"></i> Secure Checkout</h6>
                                <p class="small text-muted mb-0">
                                    Your payment information is encrypted and secure. We never store your credit card details.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>