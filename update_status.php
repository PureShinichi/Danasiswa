<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
checkLogin();

// Update handler
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];
    $st = $_POST['st'];
    $notes = strip_tags($_POST['notes'] ?? '');

    // Update status and notes in database
    $q = $pdo->prepare("UPDATE applications SET status = ?, staff_notes = ? WHERE id = ?");
    $q->execute([$st, $notes, $id]);
    
    setMsg("Application status and administrative notes have been synchronized.");
    
    // Redirect back to where they came from
    // Redirect back to our admin dashboard
    header("Location: admin_dashboard.php");
    exit;
}

header("Location: index.php");
exit;
?>
