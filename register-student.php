<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration</title>
    <link rel="stylesheet" href="Styles/bootstrap.min.css">
    <style>
        body { background-color: #f8f9fa; min-height: 100vh; display: flex; align-items: center; justify-content: center; position: relative; }
        .register-card { max-width: 450px; width: 100%; border: none; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .toast-popup { position: fixed; top: 20px; right: 20px; background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7; padding: 15px 25px; border-radius: 8px; font-weight: 600; box-shadow: 0 4px 15px rgba(0,0,0,0.1); z-index: 9999; opacity: 0; transform: translateY(-20px); transition: opacity 0.4s ease, transform 0.4s ease; pointer-events: none; }
        .toast-popup.show { opacity: 1; transform: translateY(0); }
    </style>
</head>
<body>

    <div id="errorToast" class="toast-popup"></div>

    <div class="card register-card p-4 bg-white">
        <div class="text-center mb-4">
            <h3 class="fw-bold text-primary">Student Registration</h3>
            <p class="text-muted small">Create your account to view transcripts</p>
        </div>

        <form action="auth_routes.php" method="POST" id="studentForm">
            <input type="hidden" name="Reg-student-Submit" value="1">

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">College ID / Roll Number</label>
                <input type="text" name="symbol_no" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Full Name</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Phone Number</label>
                <input type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" id="studentPhone" name="phone" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Semester</label>
                <select name="semester" class="form-select" required>
                    <option value="">-- Choose Your Semester --</option>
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

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Password</label>
                <input type="password" id="studentPassword" name="password" class="form-control" required>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold text-secondary">Confirm Password</label>
                <input type="password" id="studentConfirmPassword" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary w-100 fw-bold py-2 mb-3">Register Student</button>
            
            <div class="text-center">
                <span class="small text-muted">Already registered? <a href="index.html" class="text-decoration-none fw-bold">Login Here</a></span>
            </div>
        </form>
    </div>

    <script>
        const toast = document.getElementById('errorToast');
        const showToast = (msg) => {
            toast.innerText = msg;
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 2500);
        };

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('error') === 'duplicate') {
            showToast('Error: This College ID is already registered!');
            window.history.replaceState({}, document.title, window.location.pathname);
        } else if (urlParams.get('error') === 'invalid_phone') {
            showToast('Error: Phone number must be exactly 10 digits.');
            window.history.replaceState({}, document.title, window.location.pathname);
        }

        const phoneInput = document.getElementById('studentPhone');
        phoneInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        document.getElementById('studentForm').addEventListener('submit', function(e) {
            const pass = document.getElementById('studentPassword').value;
            const confirmPass = document.getElementById('studentConfirmPassword').value;
            
            if (phoneInput.value.length !== 10) {
                e.preventDefault();
                showToast('Phone number must be exactly 10 digits.');
                return;
            }

            if (pass !== confirmPass) {
                e.preventDefault();
                showToast('Passwords do not match.');
            }
        });
    </script>
</body>
</html>