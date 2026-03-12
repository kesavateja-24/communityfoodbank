<?php
/**
 * New Food Request Page
 * Allows users to submit a new food assistance request
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Require login
requireLogin();

global $db;
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get user's family size for reference
$user_query = "SELECT family_size FROM users WHERE id = :id";
$user_stmt = $db->prepare($user_query);
$user_stmt->execute([':id' => $user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Get available food categories
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories = $db->query($categories_query)->fetchAll(PDO::FETCH_ASSOC);

// Get available food items
$items_query = "SELECT fi.*, c.name as category_name 
                FROM food_items fi 
                LEFT JOIN categories c ON fi.category_id = c.id 
                WHERE fi.status = 'available' AND fi.quantity > 0 
                ORDER BY c.name, fi.name";
$items = $db->query($items_query)->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token.';
    } else {
        $pickup_date = $_POST['pickup_date'] ?? '';
        $pickup_time = $_POST['pickup_time'] ?? '';
        $notes = sanitize($_POST['notes'] ?? '');
        $items_selected = $_POST['items'] ?? [];
        $quantities = $_POST['quantities'] ?? [];
        
        // Validate
        if (empty($pickup_date)) {
            $error = 'Please select a pickup date.';
        } elseif (empty($pickup_time)) {
            $error = 'Please select a pickup time.';
        } elseif (empty($items_selected)) {
            $error = 'Please select at least one food item.';
        } else {
            // Begin transaction
            $db->beginTransaction();
            
            try {
                // Generate unique request number
                $request_number = 'REQ-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                
                // Insert food request
                $request_query = "INSERT INTO food_requests 
                                 (user_id, request_number, pickup_date, pickup_time, notes, status) 
                                 VALUES (:user_id, :request_number, :pickup_date, :pickup_time, :notes, 'pending')";
                
                $request_stmt = $db->prepare($request_query);
                $request_stmt->execute([
                    ':user_id' => $user_id,
                    ':request_number' => $request_number,
                    ':pickup_date' => $pickup_date,
                    ':pickup_time' => $pickup_time,
                    ':notes' => $notes
                ]);
                
                $request_id = $db->lastInsertId();
                $total_items = 0;
                
                // Insert request items
                $item_query = "INSERT INTO request_items 
                              (request_id, food_item_id, item_name, quantity) 
                              VALUES (:request_id, :food_item_id, :item_name, :quantity)";
                
                $item_stmt = $db->prepare($item_query);
                
                foreach ($items_selected as $item_id) {
                    $quantity = intval($quantities[$item_id] ?? 1);
                    if ($quantity > 0) {
                        // Get item name
                        $name_query = "SELECT name FROM food_items WHERE id = :id";
                        $name_stmt = $db->prepare($name_query);
                        $name_stmt->execute([':id' => $item_id]);
                        $item_name = $name_stmt->fetchColumn();
                        
                        $item_stmt->execute([
                            ':request_id' => $request_id,
                            ':food_item_id' => $item_id,
                            ':item_name' => $item_name,
                            ':quantity' => $quantity
                        ]);
                        
                        $total_items += $quantity;
                        
                        // Update inventory (reduce quantity)
                        $update_query = "UPDATE food_items 
                                        SET quantity = quantity - :qty 
                                        WHERE id = :id AND quantity >= :qty";
                        $update_stmt = $db->prepare($update_query);
                        $update_stmt->execute([
                            ':qty' => $quantity,
                            ':id' => $item_id
                        ]);
                    }
                }
                
                // Update total items in request
                $update_request = "UPDATE food_requests SET total_items = :total WHERE id = :id";
                $update_req_stmt = $db->prepare($update_request);
                $update_req_stmt->execute([
                    ':total' => $total_items,
                    ':id' => $request_id
                ]);
                
                $db->commit();
                
                logActivity($user_id, 'new_request', "Created request #$request_number");
                
                $_SESSION['flash'] = [
                    'type' => 'success',
                    'message' => 'Food request submitted successfully! Your request number is ' . $request_number
                ];
                
                header('Location: request-history.php');
                exit();
                
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Failed to submit request. Please try again.';
                error_log("Request error: " . $e->getMessage());
            }
        }
    }
}

$pageTitle = 'New Food Request';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">New Food Request</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card shadow">
            <div class="card-header bg-primary text-white py-3">
                <h4 class="mb-0">
                    <i class="fas fa-hand-holding-heart"></i> Request Food Assistance
                </h4>
            </div>
            
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="requestForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <!-- Pickup Information -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="border-bottom pb-2">
                                <i class="fas fa-truck text-primary"></i> Pickup Information
                            </h5>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="pickup_date" class="form-label">Preferred Pickup Date *</label>
                            <input type="date" 
                                   class="form-control" 
                                   id="pickup_date" 
                                   name="pickup_date" 
                                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" 
                                   required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="pickup_time" class="form-label">Preferred Pickup Time *</label>
                            <select class="form-control" id="pickup_time" name="pickup_time" required>
                                <option value="">Select a time</option>
                                <option value="9:00 AM - 11:00 AM">9:00 AM - 11:00 AM</option>
                                <option value="11:00 AM - 1:00 PM">11:00 AM - 1:00 PM</option>
                                <option value="1:00 PM - 3:00 PM">1:00 PM - 3:00 PM</option>
                                <option value="3:00 PM - 5:00 PM">3:00 PM - 5:00 PM</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Food Items Selection -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="border-bottom pb-2">
                                <i class="fas fa-apple-alt text-primary"></i> Select Food Items
                            </h5>
                            <p class="text-muted small">Family Size: <?php echo $user['family_size']; ?> people</p>
                        </div>
                        
                        <div class="col-12">
                            <?php 
                            $current_category = '';
                            foreach ($items as $item): 
                                if ($current_category != $item['category_name']):
                                    $current_category = $item['category_name'];
                                    if ($current_category != ''): ?>
                                        </div> <!-- Close previous category div -->
                                    <?php endif; ?>
                                    <div class="category-section mb-3">
                                        <h6 class="bg-light p-2 rounded">
                                            <i class="fas <?php 
                                                echo $item['category_id'] == 1 ? 'fa-carrot' : 
                                                    ($item['category_id'] == 2 ? 'fa-apple-alt' : 
                                                    ($item['category_id'] == 3 ? 'fa-mug-hot' : 
                                                    ($item['category_id'] == 4 ? 'fa-bread-slice' : 
                                                    ($item['category_id'] == 5 ? 'fa-drumstick-bite' : 'fa-can-food')))); 
                                            ?>"></i>
                                            <?php echo $current_category; ?>
                                        </h6>
                                        <div class="row">
                                <?php endif; ?>
                                
                                <div class="col-md-4 col-6 mb-2">
                                    <div class="card item-card">
                                        <div class="card-body">
                                            <div class="form-check">
                                                <input class="form-check-input item-checkbox" 
                                                       type="checkbox" 
                                                       name="items[]" 
                                                       value="<?php echo $item['id']; ?>" 
                                                       id="item_<?php echo $item['id']; ?>">
                                                <label class="form-check-label" for="item_<?php echo $item['id']; ?>">
                                                    <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                                </label>
                                            </div>
                                            <div class="mt-2">
                                                <small class="text-muted d-block">
                                                    Available: <?php echo $item['quantity']; ?> <?php echo $item['unit']; ?>
                                                </small>
                                                <div class="quantity-control" style="display: none;" id="qty_<?php echo $item['id']; ?>">
                                                    <label class="small">Quantity:</label>
                                                    <input type="number" 
                                                           name="quantities[<?php echo $item['id']; ?>]" 
                                                           class="form-control form-control-sm" 
                                                           min="1" 
                                                           max="<?php echo min(5, $item['quantity']); ?>" 
                                                           value="1">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                                </div> <!-- Close last category div -->
                        </div>
                    </div>
                    
                    <!-- Additional Notes -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="border-bottom pb-2">
                                <i class="fas fa-notes-medical text-primary"></i> Additional Notes
                            </h5>
                            <textarea class="form-control" 
                                      id="notes" 
                                      name="notes" 
                                      rows="3" 
                                      placeholder="Any special requirements or notes..."></textarea>
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="row">
                        <div class="col-12 text-center">
                            <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                                <i class="fas fa-paper-plane"></i> Submit Request
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary btn-lg ms-2">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.item-card {
    transition: all 0.3s;
    border: 1px solid #e0e0e0;
}
.item-card:hover {
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-color: var(--primary-color);
}
.item-card .form-check {
    margin-bottom: 10px;
}
.quantity-control {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px dashed #e0e0e0;
}
</style>

<script>
// Show/hide quantity controls based on checkbox selection
document.querySelectorAll('.item-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        const qtyControl = document.getElementById('qty_' + this.value);
        if (this.checked) {
            qtyControl.style.display = 'block';
        } else {
            qtyControl.style.display = 'none';
        }
    });
});

// Form validation
document.getElementById('requestForm').addEventListener('submit', function(e) {
    const checkboxes = document.querySelectorAll('.item-checkbox:checked');
    if (checkboxes.length === 0) {
        e.preventDefault();
        alert('Please select at least one food item.');
    }
});

// Set minimum date to tomorrow
const tomorrow = new Date();
tomorrow.setDate(tomorrow.getDate() + 1);
document.getElementById('pickup_date').min = tomorrow.toISOString().split('T')[0];
</script>

<?php include '../includes/footer.php'; ?>