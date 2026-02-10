<?php
/**
 * ims566 project - danasiswa
 * login and logout logic for the sistem - dont mess with this
 */
session_start();

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is an administrator
function isAdmin() {
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
}

// Redirect if not logged in or user missing from DB
function checkLogin() {
    global $pdo;
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
    
    // Safety check: ensure session user actually exists in the current DB context
    $st = $pdo->prepare("SELECT id, role FROM users WHERE id = ?");
    $st->execute([$_SESSION['user_id']]);
    $u = $st->fetch();
    if (!$u) {
        session_destroy();
        header("Location: login.php");
        exit;
    }
    $_SESSION['role'] = $u['role']; // Sync role from DB
}

// Redirect based on role
function redirectToDashboard() {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        // Normal student dashboard
        header("Location: dashboard.php");
    }
    exit;
}

// Global Role-Based Access Control
function checkAdmin() {
    checkLogin();
    if (!isAdmin()) {
        header("Location: dashboard.php");
        exit;
    }
}

// Global Message Messenger (Flash)
function setMsg($m, $t = 'success') {
    $_SESSION['flash'] = ['m' => $m, 't' => $t];
}

function getMsg() {
    if (isset($_SESSION['flash'])) {
        $msg = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $msg;
    }
    return null;
}
?>
