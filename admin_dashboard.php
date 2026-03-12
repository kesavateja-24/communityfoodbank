<?php
/**
 * Admin Dashboard
 * Main dashboard for administrators
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Require admin access
requireAdmin();

global $db;

// Get statistics
$stats = [];

// Total users
$users_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as regular_users,
                    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins
                FROM users";
$users_stmt = $db->query($users_query);
$stats['users'] = $users_stmt->fetch(PDO::FETCH_ASSOC);

// Total requests by status
$requests_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) as ready,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                  FROM food_requests";
$requests_stmt = $db->query($requests_query);
$stats['requests'] = $requests_stmt->fetch(PDO::FETCH_ASSOC);

// Food inventory stats
$food_query = "SELECT 
                    COUNT(*) as total_items,
                    SUM(quantity) as total_quantity,
                    SUM(CASE WHEN quantity <= 10 THEN 1 ELSE 0 END) as low_stock
               FROM food_items";
$food_stmt = $db->query($food_query);
$stats['food'] = $food_stmt->fetch(PDO::FETCH_ASSOC);

// Recent requests
$recent_query = "SELECT fr.*, u.first_name, u.last_name, u.email,
                        COUNT(ri.id) as item_count
                 FROM food_requests fr
                 JOIN users u ON fr.user_id = u.id
                 LEFT JOIN request_items ri ON fr.id = ri.request_id
                 GROUP BY fr.id
                 ORDER BY fr.created_at DESC
                 LIMIT 10";
$recent_requests = $db->query($recent_query)->fetchAll(PDO::FETCH_ASSOC);

// Recent users
$recent_users = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Low stock items
$low_stock_query = "SELECT * FROM food_items WHERE quantity <= 10 ORDER BY quantity ASC LIMIT 5";
$low_stock = $db->query($low_stock_query)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Admin Dashboard';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h1 class="h3 mb-2">
                    <i class="fas fa-tachometer-alt"></i> Admin Dashboard
                </h1>
                <p class="mb-0">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! Here's what's happening in your food bank.</p>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Users
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $stats['users']['total']; ?>
                        </div>
                        <small class="text-muted">
                            <?php echo $stats['users']['regular_users']; ?> regular · 
                            <?php echo $stats['users']['admins']; ?> admins
                        </small>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-users fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Total Requests
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $stats['requests']['total']; ?>
                        </div>
                        <small class="text-muted">
                            <?php echo $stats['requests']['pending']; ?> pending
                        </small>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Food Items
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $stats['food']['total_items']; ?>
                        </div>
                        <small class="text-muted">
                            <?php echo $stats['food']['total_quantity']; ?> total units
                        </small>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-apple-alt fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Low Stock Alert
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $stats['food']['low_stock']; ?>
                        </div>
                        <small class="text-muted">items need attention</small>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Requests -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-clock"></i> Recent Requests
                </h5>
                <a href="requests.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Request #</th>
                                <th>User</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_requests as $request): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($request['request_number']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?>
                                        <br>
                                        <small class="text-muted"><?php echo $request['email']; ?></small>
                                    </td>
                                    <td><?php echo formatDate($request['created_at']); ?></td>
                                    <td><?php echo $request['item_count']; ?> items</td>
                                    <td><?php echo getStatusBadge($request['status']); ?></td>
                                    <td>
                                        <a href="request-details.php?id=<?php echo $request['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div class="col-lg-4 mb-4">
        <!-- Recent Users -->
        <div class="card shadow mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-user-plus"></i> New Users
                </h5>
            </div>
            <div class="card-body">
                <?php foreach ($recent_users as $user): ?>
                    <div class="d-flex align-items-center mb-3">
                        <div class="me-3">
                            <i class="fas fa-user-circle fa-2x text-primary"></i>
                        </div>
                        <div>
                            <h6 class="mb-0"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h6>
                            <small class="text-muted">
                                <?php echo $user['email']; ?><br>
                                Joined <?php echo formatDate($user['created_at']); ?>
                            </small>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="text-center mt-3">
                    <a href="users.php" class="btn btn-sm btn-outline-primary">View All Users</a>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert -->
        <div class="card shadow">
            <div class="card-header bg-white py-3">
                <h5 class="m-0 font-weight-bold text-warning">
                    <i class="fas fa-exclamation-triangle"></i> Low Stock Items
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($low_stock)): ?>
                    <p class="text-muted mb-0">All items are well stocked!</p>
                <?php else: ?>
                    <?php foreach ($low_stock as $item): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                <br>
                                <small class="text-muted"><?php echo $item['quantity']; ?> <?php echo $item['unit']; ?> left</small>
                            </span>
                            <a href="food-items.php?edit=<?php echo $item['id']; ?>" 
                               class="btn btn-sm btn-warning">
                                <i class="fas fa-plus"></i> Restock
                            </a>
                        </div>
                        <?php if (!$loop->last): ?><hr><?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-white py-3">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-bolt"></i> Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <a href="users.php?action=add" class="btn btn-outline-primary w-100">
                            <i class="fas fa-user-plus"></i> Add User
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="food-items.php?action=add" class="btn btn-outline-success w-100">
                            <i class="fas fa-carrot"></i> Add Food Item
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="requests.php?status=pending" class="btn btn-outline-warning w-100">
                            <i class="fas fa-clock"></i> View Pending
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="reports.php" class="btn btn-outline-info w-100">
                            <i class="fas fa-chart-bar"></i> Generate Report
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>