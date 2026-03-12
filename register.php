<?php
/**
 * Registration Page
 * Allows new users to create an account
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Redirect if already logged in
redirectIfLoggedIn();

$error = '';
$success = '';
$formData = [];

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } else {
        // Get and sanitize form data
        $formData = [
            'first_name' => sanitize($_POST['first_name'] ?? ''),
            'last_name' => sanitize($_POST['last_name'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'phone' => sanitize($_POST['phone'] ?? ''),
            'address' => sanitize($_POST['address'] ?? ''),
            'city' => sanitize($_POST['city'] ?? ''),
            'state' => sanitize($_POST['state'] ?? ''),
            'zip' => sanitize($_POST['zip'] ?? ''),
            'family_size' => intval($_POST['family_size'] ?? 1)
        ];
        
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate required fields
        if (empty($formData['first_name']) || empty($formData['last_name']) || 
            empty($formData['email']) || empty($password)) {
            $error = 'Please fill in all required fields.';
        } elseif (!validateEmail($formData['email'])) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } elseif (!empty($formData['phone']) && !validatePhone($formData['phone'])) {
            $error = 'Please enter a valid phone number.';
        } else {
            global $db;
            
            // Check if email already exists
            $check_query = "SELECT id FROM users WHERE email = :email";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->execute([':email' => $formData['email']]);
            
            if ($check_stmt->rowCount() > 0) {
                $error = 'Email already registered. Please use a different email or <a href="login.php">login here</a>.';
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new user
                $insert_query = "INSERT INTO users (first_name, last_name, email, password, phone, 
                                 address, city, state, zip_code, family_size) 
                                 VALUES (:first_name, :last_name, :email, :password, :phone, 
                                         :address, :city, :state, :zip, :family_size)";
                
                $insert_stmt = $db->prepare($insert_query);
                
                try {
                    $insert_stmt->execute([
                        ':first_name' => $formData['first_name'],
                        ':last_name' => $formData['last_name'],
                        ':email' => $formData['email'],
                        ':password' => $hashed_password,
                        ':phone' => $formData['phone'],
                        ':address' => $formData['address'],
                        ':city' => $formData['city'],
                        ':state' => $formData['state'],
                        ':zip' => $formData['zip'],
                        ':family_size' => $formData['family_size']
                    ]);
                    
                    $user_id = $db->lastInsertId();
                    
                    // Auto login after registration
                    startSession();
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_name'] = $formData['first_name'] . ' ' . $formData['last_name'];
                    $_SESSION['user_email'] = $formData['email'];
                    $_SESSION['user_role'] = ROLE_USER;
                    
                    // Log activity
                    logActivity($user_id, 'registration', 'New user registered');
                    
                    $success = 'Registration successful! Redirecting to dashboard...';
                    
                    // Redirect after 2 seconds
                    header('refresh:2;url=' . SITE_URL . '/user/dashboard.php');
                    
                } catch (PDOException $e) {
                    error_log("Registration error: " . $e->getMessage());
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

$pageTitle = 'Register';
include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-7">
        <div class="card shadow-lg border-0 rounded-lg">
            <div class="card-header bg-primary text-white text-center py-4">
                <i class="fas fa-hand-holding-heart fa-3x mb-2"></i>
                <h3 class="mb-0">Create an Account</h3>
                <p class="mb-0">Join our community to request food assistance</p>
            </div>
            
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" onsubmit="return validateForm()">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <!-- Name Fields -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">
                                <i class="fas fa-user text-primary"></i> First Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="first_name" 
                                   name="first_name" 
                                   value="<?php echo htmlspecialchars($formData['first_name'] ?? ''); ?>" 
                                   required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">
                                <i class="fas fa-user text-primary"></i> Last Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="last_name" 
                                   name="last_name" 
                                   value="<?php echo htmlspecialchars($formData['last_name'] ?? ''); ?>" 
                                   required>
                        </div>
                    </div>
                    
                    <!-- Email -->
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope text-primary"></i> Email Address <span class="text-danger">*</span>
                        </label>
                        <input type="email" 
                               class="form-control" 
                               id="email" 
                               name="email" 
                               value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>" 
                               required>
                    </div>
                    
                    <!-- Password Fields -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock text-primary"></i> Password <span class="text-danger">*</span>
                            </label>
                            <input type="password" 
                                   class="form-control" 
                                   id="password" 
                                   name="password" 
                                   required>
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">
                                <i class="fas fa-lock text-primary"></i> Confirm Password <span class="text-danger">*</span>
                            </label>
                            <input type="password" 
                                   class="form-control" 
                                   id="confirm_password" 
                                   name="confirm_password" 
                                   required>
                        </div>
                    </div>
                    
                    <!-- Phone -->
                    <div class="mb-3">
                        <label for="phone" class="form-label">
                            <i class="fas fa-phone text-primary"></i> Phone Number
                        </label>
                        <input type="tel" 
                               class="form-control" 
                               id="phone" 
                               name="phone" 
                               value="<?php echo htmlspecialchars($formData['phone'] ?? ''); ?>" 
                               placeholder="(555) 123-4567">
                    </div>
                    
                    <!-- Address -->
                    <div class="mb-3">
                        <label for="address" class="form-label">
                            <i class="fas fa-map-marker-alt text-primary"></i> Street Address
                        </label>
                        <input type="text" 
                               class="form-control" 
                               id="address" 
                               name="address" 
                               value="<?php echo htmlspecialchars($formData['address'] ?? ''); ?>">
                    </div>
                    
                    <!-- City, State, Zip -->
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label for="city" class="form-label">City</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="city" 
                                   name="city" 
                                   value="<?php echo htmlspecialchars($formData['city'] ?? ''); ?>">
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="state" class="form-label">State</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="state" 
                                   name="state" 
                                   value="<?php echo htmlspecialchars($formData['state'] ?? ''); ?>">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="zip" class="form-label">ZIP Code</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="zip" 
                                   name="zip" 
                                   value="<?php echo htmlspecialchars($formData['zip'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <!-- Family Size -->
                    <div class="mb-3">
                        <label for="family_size" class="form-label">
                            <i class="fas fa-users text-primary"></i> Family Size
                        </label>
                        <select class="form-control" id="family_size" name="family_size">
                            <option value="1" <?php echo ($formData['family_size'] ?? '') == 1 ? 'selected' : ''; ?>>1 person</option>
                            <option value="2" <?php echo ($formData['family_size'] ?? '') == 2 ? 'selected' : ''; ?>>2 people</option>
                            <option value="3" <?php echo ($formData['family_size'] ?? '') == 3 ? 'selected' : ''; ?>>3 people</option>
                            <option value="4" <?php echo ($formData['family_size'] ?? '') == 4 ? 'selected' : ''; ?>>4 people</option>
                            <option value="5" <?php echo ($formData['family_size'] ?? '') == 5 ? 'selected' : ''; ?>>5 people</option>
                            <option value="6" <?php echo ($formData['family_size'] ?? '') == 6 ? 'selected' : ''; ?>>6+ people</option>
                        </select>
                    </div>
                    
                    <!-- Terms -->
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                        <label class="form-check-label" for="terms">
                            I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-user-plus"></i> Create Account
                        </button>
                    </div>
                </form>
                
                <hr>
                
                <div class="text-center">
                    <p class="mb-2">Already have an account?</p>
                    <a href="login.php" class="btn btn-outline-success">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </a>
                </div>
                
                <div class="text-center mt-3">
                    <a href="<?php echo SITE_URL; ?>/index.php" class="text-muted">
                        <i class="fas fa-arrow-left"></i> Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function validateForm() {
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    const terms = document.getElementById('terms').checked;
    
    if (password.length < 6) {
        alert('Password must be at least 6 characters long');
        return false;
    }
    
    if (password !== confirm) {
        alert('Passwords do not match');
        return false;
    }
    
    if (!terms) {
        alert('You must agree to the Terms of Service');
        return false;
    }
    
    return true;
}

// Phone number formatting
document.getElementById('phone').addEventListener('input', function(e) {
    let x = e.target.value.replace(/\D/g, '').match(/(\d{0,3})(\d{0,3})(\d{0,4})/);
    e.target.value = !x[2] ? x[1] : '(' + x[1] + ') ' + x[2] + (x[3] ? '-' + x[3] : '');
});
</script>

<?php include '../includes/footer.php'; ?>