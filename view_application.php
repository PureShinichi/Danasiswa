<?php
/**
 * ims566 - danasiswa portal
 * view application - student and admin can see details here
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';
checkLogin();

// grab application id from url
$app_id = $_GET['id'];

// get application data from db and join with users table for name/email
$sql = "SELECT a.*, u.full_name, u.email FROM applications a JOIN users u ON a.user_id = u.id WHERE a.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$app_id]);
$application_data = $stmt->fetch(PDO::FETCH_ASSOC);

// security check - only owner or admin can see this page
if (!$application_data || ($application_data['user_id'] != $_SESSION['user_id'] && !isAdmin())) {
    header("Location: index.php"); 
    exit;
}

// decode the extra details from json format into array
$extra_details = [];
if ($application_data['extra_data'] != "") {
    $extra_details = json_decode($application_data['extra_data'], true);
}

$pageCSS = ["base.css", "dashboard.css"];
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-5 no-print">
    <div>
        <a href="index.php" class="btn btn-link text-decoration-none text-muted p-0 mb-2 small"><i class="bi bi-arrow-left me-1"></i> BACK TO DASHBOARD</a>
        <h4 class="fw-800 text-primary mb-0">Applications Documents</h4>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn-premium">
            <i class="bi bi-printer-fill me-2"></i> EXPORT TO PDF
        </button>
    </div>
</div>

<div class="card p-0 border-0 bg-transparent rounded-4 overflow-hidden mb-5 animate__animated animate__fadeInUp">
    <div class="p-5" style="background: linear-gradient(135deg, var(--primary) 0%, #0c4a6e 100%);">
        <div class="row align-items-center">
            <div class="col-md-7 text-white">
                <div class="d-flex align-items-center mb-3">
                    <img src="assets/img/danasiswa_white.png" alt="Logo" class="me-3" style="height: 50px;" onerror="this.src='assets/img/danalogo.png'">
                    <div>
                        <h2 class="fw-800 mb-0">DANASISWA</h2>
                        <div class="tiny tracking-widest opacity-75">GOVERNMENT OF MALAYSIA PORTAL</div>
                    </div>
                </div>
                <span class="badge bg-accent text-dark fw-bold px-3 py-2 rounded-pill"><?= ($application_data['aid_type'] && $application_data['aid_type'] !== 'NOT SPECIFIED') ? $application_data['aid_type'] : 'UNSPECIFIED FUND' ?></span>
                <div class="h4 font-monospace mt-3 fw-800 text-accent-light tracking-tighter">REF: #DNS-<?= str_pad($application_data['id'], 5, '0', STR_PAD_LEFT) ?></div>
            </div>
            <div class="col-md-5 text-md-end text-white">
                <?php 
                $status_color = 'warning';
                if ($application_data['status'] == 'APPROVED') { $status_color = 'success'; }
                if ($application_data['status'] == 'REJECTED') { $status_color = 'danger'; }
                if ($application_data['status'] == 'UNDER REVIEW') { $status_color = 'info'; }
                ?>
                <h1 class="fw-800 text-<?= $status_color ?> mb-0 display-4"><?= $application_data['status'] ?></h1>
                <div class="small opacity-50 mt-1">Generated: <?= date('d M Y H:i') ?></div>
            </div>
        </div>
    </div>

    <div class="card-body p-5">
        <div class="row g-5">
            <!-- left side: student info and studies -->
            <div class="col-md-7">
                <h6 class="text-primary fw-800 text-uppercase border-bottom border-2 pb-2 mb-4">
                    <i class="bi bi-person-fill me-2"></i> Student Profile
                </h6>
                <div class="row mb-4">
                    <div class="col-6">
                        <label class="text-white-50 tiny d-block fw-bold mb-1">FULL NAME</label>
                        <span class="fw-bold text-white h5"><?= $application_data['full_name'] ?></span>
                    </div>
                    <div class="col-6">
                        <label class="text-white-50 tiny d-block fw-bold mb-1">IDENTITY (IC)</label>
                        <span class="fw-bold font-monospace text-white h5"><?= $application_data['ic_number'] ?></span>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-6">
                        <label class="text-white-50 tiny d-block fw-bold mb-1">PHONE NUMBER</label>
                        <span class="fw-bold text-white h6"><?= $application_data['phone'] ?></span>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-white-50 tiny d-block fw-bold mb-1">PERMANENT ADDRESS</label>
                    <span class="fw-bold text-white"><?= $application_data['address'] ?>, <?= $application_data['postcode'] ?> <?= $application_data['city'] ?>, <?= $application_data['state'] ?></span>
                </div>

                <h6 class="text-primary fw-800 text-uppercase border-bottom border-2 pb-2 mb-4 mt-5">
                    <i class="bi bi-mortarboard-fill me-2"></i> Academic Record
                </h6>
                <div class="row">
                    <div class="col-12 mb-3">
                        <label class="text-white-50 tiny d-block fw-bold mb-1">INSTITUTION</label>
                        <span class="fw-bold text-white"><?= $application_data['university'] ?></span>
                    </div>
                    <div class="col-8">
                        <label class="text-white-50 tiny d-block fw-bold mb-1">PROGRAM STUDY</label>
                        <span class="fw-bold text-white"><?= $application_data['course_name'] ?> (Semester <?= $application_data['current_semester'] ?>)</span>
                    </div>
                    <div class="col-4 text-end">
                        <label class="text-white-50 tiny d-block fw-bold mb-1">RESULT (CGPA)</label>
                        <span class="h4 fw-800 text-accent"><?= $application_data['cgpa'] ?></span>
                    </div>
                </div>

                <!-- show extra requirements dynamicly -->
                <?php if (count($extra_details) > 0) { ?>
                <h6 class="text-primary fw-800 text-uppercase border-bottom border-2 pb-2 mb-4 mt-5">
                    <i class="bi bi-stars me-2"></i> Specialized Details
                </h6>
                <div class="bg-glass p-4 rounded-4 border border-white border-opacity-10 shadow-sm">
                    <?php foreach($extra_details as $label => $value) { ?>
                        <div class="mb-3">
                            <label class="text-white-50 tiny d-block fw-bold text-uppercase mb-1"><?= str_replace('_', ' ', $label) ?></label>
                            <span class="fw-bold text-white"><?= nl2br(htmlspecialchars($value)) ?></span>
                        </div>
                    <?php } ?>
                </div>
                <?php } ?>
            </div>

            <!-- right side: finance and evidence files -->
            <div class="col-md-5">
                <h6 class="text-danger fw-800 text-uppercase border-bottom border-2 pb-2 mb-4">
                    <i class="bi bi-cash-stack me-2"></i> Financial Audit
                </h6>
                <div class="p-4 bg-glass border border-white border-opacity-10 rounded-4 mb-4">
                    <div class="row mb-3">
                        <div class="col-6 border-end border-white border-opacity-10">
                            <label class="text-white-50 tiny d-block fw-bold mb-1">FATHER'S INCOME</label>
                            <span class="fw-bold text-white">RM <?= number_format($application_data['father_income'], 2) ?></span>
                        </div>
                        <div class="col-6 ps-4">
                            <label class="text-white-50 tiny d-block fw-bold mb-1">MOTHER'S INCOME</label>
                            <span class="fw-bold text-white">RM <?= number_format($application_data['mother_income'], 2) ?></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="text-white-50 tiny d-block fw-bold mb-1">TOTAL HOUSEHOLD INCOME</label>
                        <span class="h2 fw-800 text-danger-light">RM <?= number_format($application_data['household_income'], 2) ?></span>
                    </div>
                    <div class="small text-white-50">Persons dependent on income: <strong class="text-white"><?= $application_data['dependents'] ?></strong></div>
                </div>

                <h6 class="text-primary fw-800 text-uppercase border-bottom border-2 pb-2 mb-4">
                    <i class="bi bi-file-earmark-check-fill me-2"></i> Evidence Vault
                </h6>
                <div class="list-group list-group-flush mb-5">
                    <div class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0 border-white border-opacity-10">
                        <?php 
                            $acad_label = "Academic Transcript";
                            if ($application_data['aid_type'] == 'RESEARCH INNOVATION FUND') { $acad_label = "Lecturer Support Letter"; }
                            if ($application_data['aid_type'] == 'STEM GRANT') { $acad_label = "Student Letter"; }
                            if ($application_data['aid_type'] == 'MERIT EXCELLENCE') { $acad_label = "Full Transcript"; }
                            if ($application_data['aid_type'] == 'FIRST SEMESTER AID') { $acad_label = "Offer Letter"; }
                        ?>
                        <span class="small fw-bold text-white-50"><?= $acad_label ?></span>
                        <?php if ($application_data['academic_proof']) { ?>
                            <a href="uploads/<?= $application_data['academic_proof'] ?>" target="_blank" class="btn btn-sm btn-glass text-white border-white border-opacity-20 rounded-pill px-3">View</a>
                        <?php } else { ?>
                            <span class="badge bg-secondary bg-opacity-25 text-white-50">Missing</span>
                        <?php } ?>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0 border-white border-opacity-10">
                        <?php 
                            $inc_label = "Income Statement";
                            if ($application_data['aid_type'] == 'OKU STUDENT AID' || $application_data['aid_type'] == 'DISABILITY AID') { 
                                $inc_label = "Doctor's Letter"; 
                            }
                        ?>
                        <span class="small fw-bold text-white-50"><?= $inc_label ?></span>
                        <?php if ($application_data['income_proof']) { ?>
                            <a href="uploads/<?= $application_data['income_proof'] ?>" target="_blank" class="btn btn-sm btn-glass text-white border-white border-opacity-20 rounded-pill px-3">View</a>
                        <?php } else { ?>
                            <span class="badge bg-secondary bg-opacity-25 text-white-50">Missing</span>
                        <?php } ?>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0 border-0">
                        <span class="small fw-bold text-white-50">Identity Doc</span>
                        <?php if ($application_data['id_proof']) { ?>
                            <a href="uploads/<?= $application_data['id_proof'] ?>" target="_blank" class="btn btn-sm btn-glass text-white border-white border-opacity-20 rounded-pill px-3">View</a>
                        <?php } else { ?>
                            <span class="badge bg-secondary bg-opacity-25 text-white-50">Missing</span>
                        <?php } ?>
                    </div>
                </div>

                <h6 class="text-dark fw-800 text-uppercase border-bottom border-2 pb-2 mb-4">
                    <i class="bi bi-bank2 me-2"></i> Bank Details
                </h6>
                <div class="bg-dark bg-opacity-50 p-4 rounded-4 border border-white border-opacity-10 shadow-sm">
                    <div class="tiny text-white-50 fw-bold mb-1">INSTITUTION</div>
                    <div class="fw-bold text-white mb-3 h5"><?= $application_data['bank_name'] ?></div>
                    <div class="tiny text-white-50 fw-bold mb-1">ACCOUNT</div>
                    <div class="h4 fw-bold font-monospace text-accent mb-0"><?= $application_data['bank_account'] ?></div>
                </div>
            </div>
        </div>

        <?php if ($application_data['staff_notes'] != "") { ?>
        <div class="mt-5 p-4 bg-info bg-opacity-10 border border-info border-opacity-10 rounded-4 shadow-sm">
            <h6 class="fw-800 text-info mb-2"><i class="bi bi-chat-left-text-fill me-2"></i> Reviewer Official Notes</h6>
            <p class="mb-0 italic text-white">"<?= htmlspecialchars($application_data['staff_notes']) ?>"</p>
        </div>
        <?php } ?>

        <?php if (isAdmin()) { ?>
        <div class="mt-5 p-5 rounded-4 bg-glass border border-primary border-opacity-20 shadow-lg no-print">
            <h5 class="fw-800 mb-4"><i class="bi bi-pencil-square me-2 text-primary"></i> Decision Terminal</h5>
            <form action="update_status.php" method="POST">
                <input type="hidden" name="id" value="<?= $application_data['id'] ?>">
                <div class="row g-4">
                    <div class="col-md-12">
                        <label class="form-label small fw-bold">Internal Reviewer Feedback</label>
                        <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($application_data['staff_notes'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-8">
                        <select name="st" class="form-select form-select-lg fw-bold">
                            <option value="PENDING" <?= $application_data['status']=='PENDING'?'selected':'' ?>>PENDING</option>
                            <option value="UNDER REVIEW" <?= $application_data['status']=='UNDER REVIEW'?'selected':'' ?>>UNDER REVIEW</option>
                            <option value="APPROVED" <?= $application_data['status']=='APPROVED'?'selected':'' ?>>APPROVED</option>
                            <option value="REJECTED" <?= $application_data['status']=='REJECTED'?'selected':'' ?>>REJECTED</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold shadow">SAVE DECISION</button>
                    </div>
                </div>
            </form>
        </div>
        <?php } ?>
    </div>
</div>


<?php include 'includes/footer.php'; ?>
