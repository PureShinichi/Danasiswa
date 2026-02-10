<?php
/**
 * student dashboard
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';
checkLogin();

// fetch all applications for the logged in student
$current_user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM applications WHERE user_id = ? ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$current_user_id]);
$my_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// count approved and pending to show in boxes
$count_pending = 0;
$count_approved = 0;

foreach ($my_applications as $app) {
    // if still processing
    if ($app['status'] == 'PENDING' || $app['status'] == 'UNDER REVIEW') {
        $count_pending = $count_pending + 1;
    }
    
    // if got the money
    if ($app['status'] == 'APPROVED') {
        $count_approved = $count_approved + 1;
    }
}

$pageCSS = ["base.css", "dashboard.css"];
include 'includes/header.php';
?>

<div class="row mb-5 py-4 align-items-center">
    <div class="col-lg-8">
        <h1 class="fw-800 display-4 mb-2 animate__animated animate__fadeInLeft shimmer-text">Welcome back, <?= explode(' ', $_SESSION['full_name'])[0] ?>! 👋</h1>
        <p class="text-muted lead fw-500 animate__animated animate__fadeInLeft animate__delay-1s">Empowering your education journey with transparent financial aid tracking.</p>
    </div>
</div>

<!-- Quick Stats Bento Box -->
<div class="row mb-5 g-4">
    <div class="col-md-4">
        <div class="card stat-widget h-100 shadow-sm animate__animated animate__zoomIn">
            <i class="bi bi-folder2-open stat-icon"></i>
            <div class="position-relative">
                <span class="text-muted small fw-bold text-uppercase tracking-widest">Active Applications</span>
                <h2 class="fw-800 mt-2 mb-0 display-5 text-primary"><?= count($my_applications) ?></h2>
                <div class="progress mt-3" style="height: 6px;">
                    <div class="progress-bar" style="width: 100%;"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-widget h-100 shadow-sm animate__animated animate__zoomIn" style="animation-delay: 0.1s;">
            <i class="bi bi-hourglass-split stat-icon text-warning"></i>
            <div class="position-relative">
                <span class="text-muted small fw-bold text-uppercase tracking-widest">In Verification</span>
                <h2 class="fw-800 mt-2 mb-0 display-5 text-warning"><?= $count_pending ?></h2>
                <div class="progress mt-3" style="height: 6px;">
                    <?php 
                        $total = count($my_applications);
                        $percentage_pending = 0;
                        if ($total > 0) {
                            $percentage_pending = ($count_pending / $total) * 100;
                        }
                    ?>
                    <div class="progress-bar bg-warning" style="width: <?= $percentage_pending ?>%;"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-widget h-100 shadow-sm animate__animated animate__zoomIn" style="animation-delay: 0.2s;">
            <i class="bi bi-check2-circle stat-icon text-success"></i>
            <div class="position-relative">
                <span class="text-muted small fw-bold text-uppercase tracking-widest">Approved Funds</span>
                <h2 class="fw-800 mt-2 mb-0 display-5 text-success"><?= $count_approved ?></h2>
                <div class="progress mt-3" style="height: 6px;">
                    <?php 
                        $percentage_approved = 0;
                        if ($total > 0) {
                            $percentage_approved = ($count_approved / $total) * 100;
                        }
                    ?>
                    <div class="progress-bar bg-success" style="width: <?= $percentage_approved ?>%;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scholarship & Fund Hub -->
<?php if ($_SESSION['role'] == 'student'): ?>
<div class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-800 mb-1">Scholarship & Fund Hub</h3>
            <p class="text-muted mb-0">Explore specialized financial support tailored for your academic profile.</p>
        </div>
    </div>
    
    <div class="row g-4">
        <div class="col-md-3">
            <div class="card h-100 p-4 text-center hover-lift border-0 bg-glass shadow-sm">
                <div class="h3 text-primary mb-3"><i class="bi bi-mortarboard-fill"></i></div>
                <h5 class="fw-bold mb-2">Merit Excellence</h5>
                <p class="small text-muted mb-3">For students with CGPA 3.75 and above in major local universities.</p>
                <a href="qualification.php?aid=MERIT+EXCELLENCE" class="btn btn-sm btn-outline-primary rounded-pill w-100 fw-bold">Apply Now</a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 p-4 text-center hover-lift border-0 bg-glass shadow-sm">
                <div class="h3 text-warning mb-3"><i class="bi bi-people-fill"></i></div>
                <h5 class="fw-bold mb-2">B40 Support</h5>
                <p class="small text-muted mb-3">Family household income support for B40 community households.</p>
                <a href="qualification.php?aid=B40+SUPPORT+FUND" class="btn btn-sm btn-outline-warning rounded-pill w-100 fw-bold">Apply Now</a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 p-4 text-center hover-lift border-0 bg-glass shadow-sm">
                <div class="h3 text-success mb-3"><i class="bi bi-lightning-charge-fill"></i></div>
                <h5 class="fw-bold mb-2">STEM Grant</h5>
                <p class="small text-muted mb-3">Dedicated funding for Science, Tech, Engineering and Math courses.</p>
                <a href="qualification.php?aid=STEM+GRANT" class="btn btn-sm btn-outline-success rounded-pill w-100 fw-bold">Apply Now</a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 p-4 text-center hover-lift border-0 bg-glass shadow-sm">
                <div class="h3 text-info mb-3"><i class="bi bi-briefcase-fill"></i></div>
                <h5 class="fw-bold mb-2">Disability Aid</h5>
                <p class="small text-muted mb-3">Specialized allowance for OKU students registered with JKM.</p>
                <a href="qualification.php?aid=DISABILITY+AID" class="btn btn-sm btn-outline-info rounded-pill w-100 fw-bold">Apply Now</a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Applications Table -->
<div class="table-container shadow-sm border-0 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-800 mb-0">My Applications</h4>
        <a href="qualification.php" class="btn-premium">
            <i class="bi bi-plus-lg"></i> New Application
        </a>
    </div>
    <!-- list of apps -->
    <div class="table-responsive animate__animated animate__fadeInUp animate__delay-1s">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Reference No.</th>
                    <th>Fund Type</th>
                    <th>Institutions</th>
                    <th>Date Lodged</th>
                    <th class="text-center">Current Status</th>
                    <th class="text-end pe-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($my_applications)) { ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <div class="py-4">
                                <h5 class="text-white-50 fw-bold">No Records Found</h5>
                                <p class="text-white-50 small">Start your journey by applying for a student fund today.</p>
                                <a href="qualification.php" class="btn btn-primary mt-2 px-4 rounded-pill fw-bold">Apply Now</a>
                            </div>
                        </td>
                    </tr>
                <?php } else { ?>
                    <?php foreach($my_applications as $app) { ?>
                    <tr>
                        <td class="ps-3">
                            <span class="fw-800 text-primary">DNS-<?= str_pad($app['id'], 5, '0', STR_PAD_LEFT) ?></span>
                        </td>
                        <td>
                            <?php if (!empty($app['aid_type']) && !in_array($app['aid_type'], ['NOT SPECIFIED', 'UNSPECIFIED', ''])): ?>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 small fw-bold text-uppercase tracking-wider px-3 py-2" style="font-size: 0.7rem;">
                                    <?= htmlspecialchars($app['aid_type']) ?>
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 small fw-bold">
                                    <i class="bi bi-exclamation-triangle me-1"></i> <?= (!empty($app['aid_type']) && $app['aid_type'] !== 'NOT SPECIFIED') ? htmlspecialchars($app['aid_type']) : 'MISSING TYPE' ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="fw-600 text-white"><?= $app['university'] ?></td>
                        <td class="text-white-50 small"><?= date('M d, Y', strtotime($app['created_at'])) ?></td>
                        <td class="text-center">
                            <?php 
                            $status_color = 'secondary';
                            $status_icon = 'hourglass';
                            
                            if ($app['status'] == 'APPROVED') { $status_color = 'success'; $status_icon = 'check-circle-fill'; }
                            else if ($app['status'] == 'REJECTED') { $status_color = 'danger'; $status_icon = 'x-circle-fill'; }
                            else if ($app['status'] == 'UNDER REVIEW') { $status_color = 'info'; $status_icon = 'eye-fill'; }
                            else if ($app['status'] == 'PENDING') { $status_color = 'warning'; $status_icon = 'clock-fill'; }
                            ?>
                            <span class="badge bg-<?= $status_color ?> bg-opacity-10 text-<?= $status_color ?> border border-<?= $status_color ?> border-opacity-25 px-3 py-2 small fw-bold rounded-pill">
                                <i class="bi bi-<?= $status_icon ?> me-1"></i> <?= $app['status'] ?>
                            </span>
                        </td>
                        <td class="text-end pe-3">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light rounded-circle" data-bs-toggle="dropdown">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 bg-dark">
                                    <li><a class="dropdown-item small fw-bold py-2 text-white" href="view_application.php?id=<?= $app['id'] ?>"><i class="bi bi-file-text me-2"></i> View File</a></li>
                                    <?php if ($app['status'] == 'PENDING') { ?>
                                        <li><a class="dropdown-item small fw-bold py-2 text-warning" href="edit_application.php?id=<?= $app['id'] ?>"><i class="bi bi-pencil-square me-2"></i> Modify</a></li>
                                        <li><hr class="dropdown-divider border-white border-opacity-10"></li>
                                        <li><a class="dropdown-item small fw-bold py-2 text-danger" href="delete_application.php?id=<?= $app['id'] ?>" onclick="return confirm('Revoke this application?')"><i class="bi bi-trash3 me-2"></i> Withdraw</a></li>
                                    <?php } ?>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
