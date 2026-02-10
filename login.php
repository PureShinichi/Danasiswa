<?php
/**
 * ims566 project - danasiswa
 * login page for everyone - student or admin
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (isLoggedIn()) redirectToDashboard();

$err = "";
$bodyClass = "auth-body";
$pageCSS = "login.css";

// Login processor
// This part handles the form submission when user clicks login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_input = trim($_POST['u']); // Can be username or IC
    $password_input = $_POST['p'];
    $role_selected = $_POST['role_intent'] ?? 'student';

    // Search for the user in our database
    $sql = "SELECT * FROM users WHERE username = :input OR ic_number = :input";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['input' => $user_input]);
    $user_record = $stmt->fetch(PDO::FETCH_ASSOC);

    // Check if user exists and password is correct
    if ($user_record && password_verify($password_input, $user_record['password'])) {
        
        // Validation for roles (Admin can go anywhere, Student is restricted)
        if ($user_record['role'] == 'admin') {
            // Admin has full access
            $_SESSION['user_id'] = $user_record['id'];
            $_SESSION['role'] = $user_record['role'];
            $_SESSION['full_name'] = $user_record['full_name'];
            redirectToDashboard();
        } else if ($user_record['role'] == $role_selected) {
            // Student role match
            $_SESSION['user_id'] = $user_record['id'];
            $_SESSION['role'] = $user_record['role'];
            $_SESSION['full_name'] = $user_record['full_name'];
            redirectToDashboard();
        } else {
            // Wrong role selected
            $err = "Access Denied: You do not have " . strtoupper($role_selected) . " privileges.";
        }
    } else {
        // Generic error for security
        $err = "Authentication Failed: Check your username/IC and password.";
    }
}

include 'includes/head.php';
?>

<div class="auth-main">
    <div class="auth-split-layout">
        <!-- Brand Side (Left) -->
        <div class="auth-brand-side animate__animated animate__fadeInLeft">
            <img src="assets/img/danalogo.png" alt="Logo" class="auth-logo">
            <h1 class="brand-title">DANA<span>SISWA</span></h1>
            <p class="brand-subtitle">National Integrated Student Financial Assistance Portal. Empowering the future of Malaysian students.</p>
        </div>

        <!-- Card Side (Right) -->
        <div class="auth-card-side animate-slide-up">
            <div class="glass-card">
                <div class="text-center mb-4">
                    <h3 class="fw-800 text-primary mb-1">LOG IN</h3>
                    <p class="text-muted small text-uppercase tracking-widest">Portal Access</p>
                </div>

                <?php if($err): ?>
                    <div class="alert alert-danger border-0 rounded-3 small mb-4 py-3">
                        <i class="bi bi-exclamation-circle-fill me-2"></i> <?= $err ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="loginForm">
                    <input type="hidden" name="role_intent" id="role_intent" value="student">
                    
                    <div class="role-selector">
                        <button type="button" class="role-btn active" onclick="setRole('student', this)">STUDENT</button>
                        <button type="button" class="role-btn" onclick="setRole('admin', this)">ADMIN</button>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username</label>
                        <input type="text" name="u" required class="form-control" placeholder="Username">
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Password</label>
                        <input type="password" name="p" required class="form-control" placeholder="Password">
                    </div>
                    
                    <button class="btn-login shadow-sm">LOG IN</button>
                </form>

                <div class="mt-4 text-center small">
                    <span class="text-muted">No account?</span> 
                    <a href="register.php" class="register-link ms-1">Register</a>
                </div>
            </div>
            
        </div>
    </div>
</div>


<script>
function setRole(role, btn) {
    document.getElementById('role_intent').value = role;
    document.querySelectorAll('.role-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}
</script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
</body>
</html>
