<?php
/**
 * IMS566 - Project Danasiswa
 * Component: Staff Dashboard
 * Description: Working dashboard for staff to review and process applications.
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';
checkStaff();

// Fetch Pending and Under Review applications
$stmt = $pdo->query("SELECT a.*, u.full_name FROM applications a JOIN users u ON a.user_id = u.id WHERE a.status IN ('PENDING', 'UNDER REVIEW') ORDER BY a.id DESC");
$worklist = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats for staff
$totalPending = count($worklist);
$totalApproved = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'APPROVED'")->fetchColumn();

$pageCSS = ["base.css", "dashboard.css"];
include 'includes/header.php';
?>

<div class="row mb-5 py-4 align-items-center">
    <div class="col-lg-6">
        <h1 class="fw-800 mb-1 animate__animated animate__fadeInDown">Staff Evaluation Portal 📝</h1>
        <p class="text-white-50 lead fw-500">Systematic verification and processing of student aid dossiers.</p>
    </div>
    <div class="col-lg-6 text-lg-end animate__animated animate__fadeInRight">
        <div class="bg-glass p-3 rounded-4 shadow-sm d-inline-flex align-items-center border border-white border-opacity-10">
            <div class="me-3 text-start ps-2">
                <span class="text-white-50 tiny d-block">Operator Status</span>
                <span class="fw-bold text-success">Active & Online</span>
            </div>
            <div class="bg-success bg-opacity-10 p-2 rounded-circle">
                <div class="spinner-grow text-success spinner-grow-sm" role="status"></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="card stat-widget h-100 border-0 shadow-sm animate__animated animate__fadeInUp">
            <i class="bi bi-clock-history stat-icon text-warning"></i>
            <span class="text-muted small fw-bold text-uppercase tracking-widest">Awaiting Action</span>
            <h2 class="fw-800 mt-2 mb-0 display-5 text-warning"><?= $totalPending ?></h2>
            <p class="text-muted small mb-0 mt-2">Dossiers pending verification</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-widget h-100 border-0 shadow-sm animate__animated animate__fadeInUp" style="animation-delay: 0.1s;">
            <i class="bi bi-patch-check-fill stat-icon text-success"></i>
            <span class="text-muted small fw-bold text-uppercase tracking-widest">Processed Files</span>
            <h2 class="fw-800 mt-2 mb-0 display-5 text-success"><?= $totalApproved ?></h2>
            <p class="text-muted small mb-0 mt-2">Approved for fund disbursement</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-widget h-100 border-0 shadow-sm animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
            <i class="bi bi-shield-check stat-icon text-primary"></i>
            <span class="text-muted small fw-bold text-uppercase tracking-widest">SLA Accuracy</span>
            <h2 class="fw-800 mt-2 mb-0 display-5 text-primary">99.4%</h2>
            <p class="text-muted small mb-0 mt-2">System reliability metrics</p>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 animate__animated animate__fadeIn">
    <div class="card-header bg-transparent border-0 p-4 d-flex justify-content-between align-items-center">
        <h5 class="fw-800 mb-0">Active Review Worklist</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-bold">REAL-TIME DATA</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Reference No</th>
                        <th>Applicant Name</th>
                        <th>Aid Program</th>
                        <th>CGPA</th>
                        <th>Submission Date</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Processing</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($worklist)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-check2-circle display-4 text-success d-block mb-3"></i>
                                <p class="text-muted">Incredible! The worklist is completely processed.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($worklist as $row): ?>
                        <tr>
                            <td class="ps-4"><span class="font-monospace fw-bold text-primary">#DNS-<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT) ?></span></td>
                            <td><div class="fw-600"><?= $row['full_name'] ?></div></td>
                            <td><span class="small fw-bold text-muted"><?= $row['aid_type'] ?></span></td>
                            <td><span class="badge bg-dark bg-opacity-50 text-white border border-white border-opacity-10"><?= number_format($row['cgpa'], 2) ?></span></td>
                            <td><span class="text-muted small"><?= date('d M Y', strtotime($row['created_at'])) ?></span></td>
                            <td>
                                <?php if($row['status'] == 'PENDING'): ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning px-3 py-2">PENDING</span>
                                <?php else: ?>
                                    <span class="badge bg-info bg-opacity-10 text-info px-3 py-2">UNDER REVIEW</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="view_application.php?id=<?= $row['id'] ?>" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">
                                    <i class="bi bi-search me-1"></i> EVALUATE
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
