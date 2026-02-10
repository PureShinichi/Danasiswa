<?php
/**
 * ims566 - danasiswa portal
 * edit page - student can fix their application if still pending
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';
checkLogin();
if (isAdmin()) redirectToDashboard();

// get the application data to show in form
$id = $_GET['id'];
$q = $pdo->prepare("SELECT * FROM applications WHERE id = ? AND user_id = ? AND status = 'PENDING'");
$q->execute([$id, $_SESSION['user_id']]);
$row = $q->fetch(PDO::FETCH_ASSOC);

// grab user profile info if we need it
$stmt_user = $pdo->prepare("SELECT ic_number, phone_number FROM users WHERE id = ?");
$stmt_user->execute([$_SESSION['user_id']]);
$user_profile = $stmt_user->fetch(PDO::FETCH_ASSOC);

if (!$row) { 
    setMsg("Unable to edit this file. It may be locked for review.", "danger");
    header("Location: index.php"); 
    exit; 
}

$extra_saved = json_decode($row['extra_data'], true) ?? [];

// save the changes when form is posted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ic = strip_tags($_POST['ic']);
    $phone = strip_tags($_POST['phone']);
    $addr = strip_tags($_POST['addr']);
    $postcode = strip_tags($_POST['postcode']);
    $city = strip_tags($_POST['city']);
    $state = strip_tags($_POST['state']);
    
    $uni = strip_tags($_POST['uni']);
    $course = strip_tags($_POST['course']);
    $sem = (int)$_POST['sem'];
    $cgpa = (float)$_POST['cgpa'];
    
    $f_i = (float)$_POST['f_i'];
    $m_i = (float)$_POST['m_i'];
    $h_i = (float)$_POST['h_i'];
    $dep = (int)$_POST['dep'];
    
    $b_n = strip_tags($_POST['b_n']);
    $b_a = strip_tags($_POST['b_a']);
    $aid_type = $_POST['aid_type']; // Aid type remains locked or editable depending on design. User requested it shouldn't be changed during filling, but for editing, we show it as locked.

    // Specialized data
    $extra_fields = $_POST['extra'] ?? [];
    $extra_json = json_encode($extra_fields);

    // handling file uploads again
    $academic_proof = $row['academic_proof'];
    $income_proof = $row['income_proof'];
    $id_proof = $row['id_proof'];

    function handleUpload($file_key, $prefix) {
        if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] == 0) {
            $ext = pathinfo($_FILES[$file_key]['name'], PATHINFO_EXTENSION);
            $new_name = $prefix . "_" . time() . "_" . uniqid() . "." . $ext;
            if (move_uploaded_file($_FILES[$file_key]['tmp_name'], 'uploads/' . $new_name)) {
                return $new_name;
            }
        }
        return null;
    }

    $new_academic = handleUpload('academic_file', 'ACAD');
    if ($new_academic) $academic_proof = $new_academic;

    $new_income = handleUpload('income_file', 'INC');
    if ($new_income) $income_proof = $new_income;

    $new_id = handleUpload('id_file', 'ID');
    if ($new_id) $id_proof = $new_id;

    $sql = "UPDATE applications SET 
                ic_number=:ic, phone=:ph, address=:addr, postcode=:pc, city=:city, state=:st, 
                university=:uni, course_name=:course, current_semester=:sem, cgpa=:cgpa, 
                father_income=:f_i, mother_income=:m_i, 
                household_income=:h_i, dependents=:dep, bank_name=:b_n, bank_account=:b_a, 
                aid_type=:aid, academic_proof=:acad, income_proof=:inc, id_proof=:idp, extra_data=:extra 
            WHERE id=:id AND user_id=:uid";
    
    $u = $pdo->prepare($sql);
    $u->execute([
        'ic'     => $ic, 
        'ph'     => $phone, 
        'addr'   => $addr, 
        'pc'     => $postcode, 
        'city'   => $city, 
        'st'     => $state, 
        'uni'    => $uni, 
        'course' => $course, 
        'sem'    => $sem, 
        'cgpa'   => $cgpa, 
        'f_i'    => $f_i, 
        'm_i'    => $m_i, 
        'h_i'    => $h_i, 
        'dep'    => $dep, 
        'b_n'    => $b_n, 
        'b_a'    => $b_a, 
        'aid'    => $aid_type, 
        'acad'   => $academic_proof, 
        'inc'    => $income_proof, 
        'idp'    => $id_proof, 
        'extra'  => $extra_json, 
        'id'     => $id, 
        'uid'    => $_SESSION['user_id']
    ]);
    
    setMsg("Application record and supporting evidence synchronized successfully.");
    header("Location: index.php"); 
    exit;
}

$pageCSS = ["base.css", "dashboard.css", "forms.css"];
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card p-5 mb-5 shadow-lg border-0 rounded-4 animate-up">
            <div class="text-center mb-5">
                <div class="mb-3">
                    <img src="https://img.icons8.com/fluency/96/edit-file.png" width="80" alt="Edit">
                </div>
                <h2 class="fw-800 text-primary mb-1">Modify Application Dossier</h2>
                <p class="text-muted lead">Processing updates for <span class="badge bg-primary px-3 rounded-pill"><?= (!empty($row['aid_type']) && $row['aid_type'] !== 'NOT SPECIFIED') ? $row['aid_type'] : 'UNIDENTIFIED PROGRAM' ?></span></p>
                <div class="alert alert-warning py-1 d-inline-block small rounded-pill px-3 mt-2">
                    <i class="bi bi-info-circle me-1"></i> Selection is locked for this application reference
                </div>
            </div>
            
            <form method="POST" id="editForm" enctype="multipart/form-data">
                <?php if (empty($row['aid_type']) || $row['aid_type'] == 'NOT SPECIFIED'): ?>
                    <div class="alert alert-danger p-4 rounded-4 border-0 mb-5 animate__animated animate__shakeX">
                        <i class="bi bi-exclamation-octagon-fill me-2 fs-5"></i>
                        <strong>Action Required:</strong> The Fund Type was not correctly captured. Please select it below before saving.
                        <div class="mt-3">
                            <select name="aid_type" class="form-select fw-bold" required>
                                <option value="" disabled selected>-- SELECT FUND TYPE --</option>
                                <option>MERIT EXCELLENCE</option>
                                <option>STUDENT LOAN</option>
                                <option>STATE SCHOLARSHIP</option>
                                <option>B40 SUPPORT FUND</option>
                                <option>RESEARCH INNOVATION FUND</option>
                            </select>
                        </div>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="aid_type" value="<?= $row['aid_type'] ?>">
                <?php endif; ?>
                
                <!-- Section 1: Identity -->
                <div class="mb-5">
                    <h5 class="fw-800 mb-4 d-flex align-items-center">
                        <span class="badge bg-primary me-2 rounded-circle">1</span> My Profile Info
                    </h5>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-white-50">MyKad Number (IC)</label>
                            <?php $has_ic = !empty($user_profile['ic_number']); ?>
                            <input type="text" name="ic" value="<?= htmlspecialchars($row['ic_number']) ?>" 
                                   required class="form-control" 
                                   <?= $has_ic ? 'readonly' : '' ?> 
                                   style="<?= $has_ic ? 'background: rgba(15, 23, 42, 0.3);' : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-white-50">Active Phone</label>
                            <?php $has_ph = !empty($user_profile['phone_number']); ?>
                            <input type="text" name="phone" value="<?= htmlspecialchars($row['phone']) ?>" 
                                   required class="form-control" 
                                   <?= $has_ph ? 'readonly' : '' ?> 
                                   style="<?= $has_ph ? 'background: rgba(15, 23, 42, 0.3);' : '' ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-white-50">Residence Address</label>
                            <textarea name="addr" required class="form-control" rows="2"><?= htmlspecialchars($row['address']) ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-white-50">Postcode</label>
                            <input type="text" name="postcode" value="<?= htmlspecialchars($row['postcode']) ?>" required class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-white-50">City</label>
                            <input type="text" name="city" value="<?= htmlspecialchars($row['city']) ?>" required class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-white-50">State</label>
                            <input type="text" name="state" value="<?= htmlspecialchars($row['state']) ?>" required class="form-control">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Education -->
                <div class="mb-5">
                    <h5 class="fw-800 mb-4 d-flex align-items-center">
                        <span class="badge bg-primary me-2 rounded-circle">2</span> Academic Credentials
                    </h5>
                    <div class="row g-4">
                        <div class="col-md-12">
                            <label class="form-label small fw-bold text-white-50">University / HEI</label>
                            <select name="uni" required class="form-select">
                                <option <?= $row['university'] == 'UiTM' ? 'selected' : '' ?>>UiTM</option>
                                <option <?= $row['university'] == 'UM' ? 'selected' : '' ?>>UM</option>
                                <option <?= $row['university'] == 'UKM' ? 'selected' : '' ?>>UKM</option>
                                <option <?= $row['university'] == 'USM' ? 'selected' : '' ?>>USM</option>
                                <option <?= $row['university'] == 'UPM' ? 'selected' : '' ?>>UPM</option>
                                <option <?= $row['university'] == 'UTM' ? 'selected' : '' ?>>UTM</option>
                                <option <?= $row['university'] == 'Other / Private University' ? 'selected' : '' ?>>Other / Private University</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-white-50">Course Major</label>
                            <input type="text" name="course" value="<?= htmlspecialchars($row['course_name']) ?>" required class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-white-50">Semester</label>
                            <input type="number" name="sem" value="<?= $row['current_semester'] ?>" required class="form-control" readonly style="background: rgba(15, 23, 42, 0.3);">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-white-50">CGPA</label>
                            <input type="number" step="0.01" name="cgpa" value="<?= $row['cgpa'] ?>" required class="form-control" readonly style="background: rgba(15, 23, 42, 0.3);">
                        </div>
                    </div>
                </div>

                <!-- Section 3: Specialized Requirements (Dynamic) -->
                <div class="mb-5">
                    <h5 class="fw-800 mb-4 d-flex align-items-center">
                        <span class="badge bg-primary me-2 rounded-circle">3</span> Extra info for: <?= (!empty($row['aid_type']) && $row['aid_type'] !== 'NOT SPECIFIED') ? $row['aid_type'] : 'UNIDENTIFIED' ?>
                    </h5>
                    
                    <?php if ($row['aid_type'] == 'MERIT EXCELLENCE'): ?>
                        <div class="row g-4">
                            <div class="col-md-12">
                                <label class="form-label small fw-bold text-white-50">Academic Leadership & Achievements</label>
                                <textarea name="extra[leadership]" class="form-control" rows="3"><?= htmlspecialchars($extra_saved['leadership'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold text-white-50">Scholarly Statement (Aspirations)</label>
                                <textarea name="extra[statement]" class="form-control" rows="3"><?= htmlspecialchars($extra_saved['statement'] ?? '') ?></textarea>
                            </div>
                        </div>

                    <?php elseif ($row['aid_type'] == 'B40 SUPPORT FUND'): ?>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-white-50">Household Housing Status</label>
                                <select name="extra[house_type]" class="form-select">
                                    <option <?= ($extra_saved['house_type'] ?? '') == 'Owned' ? 'selected' : '' ?>>Owned</option>
                                    <option <?= ($extra_saved['house_type'] ?? '') == 'Rented' ? 'selected' : '' ?>>Rented</option>
                                    <option <?= ($extra_saved['house_type'] ?? '') == 'Goverment Quarter' ? 'selected' : '' ?>>Goverment Quarter</option>
                                    <option <?= ($extra_saved['house_type'] ?? '') == 'Squatter' ? 'selected' : '' ?>>Squatter</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-white-50">STR Recipient Status (Government Aid)</label>
                                <select name="extra[str]" class="form-select">
                                    <option <?= ($extra_saved['str'] ?? ($extra_saved['btr'] ?? '')) == 'Yes' ? 'selected' : '' ?>>Yes</option>
                                    <option <?= ($extra_saved['str'] ?? ($extra_saved['btr'] ?? '')) == 'No' ? 'selected' : '' ?>>No</option>
                                    <option <?= ($extra_saved['str'] ?? ($extra_saved['btr'] ?? '')) == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold text-white-50">Financial Hardship Justification</label>
                                <textarea name="extra[hardship]" class="form-control" rows="3"><?= htmlspecialchars($extra_saved['hardship'] ?? '') ?></textarea>
                            </div>
                        </div>

                    <?php elseif ($row['aid_type'] == 'RESEARCH INNOVATION FUND'): ?>
                        <div class="row g-4">
                            <div class="col-md-12">
                                <label class="form-label small fw-bold text-white-50">Project / Research Title</label>
                                <input type="text" name="extra[project_title]" class="form-control" value="<?= htmlspecialchars($extra_saved['project_title'] ?? '') ?>">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold text-white-50">Innovation Abstract / Summary</label>
                                <textarea name="extra[summary]" class="form-control" rows="3"><?= htmlspecialchars($extra_saved['summary'] ?? '') ?></textarea>
                            </div>
                        </div>

                    <?php elseif ($row['aid_type'] == 'OKU STUDENT AID'): ?>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-white-50">JKM Registration No.</label>
                                <input type="text" name="extra[jkm_no]" class="form-control" value="<?= htmlspecialchars($extra_saved['jkm_no'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-white-50">Disability Type</label>
                                <select name="extra[oku_type]" class="form-select">
                                    <option <?= ($extra_saved['oku_type'] ?? '') == 'Physical' ? 'selected' : '' ?>>Physical</option>
                                    <option <?= ($extra_saved['oku_type'] ?? '') == 'Visual' ? 'selected' : '' ?>>Visual</option>
                                    <option <?= ($extra_saved['oku_type'] ?? '') == 'Hearing' ? 'selected' : '' ?>>Hearing</option>
                                    <option <?= ($extra_saved['oku_type'] ?? '') == 'Learning' ? 'selected' : '' ?>>Learning</option>
                                    <option <?= ($extra_saved['oku_type'] ?? '') == 'Others' ? 'selected' : '' ?>>Others</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold text-white-50">Medical Support Required</label>
                                <textarea name="extra[support_need]" class="form-control" rows="3"><?= htmlspecialchars($extra_saved['support_need'] ?? '') ?></textarea>
                            </div>
                        </div>

                    <?php elseif ($row['aid_type'] == 'FIRST SEMESTER AID'): ?>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-white-50">Previous School (SPM/STPM/Dipl)</label>
                                <input type="text" name="extra[prev_school]" class="form-control" value="<?= htmlspecialchars($extra_saved['prev_school'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-white-50">Intake Session</label>
                                <input type="text" name="extra[intake]" class="form-control" value="<?= htmlspecialchars($extra_saved['intake'] ?? '') ?>">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold text-white-50">First Year Financial Planning</label>
                                <textarea name="extra[planning]" class="form-control" rows="3"><?= htmlspecialchars($extra_saved['planning'] ?? '') ?></textarea>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="col-md-12">
                            <label class="form-label small fw-bold text-white-50">Justification</label>
                            <textarea name="extra[reason]" class="form-control" rows="2"><?= htmlspecialchars($extra_saved['reason'] ?? '') ?></textarea>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Financials -->
                <div class="mb-5">
                    <h5 class="fw-800 mb-4 d-flex align-items-center">
                        <span class="badge bg-primary me-2 rounded-circle">4</span> Financial Audit
                    </h5>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold opacity-75">Father's Monthly Income</label>
                            <input type="number" name="f_i" id="f_i" value="<?= $row['father_income'] ?>" class="form-control bg-dark bg-opacity-25 income-trigger">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold opacity-75">Mother's Monthly Income</label>
                            <input type="number" name="m_i" id="m_i" value="<?= $row['mother_income'] ?>" class="form-control bg-dark bg-opacity-25 income-trigger">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-bold text-white-50">Household Total</label>
                            <input type="number" name="h_i" id="h_i" value="<?= $row['household_income'] ?>" readonly class="form-control bg-dark bg-opacity-50 fw-bold text-primary border-primary border-opacity-25 py-2">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold opacity-75">Dependents</label>
                            <input type="number" name="dep" value="<?= $row['dependents'] ?>" class="form-control bg-dark bg-opacity-25">
                        </div>
                    </div>
                </div>

                <!-- Section 5: Verification Assets (Common) -->
                <div class="mb-5">
                    <h5 class="fw-800 mb-4 d-flex align-items-center">
                        <span class="badge bg-primary me-2 rounded-circle">5</span> Disbursement Bank
                    </h5>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-white-50">Bank Name</label>
                            <select name="b_n" required class="form-select">
                                <?php $banks = ["Maybank", "CIMB Bank", "Public Bank", "RHB Bank", "Hong Leong Bank", "AmBank", "Bank Rakyat", "Bank Islam", "Affin Bank", "BSN", "Standard Chartered", "HSBC"]; ?>
                                <?php foreach($banks as $bnk): ?>
                                    <option <?= $row['bank_name'] == $bnk ? 'selected' : '' ?>><?= $bnk ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-white-50">Account Number</label>
                            <input type="text" name="b_a" value="<?= htmlspecialchars($row['bank_account']) ?>" required class="form-control" placeholder="0000-0000-0000">
                        </div>
                    </div>
                </div>

                <!-- Section 6: Support Files -->
                <div class="mb-5">
                    <h5 class="fw-800 mb-4 d-flex align-items-center">
                        <span class="badge bg-primary me-2 rounded-circle">6</span> Support Documents
                    </h5>
                    <div class="row g-3">
                        <div class="col-4">
                            <label class="small fw-bold text-white-50 mb-2 d-block">Academic File</label>
                            <input type="file" name="academic_file" class="form-control bg-dark bg-opacity-25 text-white border-0 py-2">
                        </div>
                        <div class="col-4">
                            <label class="small fw-bold text-white-50 mb-2 d-block">Income File</label>
                            <input type="file" name="income_file" class="form-control bg-dark bg-opacity-25 text-white border-0 py-2">
                        </div>
                        <div class="col-4">
                            <label class="small fw-bold text-white-50 mb-2 d-block">ID / MyKad File</label>
                            <input type="file" name="id_file" class="form-control bg-dark bg-opacity-25 text-white border-0 py-2">
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-3">
                    <a href="index.php" class="btn btn-light px-5 py-3 rounded-pill fw-bold">CANCEL</a>
                    <button type="submit" class="btn-premium flex-grow-1 py-3 shadow-lg">
                        <i class="bi bi-cloud-upload me-2"></i> UPDATE SUBMISSION
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<?php include 'includes/footer.php'; ?>
