<?php
/**
 * ims566 project - danasiswa
 * register page - for new students to create account
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (isLoggedIn()) redirectToDashboard();

$err = "";
$bodyClass = "auth-body";
$pageCSS = "register.css";

// handle registration logic here
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usernm = trim($_POST['u']);
    $email_addr = trim($_POST['e']);
    $pass_raw = $_POST['p'];
    $full_nm = trim($_POST['n']);
    $ic_no = trim($_POST['ic']);
    $phone_no = trim($_POST['phone']);
    
    // check if username or email or ic already in system
    $sql_check = "SELECT id FROM users WHERE username = :u OR email = :e OR ic_number = :ic";
    $stmt_check = $pdo->prepare($sql_check);
    $stmt_check->execute(['u' => $usernm, 'e' => $email_addr, 'ic' => $ic_no]);

    if ($stmt_check->rowCount() > 0) {
        $err = "User already exist with that username, email or ic inside our system.";
    } else {
        // hash the password for security
        $hashed_password = password_hash($pass_raw, PASSWORD_BCRYPT);
        
        // finally insert the new student into users table
        $sql_insert = "INSERT INTO users (username, password, full_name, ic_number, phone_number, email, role) 
                       VALUES (:u, :p, :n, :ic, :ph, :e, 'student')";
        $stmt_ins = $pdo->prepare($sql_insert);
        $result = $stmt_ins->execute([
            'u'  => $usernm,
            'p'  => $hashed_password,
            'n'  => $full_nm,
            'ic' => $ic_no,
            'ph' => $phone_no,
            'e'  => $email_addr
        ]);

        if ($result) {
            $success = true; // Use a flag for the popup
        } else {
            $err = "Something went wrong during registration. Please try again.";
        }
    }
}

include 'includes/head.php';
?>

<?php if(isset($success) && $success): ?>
    <!-- success popup -->
    <div class="modal fade" id="regSuccessModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 bg-dark text-white shadow-lg">
                <div class="modal-body text-center p-5">
                    <div class="mb-4">
                        <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                    </div>
                    <h3 class="fw-800 mb-2">Registration Success!</h3>
                    <p class="text-white-50 mb-4">Your account has been created successfully. You can now access the portal.</p>
                    <a href="login.php" class="btn btn-primary w-100 py-3 rounded-pill fw-bold shadow-sm">LOG IN NOW</a>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var myModal = new bootstrap.Modal(document.getElementById('regSuccessModal'));
            myModal.show();
        });
    </script>
<?php endif; ?>

<div class="auth-main">
    <div class="auth-split-layout">
        <!-- Brand Side (Left) -->
        <div class="auth-brand-side animate__animated animate__fadeInLeft">
            <img src="assets/img/danalogo.png" alt="Logo" class="auth-logo">
            <h1 class="brand-title">DANA<span>SISWA</span></h1>
            <p class="brand-subtitle">National Integrated Student Financial Assistance Portal. Empowering the future of Malaysian students.</p>
        </div>

        <!-- Card Side (Right) -->
        <div class="auth-card-side animate-scale-in">
            <div class="glass-card">
                <div class="text-center mb-4">
                    <h3 class="fw-800 text-primary mb-1">REGISTER</h3>
                    <p class="text-muted small text-uppercase tracking-widest">New Student Account</p>
                </div>

                <?php if($err): ?>
                    <div class="alert alert-danger border-0 rounded-3 small mb-4 py-3">
                        <i class="bi bi-exclamation-circle-fill me-2"></i> <?= $err ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Full Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="n" required class="form-control" placeholder="Full Name">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="e" required class="form-control" placeholder="Email Address">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label class="form-label small fw-bold">MyKad Number (IC)</label>
                            <input type="text" name="ic" required class="form-control" placeholder="000000000000">
                        </div>
                        <div class="col-md-6 mb-4">
                            <label class="form-label small fw-bold">Phone Number</label>
                            <input type="text" name="phone" required class="form-control" placeholder="012-3456789">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-4">
                            <label class="form-label small fw-bold">Username</label>
                            <input type="text" name="u" required class="form-control" placeholder="Username">
                        </div>
                        <div class="col-6 mb-4">
                            <label class="form-label small fw-bold">Password</label>
                            <input type="password" name="p" required class="form-control" placeholder="Password">
                        </div>
                    </div>

                    <button class="btn-register w-100 shadow-sm mt-2">REGISTER</button>
                </form>

                <div class="mt-4 text-center small">
                    <span class="text-muted">Have account?</span> 
                    <a href="login.php" class="login-link ms-1">Log In</a>
                </div>
            </div>
            
        </div>
    </div>
</div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
</body>
</html>
