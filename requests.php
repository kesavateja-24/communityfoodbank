<?php
/**
 * Admin Request Management
 * Allows admin to manage all food requests
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Require admin access
requireAdmin();

global $db;
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$error = '';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token.';
    } else {
        if ($_POST['action_type'] === 'update_status') {
            $request_id = intval($_POST['request_id'] ?? 0);
            $new_status = $_POST['status'] ?? '';
            
            if ($request_id > 0 && in_array($new_status, ['pending', 'approved', 'ready', 'completed', 'cancelled'])) {
                $query = "UPDATE food_requests SET status = ? WHERE id = ?";
                $stmt = $db->prepare($query);
                if ($stmt->execute([$new_status, $request_id])) {
                    logActivity($_SESSION['user_id'], 'admin_update_request', "Updated request ID: $request_id to $new_status");
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Update failed']);
                }
                exit();
            }
        }
    }
}

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = ADMIN_ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Filters
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

$params = [];
$conditions = [];

if (!empty($status_filter)) {
    $conditions[] = "fr.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $conditions[] = "(fr.request_number LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($date_from)) {
    $conditions[] = "DATE(fr.created_at) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $conditions[] = "DATE(fr.created_at) <= ?";
    $params[] = $date_to;
}

$where_clause = empty($conditions) ? "" : "WHERE " . implode(" AND ", $conditions);

// Get total count
$count_query = "SELECT COUNT(*) as total 
                FROM food_requests fr
                JOIN users u ON fr.user_id = u.id
                $where_clause";
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_requests = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_requests / $limit);

// Get requests for current page
$query = "SELECT fr.*, u.first_name, u.last_name, u.email, u.phone,
                 COUNT(ri.id) as item_count
          FROM food_requests fr
          JOIN users u ON fr.user_id = u.id
          LEFT JOIN request_items ri ON fr.id = ri.request_id
          $where_clause
          GROUP BY fr.id
          ORDER BY 
            CASE 
              WHEN fr.status = 'pending' THEN 1
              WHEN fr.status = 'approved' THEN 2
              WHEN fr.status = 'ready' THEN 3
              ELSE 4
            END,
            fr.created_at DESC
          LIMIT ? OFFSET ?";
          
$stmt = $db->prepare($query);
$execute_params = array_merge($params, [$limit, $offset]);
$stmt->execute($execute_params);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get request details if viewing single request
$request_details = null;
if ($action === 'view' && $id > 0) {
    $query = "SELECT fr.*, u.* FROM food_requests fr JOIN users u ON fr.user_id = u.id WHERE fr.id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    $request_details = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($request_details) {
        // Get items for this request
        $items_query = "SELECT * FROM request_items WHERE request_id = ?";
        $items_stmt = $db->prepare($items_query);
        $items_stmt->execute([$id]);
        $request_items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$pageTitle = 'Manage Requests';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Manage Requests</li>
            </ol>
        </nav>
    </div>
</div>

<?php if ($action === 'view' && $request_details): ?>
    <!-- Single Request View -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-file-invoice"></i> 
                        Request Details - <?php echo htmlspecialchars($request_details['request_number']); ?>
                    </h5>
                    <a href="requests.php" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="border-bottom pb-2">Request Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th>Request Number:</th>
                                    <td><?php echo htmlspecialchars($request_details['request_number']); ?></td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        <select class="form-select form-select-sm" style="width: auto; display: inline-block;" 
                                                onchange="updateStatus(<?php echo $request_details['id']; ?>, this.value)">
                                            <option value="pending" <?php echo $request_details['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="approved" <?php echo $request_details['status'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                            <option value="ready" <?php echo $request_details['status'] == 'ready' ? 'selected' : ''; ?>>Ready</option>
                                            <option value="completed" <?php echo $request_details['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="cancelled" <?php echo $request_details['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Request Date:</th>
                                    <td><?php echo formatDate($request_details['created_at'], 'F j, Y g:i A'); ?></td>
                                </tr>
                                <tr>
                                    <th>Pickup Date:</th>
                                    <td><?php echo $request_details['pickup_date'] ? formatDate($request_details['pickup_date']) : 'Not scheduled'; ?></td>
                                </tr>
                                <tr>
                                    <th>Pickup Time:</th>
                                    <td><?php echo $request_details['pickup_time'] ?? 'TBD'; ?></td>
                                </tr>
                                <?php if ($request_details['notes']): ?>
                                    <tr>
                                        <th>Notes:</th>
                                        <td><?php echo nl2br(htmlspecialchars($request_details['notes'])); ?></td>
                                    </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="border-bottom pb-2">User Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th>Name:</th>
                                    <td><?php echo htmlspecialchars($request_details['first_name'] . ' ' . $request_details['last_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td><?php echo htmlspecialchars($request_details['email']); ?></td>
                                </tr>
                                <tr>
                                    <th>Phone:</th>
                                    <td><?php echo $request_details['phone'] ?: '-'; ?></td>
                                </tr>
                                <tr>
                                    <th>Address:</th>
                                    <td>
                                        <?php 
                                        $address = [];
                                        if ($request_details['address']) $address[] = $request_details['address'];
                                        if ($request_details['city']) $address[] = $request_details['city'];
                                        if ($request_details['state']) $address[] = $request_details['state'];
                                        if ($request_details['zip_code']) $address[] = $request_details['zip_code'];
                                        echo !empty($address) ? implode(', ', $address) : '-';
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Family Size:</th>
                                    <td><?php echo $request_details['family_size']; ?> people</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <h6 class="border-bottom pb-2 mt-3">Requested Items</h6>
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th>Quantity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($request_items as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Requests List -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-white py-3">
                    <h5 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-clipboard-list"></i> Food Requests
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" class="row mb-3">
                        <div class="col-md-3 mb-2">
                            <input type="text" 
                                   class="form-control" 
                                   name="search" 
                                   placeholder="Search by name, email, or request #" 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2 mb-2">
                            <select class="form-control" name="status">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="ready" <?php echo $status_filter == 'ready' ? 'selected' : ''; ?>>Ready</option>
                                <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <input type="date" class="form-control" name="date_from" placeholder="From" value="<?php echo $date_from; ?>">
                        </div>
                        <div class="col-md-2 mb-2">
                            <input type="date" class="form-control" name="date_to" placeholder="To" value="<?php echo $date_to; ?>">
                        </div>
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-primary" type="submit">
                                <i class="fas fa-filter"></i> Apply Filters
                            </button>
                            <a href="requests.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        </div>
                    </form>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Request #</th>
                                    <th>User</th>
                                    <th>Date</th>
                                    <th>Pickup Date</th>
                                    <th>Items</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($requests as $request): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($request['request_number']); ?></strong>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?>
                                            <br>
                                            <small class="text-muted"><?php echo $request['email']; ?></small>
                                        </td>
                                        <td><?php echo formatDate($request['created_at']); ?></td>
                                        <td>
                                            <?php 
                                            echo $request['pickup_date'] ? formatDate($request['pickup_date']) : 'Not scheduled';
                                            if ($request['pickup_time']) {
                                                echo '<br><small>' . $request['pickup_time'] . '</small>';
                                            }
                                            ?>
                                        </td>
                                        <td><?php echo $request['item_count']; ?> items</td>
                                        <td>
                                            <select class="form-select form-select-sm status-select" 
                                                    data-request-id="<?php echo $request['id']; ?>"
                                                    onchange="updateStatus(<?php echo $request['id']; ?>, this.value)">
                                                <option value="pending" <?php echo $request['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="approved" <?php echo $request['status'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                <option value="ready" <?php echo $request['status'] == 'ready' ? 'selected' : ''; ?>>Ready</option>
                                                <option value="completed" <?php echo $request['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                <option value="cancelled" <?php echo $request['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                        </td>
                                        <td>
                                            <a href="?action=view&id=<?php echo $request['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>">Previous</a>
                                </li>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
function updateStatus(requestId, newStatus) {
    if (confirm('Are you sure you want to update this request status?')) {
        fetch('requests.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                'action_type': 'update_status',
                'request_id': requestId,
                'status': newStatus,
                'csrf_token': '<?php echo generateCSRFToken(); ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message
                alert('Status updated successfully!');
            } else {
                alert('Failed to update status: ' + data.message);
                // Revert select to previous value
                location.reload();
            }
        });
    }
}
</script>

<?php include '../includes/footer.php'; ?>