<?php
/**
 * ims566 - danasiswa project
 * apply page - student fill up form here
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';
checkLogin();
if (isAdmin()) redirectToDashboard();

// grab scholarship name from url
$application_type = "";
if (isset($_GET['aid'])) {
    $application_type = $_GET['aid'];
} else {
    // if no aid selected, go back to checker
    setMsg("Please complete the eligibility checker first.", "warning");
    header("Location: qualification.php");
    exit;
}

// get user info to fill up form automatically
$stmt_user = $pdo->prepare("SELECT ic_number, phone_number FROM users WHERE id = ?");
$stmt_user->execute([$_SESSION['user_id']]);
$user_profile = $stmt_user->fetch(PDO::FETCH_ASSOC);

// handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_student = $_SESSION['user_id'];
    
    // get all the text and numbers from post
    $ic_no    = trim($_POST['ic']);
    $ph_no    = trim($_POST['phone']);
    $address  = trim($_POST['addr']);
    $postcode = trim($_POST['postcode']);
    $city     = trim($_POST['city']);
    $state    = trim($_POST['state']);
    $uni      = trim($_POST['uni']);
    $course   = trim($_POST['course']);
    $sem      = (int)$_POST['sem'];
    $cgpa     = (float)$_POST['cgpa'];
    
    $dad_inc  = (float)$_POST['f_i'];
    $mom_inc  = (float)$_POST['m_i'];
    $total_inc = (float)$_POST['h_i'];
    $dep_count = (int)$_POST['dep'];
    
    $bank_nm  = trim($_POST['b_n']);
    $bank_acc = trim($_POST['b_a']);
    // check aid type from post data
    $aid_to_save = trim($_POST['aid_type'] ?? '');
    if (empty($aid_to_save)) {
        $aid_to_save = $application_type; 
    }
    // Final safety check
    if (empty($aid_to_save)) { $aid_to_save = "UNSPECIFIED"; }

    // save extra details like leadership as json string
    $extra_info = [];
    if (isset($_POST['extra'])) {
        $extra_info = $_POST['extra'];
    }
    $extra_json = json_encode($extra_info);

        // handling file uploads part
    $acad_file = "";
    $inc_file = "";
    $id_file = "";

    // helper function to save files safely
    function saveMyFile($form_name, $prefix) {
        if (isset($_FILES[$form_name])) {
            if ($_FILES[$form_name]['error'] == 0) {
                $filename = $_FILES[$form_name]['name'];
                $ext = pathinfo($filename, PATHINFO_EXTENSION);
                
                // unique name for the file so no overwrite
                $new_filename = $prefix . "_" . time() . "_" . rand(100, 999) . "." . $ext;
                
                // move into uploads folder
                move_uploaded_file($_FILES[$form_name]['tmp_name'], 'uploads/' . $new_filename);
                return $new_filename;
            }
        }
        return "";
    }

    $acad_file = saveMyFile('academic_file', 'ACAD');
    $inc_file = saveMyFile('income_file', 'INC');
    $id_file = saveMyFile('id_file', 'ID_MYKAD');

    // save into database - using named parameters to be safe
    $sql = "INSERT INTO applications (
                user_id, ic_number, phone, address, postcode, city, state, 
                university, course_name, current_semester, cgpa, 
                father_income, mother_income, household_income, 
                dependents, bank_name, bank_account, aid_type, 
                academic_proof, income_proof, id_proof, extra_data, status
            ) VALUES (
                :uid, :ic, :ph, :addr, :pc, :city, :st, 
                :uni, :course, :sem, :cgpa, 
                :f_i, :m_i, :h_i, 
                :dep, :b_n, :b_a, :aid, 
                :acad, :inc, :idp, :ext, 'PENDING'
            )";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'uid'    => $current_student,
        'ic'     => $ic_no,
        'ph'     => $ph_no,
        'addr'   => $address,
        'pc'     => $postcode,
        'city'   => $city,
        'st'     => $state,
        'uni'    => $uni,
        'course' => $course,
        'sem'    => $sem,
        'cgpa'   => $cgpa,
        'f_i'    => $dad_inc,
        'm_i'    => $mom_inc,
        'h_i'    => $total_inc,
        'dep'    => $dep_count,
        'b_n'    => $bank_nm,
        'b_a'    => $bank_acc,
        'aid'    => $aid_to_save,
        'acad'   => $acad_file,
        'inc'    => $inc_file,
        'idp'    => $id_file,
        'ext'    => $extra_json
    ]);
    
    setMsg("Success! Your application has been submitted.");
    header("Location: dashboard.php");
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
                    <img src="https://img.icons8.com/fluency/96/diploma.png" width="80" alt="Apply">
                </div>
                <h2 class="fw-800 text-primary mb-1">Grant Application Intake</h2>
                <p class="text-muted lead">Processing application for: <span class="badge bg-primary px-3 fs-6 rounded-pill"><?= $application_type ?></span></p>
                <div class="alert alert-info py-2 d-inline-block small rounded-pill px-4 mt-2">
                    <i class="bi bi-lock-fill me-1"></i> Fund Type locked via eligibility screening
                </div>
            </div>
            
            <form method="POST" id="applyForm" enctype="multipart/form-data">
                <input type="hidden" name="aid_type" value="<?= htmlspecialchars($application_type) ?>">
                
                <!-- Section 1: My Profile -->
                <div class="mb-5">
                    <h5 class="fw-800 mb-4 d-flex align-items-center">
                        <span class="badge bg-primary me-2 rounded-circle">1</span> Identity Profiling
                    </h5>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">MyKad Number (IC)</label>
                            <?php $has_ic = !empty($user_profile['ic_number']); ?>
                            <input type="text" name="ic" value="<?= htmlspecialchars($user_profile['ic_number'] ?? '') ?>" 
                                   required class="form-control" placeholder="000000000000" 
                                   <?= $has_ic ? 'readonly' : '' ?> 
                                   style="<?= $has_ic ? 'background: rgba(15, 23, 42, 0.3);' : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Phone Number</label>
                            <?php $has_ph = !empty($user_profile['phone_number']); ?>
                            <input type="text" name="phone" value="<?= htmlspecialchars($user_profile['phone_number'] ?? '') ?>" 
                                   required class="form-control" placeholder="012-3456789" 
                                   <?= $has_ph ? 'readonly' : '' ?> 
                                   style="<?= $has_ph ? 'background: rgba(15, 23, 42, 0.3);' : '' ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Street Address</label>
                            <input type="text" name="addr" required class="form-control" placeholder="No, Street, Taman...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Postcode</label>
                            <input type="text" name="postcode" required class="form-control" placeholder="00000">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">City</label>
                            <input type="text" name="city" required class="form-control" placeholder="e.g. Shah Alam">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">State</label>
                            <select name="state" required class="form-select">
                                <option value="" disabled selected>-- Select State --</option>
                                <option>Johor</option><option>Kedah</option><option>Kelantan</option><option>Melaka</option>
                                <option>Negeri Sembilan</option><option>Pahang</option><option>Perak</option><option>Perlis</option>
                                <option>Pulau Pinang</option><option>Sabah</option><option>Sarawak</option><option>Selangor</option>
                                <option>Terengganu</option><option>W.P. Kuala Lumpur</option><option>W.P. Labuan</option><option>W.P. Putrajaya</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Section 2: My Study Details -->
                <div class="mb-5">
                    <h5 class="fw-800 mb-4 d-flex align-items-center">
                        <span class="badge bg-primary me-2 rounded-circle">2</span> Academic Credentials
                    </h5>
                    <div class="row g-4">
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Institution</label>
                            <select name="uni" required class="form-select">
                                <option value="" disabled selected>-- Select Institution --</option>
                                <option>Universiti Malaya (UM)</option>
                                <option>Universiti Putra Malaysia (UPM)</option>
                                <option>Universiti Kebangsaan Malaysia (UKM)</option>
                                <option>Universiti Teknologi Malaysia (UTM)</option>
                                <option>Universiti Sains Malaysia (USM)</option>
                                <option>Universiti Teknologi MARA (UiTM)</option>
                                <option>Universiti Islam Antarabangsa Malaysia (UIAM)</option>
                                <option>Universiti Utara Malaysia (UUM)</option>
                                <option>Universiti Malaysia Pahang (UMP)</option>
                                <option>Other / Private University</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">CGPA</label>
                            <?php 
                                $locked_cgpa = $_SESSION['locked_cgpa'] ?? '';
                                $is_locked_c = !empty($locked_cgpa);
                            ?>
                            <input type="number" step="0.01" name="cgpa" value="<?= htmlspecialchars($locked_cgpa) ?>" 
                                   required class="form-control" 
                                   <?= $is_locked_c ? 'readonly' : '' ?>
                                   style="<?= $is_locked_c ? 'background: rgba(15, 23, 42, 0.3);' : '' ?>">
                        </div>
                        <div class="col-md-9">
                            <label class="form-label small fw-bold">Course Major</label>
                            <input type="text" name="course" required class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Current Sem</label>
                            <?php 
                                $locked_sem = $_SESSION['locked_sem'] ?? '';
                                $is_locked_s = !empty($locked_sem);
                            ?>
                            <input type="number" name="sem" value="<?= htmlspecialchars($locked_sem) ?>" 
                                   required class="form-control"
                                   <?= $is_locked_s ? 'readonly' : '' ?>
                                   style="<?= $is_locked_s ? 'background: rgba(15, 23, 42, 0.3);' : '' ?>">
                        </div>
                    </div>
                </div>

                <!-- Section 3: Extra Info -->
                <div class="mb-5 p-4 rounded-4 bg-glass border border-white border-opacity-10 shadow-sm">
                    <h5 class="fw-800 mb-4 text-primary d-flex align-items-center">
                        <i class="bi bi-stars me-2"></i> Additional details for <?= $application_type ?>
                    </h5>
                    
                    <?php 
                        // show different inputs based on aid type
                        if ($application_type == 'MERIT EXCELLENCE') { 
                    ?>
                        <div class="row g-4">
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Academic Leadership & Achievements</label>
                                <textarea name="extra[leadership]" class="form-control" rows="3" placeholder="List your high school or university achievements, awards, and roles..."></textarea>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Scholarly Statement (Aspirations)</label>
                                <textarea name="extra[statement]" class="form-control" rows="3" placeholder="Tell us how this excellence grant will help you contribute..."></textarea>
                            </div>
                        </div>

                    <?php } else if ($application_type == 'B40 SUPPORT FUND') { ?>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Household Housing Status</label>
                                <select name="extra[house_type]" class="form-select">
                                    <option>Owned</option><option>Rented</option><option>Goverment Quarter</option><option>Squatter</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">STR Recipient Status (Government Aid)</label>
                                <select name="extra[str]" class="form-select">
                                    <option>Yes</option><option>No</option><option>Pending</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Financial Hardship Justification</label>
                                <textarea name="extra[hardship]" class="form-control" rows="3"></textarea>
                            </div>
                        </div>

                    <?php } else if ($application_type == 'RESEARCH INNOVATION FUND') { ?>
                        <div class="row g-4">
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Project / Research Title</label>
                                <input type="text" name="extra[project_title]" class="form-control" placeholder="e.g. AI-Driven Smart Irrigation">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Innovation Abstract / Summary</label>
                                <textarea name="extra[summary]" class="form-control" rows="3"></textarea>
                            </div>
                        </div>

                    <?php } else if ($application_type == 'STUDENT LOAN') { ?>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Guarantor Name</label>
                                <input type="text" name="extra[guarantor_name]" class="form-control" placeholder="Full name of guarantor">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Guarantor Occupation</label>
                                <input type="text" name="extra[guarantor_job]" class="form-control" placeholder="e.g. Teacher, Clerk">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Repayment Commitment Statement</label>
                                <textarea name="extra[repayment_plan]" class="form-control" rows="3" placeholder="Briefly state your commitment to repaying the loan..."></textarea>
                            </div>
                        </div>

                    <?php } else if ($application_type == 'STATE SCHOLARSHIP') { ?>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">State of Origin (Negeri Asal)</label>
                                <select name="extra[state_origin]" class="form-select">
                                    <option>Johor</option><option>Kedah</option><option>Kelantan</option><option>Melaka</option>
                                    <option>Negeri Sembilan</option><option>Pahang</option><option>Perak</option><option>Perlis</option>
                                    <option>Pulau Pinang</option><option>Sabah</option><option>Sarawak</option><option>Selangor</option>
                                    <option>Terengganu</option><option>W.P. Kuala Lumpur</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Father/Mother State of Birth</label>
                                <input type="text" name="extra[parent_birth_state]" class="form-control" placeholder="e.g. Selangor">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Community Service History in State</label>
                                <textarea name="extra[community_service]" class="form-control" rows="3"></textarea>
                            </div>
                        </div>

                    <?php } else if ($application_type == 'OKU STUDENT AID') { ?>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">JKM Registration No.</label>
                                <input type="text" name="extra[jkm_no]" class="form-control" placeholder="PH/0000/00000">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Disability Type</label>
                                <select name="extra[oku_type]" class="form-select">
                                    <option>Physical</option><option>Visual</option><option>Hearing</option><option>Learning</option><option>Others</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Medical Support Required</label>
                                <textarea name="extra[support_need]" class="form-control" rows="3" placeholder="Describe specialized assistance needed..."></textarea>
                            </div>
                        </div>

                    <?php } else if ($application_type == 'FIRST SEMESTER AID') { ?>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Previous School (SPM/STPM/Dipl)</label>
                                <input type="text" name="extra[prev_school]" class="form-control" placeholder="Name of school/college">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Intake Session</label>
                                <input type="text" name="extra[intake]" class="form-control" placeholder="e.g. Oct 2024">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">First Year Financial Planning</label>
                                <textarea name="extra[planning]" class="form-control" rows="3"></textarea>
                            </div>
                        </div>

                    <?php } else { ?>
                        <!-- fallback if unknown type -->
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Brief justification for assistance</label>
                            <textarea name="extra[reason]" class="form-control" rows="3" placeholder="Reason for applying..."></textarea>
                        </div>
                    <?php } ?>
                </div>

                <!-- Section 4: Household Income -->
                <div class="mb-5 p-4 rounded-4 bg-glass border border-white border-opacity-10 shadow-sm">
                    <h5 class="fw-800 mb-4 d-flex align-items-center">
                        <span class="badge bg-danger text-white me-2 rounded-circle">4</span> Financial Audit
                    </h5>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Father's Monthly Income</label>
                            <input type="number" step="0.01" name="f_i" id="f_i" required class="form-control income-trigger">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Mother's Monthly Income</label>
                            <input type="number" step="0.01" name="m_i" id="m_i" required class="form-control income-trigger">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-bold text-primary">Household Total Income</label>
                            <input type="number" step="0.01" name="h_i" id="h_i" readonly class="form-control fw-bold">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Dependents</label>
                            <input type="number" name="dep" min="0" required class="form-control">
                        </div>
                    </div>
                </div>

                <!-- Section 5: Documents -->
                <div class="mb-5 p-4 rounded-4 bg-glass border border-white border-opacity-10 shadow-sm">
                    <h5 class="fw-800 mb-4 d-flex align-items-center">
                        <span class="badge bg-success text-white me-2 rounded-circle">5</span> Security & Verification
                    </h5>
                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Disbursement Bank</label>
                            <select name="b_n" required class="form-select">
                                <option value="" disabled selected>-- Select Bank --</option>
                                <option>Maybank</option><option>CIMB Bank</option><option>Public Bank</option>
                                <option>RHB Bank</option><option>Hong Leong Bank</option><option>AmBank</option>
                                <option>Bank Rakyat</option><option>Bank Islam</option><option>Affin Bank</option>
                                <option>BSN</option><option>Standard Chartered</option><option>HSBC</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Account Number</label>
                            <input type="text" name="b_a" required class="form-control" placeholder="0000-0000-0000">
                        </div>
                    </div>
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="p-4 border border-white border-opacity-10 rounded-4 bg-dark bg-opacity-25 shadow-sm h-100">
                                <label class="form-label small fw-bold mb-2"><i class="bi bi-file-earmark-person me-1"></i> IC MyKad Copy</label>
                                <input type="file" name="id_file" required class="form-control form-control-sm">
                                <div class="tiny text-muted mt-1 italic">Scan (PDF/PNG/JPG)</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-4 border border-white border-opacity-10 rounded-4 bg-dark bg-opacity-25 shadow-sm h-100">
                                <?php
                                    // labels based on what program they applied
                                    $acad_label = "Academic Result";
                                    $acad_desc = "Transcript or exam slip";
                                    
                                    if ($application_type == 'RESEARCH INNOVATION FUND') { 
                                        $acad_label = "Lecturer Support Letter"; 
                                        $acad_desc = "Official support from your lecturer"; 
                                    }
                                    else if ($application_type == 'STEM GRANT') { 
                                        $acad_label = "Student Letter"; 
                                        $acad_desc = "Letter for STEM course proof"; 
                                    }
                                    else if ($application_type == 'MERIT EXCELLENCE') { 
                                        $acad_label = "Full Transcript"; 
                                        $acad_desc = "Certified academic records"; 
                                    }
                                    else if ($application_type == 'FIRST SEMESTER AID') { 
                                        $acad_label = "University Offer Letter"; 
                                        $acad_desc = "Official admission letter"; 
                                    }
                                ?>
                                <label class="form-label small fw-bold mb-2"><i class="bi bi-file-earmark-text me-1"></i> <?= $acad_label ?></label>
                                <input type="file" name="academic_file" required class="form-control form-control-sm">
                                <div class="tiny text-muted mt-1 italic"><?= $acad_desc ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-4 border border-white border-opacity-10 rounded-4 bg-dark bg-opacity-25 shadow-sm h-100">
                                <?php
                                    // income slip or doctor letter logic
                                    $inc_label = "Income Slip (Parents)";
                                    $inc_desc = "Latest 1-month slip";
                                    
                                    if ($application_type == 'DISABILITY AID') { 
                                        $inc_label = "Doctor's Letter"; 
                                        $inc_desc = "Official medical verification"; 
                                    }
                                    else if ($application_type == 'OKU STUDENT AID') { 
                                        $inc_label = "Doctor's Letter"; 
                                        $inc_desc = "Medical cert (PDF)"; 
                                    }
                                    else if ($application_type == 'B40 SUPPORT FUND') { 
                                        $inc_label = "Income Proof"; 
                                        $inc_desc = "Salary slip or EA form"; 
                                    }
                                ?>
                                <label class="form-label small fw-bold mb-2"><i class="bi bi-cash-stack me-1"></i> <?= $inc_label ?></label>
                                <input type="file" name="income_file" required class="form-control form-control-sm">
                                <div class="tiny text-muted mt-1 italic"><?= $inc_desc ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn-premium w-100 py-3 shadow-lg fs-5">
                        <i class="bi bi-send-check"></i> DIGITAL SUBMISSION
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<?php include 'includes/footer.php'; ?>
