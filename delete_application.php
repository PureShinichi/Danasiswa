<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
checkLogin();

// Delete handler
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $u_id = $_SESSION['user_id'];

    // Only allow deletion if pending and belongs to user
    $q = $pdo->prepare("DELETE FROM applications WHERE id = ? AND user_id = ? AND status = 'PENDING'");
    $q->execute([$id, $u_id]);
    
    setMsg("Application has been cancelled.");
}

header("Location: index.php");
exit;
?>
