<?php
/**
 * Login Page
 * Allows users to sign in to their account
 */

require_once '../config/constants.php';
require_once '../includes/functions.php';

// Redirect if already logged in
redirectIfLoggedIn();

$error = '';
$email = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        
        // Validate inputs
        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } elseif (!validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            global $db;
            
            // Get user by email
            $query = "SELECT id, first_name, last_name, email, password, role, status 
                     FROM users WHERE email = :email";
            $stmt = $db->prepare($query);
            $stmt->execute([':email' => $email]);
            
            if ($stmt->rowCount() === 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Check if account is active
                if ($user['status'] !== USER_ACTIVE) {
                    $error = 'Your account has been deactivated. Please contact support.';
                } else {
                    // Verify password
                    if (password_verify($password, $user['password'])) {
                        // Start session
                        startSession();
                        
                        // Set session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['login_time'] = time();
                        
                        // Set remember me cookie (30 days)
                        if ($remember) {
                            $token = bin2hex(random_bytes(32));
                            $expiry = time() + (86400 * 30);
                            
                            // Store token in database
                            $update = "UPDATE users SET remember_token = :token WHERE id = :id";
                            $stmt = $db->prepare($update);
                            $stmt->execute([':token' => $token, ':id' => $user['id']]);
                            
                            setcookie('remember_token', $token, $expiry, '/', '', false, true);
                        }
                        
                        // Log activity
                        logActivity($user['id'], 'login', 'User logged in successfully');
                        
                        // Redirect based on role
                        if ($user['role'] === ROLE_ADMIN) {
                            header('Location: ' . SITE_URL . '/admin/dashboard.php');
                        } else {
                            header('Location: ' . SITE_URL . '/user/dashboard.php');
                        }
                        exit();
                    } else {
                        $error = 'Invalid email or password.';
                        logActivity(0, 'login_failed', "Failed login attempt for email: $email");
                    }
                }
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
}

$pageTitle = 'Login';
include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-lg border-0 rounded-lg">
            <div class="card-header bg-primary text-white text-center py-4">
                <i class="fas fa-hand-holding-heart fa-3x mb-2"></i>
                <h3 class="mb-0">Welcome Back!</h3>
                <p class="mb-0">Sign in to your account</p>
            </div>
            
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Demo Credentials -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Demo Credentials:</strong><br>
                    Email: john@example.com<br>
                    Password: password123
                </div>
                
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope text-primary"></i> Email Address
                        </label>
                        <input type="email" 
                               class="form-control <?php echo $error ? 'is-invalid' : ''; ?>" 
                               id="email" 
                               name="email" 
                               value="<?php echo htmlspecialchars($email); ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock text-primary"></i> Password
                        </label>
                        <input type="password" 
                               class="form-control <?php echo $error ? 'is-invalid' : ''; ?>" 
                               id="password" 
                               name="password" 
                               required>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-sign-in-alt"></i> Sign In
                        </button>
                    </div>
                </form>
                
                <hr>
                
                <div class="text-center">
                    <p class="mb-2">Don't have an account?</p>
                    <a href="register.php" class="btn btn-outline-success">
                        <i class="fas fa-user-plus"></i> Create Account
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

<?php include '../includes/footer.php'; ?>