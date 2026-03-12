<?php
/**
 * Request History Page
 * Shows all past and current requests for the user
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Require login
requireLogin();

global $db;
$user_id = $_SESSION['user_id'];

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM food_requests WHERE user_id = :user_id";
$count_stmt = $db->prepare($count_query);
$count_stmt->execute([':user_id' => $user_id]);
$total_requests = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_requests / $limit);

// Get requests with item counts
$query = "SELECT fr.*, 
                 COUNT(ri.id) as item_count,
                 GROUP_CONCAT(ri.item_name SEPARATOR ', ') as items_list
          FROM food_requests fr 
          LEFT JOIN request_items ri ON fr.id = ri.request_id 
          WHERE fr.user_id = :user_id 
          GROUP BY fr.id 
          ORDER BY fr.created_at DESC 
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Request History';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Request History</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-history"></i> My Food Requests
                </h5>
                <a href="new-request.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> New Request
                </a>
            </div>
            
            <div class="card-body">
                <?php if (empty($requests)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                        <h5>No Requests Yet</h5>
                        <p class="text-muted">You haven't made any food requests.</p>
                        <a href="new-request.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Make Your First Request
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Request #</th>
                                    <th>Date Submitted</th>
                                    <th>Pickup Date</th>
                                    <th>Pickup Time</th>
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
                                        <td><?php echo formatDate($request['created_at']); ?></td>
                                        <td>
                                            <?php echo $request['pickup_date'] ? formatDate($request['pickup_date']) : 'Not scheduled'; ?>
                                        </td>
                                        <td><?php echo $request['pickup_time'] ?? 'TBD'; ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $request['item_count']; ?> items</span>
                                            <br>
                                            <small class="text-muted"><?php echo truncateText($request['items_list'], 30); ?></small>
                                        </td>
                                        <td><?php echo getStatusBadge($request['status']); ?></td>
                                        <td>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#requestModal<?php echo $request['id']; ?>">
                                                <i class="fas fa-eye"></i> Details
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Request Details Modal -->
                                    <div class="modal fade" id="requestModal<?php echo $request['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title">
                                                        <i class="fas fa-file-invoice"></i> 
                                                        Request Details - <?php echo htmlspecialchars($request['request_number']); ?>
                                                    </h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row mb-3">
                                                        <div class="col-md-6">
                                                            <strong>Status:</strong> 
                                                            <?php echo getStatusBadge($request['status']); ?>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <strong>Submitted:</strong> 
                                                            <?php echo formatDate($request['created_at'], 'F j, Y g:i A'); ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-3">
                                                        <div class="col-md-6">
                                                            <strong>Pickup Date:</strong> 
                                                            <?php echo $request['pickup_date'] ? formatDate($request['pickup_date'], 'F j, Y') : 'Not scheduled'; ?>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <strong>Pickup Time:</strong> 
                                                            <?php echo $request['pickup_time'] ?? 'TBD'; ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <?php if ($request['notes']): ?>
                                                        <div class="mb-3">
                                                            <strong>Notes:</strong><br>
                                                            <?php echo nl2br(htmlspecialchars($request['notes'])); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <h6 class="mt-3 mb-2">Items Requested:</h6>
                                                    <?php
                                                    // Get detailed items for this request
                                                    $items_query = "SELECT * FROM request_items WHERE request_id = :request_id";
                                                    $items_stmt = $db->prepare($items_query);
                                                    $items_stmt->execute([':request_id' => $request['id']]);
                                                    $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    ?>
                                                    
                                                    <table class="table table-sm">
                                                        <thead>
                                                            <tr>
                                                                <th>Item</th>
                                                                <th>Quantity</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($items as $item): ?>
                                                                <tr>
                                                                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                                    <td><?php echo $item['quantity']; ?></td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                                <div class="modal-footer">
                                                    <?php if ($request['status'] == 'pending'): ?>
                                                        <button type="button" class="btn btn-danger" onclick="cancelRequest(<?php echo $request['id']; ?>)">
                                                            <i class="fas fa-times"></i> Cancel Request
                                                        </button>
                                                    <?php endif; ?>
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                                </li>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function cancelRequest(requestId) {
    if (confirm('Are you sure you want to cancel this request?')) {
        // AJAX call to cancel request
        fetch('../api/cancel-request.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                request_id: requestId,
                csrf_token: '<?php echo generateCSRFToken(); ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Failed to cancel request: ' + data.message);
            }
        });
    }
}
</script>

<?php include '../includes/footer.php'; ?>