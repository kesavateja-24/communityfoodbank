<?php
/**
 * User Profile Page
 * Allows users to view and edit their profile
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Require login
requireLogin();

global $db;
$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get current user data
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_profile') {
            // Update profile information
            $first_name = sanitize($_POST['first_name'] ?? '');
            $last_name = sanitize($_POST['last_name'] ?? '');
            $phone = sanitize($_POST['phone'] ?? '');
            $address = sanitize($_POST['address'] ?? '');
            $city = sanitize($_POST['city'] ?? '');
            $state = sanitize($_POST['state'] ?? '');
            $zip = sanitize($_POST['zip'] ?? '');
            $family_size = intval($_POST['family_size'] ?? 1);
            
            if (empty($first_name) || empty($last_name)) {
                $error = 'First name and last name are required.';
            } elseif (!empty($phone) && !validatePhone($phone)) {
                $error = 'Please enter a valid phone number.';
            } else {
                $update_query = "UPDATE users SET 
                                first_name = :first_name,
                                last_name = :last_name,
                                phone = :phone,
                                address = :address,
                                city = :city,
                                state = :state,
                                zip_code = :zip,
                                family_size = :family_size
                                WHERE id = :id";
                
                $update_stmt = $db->prepare($update_query);
                
                try {
                    $update_stmt->execute([
                        ':first_name' => $first_name,
                        ':last_name' => $last_name,
                        ':phone' => $phone,
                        ':address' => $address,
                        ':city' => $city,
                        ':state' => $state,
                        ':zip' => $zip,
                        ':family_size' => $family_size,
                        ':id' => $user_id
                    ]);
                    
                    $success = 'Profile updated successfully.';
                    logActivity($user_id, 'profile_update', 'User updated profile');
                    
                    // Refresh user data
                    $stmt->execute([':id' => $user_id]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                } catch (PDOException $e) {
                    $error = 'Failed to update profile. Please try again.';
                }
            }
        } elseif ($action === 'change_password') {
            // Change password
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                $error = 'All password fields are required.';
            } elseif (strlen($new_password) < 6) {
                $error = 'New password must be at least 6 characters long.';
            } elseif ($new_password !== $confirm_password) {
                $error = 'New passwords do not match.';
            } elseif (!password_verify($current_password, $user['password'])) {
                $error = 'Current password is incorrect.';
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $update_query = "UPDATE users SET password = :password WHERE id = :id";
                $update_stmt = $db->prepare($update_query);
                
                if ($update_stmt->execute([':password' => $hashed_password, ':id' => $user_id])) {
                    $success = 'Password changed successfully.';
                    logActivity($user_id, 'password_change', 'User changed password');
                } else {
                    $error = 'Failed to change password. Please try again.';
                }
            }
        }
    }
}

$pageTitle = 'My Profile';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">My Profile</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <?php if ($success): ?>
        <div class="col-12">
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="col-12">
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="row">
    <!-- Profile Information -->
    <div class="col-md-6 mb-4">
        <div class="card shadow">
            <div class="card-header bg-white py-3">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-user-circle"></i> Profile Information
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="first_name" 
                                   name="first_name" 
                                   value="<?php echo htmlspecialchars($user['first_name']); ?>" 
                                   required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="last_name" 
                                   name="last_name" 
                                   value="<?php echo htmlspecialchars($user['last_name']); ?>" 
                                   required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" 
                               class="form-control" 
                               id="email" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" 
                               readonly disabled>
                        <small class="text-muted">Email cannot be changed</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" 
                               class="form-control" 
                               id="phone" 
                               name="phone" 
                               value="<?php echo htmlspecialchars($user['phone']); ?>"
                               placeholder="(555) 123-4567">
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Street Address</label>
                        <input type="text" 
                               class="form-control" 
                               id="address" 
                               name="address" 
                               value="<?php echo htmlspecialchars($user['address']); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label for="city" class="form-label">City</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="city" 
                                   name="city" 
                                   value="<?php echo htmlspecialchars($user['city']); ?>">
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="state" class="form-label">State</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="state" 
                                   name="state" 
                                   value="<?php echo htmlspecialchars($user['state']); ?>">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="zip" class="form-label">ZIP Code</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="zip" 
                                   name="zip" 
                                   value="<?php echo htmlspecialchars($user['zip_code']); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="family_size" class="form-label">Family Size</label>
                        <select class="form-control" id="family_size" name="family_size">
                            <?php for ($i = 1; $i <= 6; $i++): ?>
                                <option value="<?php echo $i; ?>" 
                                    <?php echo ($user['family_size'] == $i) ? 'selected' : ''; ?>>
                                    <?php echo $i . ($i == 6 ? '+ people' : ($i == 1 ? ' person' : ' people')); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Change Password -->
    <div class="col-md-6 mb-4">
        <div class="card shadow">
            <div class="card-header bg-white py-3">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-lock"></i> Change Password
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" onsubmit="return validatePassword()">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" 
                               class="form-control" 
                               id="current_password" 
                               name="current_password" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" 
                               class="form-control" 
                               id="new_password" 
                               name="new_password" 
                               required>
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" 
                               class="form-control" 
                               id="confirm_password" 
                               name="confirm_password" 
                               required>
                    </div>
                    
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Account Info -->
        <div class="card shadow mt-4">
            <div class="card-header bg-white py-3">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-info-circle"></i> Account Information
                </h5>
            </div>
            <div class="card-body">
                <table class="table">
                    <tr>
                        <th>Member Since:</th>
                        <td><?php echo formatDate($user['created_at'], 'F j, Y'); ?></td>
                    </tr>
                    <tr>
                        <th>Last Updated:</th>
                        <td><?php echo formatDate($user['updated_at'], 'F j, Y g:i A'); ?></td>
                    </tr>
                    <tr>
                        <th>Account Status:</th>
                        <td>
                            <span class="badge bg-success">Active</span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function validatePassword() {
    const newPass = document.getElementById('new_password').value;
    const confirmPass = document.getElementById('confirm_password').value;
    
    if (newPass.length < 6) {
        alert('New password must be at least 6 characters long.');
        return false;
    }
    
    if (newPass !== confirmPass) {
        alert('New passwords do not match.');
        return false;
    }
    
    return true;
}

// Phone formatting
document.getElementById('phone').addEventListener('input', function(e) {
    let x = e.target.value.replace(/\D/g, '').match(/(\d{0,3})(\d{0,3})(\d{0,4})/);
    e.target.value = !x[2] ? x[1] : '(' + x[1] + ') ' + x[2] + (x[3] ? '-' + x[3] : '');
});
</script>

<?php include '../includes/footer.php'; ?>