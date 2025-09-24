<?php
if (!isLoggedIn() || !isAdmin()) {
    redirect('auth/login.php');
}

// Handle vendor approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_vendor'])) {
    $vendor_id = (int) $_POST['vendor_id'];
    $stmt = $pdo->prepare("UPDATE vendors SET status = 'approved' WHERE id = ?");
    if ($stmt->execute([$vendor_id])) {
        $success = "Vendor approved successfully!";
    }
}

// Handle vendor rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_vendor'])) {
    $vendor_id = (int) $_POST['vendor_id'];
    $stmt = $pdo->prepare("UPDATE vendors SET status = 'rejected' WHERE id = ?");
    if ($stmt->execute([$vendor_id])) {
        $success = "Vendor rejected!";
    }
}

// Get marketplace stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users");
$stmt->execute();
$total_users = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM vendors");
$stmt->execute();
$total_vendors = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM products");
$stmt->execute();
$total_products = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders");
$stmt->execute();
$total_orders = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT SUM(total_amount) FROM orders WHERE payment_status = 'completed'");
$stmt->execute();
$total_revenue = $stmt->fetchColumn() ?: 0;

// Get pending vendors
$stmt = $pdo->prepare("
    SELECT v.*, u.username, u.email 
    FROM vendors v 
    JOIN users u ON v.user_id = u.id 
    WHERE v.status = 'pending' 
    ORDER BY v.created_at DESC
");
$stmt->execute();
$pending_vendors = $stmt->fetchAll();

// Get recent orders
$stmt = $pdo->prepare("
    SELECT o.*, u.username 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 10
");
$stmt->execute();
$recent_orders = $stmt->fetchAll();
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <h1><i class="fas fa-cog"></i> Admin Dashboard</h1>
            
            <?php if (isset($success)): ?>
                <?php echo showAlert($success, 'success'); ?>
            <?php endif; ?>
            
            <!-- Stats Overview -->
            <div class="row mb-4">
                <div class="col-md-2">
                    <div class="card dashboard-stats">
                        <div class="card-body text-center">
                            <i class="fas fa-users fa-2x mb-2"></i>
                            <h3><?php echo $total_users; ?></h3>
                            <p class="mb-0">Total Users</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card vendor-stats">
                        <div class="card-body text-center">
                            <i class="fas fa-store fa-2x mb-2"></i>
                            <h3><?php echo $total_vendors; ?></h3>
                            <p class="mb-0">Vendors</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card dashboard-stats">
                        <div class="card-body text-center">
                            <i class="fas fa-box fa-2x mb-2"></i>
                            <h3><?php echo $total_products; ?></h3>
                            <p class="mb-0">Products</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card vendor-stats">
                        <div class="card-body text-center">
                            <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                            <h3><?php echo $total_orders; ?></h3>
                            <p class="mb-0">Orders</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card dashboard-stats">
                        <div class="card-body text-center">
                            <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                            <h3><?php echo formatCurrency($total_revenue); ?></h3>
                            <p class="mb-0">Total Revenue</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Pending Vendors -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-clock"></i> Pending Vendor Approvals</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($pending_vendors)): ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                    <p class="text-muted mb-0">No pending approvals</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($pending_vendors as $vendor): ?>
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($vendor['business_name']); ?></h6>
                                                <p class="text-muted mb-1">
                                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($vendor['username']); ?>
                                                    <i class="fas fa-envelope ms-2"></i> <?php echo htmlspecialchars($vendor['email']); ?>
                                                </p>
                                                <small class="text-muted">
                                                    Applied: <?php echo date('M j, Y', strtotime($vendor['created_at'])); ?>
                                                </small>
                                            </div>
                                            <div class="col-md-4 text-end">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="vendor_id" value="<?php echo $vendor['id']; ?>">
                                                    <button type="submit" name="approve_vendor" 
                                                            class="btn btn-success btn-sm me-1">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                </form>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="vendor_id" value="<?php echo $vendor['id']; ?>">
                                                    <button type="submit" name="reject_vendor" 
                                                            class="btn btn-danger btn-sm"
                                                            onclick="return confirm('Are you sure?')">
                                                        <i class="fas fa-times"></i> Reject
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                        
                                        <?php if ($vendor['description']): ?>
                                        <div class="mt-2">
                                            <small class="text-muted">Description:</small>
                                            <p class="small mb-0"><?php echo htmlspecialchars($vendor['description']); ?></p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Orders -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-shopping-bag"></i> Recent Orders</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_orders)): ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                    <p class="text-muted mb-0">No orders yet</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Order ID</th>
                                                <th>Customer</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_orders as $order): ?>
                                            <tr>
                                                <td>#<?php echo $order['id']; ?></td>
                                                <td><?php echo htmlspecialchars($order['username']); ?></td>
                                                <td><?php echo formatCurrency($order['total_amount']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $order['status'] === 'completed' ? 'success' : 
                                                            ($order['status'] === 'pending' ? 'warning' : 'secondary'); 
                                                    ?>">
                                                        <?php echo ucfirst($order['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M j', strtotime($order['created_at'])); ?></td>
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
            
            <!-- Quick Actions -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-tools"></i> Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <button class="btn btn-outline-primary w-100 mb-2" onclick="manageCategories()">
                                        <i class="fas fa-tags"></i><br>Manage Categories
                                    </button>
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-outline-info w-100 mb-2" onclick="viewAllVendors()">
                                        <i class="fas fa-store"></i><br>View All Vendors
                                    </button>
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-outline-success w-100 mb-2" onclick="viewAllOrders()">
                                        <i class="fas fa-list"></i><br>View All Orders
                                    </button>
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-outline-warning w-100 mb-2" onclick="generateReports()">
                                        <i class="fas fa-chart-bar"></i><br>Generate Reports
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function manageCategories() {
    alert('Category management coming soon!');
}

function viewAllVendors() {
    alert('Vendor management coming soon!');
}

function viewAllOrders() {
    alert('Order management coming soon!');
}

function generateReports() {
    alert('Report generation coming soon!');
}
</script>