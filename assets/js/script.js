/**
 * IMS566 - Project Danasiswa
 * Component: Main JavaScript Logic
 * Description: Consolidates all interactive logic from multiple pages into a single file.
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Role Selector Logic (login.php)
    const roleBtns = document.querySelectorAll('.role-btn');
    const roleIntentInput = document.getElementById('role_intent');
    if (roleBtns.length > 0 && roleIntentInput) {
        window.setRole = (role, btn) => {
            roleIntentInput.value = role;
            roleBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        };
    }

    // 2. Household Income Calculator (apply.php / edit_application.php)
    const incomeTriggers = document.querySelectorAll('.income-trigger');
    const fatherIncome = document.getElementById('f_i');
    const motherIncome = document.getElementById('m_i');
    const householdTotal = document.getElementById('h_i');

    if (incomeTriggers.length > 0 && fatherIncome && motherIncome && householdTotal) {
        incomeTriggers.forEach(input => {
            input.addEventListener('input', () => {
                const fi = parseFloat(fatherIncome.value) || 0;
                const mi = parseFloat(motherIncome.value) || 0;
                householdTotal.value = (fi + mi).toFixed(2);
            });
        });
    }

    // 3. Eligibility Screener Logic (qualification.php)
    const aidSelector = document.getElementById('aid_selector');
    if (aidSelector && typeof aidData !== 'undefined') {
        window.updateCriteria = () => {
            const display = document.getElementById('criteria_display');
            const inputs = document.getElementById('input_fields');
            const aid = aidSelector.value;

            if (aid && aidData[aid]) {
                const data = aidData[aid];
                const desc = document.getElementById('prog_desc');
                const req = document.getElementById('prog_req');
                const cgpa = document.getElementById('prog_cgpa');
                const income = document.getElementById('prog_income');
                const sem = document.getElementById('prog_sem');
                const header = display.querySelector('h6');

                // Dynamic Theme Mapping
                const themes = {
                    'MERIT EXCELLENCE': 'primary',
                    'B40 SUPPORT FUND': 'warning',
                    'STEM INNOVATION GRANT': 'success',
                    'OKU STUDENT AID': 'info',
                    'MOBILITY GRANT': 'primary'
                };
                const color = themes[aid] || 'primary';

                // Update container styles
                display.className = `mb-5 p-4 rounded-4 border border-${color} bg-glass shadow-premium`;
                if (header) {
                    header.className = `text-white fw-800 text-uppercase small mb-3 tracking-widest opacity-50`;
                }

                if (desc) desc.innerText = data.desc;
                if (req) req.innerText = data.req;

                // Update value colors
                [cgpa, income, sem].forEach(el => {
                    if (el) {
                        el.innerText = ''; // Clear first
                        el.className = `fw-800 text-white h5 mb-0`;
                    }
                });

                if (cgpa) cgpa.innerText = data.min_cgpa.toFixed(2);
                if (income) income.innerText = data.max_income > 90000 ? 'No Limit' : 'RM ' + data.max_income.toLocaleString();
                if (sem) sem.innerText = data.allowed_sem === 'any' ? 'All' : data.allowed_sem;

                display.classList.remove('d-none');
                if (inputs) inputs.classList.remove('d-none');
            }
        };

        aidSelector.addEventListener('change', window.updateCriteria);

        // Initial run if pre-selected
        if (aidSelector.value) {
            window.updateCriteria();
        }
    }

    // 4. Admin User Modal Preparation (admin_users.php)
    const modalTitle = document.getElementById('modalTitle');
    const formAction = document.getElementById('formAction');
    const passLabel = document.getElementById('passLabel');
    const passHint = document.getElementById('passHint');
    const userIdInput = document.getElementById('userId');
    const fullNameInput = document.getElementById('fullName');
    const usernameInput = document.getElementById('username');
    const emailInput = document.getElementById('email');
    const roleInput = document.getElementById('role');
    const passwordInput = document.getElementById('password');

    if (modalTitle) {
        window.prepareModal = (action, data = null) => {
            if (action === 'create') {
                modalTitle.innerText = 'Provision New User';
                formAction.value = 'create';
                if (userIdInput) userIdInput.value = '';
                if (fullNameInput) fullNameInput.value = '';
                if (usernameInput) usernameInput.value = '';
                if (emailInput) emailInput.value = '';
                if (roleInput) roleInput.value = 'student';
                if (passwordInput) {
                    passwordInput.value = '';
                    passwordInput.required = true;
                }
                if (passLabel) passLabel.innerText = 'Set Password';
                if (passHint) passHint.innerText = '';
            } else if (data) {
                modalTitle.innerText = 'Modify Access Level';
                formAction.value = 'update';
                if (userIdInput) userIdInput.value = data.id;
                if (fullNameInput) fullNameInput.value = data.full_name;
                if (usernameInput) usernameInput.value = data.username;
                if (emailInput) emailInput.value = data.email;
                if (roleInput) roleInput.value = data.role;
                if (passwordInput) {
                    passwordInput.value = '';
                    passwordInput.required = false;
                }
                if (passLabel) passLabel.innerText = 'Reset Password (Optional)';
                if (passHint) passHint.innerText = 'Leave blank to maintain current password.';
            }
        };
    }
});
