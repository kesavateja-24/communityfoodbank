<?php
/**
 * Admin User Management
 * Allows admin to manage all users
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

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token.';
    } else {
        $action_type = $_POST['action_type'] ?? '';
        
        if ($action_type === 'add' || $action_type === 'edit') {
            // Get form data
            $first_name = sanitize($_POST['first_name'] ?? '');
            $last_name = sanitize($_POST['last_name'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $phone = sanitize($_POST['phone'] ?? '');
            $address = sanitize($_POST['address'] ?? '');
            $city = sanitize($_POST['city'] ?? '');
            $state = sanitize($_POST['state'] ?? '');
            $zip = sanitize($_POST['zip'] ?? '');
            $family_size = intval($_POST['family_size'] ?? 1);
            $role = $_POST['role'] ?? ROLE_USER;
            $status = $_POST['status'] ?? USER_ACTIVE;
            
            // Validate
            if (empty($first_name) || empty($last_name) || empty($email)) {
                $error = 'Please fill in all required fields.';
            } elseif (!validateEmail($email)) {
                $error = 'Please enter a valid email address.';
            } else {
                if ($action_type === 'add') {
                    // Check if email exists
                    $check = $db->prepare("SELECT id FROM users WHERE email = ?");
                    $check->execute([$email]);
                    if ($check->rowCount() > 0) {
                        $error = 'Email already exists.';
                    } else {
                        // Insert new user
                        $password = $_POST['password'] ?? '';
                        if (empty($password) || strlen($password) < 6) {
                            $error = 'Password must be at least 6 characters.';
                        } else {
                            $hashed = password_hash($password, PASSWORD_DEFAULT);
                            
                            $query = "INSERT INTO users (first_name, last_name, email, password, phone, address, city, state, zip_code, family_size, role, status) 
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                            $stmt = $db->prepare($query);
                            
                            if ($stmt->execute([$first_name, $last_name, $email, $hashed, $phone, $address, $city, $state, $zip, $family_size, $role, $status])) {
                                $message = 'User added successfully.';
                                logActivity($_SESSION['user_id'], 'admin_add_user', "Added user: $email");
                                header('Location: users.php?message=added');
                                exit();
                            } else {
                                $error = 'Failed to add user.';
                            }
                        }
                    }
                } else {
                    // Update existing user
                    $query = "UPDATE users SET 
                             first_name = ?, last_name = ?, email = ?, phone = ?, 
                             address = ?, city = ?, state = ?, zip_code = ?, 
                             family_size = ?, role = ?, status = ? 
                             WHERE id = ?";
                    $stmt = $db->prepare($query);
                    
                    if ($stmt->execute([$first_name, $last_name, $email, $phone, $address, $city, $state, $zip, $family_size, $role, $status, $id])) {
                        $message = 'User updated successfully.';
                        logActivity($_SESSION['user_id'], 'admin_edit_user', "Edited user ID: $id");
                        header('Location: users.php?message=updated');
                        exit();
                    } else {
                        $error = 'Failed to update user.';
                    }
                }
            }
        } elseif ($action_type === 'delete') {
            $user_id = intval($_POST['user_id'] ?? 0);
            if ($user_id > 0 && $user_id != $_SESSION['user_id']) { // Prevent self-deletion
                $query = "DELETE FROM users WHERE id = ?";
                $stmt = $db->prepare($query);
                if ($stmt->execute([$user_id])) {
                    logActivity($_SESSION['user_id'], 'admin_delete_user', "Deleted user ID: $user_id");
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Delete failed']);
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

// Search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$search_condition = '';
$params = [];

if (!empty($search)) {
    $search_condition = " WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ? ";
    $search_term = "%$search%";
    $params = [$search_term, $search_term, $search_term];
}

// Get total count
$count_query = "SELECT COUNT(*) as total FROM users $search_condition";
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_users = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_users / $limit);

// Get users for current page
$query = "SELECT * FROM users $search_condition ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $db->prepare($query);
$execute_params = array_merge($params, [$limit, $offset]);
$stmt->execute($execute_params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user for editing
$edit_user = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$edit_user) {
        $action = 'list';
    }
}

$pageTitle = 'Manage Users';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Manage Users</li>
            </ol>
        </nav>
    </div>
</div>

<?php if (isset($_GET['message'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle"></i> 
        <?php 
        if ($_GET['message'] == 'added') echo 'User added successfully.';
        if ($_GET['message'] == 'updated') echo 'User updated successfully.';
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($action === 'add' || ($action === 'edit' && $edit_user)): 
    $user = $edit_user ?? null;
?>
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-<?php echo $action === 'add' ? 'user-plus' : 'user-edit'; ?>"></i>
                        <?php echo $action === 'add' ? 'Add New User' : 'Edit User'; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action_type" value="<?php echo $action; ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label">First Name *</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="first_name" 
                                       name="first_name" 
                                       value="<?php echo $user ? htmlspecialchars($user['first_name']) : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label">Last Name *</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="last_name" 
                                       name="last_name" 
                                       value="<?php echo $user ? htmlspecialchars($user['last_name']) : ''; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" 
                                   class="form-control" 
                                   id="email" 
                                   name="email" 
                                   value="<?php echo $user ? htmlspecialchars($user['email']) : ''; ?>" 
                                   <?php echo $action === 'edit' ? 'readonly' : ''; ?> 
                                   required>
                        </div>
                        
                        <?php if ($action === 'add'): ?>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" 
                                       class="form-control" 
                                       id="password" 
                                       name="password" 
                                       required>
                                <small class="text-muted">Minimum 6 characters</small>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" 
                                   class="form-control" 
                                   id="phone" 
                                   name="phone" 
                                   value="<?php echo $user ? htmlspecialchars($user['phone']) : ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="address" 
                                   name="address" 
                                   value="<?php echo $user ? htmlspecialchars($user['address']) : ''; ?>">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-5 mb-3">
                                <label for="city" class="form-label">City</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="city" 
                                       name="city" 
                                       value="<?php echo $user ? htmlspecialchars($user['city']) : ''; ?>">
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label for="state" class="form-label">State</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="state" 
                                       name="state" 
                                       value="<?php echo $user ? htmlspecialchars($user['state']) : ''; ?>">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="zip" class="form-label">ZIP Code</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="zip" 
                                       name="zip" 
                                       value="<?php echo $user ? htmlspecialchars($user['zip_code']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="family_size" class="form-label">Family Size</label>
                                <select class="form-control" id="family_size" name="family_size">
                                    <?php for ($i = 1; $i <= 6; $i++): ?>
                                        <option value="<?php echo $i; ?>" 
                                            <?php echo ($user && $user['family_size'] == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i . ($i == 6 ? '+ people' : ($i == 1 ? ' person' : ' people')); ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="role" class="form-label">Role</label>
                                <select class="form-control" id="role" name="role">
                                    <option value="user" <?php echo ($user && $user['role'] == 'user') ? 'selected' : ''; ?>>User</option>
                                    <option value="admin" <?php echo ($user && $user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-control" id="status" name="status">
                                    <option value="active" <?php echo ($user && $user['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($user && $user['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save User
                            </button>
                            <a href="users.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- User List -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-users"></i> Users
                    </h5>
                    <div>
                        <a href="?action=add" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Add New User
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Search -->
                    <form method="GET" class="mb-3">
                        <div class="input-group">
                            <input type="text" 
                                   class="form-control" 
                                   name="search" 
                                   placeholder="Search users..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn btn-outline-primary" type="submit">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <?php if (!empty($search)): ?>
                                <a href="users.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Clear
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                            <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                <span class="badge bg-info">You</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo $user['phone'] ?: '-'; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'primary'; ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $user['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($user['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatDate($user['created_at']); ?></td>
                                        <td>
                                            <a href="?action=edit&id=<?php echo $user['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="deleteUser(<?php echo $user['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                                </li>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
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
function deleteUser(userId) {
    if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        fetch('users.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                'action_type': 'delete',
                'user_id': userId,
                'csrf_token': '<?php echo generateCSRFToken(); ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Failed to delete user: ' + data.message);
            }
        });
    }
}
</script>

<?php include '../includes/footer.php'; ?>