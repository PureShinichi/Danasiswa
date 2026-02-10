<?php
/**
 * ims566 project - danasiswa
 * admin dashbord - where admin manage applications
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';
checkAdmin();

// 1. Get any search or filter inputs from the URL
$search_query = "";
if (isset($_GET['s'])) {
    $search_query = $_GET['s'];
}

$status_selected = "";
if (isset($_GET['status'])) {
    $status_selected = $_GET['status'];
}

// 2. Prepare the basic SQL to get applications and joining with users table
$sql = "SELECT a.*, u.full_name FROM applications a JOIN users u ON a.user_id = u.id";
$parameters = [];
$where_clauses = [];

// If user is searching for something
if ($search_query != "") {
    $where_clauses[] = "(u.full_name LIKE ? OR a.ic_number LIKE ? OR a.university LIKE ?)";
    $parameters[] = "%$search_query%"; 
    $parameters[] = "%$search_query%"; 
    $parameters[] = "%$search_query%";
}

// If user is filtering by status
if ($status_selected != "") {
    $where_clauses[] = "a.status = ?";
    $parameters[] = $status_selected;
}

// Add WHERE conditions if we have any
if (count($where_clauses) > 0) {
    $sql = $sql . " WHERE " . implode(" AND ", $where_clauses);
}

// Final sort order (newest first)
$sql = $sql . " ORDER BY a.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($parameters);
$all_apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Get some basic numbers for the top boxes
$count_pending = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'PENDING'")->fetchColumn();
$count_approved = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'APPROVED'")->fetchColumn();

// Setup the page design
$pageCSS = ["base.css", "dashboard.css"];
include 'includes/header.php';
?>

<div class="row mb-5 py-4 align-items-end animate__animated animate__fadeIn">
    <div class="col-lg-6">
        <h2 class="fw-800 display-5 mb-1 text-primary">Admin Control Center</h2>
        <p class="text-muted fw-500">Global oversight of scholarship programs and system access.</p>
    </div>
    <div class="col-lg-6">
        <div class="row g-3 justify-content-end">
            <div class="col-md-4">
                <a href="admin_users.php" class="card p-4 text-center text-decoration-none h-100 bg-glass hover-lift">
                    <i class="bi bi-people-fill h3 d-block mb-2 text-white"></i>
                    <span class="tiny text-uppercase d-block mb-2 text-white-50 tracking-widest">User Directory</span>
                    <span class="small fw-800 text-primary border border-primary border-opacity-25 px-2 py-1 rounded-pill">MANAGE ACCESS</span>
                </a>
            </div>
            <div class="col-md-4">
                <div class="card p-4 text-center h-100 bg-glass">
                    <i class="bi bi-hourglass-split h4 d-block mb-2 text-warning opacity-50"></i>
                    <span class="text-white-50 tiny text-uppercase d-block mb-2 tracking-widest">Queue Length</span>
                    <h2 class="fw-800 text-warning mb-0 display-6"><?= $count_pending ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-4 text-center h-100 bg-glass">
                    <i class="bi bi-check2-circle h4 d-block mb-2 text-success opacity-50"></i>
                    <span class="text-white-50 tiny text-uppercase d-block mb-2 tracking-widest">Annual Approvals</span>
                    <h2 class="fw-800 text-success mb-0 display-6"><?= $count_approved ?></h2>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="card p-4 mb-4">
    <form method="GET" class="row g-3 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" name="s" value="<?= htmlspecialchars($search_query) ?>" class="form-control" placeholder="Search by Student, IC, or University...">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="PENDING" <?= $status_selected=='PENDING'?'selected':'' ?>>PENDING</option>
                <option value="UNDER REVIEW" <?= $status_selected=='UNDER REVIEW'?'selected':'' ?>>UNDER REVIEW</option>
                <option value="APPROVED" <?= $status_selected=='APPROVED'?'selected':'' ?>>APPROVED</option>
                <option value="REJECTED" <?= $status_selected=='REJECTED'?'selected':'' ?>>REJECTED</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100 shadow-sm fw-bold">Filter</button>
        </div>
        <div class="col-md-2 text-end">
            <?php if ($search_query != "" || $status_selected != "") { ?>
                <a href="admin_dashboard.php" class="btn btn-link link-secondary small">Clear Filters</a>
            <?php } ?>
        </div>
    </form>
</div>

<!-- Admin Detailed Table -->
<div class="table-container mb-5">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4 py-3">Student Name</th>
                    <th>Fund Type</th>
                    <th>Institutions</th>
                    <th>Academic Status</th>
                    <th width="240">Quick Decision</th>
                    <th class="text-end pe-4">Detailed View</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($all_apps)) { ?>
                    <tr><td colspan="6" class="text-center py-5">No matching student records found.</td></tr>
                <?php } else { ?>
                    <?php foreach($all_apps as $app_data) { ?>
                    <tr>
                        <td class="ps-4">
                            <div class="fw-bold h6 mb-0"><?= htmlspecialchars($app_data['full_name']) ?></div>
                            <small class="text-white-50 font-monospace"><?= htmlspecialchars($app_data['ic_number']) ?></small>
                        </td>
                        <td>
                            <?php if (!empty($app_data['aid_type']) && !in_array($app_data['aid_type'], ['NOT SPECIFIED', 'UNSPECIFIED', ''])): ?>
                                <span class="badge bg-dark bg-opacity-75 border border-white border-opacity-10 px-3 py-2 text-primary fw-bold"><?= htmlspecialchars($app_data['aid_type']) ?></span>
                            <?php else: ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 small fw-bold">
                                    <i class="bi bi-exclamation-triangle me-1"></i> <?= (!empty($app_data['aid_type']) && $app_data['aid_type'] !== 'NOT SPECIFIED') ? htmlspecialchars($app_data['aid_type']) : 'MISSING TYPE' ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="small fw-semibold"><?= htmlspecialchars($app_data['university']) ?></div>
                        </td>
                        <td>
                            <div class="small mb-1">CGPA: <span class="fw-bold text-primary"><?= number_format($app_data['cgpa'], 2) ?></span></div>
                            <div class="small text-white-50">Sem: <?= htmlspecialchars($app_data['current_semester']) ?></div>
                        </td>
                        <td>
                            <form action="update_status.php" method="POST">
                                <input type="hidden" name="id" value="<?= $app_data['id'] ?>">
                                <?php
                                    $st_color = "text-warning";
                                    if ($app_data['status'] == 'APPROVED') { $st_color = "text-success"; }
                                    if ($app_data['status'] == 'REJECTED') { $st_color = "text-danger"; }
                                    if ($app_data['status'] == 'UNDER REVIEW') { $st_color = "text-info"; }
                                ?>
                                <select name="st" onchange="this.form.submit()" class="form-select form-select-sm fw-800 bg-glass-heavy border-opacity-25 shadow-sm <?= $st_color ?>" style="cursor: pointer; min-width: 160px;">
                                    <option value="PENDING" <?= $app_data['status']=='PENDING'?'selected':'' ?>>PENDING</option>
                                    <option value="UNDER REVIEW" <?= $app_data['status']=='UNDER REVIEW'?'selected':'' ?>>UNDER REVIEW</option>
                                    <option value="APPROVED" <?= $app_data['status']=='APPROVED'?'selected':'' ?>>APPROVED</option>
                                    <option value="REJECTED" <?= $app_data['status']=='REJECTED'?'selected':'' ?>>REJECTED</option>
                                </select>
                            </form>
                        </td>
                        <td class="text-end pe-4">
                            <a href="view_application.php?id=<?= $app_data['id'] ?>" class="btn btn-sm btn-light rounded-pill px-3">Review File</a>
                        </td>
                    </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
</div>

<?php include 'includes/footer.php'; ?>
