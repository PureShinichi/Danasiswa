<?php
/**
 * ims566 project - danasiswa
 * manage users accounts for admin only
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';
checkAdmin();

$msg = "";
$msgType = "success";

// 1. Handle deleting a user from the system
if (isset($_GET['delete'])) {
    $id_to_delete = $_GET['delete'];
    $current_admin_id = $_SESSION['user_id'];
    
    // Safety check: Don't let the admin delete themselves!
    if ($id_to_delete != $current_admin_id) { 
        $sql = "DELETE FROM users WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_to_delete]);
        
        setMsg("User successfully removed from the system.", "warning");
    } else {
        setMsg("Critical Error: You cannot delete your own administrative account.", "danger");
    }
    
    // Refresh the page
    header("Location: admin_users.php");
    exit;
}

// 2. Handle adding a new user OR updating an existing user
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_action = $_POST['action'];
    $usernm      = trim($_POST['username']);
    $fullname    = trim($_POST['full_name']);
    $email_addr  = trim($_POST['email']);
    $access_role = $_POST['role'];
    $pass_word   = $_POST['password'];

    // CASE: ADDING A NEW USER
    if ($form_action == 'create') {
        // Check if username is already taken
        $check_sql = "SELECT id FROM users WHERE username = ?";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->execute([$usernm]);
        
        if ($check_stmt->fetch()) {
            setMsg("Username already exists in the system.", "danger");
        } else {
            // Securely hash the password
            $hashed_pass = password_hash($pass_word, PASSWORD_DEFAULT);
            
            $insert_sql = "INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = $pdo->prepare($insert_sql);
            $insert_stmt->execute([$usernm, $hashed_pass, $fullname, $email_addr, $access_role]);
            
            setMsg("New user '$usernm' has been created successfully!");
        }
        
    // CASE: UPDATING AN EXISTING USER
    } else if ($form_action == 'update') {
        $user_id_to_edit = $_POST['user_id'];
        
        // If the admin typed a new password
        if ($pass_word != "") {
            $hashed_pass = password_hash($pass_word, PASSWORD_DEFAULT);
            $update_sql = "UPDATE users SET username=?, password=?, full_name=?, email=?, role=? WHERE id=?";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([$usernm, $hashed_pass, $fullname, $email_addr, $access_role, $user_id_to_edit]);
        } else {
            // Keep the old password (don't update password column)
            $update_sql = "UPDATE users SET username=?, full_name=?, email=?, role=? WHERE id=?";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([$usernm, $fullname, $email_addr, $access_role, $user_id_to_edit]);
        }
        
        setMsg("User information updated successfully.");
    }
    
    // Refresh page to show changes
    header("Location: admin_users.php");
    exit;
}

// 3. Get all users from the database to show in the table
$stmt = $pdo->query("SELECT * FROM users ORDER BY role ASC, full_name ASC");
$all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageCSS = ["base.css", "dashboard.css", "forms.css"];
include 'includes/header.php';
?>
<style>
    .table thead th {
        background: rgba(255, 255, 255, 0.02) !important;
        color: rgba(255, 255, 255, 0.5) !important;
    }
    .card {
        background: rgba(15, 23, 42, 0.5) !important;
    }
</style>

<div class="row mb-4 align-items-center">
    <div class="col">
        <h2 class="fw-800 text-primary mb-1">User Management</h2>
        <p class="text-white-50">Provision and audit system access levels across Student, Staff, and Admin tiers.</p>
    </div>
    <div class="col-auto">
        <button class="btn-premium" data-bs-toggle="modal" data-bs-target="#userModal" onclick="prepareModal('create')">
            <i class="bi bi-person-plus-fill"></i> Provision New User
        </button>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr class="border-0">
                    <th class="ps-4 text-white-50 small fw-bold text-uppercase tracking-widest border-0 py-4">Identity</th>
                    <th class="text-white-50 small fw-bold text-uppercase tracking-widest border-0 py-4">Email Address</th>
                    <th class="text-white-50 small fw-bold text-uppercase tracking-widest border-0 py-4">Access Role</th>
                    <th class="text-white-50 small fw-bold text-uppercase tracking-widest border-0 py-4">Created</th>
                    <th class="text-end pe-4 text-white-50 small fw-bold text-uppercase tracking-widest border-0 py-4">System Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($all_users as $user_data) { ?>
                <tr>
                    <td class="ps-4">
                        <div class="d-flex align-items-center">
                            <div class="avatar-sm bg-primary bg-opacity-10 text-primary rounded-circle p-2 me-3 text-center" style="width: 40px; height: 40px;">
                                <i class="bi bi-person-circle"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-white"><?= htmlspecialchars($user_data['full_name']) ?></div>
                                <div class="text-white-50 small font-monospace">@<?= htmlspecialchars($user_data['username']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="text-white"><?= htmlspecialchars($user_data['email']) ?></td>
                    <td>
                        <?php 
                        $status_badge = 'secondary';
                        if ($user_data['role'] == 'admin') { $status_badge = 'danger'; }
                        if ($user_data['role'] == 'student') { $status_badge = 'success'; }
                        ?>
                        <span class="badge badge-pill bg-<?= $status_badge ?> bg-opacity-10 text-<?= $status_badge ?>">
                            <?= strtoupper($user_data['role']) ?>
                        </span>
                    </td>
                    <td class="small text-white-50"><?= date('M d, Y', strtotime($user_data['created_at'])) ?></td>
                    <td class="text-end pe-4">
                        <div class="btn-group">
                            <button class="btn btn-sm btn-outline-primary border-0" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#userModal" 
                                    onclick='prepareModal("update", <?= htmlspecialchars(json_encode($user_data), ENT_QUOTES) ?>)'>
                                <i class="bi bi-pencil-square"></i>
                            </button>
                            <?php if ($user_data['id'] != $_SESSION['user_id']) { ?>
                                <a href="?delete=<?= $user_data['id'] ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('Revoke access for this user permanently?')">
                                    <i class="bi bi-trash3-fill"></i>
                                </a>
                            <?php } ?>
                        </div>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Creative Modal for Add/Edit -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border border-white border-opacity-10 rounded-4 shadow-lg bg-dark">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-800 text-primary" id="modalTitle">Provision User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="user_id" id="userId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Full Legal Name</label>
                        <input type="text" name="full_name" id="fullName" required class="form-control">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">System Username</label>
                            <input type="text" name="username" id="username" required class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Access Role</label>
                            <select name="role" id="role" class="form-select">
                                <option value="student">Student</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email Address</label>
                        <input type="email" name="email" id="email" required class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold" id="passLabel">Portal Password</label>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Minimum 6 characters">
                        <small class="text-muted" id="passHint"></small>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 p-4 mt-n2">
                    <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold shadow">EXECUTE PROVISIONING</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script>
function prepareModal(action, user = null) {
    const title = document.getElementById('modalTitle');
    const formAction = document.getElementById('formAction');
    const userId = document.getElementById('userId');
    const fullName = document.getElementById('fullName');
    const username = document.getElementById('username');
    const role = document.getElementById('role');
    const email = document.getElementById('email');
    const passLabel = document.getElementById('passLabel');
    const passHint = document.getElementById('passHint');

    if (action === 'create') {
        title.innerText = 'Provision New User';
        formAction.value = 'create';
        userId.value = '';
        fullName.value = '';
        username.value = '';
        role.value = 'student';
        email.value = '';
        passLabel.innerText = 'Account Password';
        passHint.innerText = 'Required for new accounts.';
        document.getElementById('password').required = true;
    } else {
        title.innerText = 'Update User Credentials';
        formAction.value = 'update';
        userId.value = user.id;
        fullName.value = user.full_name;
        username.value = user.username;
        role.value = user.role;
        email.value = user.email;
        passLabel.innerText = 'Update Password';
        passHint.innerText = 'Leave blank to keep current password.';
        document.getElementById('password').required = false;
    }
}
</script>

<?php include 'includes/footer.php'; ?>
