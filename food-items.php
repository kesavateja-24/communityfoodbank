<?php
/**
 * Admin Food Items Management
 * Allows admin to manage food inventory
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token.';
    } else {
        $action_type = $_POST['action_type'] ?? '';
        
        if ($action_type === 'add' || $action_type === 'edit') {
            // Get form data
            $name = sanitize($_POST['name'] ?? '');
            $category_id = intval($_POST['category_id'] ?? 0);
            $description = sanitize($_POST['description'] ?? '');
            $quantity = intval($_POST['quantity'] ?? 0);
            $unit = sanitize($_POST['unit'] ?? '');
            $status = $_POST['status'] ?? 'available';
            
            if (empty($name) || $category_id == 0 || $quantity < 0) {
                $error = 'Please fill in all required fields.';
            } else {
                if ($action_type === 'add') {
                    $query = "INSERT INTO food_items (category_id, name, description, quantity, unit, status) 
                             VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = $db->prepare($query);
                    
                    if ($stmt->execute([$category_id, $name, $description, $quantity, $unit, $status])) {
                        $message = 'Food item added successfully.';
                        logActivity($_SESSION['user_id'], 'admin_add_food', "Added food item: $name");
                        header('Location: food-items.php?message=added');
                        exit();
                    } else {
                        $error = 'Failed to add food item.';
                    }
                } else {
                    // Update existing item
                    $query = "UPDATE food_items SET 
                             category_id = ?, name = ?, description = ?, 
                             quantity = ?, unit = ?, status = ? 
                             WHERE id = ?";
                    $stmt = $db->prepare($query);
                    
                    if ($stmt->execute([$category_id, $name, $description, $quantity, $unit, $status, $id])) {
                        $message = 'Food item updated successfully.';
                        logActivity($_SESSION['user_id'], 'admin_edit_food', "Edited food item ID: $id");
                        header('Location: food-items.php?message=updated');
                        exit();
                    } else {
                        $error = 'Failed to update food item.';
                    }
                }
            }
        } elseif ($action_type === 'delete') {
            $item_id = intval($_POST['item_id'] ?? 0);
            if ($item_id > 0) {
                $query = "DELETE FROM food_items WHERE id = ?";
                $stmt = $db->prepare($query);
                if ($stmt->execute([$item_id])) {
                    logActivity($_SESSION['user_id'], 'admin_delete_food', "Deleted food item ID: $item_id");
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Delete failed']);
                }
                exit();
            }
        } elseif ($action_type === 'restock') {
            $item_id = intval($_POST['item_id'] ?? 0);
            $additional = intval($_POST['additional'] ?? 0);
            
            if ($item_id > 0 && $additional > 0) {
                $query = "UPDATE food_items SET quantity = quantity + ? WHERE id = ?";
                $stmt = $db->prepare($query);
                if ($stmt->execute([$additional, $item_id])) {
                    echo json_encode(['success' => true, 'new_quantity' => $additional]);
                } else {
                    echo json_encode(['success' => false]);
                }
                exit();
            }
        }
    }
}

// Get categories for dropdown
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = ADMIN_ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';

$params = [];
$conditions = [];

if (!empty($search)) {
    $conditions[] = "(fi.name LIKE ? OR fi.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($category_filter > 0) {
    $conditions[] = "fi.category_id = ?";
    $params[] = $category_filter;
}

if (!empty($status_filter)) {
    $conditions[] = "fi.status = ?";
    $params[] = $status_filter;
}

$where_clause = empty($conditions) ? "" : "WHERE " . implode(" AND ", $conditions);

// Get total count
$count_query = "SELECT COUNT(*) as total FROM food_items fi $where_clause";
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_items = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_items / $limit);

// Get items for current page
$query = "SELECT fi.*, c.name as category_name 
          FROM food_items fi
          LEFT JOIN categories c ON fi.category_id = c.id
          $where_clause
          ORDER BY 
            CASE 
              WHEN fi.quantity <= 10 THEN 0 
              ELSE 1 
            END,
            fi.quantity ASC,
            fi.name ASC
          LIMIT ? OFFSET ?";
          
$stmt = $db->prepare($query);
$execute_params = array_merge($params, [$limit, $offset]);
$stmt->execute($execute_params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get item for editing
$edit_item = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM food_items WHERE id = ?");
    $stmt->execute([$id]);
    $edit_item = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$edit_item) {
        $action = 'list';
    }
}

$pageTitle = 'Manage Food Items';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Food Inventory</li>
            </ol>
        </nav>
    </div>
</div>

<?php if (isset($_GET['message'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle"></i> 
        <?php 
        if ($_GET['message'] == 'added') echo 'Food item added successfully.';
        if ($_GET['message'] == 'updated') echo 'Food item updated successfully.';
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($action === 'add' || ($action === 'edit' && $edit_item)): 
    $item = $edit_item ?? null;
?>
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-<?php echo $action === 'add' ? 'plus-circle' : 'edit'; ?>"></i>
                        <?php echo $action === 'add' ? 'Add New Food Item' : 'Edit Food Item'; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action_type" value="<?php echo $action; ?>">
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Item Name *</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="name" 
                                   name="name" 
                                   value="<?php echo $item ? htmlspecialchars($item['name']) : ''; ?>" 
                                   required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="category_id" class="form-label">Category *</label>
                            <select class="form-control" id="category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                        <?php echo ($item && $item['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" 
                                      id="description" 
                                      name="description" 
                                      rows="3"><?php echo $item ? htmlspecialchars($item['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="quantity" class="form-label">Quantity *</label>
                                <input type="number" 
                                       class="form-control" 
                                       id="quantity" 
                                       name="quantity" 
                                       min="0" 
                                       value="<?php echo $item ? $item['quantity'] : '0'; ?>" 
                                       required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="unit" class="form-label">Unit *</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="unit" 
                                       name="unit" 
                                       value="<?php echo $item ? htmlspecialchars($item['unit']) : ''; ?>" 
                                       placeholder="lbs, kg, cans, etc." 
                                       required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="available" <?php echo ($item && $item['status'] == 'available') ? 'selected' : ''; ?>>Available</option>
                                <option value="low_stock" <?php echo ($item && $item['status'] == 'low_stock') ? 'selected' : ''; ?>>Low Stock</option>
                                <option value="out_of_stock" <?php echo ($item && $item['status'] == 'out_of_stock') ? 'selected' : ''; ?>>Out of Stock</option>
                            </select>
                        </div>
                        
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Item
                            </button>
                            <a href="food-items.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Items List -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-apple-alt"></i> Food Inventory
                    </h5>
                    <div>
                        <a href="?action=add" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Add New Item
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Search and Filter -->
                    <form method="GET" class="row mb-3">
                        <div class="col-md-4 mb-2">
                            <input type="text" 
                                   class="form-control" 
                                   name="search" 
                                   placeholder="Search items..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3 mb-2">
                            <select class="form-control" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                        <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <select class="form-control" name="status">
                                <option value="">All Status</option>
                                <option value="available" <?php echo $status_filter == 'available' ? 'selected' : ''; ?>>Available</option>
                                <option value="low_stock" <?php echo $status_filter == 'low_stock' ? 'selected' : ''; ?>>Low Stock</option>
                                <option value="out_of_stock" <?php echo $status_filter == 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <button class="btn btn-outline-primary w-100" type="submit">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </div>
                    </form>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Quantity</th>
                                    <th>Unit</th>
                                    <th>Status</th>
                                    <th>Last Updated</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr class="<?php echo $item['quantity'] <= 10 ? 'table-warning' : ''; ?>">
                                        <td><?php echo $item['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                            <?php if (!empty($item['description'])): ?>
                                                <br><small class="text-muted"><?php echo truncateText($item['description'], 30); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $item['quantity'] > 50 ? 'success' : 
                                                    ($item['quantity'] > 10 ? 'warning' : 'danger'); 
                                            ?>">
                                                <?php echo $item['quantity']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($item['unit']); ?></td>
                                        <td>
                                            <?php 
                                            $status_colors = [
                                                'available' => 'success',
                                                'low_stock' => 'warning',
                                                'out_of_stock' => 'danger'
                                            ];
                                            $color = $status_colors[$item['status']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?php echo $color; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $item['status'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatDate($item['updated_at']); ?></td>
                                        <td>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-success"
                                                    onclick="restockItem(<?php echo $item['id']; ?>)">
                                                <i class="fas fa-plus-circle"></i>
                                            </button>
                                            <a href="?action=edit&id=<?php echo $item['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-danger"
                                                    onclick="deleteItem(<?php echo $item['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>">Previous</a>
                                </li>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Restock Modal -->
<div class="modal fade" id="restockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fas fa-plus-circle"></i> Restock Item
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="restockForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action_type" value="restock">
                    <input type="hidden" name="item_id" id="restock_item_id">
                    
                    <div class="mb-3">
                        <label for="additional" class="form-label">Additional Quantity</label>
                        <input type="number" class="form-control" id="additional" name="additional" min="1" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="submitRestock()">Restock</button>
            </div>
        </div>
    </div>
</div>

<script>
let currentItemId = 0;

function restockItem(itemId) {
    currentItemId = itemId;
    document.getElementById('restock_item_id').value = itemId;
    new bootstrap.Modal(document.getElementById('restockModal')).show();
}

function submitRestock() {
    const additional = document.getElementById('additional').value;
    
    if (!additional || additional < 1) {
        alert('Please enter a valid quantity');
        return;
    }
    
    fetch('food-items.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            'action_type': 'restock',
            'item_id': currentItemId,
            'additional': additional,
            'csrf_token': '<?php echo generateCSRFToken(); ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Failed to restock item');
        }
    });
}

function deleteItem(itemId) {
    if (confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
        fetch('food-items.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                'action_type': 'delete',
                'item_id': itemId,
                'csrf_token': '<?php echo generateCSRFToken(); ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Failed to delete item');
            }
        });
    }
}
</script>

<?php include '../includes/footer.php'; ?>
