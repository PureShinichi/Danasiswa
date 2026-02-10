<?php
/**
 * ims566 project - danasiswa
 * landing page for the portal - first thing people see
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';

// If already logged in, skip landing
if (isLoggedIn()) redirectToDashboard();

$pageCSS = "landing.css";
include 'includes/head.php';
?>

<div class="landing-background"></div>

<div class="landing-container">
    <img src="assets/img/danalogo.png" alt="Danasiswa Logo" class="logo-animation">
    
    <h1 class="welcome-title">DANA<span>SISWA</span> Portal</h1>
    
    <p class="welcome-subtitle">
        National Integrated Student Financial Assistance Management Interface. 
        Secure, Transparent, and Student-First.
    </p>
    
    <div class="mt-4">
        <a href="login.php" class="btn-landing-login">Log in</a>
    </div>
</div>

<?php 
// No navbar here, just the base scripts
?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
</body>
</html>
