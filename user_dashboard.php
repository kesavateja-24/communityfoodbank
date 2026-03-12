<?php
/**
 * User Dashboard
 * Main dashboard for regular users
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Require login
requireLogin();

// Redirect if admin (they have their own dashboard)
if (isAdmin()) {
    header('Location: ' . SITE_URL . '/admin/dashboard.php');
    exit();
}

global $db;
$user_id = $_SESSION['user_id'];

// Get user details
$user_query = "SELECT * FROM users WHERE id = :id";
$user_stmt = $db->prepare($user_query);
$user_stmt->execute([':id' => $user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Get request statistics
$stats_query = "SELECT 
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
                    COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
                    COUNT(CASE WHEN status = 'ready' THEN 1 END) as ready_count,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
                    COUNT(*) as total_requests
                FROM food_requests 
                WHERE user_id = :user_id";

$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute([':user_id' => $user_id]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent requests
$requests_query = "SELECT fr.*, 
                          COUNT(ri.id) as item_count 
                   FROM food_requests fr 
                   LEFT JOIN request_items ri ON fr.id = ri.request_id 
                   WHERE fr.user_id = :user_id 
                   GROUP BY fr.id 
                   ORDER BY fr.created_at DESC 
                   LIMIT 5";

$requests_stmt = $db->prepare($requests_query);
$requests_stmt->execute([':user_id' => $user_id]);
$recent_requests = $requests_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available food items
$food_query = "SELECT fi.*, c.name as category_name 
               FROM food_items fi 
               LEFT JOIN categories c ON fi.category_id = c.id 
               WHERE fi.status = 'available' AND fi.quantity > 0 
               ORDER BY fi.created_at DESC 
               LIMIT 8";

$food_stmt = $db->prepare($food_query);
$food_stmt->execute();
$available_food = $food_stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Dashboard';
include '../includes/header.php';
?>

<!-- Welcome Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="h3 mb-2">
                            <i class="fas fa-hand-holding-heart"></i> 
                            Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>!
                        </h1>
                        <p class="mb-0">Here's what's happening with your food assistance requests.</p>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-light text-dark p-2">
                            <i class="far fa-calendar-alt"></i> 
                            <?php echo date('l, F j, Y'); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Pending Requests
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $stats['pending_count'] ?? 0; ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-3">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Approved
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $stats['approved_count'] ?? 0; ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-3">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Ready for Pickup
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $stats['ready_count'] ?? 0; ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-box fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-3">
        <div class="card border-left-secondary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                            Total Requests
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $stats['total_requests'] ?? 0; ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-history fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Row -->
<div class="row">
    <!-- Recent Requests -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow">
            <div class="card-header bg-white py-3">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-history"></i> Recent Requests
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_requests)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                        <p class="text-muted">You haven't made any requests yet.</p>
                        <a href="new-request.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Make Your First Request
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Request #</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Pickup Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_requests as $request): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($request['request_number']); ?></strong>
                                        </td>
                                        <td><?php echo formatDate($request['created_at']); ?></td>
                                        <td><?php echo $request['item_count']; ?> items</td>
                                        <td>
                                            <?php 
                                            echo $request['pickup_date'] 
                                                ? formatDate($request['pickup_date']) 
                                                : 'Not scheduled';
                                            ?>
                                        </td>
                                        <td><?php echo getStatusBadge($request['status']); ?></td>
                                        <td>
                                            <a href="request-details.php?id=<?php echo $request['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <a href="request-history.php" class="btn btn-link">
                            View All Requests <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="col-lg-4 mb-4">
        <div class="card shadow">
            <div class="card-header bg-white py-3">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-bolt"></i> Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <a href="new-request.php" class="list-group-item list-group-item-action">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="fas fa-hand-holding-heart fa-2x text-primary"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Request Food</h6>
                                <small class="text-muted">Submit a new food assistance request</small>
                            </div>
                        </div>
                    </a>
                    
                    <a href="profile.php" class="list-group-item list-group-item-action">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="fas fa-user-circle fa-2x text-info"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Update Profile</h6>
                                <small class="text-muted">View and edit your profile information</small>
                            </div>
                        </div>
                    </a>
                    
                    <a href="request-history.php" class="list-group-item list-group-item-action">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="fas fa-history fa-2x text-success"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Request History</h6>
                                <small class="text-muted">View all your past requests</small>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Available Food Section -->
<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-white py-3">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-apple-alt"></i> Available Food This Week
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($available_food)): ?>
                    <p class="text-muted text-center py-3">No food items currently available.</p>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($available_food as $food): ?>
                            <div class="col-md-3 col-6 mb-3">
                                <div class="card h-100">
                                    <div class="card-body text-center">
                                        <i class="fas <?php 
                                            echo $food['category_id'] == 1 ? 'fa-carrot' : 
                                                ($food['category_id'] == 2 ? 'fa-apple-alt' : 
                                                ($food['category_id'] == 3 ? 'fa-mug-hot' : 
                                                ($food['category_id'] == 4 ? 'fa-bread-slice' : 
                                                ($food['category_id'] == 5 ? 'fa-drumstick-bite' : 'fa-can-food')))); 
                                        ?> fa-3x text-primary mb-2"></i>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($food['name']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo $food['quantity']; ?> <?php echo $food['unit']; ?> available
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="text-center mt-3">
                    <a href="new-request.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Make a Request
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>