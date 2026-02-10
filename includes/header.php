<?php
/**
 * IMS566 - Project Danasiswa
 * Component: Header & Navigation
 * Description: Main layout header with role-based navigation.
 */
require_once 'includes/auth.php'; 
include 'includes/head.php';
?>
    <nav class="navbar navbar-expand-lg sticky-top no-print">
        <div class="container uppercase tracking-wider">
            <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
                <img src="assets/img/danalogo.png" alt="Logo" class="me-3" style="height: 45px; width: auto;">
                <div class="brand-text">DANA<span>SISWA</span></div>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="ms-auto d-flex align-items-center">
                    <?php if (isLoggedIn()): ?>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                            <a class="nav-link px-3 fw-bold text-primary" href="admin_dashboard.php">Admin Panel</a>
                        <?php elseif ($_SESSION['role'] == 'staff'): ?>
                            <a class="nav-link px-3 fw-bold text-primary" href="staff_dashboard.php">Staff Portal</a>
                        <?php endif; ?>

                        <?php if ($_SESSION['role'] == 'student'): ?>
                            <a class="nav-link px-3" href="dashboard.php">Student Hub</a>
                            <a class="nav-link btn-mohon ms-2" href="qualification.php">Apply Now</a>
                        <?php endif; ?>
                        
                        <div class="ms-4 ps-4 border-start border-light border-opacity-25 d-none d-lg-block">
                            <span class="small text-white-50 d-block" style="line-height: 1;">Portal Access: <span class="text-primary fw-bold"><?= strtoupper($_SESSION['role']) ?></span></span>
                            <span class="fw-bold text-white"><?= $_SESSION['full_name'] ?></span>
                        </div>
                        
                        <a class="nav-link ms-4 logout-btn" href="logout.php">
                            <i class="bi bi-power"></i> Logout
                        </a>
                    <?php else: ?>
                        <a class="nav-link px-3" href="login.php">Login</a>
                        <a class="btn btn-mohon ms-3" href="register.php">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <div class="container pb-5">
        <?php $msg = getMsg(); if ($msg): ?>
            <div class="alert alert-<?= $msg['t'] ?> alert-dismissible fade show border-0 shadow-sm rounded-4 py-3 mb-4">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <svg width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
                        </svg>
                    </div>
                    <div><?= $msg['m'] ?></div>
                </div>
                <button class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
