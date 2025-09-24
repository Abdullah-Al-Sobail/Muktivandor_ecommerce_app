<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isLoggedIn()) {
        $error = "You must be logged in to register as a vendor";
    } else {
        $business_name = sanitize($_POST['business_name']);
        $description = sanitize($_POST['description']);
        $address = sanitize($_POST['address']);
        $phone = sanitize($_POST['phone']);
        
        if (empty($business_name) || empty($description)) {
            $error = "Business name and description are required";
        } else {
            // Check if user is already a vendor
            $stmt = $pdo->prepare("SELECT id FROM vendors WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            if ($stmt->fetch()) {
                $error = "You are already registered as a vendor";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO vendors (user_id, business_name, description, address, phone) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                
                if ($stmt->execute([$_SESSION['user_id'], $business_name, $description, $address, $phone])) {
                    // Update user type
                    $stmt = $pdo->prepare("UPDATE users SET user_type = 'vendor' WHERE id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    $_SESSION['user_type'] = 'vendor';
                    
                    $success = "Vendor registration submitted! Your application is pending approval.";
                } else {
                    $error = "Registration failed. Please try again.";
                }
            }
        }
    }
}
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3>Become a Vendor</h3>
                    <p class="mb-0">Join our marketplace and start selling your products</p>
                </div>
                <div class="card-body">
                    <?php if (!isLoggedIn()): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            You need to <a href="auth/login.php">login</a> or 
                            <a href="auth/register.php">create an account</a> first to register as a vendor.
                        </div>
                    <?php else: ?>
                        <?php if (isset($error)): ?>
                            <?php echo showAlert($error, 'danger'); ?>
                        <?php endif; ?>
                        
                        <?php if (isset($success)): ?>
                            <?php echo showAlert($success, 'success'); ?>
                            <div class="text-center">
                                <a href="index.php?page=vendor-dashboard" class="btn btn-primary">Go to Dashboard</a>
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="business_name" class="form-label">Business Name *</label>
                                    <input type="text" class="form-control" id="business_name" 
                                           name="business_name" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Business Description *</label>
                                    <textarea class="form-control" id="description" name="description" 
                                              rows="4" required 
                                              placeholder="Describe your business and the products you sell..."></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="address" class="form-label">Business Address</label>
                                    <textarea class="form-control" id="address" name="address" 
                                              rows="3" placeholder="Your business address..."></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone">
                                </div>
                                
                                <div class="mb-3">
                                    <div class="bg-light p-3 rounded">
                                        <h6>Vendor Benefits:</h6>
                                        <ul class="mb-0">
                                            <li>Access to thousands of customers</li>
                                            <li>Easy product management dashboard</li>
                                            <li>Secure payment processing</li>
                                            <li>Order management system</li>
                                            <li>Sales analytics and reporting</li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="terms" required>
                                    <label class="form-check-label" for="terms">
                                        I agree to the vendor terms and conditions
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100">Submit Application</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>