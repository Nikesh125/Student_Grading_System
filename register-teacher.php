<?php require_once 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Registration</title>
    <link rel="stylesheet" href="Styles/bootstrap.min.css">
    <style>
        body { background-color: #f8f9fa; min-height: 100vh; display: flex; align-items: center; justify-content: center; position: relative; }
        .register-card { max-width: 550px; width: 100%; border: none; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .toast-popup { position: fixed; top: 20px; right: 20px; background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7; padding: 15px 25px; border-radius: 8px; font-weight: 600; box-shadow: 0 4px 15px rgba(0,0,0,0.1); z-index: 9999; opacity: 0; transform: translateY(-20px); transition: opacity 0.4s ease, transform 0.4s ease; pointer-events: none; }
        .toast-popup.show { opacity: 1; transform: translateY(0); }
        .subject-badge { display: inline-flex; align-items: center; background-color: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; padding: 5px 10px; border-radius: 20px; margin: 4px; font-size: 0.85rem; font-weight: 500; }
        .subject-badge .remove-btn { margin-left: 8px; cursor: pointer; color: #c62828; font-weight: bold; }
    </style>
</head>
<body>

    <div id="errorToast" class="toast-popup"></div>

    <div class="card register-card p-4 bg-white my-4">
        <div class="text-center mb-4">
            <h3 class="fw-bold text-success">Teacher Registration</h3>
            <p class="text-muted small">Create your account to manage grades</p>
        </div>

        <form action="auth_routes.php" method="POST" id="teacherForm">
            <input type="hidden" name="Reg-teacher-Submit" value="1">

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Faculty ID / Unique Code</label>
                <input type="text" name="symbol_no" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Full Name</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Phone Number</label>
                <input type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" id="teacherPhone" name="phone" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Email Address</label>
                <input type="email" name="email" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Password</label>
                <input type="password" id="teacherPassword" name="password" class="form-control" required>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold text-secondary">Confirm Password</label>
                <input type="password" id="teacherConfirmPassword" class="form-control" required>
            </div>

            <div class="border rounded p-3 mb-4 bg-light">
                <label class="form-label fw-bold text-dark mb-3">Select Your Subjects</label>
                
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <select id="programFilter" class="form-select form-select-sm">
                            <option value="">-- Choose Program --</option>
                            <option value="BIT">BIT</option>
                            <option value="BCA">BCA</option>
                            <option value="BE">BE</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <select id="semesterFilter" class="form-select form-select-sm">
                            <option value="">-- Choose Semester --</option>
                            <option value="First">First</option>
                            <option value="Second">Second</option>
                            <option value="Third">Third</option>
                            <option value="Fourth">Fourth</option>
                            <option value="Fifth">Fifth</option>
                            <option value="Sixth">Sixth</option>
                            <option value="Seventh">Seventh</option>
                            <option value="Eighth">Eighth</option>
                        </select>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-8">
                        <select id="subjectSelector" class="form-select form-select-sm">
                            <option value="">-- Select matching subject --</option>
                            <?php
                            $subject_query = $conn->query("SELECT id, subject_name, program, semester FROM subjects ORDER BY subject_name ASC");
                            if ($subject_query && $subject_query->num_rows > 0) {
                                while ($row = $subject_query->fetch_assoc()) {
                                    echo "<option value='" . $row['id'] . "' data-program='" . htmlspecialchars($row['program'] ?? '') . "' data-semester='" . htmlspecialchars($row['semester'] ?? '') . "'>" . htmlspecialchars($row['subject_name']) . " (" . htmlspecialchars($row['program'] ?? '') . " - " . htmlspecialchars($row['semester'] ?? '') . ")</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-4">
                        <button type="button" id="addSubjectBtn" class="btn btn-sm btn-outline-success w-100 fw-bold">+ Add</button>
                    </div>
                </div>

                <div id="selectedSubjectsContainer" class="p-2 bg-white border rounded min-vh-10" style="min-height: 60px;"></div>
                <div id="hiddenInputsContainer"></div>
            </div>

            <button type="submit" class="btn btn-success w-100 text-white fw-bold py-2 mb-3">Register Teacher</button>
            
            <div class="text-center">
                <span class="small text-muted">Already registered? <a href="index.html" class="text-decoration-none fw-bold text-success">Login Here</a></span>
            </div>
        </form>
    </div>

    <script>
        // To pop-up error message and make it disappear in 2.5 seconds
        const toast = document.getElementById('errorToast');
        const showToast = (msg) => {
            toast.innerText = msg;
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 2500);
        };

        // Tracks the URL of the page, and saves everything including and after '?' into a constant object.
        const urlParams = new URLSearchParams(window.location.search);
        // Checks the type of error the urlParms object gets searching for specific keyword into the object captured from above URLSearchParams function.
        if (urlParams.get('error') === 'duplicate') {
            showToast('Error: This Faculty ID is already registered!');
            window.history.replaceState({}, document.title, window.location.pathname); // This line clears the URL once the error is seen, so that it doesn't stay even if page is refreshed by user.
        } else if (urlParams.get('error') === 'invalid_phone') {
            showToast('Error: Phone number must be exactly 10 digits.');
            window.history.replaceState({}, document.title, window.location.pathname);
        } else if (urlParams.get('error') === 'no_subjects') {
            showToast('Error: Please select at least one subject to register.');
            window.history.replaceState({}, document.title, window.location.pathname);
        }

        const phoneInput = document.getElementById('teacherPhone');
        phoneInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');  // Using Regex for phone number validation
        });

        const programFilter = document.getElementById('programFilter');
        const semesterFilter = document.getElementById('semesterFilter');
        const subjectSelector = document.getElementById('subjectSelector');
        const originalOptions = Array.from(subjectSelector.options).slice(1); // Starting from second option, taking all the options list into a true array, such that it can be manipulated using array functions.

        // The below function filters the subjects such that teacher first selects the subjects and semester they teach
        function filterSubjects() {
            const prog = programFilter.value.toLowerCase();
            const sem = semesterFilter.value.toLowerCase();

            subjectSelector.innerHTML = '<option value="">-- Select matching subject --</option>';

            // Core of filtration. Converting everything to lower cases to prevent errors and matching the selected options with available options.
            originalOptions.forEach(opt => {
                const optProg = opt.getAttribute('data-program').toLowerCase();
                const optSem = opt.getAttribute('data-semester').toLowerCase();

                const matchesProg = !prog || optProg === prog;
                const matchesSem = !sem || optSem === sem;

                if (matchesProg && matchesSem) {
                    subjectSelector.appendChild(opt);
                }
            });
        }

        programFilter.addEventListener('change', filterSubjects);
        semesterFilter.addEventListener('change', filterSubjects);

        const addSubjectBtn = document.getElementById('addSubjectBtn');
        const container = document.getElementById('selectedSubjectsContainer');
        const hiddenContainer = document.getElementById('hiddenInputsContainer');
        const selectedIds = new Set();

        addSubjectBtn.addEventListener('click', function() {
            const id = subjectSelector.value;
            const text = subjectSelector.options[subjectSelector.selectedIndex].text;

            if (!id) {
                showToast('Please select a subject from the list first.');
                return;
            }

            if (selectedIds.has(id)) {
                showToast('This subject is already added.');
                return;
            }

            selectedIds.add(id);

            const badge = document.createElement('span');
            badge.className = 'subject-badge';
            badge.id = 'badge-' + id;
            badge.textContent = text;

            const removeBtn = document.createElement('span');
            removeBtn.className = 'remove-btn';
            removeBtn.textContent = '×';
            removeBtn.addEventListener('click', function() {
                selectedIds.delete(id);
                badge.remove();
                document.getElementById('input-' + id).remove();
            });

            badge.appendChild(removeBtn);
            container.appendChild(badge);

            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'subjects[]';
            hiddenInput.value = id;
            hiddenInput.id = 'input-' + id;
            hiddenContainer.appendChild(hiddenInput);

            subjectSelector.value = '';
        });

        document.getElementById('teacherForm').addEventListener('submit', function(e) {
            const pass = document.getElementById('teacherPassword').value;
            const confirmPass = document.getElementById('teacherConfirmPassword').value;
            
            if (phoneInput.value.length !== 10) {
                e.preventDefault();
                showToast('Phone number must be exactly 10 digits.');
                return;
            }

            if (pass !== confirmPass) {
                e.preventDefault();
                showToast('Passwords do not match.');
                return;
            }

            if (selectedIds.size === 0) {
                e.preventDefault();
                showToast('Please add at least one subject to your list.');
            }
        });
    </script>
</body>
</html>