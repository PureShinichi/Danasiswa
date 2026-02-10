<?php
/**
 * ims566 project - danasiswa
 * check if student qualify for the funds
 */
require_once 'includes/db.php';
require_once 'includes/auth.php';
checkLogin();
if (isAdmin()) redirectToDashboard();

// 1. Defining all the scholarship programs - trying to follow the list from image
$all_scholarships = [
    'MERIT EXCELLENCE' => [
        'desc' => 'High-performance academic grant for top-tier students.',
        'req' => 'CGPA 3.75+ required. Official transcript must be attached.',
        'min_cgpa' => 3.75,
        'max_income' => 99999,
        'allowed_sem' => 'any'
    ],
    'STUDENT LOAN' => [
        'desc' => 'Education financing for tertiary education studies.',
        'req' => 'Applicable for all students with stable guarantor.',
        'min_cgpa' => 2.00,
        'max_income' => 99999,
        'allowed_sem' => 'any'
    ],
    'STATE SCHOLARSHIP' => [
        'desc' => 'Region-specific grants for local state residents.',
        'req' => 'Must provide local residency certificate.',
        'min_cgpa' => 3.00,
        'max_income' => 8000,
        'allowed_sem' => 'any'
    ],
    'B40 SUPPORT FUND' => [
        'desc' => 'Financial assistance for students from low-income households.',
        'req' => 'Household income < RM 4,000. Proof of income required.',
        'min_cgpa' => 2.00,
        'max_income' => 4000,
        'allowed_sem' => 'any'
    ],
    'RESEARCH INNOVATION FUND' => [
        'desc' => 'Grant for final year research projects and creative innovation.',
        'req' => 'Proposal summary and project title required. For Sem 6-8.',
        'min_cgpa' => 3.00,
        'max_income' => 99999,
        'allowed_sem' => '6,7,8'
    ],
    'STEM GRANT' => [
        'desc' => 'Dedicated funding for Science, Tech, Engineering and Math courses.',
        'req' => 'Must be enrolled in a STEM-related course.',
        'min_cgpa' => 2.50,
        'max_income' => 99999,
        'allowed_sem' => 'any'
    ],
    'DISABILITY AID' => [
        'desc' => 'Specialized allowance for OKU students registered with JKM.',
        'req' => 'Valid OKU card and JKM registration required.',
        'min_cgpa' => 2.00,
        'max_income' => 99999,
        'allowed_sem' => 'any'
    ]
];

$check_result = null;
$aid_from_url = "";
if (isset($_GET['aid'])) {
    $aid_from_url = $_GET['aid'];
}

// 2. Logic to check the student's eligibility when they submit the form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_cgpa = (float)$_POST['cgpa'];
    $monthly_income = (float)$_POST['income'];
    $semester_now = (int)$_POST['sem'];
    $chosen_aid = $_POST['aid_type'];
    
    // Get the requirements for the chosen program
    $requirements = $all_scholarships[$chosen_aid];
    $is_eligible = true;
    $failure_reasons = [];

    // Check 1: CGPA
    if ($student_cgpa < $requirements['min_cgpa']) {
        $is_eligible = false;
        $failure_reasons[] = "Your CGPA is lower than the minimum required: " . $requirements['min_cgpa'];
    }

    // Check 2: Household Income
    if ($monthly_income > $requirements['max_income']) {
        $is_eligible = false;
        $failure_reasons[] = "Your household income is higher than: RM " . number_format($requirements['max_income']);
    }

    // Check 3: Current Semester (if there is a restriction)
    if ($requirements['allowed_sem'] != 'any') {
        $allowed_list = explode(',', $requirements['allowed_sem']);
        
        // Check if current semester is in the allowed list
        $found = false;
        foreach ($allowed_list as $sem_val) {
            if ($semester_now == (int)$sem_val) {
                $found = true;
            }
        }
        
        if ($found == false) {
            $is_eligible = false;
            $failure_reasons[] = "This program is only for students in Semester: " . $requirements['allowed_sem'];
        }
    }

    // Save the results to show on the page
    $check_result = [
        'eligible' => $is_eligible, 
        'reasons' => $failure_reasons, 
        'aid' => $chosen_aid
    ];

    // IF ELIGIBLE, store the values in session so they are locked in apply.php
    if ($is_eligible) {
        $_SESSION['locked_cgpa'] = $student_cgpa;
        $_SESSION['locked_sem'] = $semester_now;
    }
}

$pageCSS = ["base.css", "dashboard.css", "forms.css"];
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="text-center mb-5">
            <h2 class="fw-800 text-primary">Pre-Application Screener</h2>
            <p class="text-muted">Select a fund to view its specific criteria and check your eligibility.</p>
        </div>

        <?php if ($check_result) { ?>
            <div class="card p-5 border-0 shadow-lg rounded-4 mb-5 animate-up text-center">
                <?php if ($check_result['eligible']) { ?>
                    <div class="mb-4">
                        <img src="https://img.icons8.com/fluency/96/ok.png" width="80" alt="Success">
                    </div>
                    <h3 class="fw-800 text-success">Eligibility Verified</h3>
                    <p class="lead text-white">You meet all minimum requirements for the <strong class="text-primary"><?= $check_result['aid'] ?></strong>.</p>
                    <div class="mt-4">
                        <a href="apply.php?aid=<?= urlencode($check_result['aid']) ?>" class="btn-premium px-5 py-3 shadow-lg">
                            <i class="bi bi-pencil-square"></i> INITIALIZE APPLICATION
                        </a>
                    </div>
                <?php } else { ?>
                    <div class="mb-4">
                        <img src="https://img.icons8.com/fluency/96/cancel.png" width="80" alt="Fail">
                    </div>
                    <h3 class="fw-800 text-danger">Criteria Gap Identified</h3>
                    <p class="text-white-50">You do not currently qualify for this specific fund due to the following:</p>
                    <ul class="list-group list-group-flush mb-4 transparent">
                        <?php foreach($check_result['reasons'] as $reason_text) { ?>
                            <li class="list-group-item text-danger fw-bold border-0 bg-transparent"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $reason_text ?></li>
                        <?php } ?>
                    </ul>
                    <a href="qualification.php" class="btn btn-outline-primary rounded-pill px-4">Recalibrate Selection</a>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="card p-5 border-0 shadow-lg rounded-4 animate-up">
                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Intended Assistance Program</label>
                        <select name="aid_type" id="aid_selector" class="form-select form-select-lg fw-bold border-0" required onchange="updateCriteria()" style="cursor: pointer;">
                            <option value="" disabled <?= ($aid_from_url == "") ? 'selected' : '' ?>>-- CHOOSE A PROGRAM --</option>
                            <?php foreach($all_scholarships as $name => $info) { ?>
                                <option value="<?= $name ?>" <?= ($aid_from_url == $name) ? 'selected' : '' ?>><?= $name ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <!-- Dynamic Criteria Display -->
                    <div id="criteria_display" class="mb-5 p-4 rounded-4 border border-white border-opacity-10 bg-glass d-none shadow-premium">
                        <h6 class="text-white fw-800 text-uppercase small mb-3 tracking-widest opacity-50">Program Criteria</h6>
                        <p id="prog_desc" class="small mb-1 fw-bold text-white"></p>
                        <p id="prog_req" class="small text-white-50 mb-4 italic"></p>
                        
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="bg-glass-heavy p-2 border border-white border-opacity-10 rounded-3 text-center">
                                    <span class="tiny text-white-50 d-block font-size-xs">MIN CGPA</span>
                                    <span id="prog_cgpa" class="fw-800 text-white h5 mb-0"></span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="bg-glass-heavy p-2 border border-white border-opacity-10 rounded-3 text-center">
                                    <span class="tiny text-white-50 d-block font-size-xs">MAX INCOME</span>
                                    <span id="prog_income" class="fw-800 text-white h5 mb-0"></span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="bg-glass-heavy p-2 border border-white border-opacity-10 rounded-3 text-center">
                                    <span class="tiny text-white-50 d-block font-size-xs">SEMESTER</span>
                                    <span id="prog_sem" class="fw-800 text-white h5 mb-0"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="input_fields" class="d-none">
                        <div class="row g-4">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Current CGPA</label>
                                <input type="number" step="0.01" name="cgpa" required class="form-control" placeholder="0.00" min="0" max="4.0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Academic Semester</label>
                                <input type="number" name="sem" required class="form-control" placeholder="1-8">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Household Income</label>
                                <div class="input-group">
                                    <span class="input-group-text">RM</span>
                                    <input type="number" name="income" required class="form-control" placeholder="Gross/Month">
                                </div>
                            </div>
                        </div>

                        <div class="mt-5">
                            <button type="submit" class="btn-premium w-100 py-3 shadow-sm">
                                <i class="bi bi-shield-lock-fill"></i> RUN COMPLIANCE AUDIT
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        <?php } ?>
    </div>
</div>

<script>
// Pass our PHP scholarship array to the JavaScript part
const aidData = <?= json_encode($all_scholarships) ?>;

// This function updates the display when a scholarship is chosen
function updateCriteria() {
    const selector = document.getElementById('aid_selector');
    const selected_name = selector.value;
    
    // If a scholarship is actually chosen
    if (selected_name != "") {
        const data = aidData[selected_name];
        
        // Fill in the text details
        document.getElementById('prog_desc').innerText = data.desc;
        document.getElementById('prog_req').innerText = "Requirements: " + data.req;
        document.getElementById('prog_cgpa').innerText = data.min_cgpa.toFixed(2);
        document.getElementById('prog_income').innerText = "RM " + data.max_income.toLocaleString();
        document.getElementById('prog_sem').innerText = data.allowed_sem;
        
        // Show the hidden parts of the form
        document.getElementById('criteria_display').classList.remove('d-none');
        document.getElementById('input_fields').classList.remove('d-none');
    }
}

// When the page finishes loading, check if a scholarship was pre-selected from the URL
window.onload = function() {
    const selector = document.getElementById('aid_selector');
    if (selector && selector.value != "") {
        updateCriteria(); // Trigger the display automatically
    }
};
</script>

<?php include 'includes/footer.php'; ?>
