<?php
require_once 'db.php';
require_once 'session_auth.php';

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'];

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'view';

$sel_class = isset($_POST['filter_class']) ? $conn->real_escape_string(trim($_POST['filter_class'])) : '';
$sel_subject = isset($_POST['filter_subject']) ? $conn->real_escape_string(trim($_POST['filter_subject'])) : '';
$sel_term = isset($_POST['filter_term']) ? $conn->real_escape_string(trim($_POST['filter_term'])) : '';

if ($active_tab === 'report' && isset($_POST['report_class'])) {
    $report_class = $conn->real_escape_string(trim($_POST['report_class']));
} else {
    $report_class = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="Styles/bootstrap.min.css">
    <style>
        body { background-color: #f8f9fa; min-height: 100vh; }
        .sidebar { background-color: #ffffff; min-height: calc(100vh - 56px); box-shadow: 2px 0 10px rgba(0,0,0,0.03); }
        .nav-link { color: #495057; font-weight: 500; border-radius: 8px; margin-bottom: 5px; cursor: pointer; }
        .nav-link.active { background-color: #e3f2fd !important; color: #0d6efd !important; }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04); }
        
        .toast-popup {
            position: fixed; top: 20px; right: 20px; padding: 15px 25px; border-radius: 8px;
            font-weight: 600; box-shadow: 0 4px 15px rgba(0,0,0,0.1); z-index: 9999;
            opacity: 0; transform: translateY(-20px); transition: opacity 0.4s ease, transform 0.4s ease; pointer-events: none;
        }
        .toast-popup.show { opacity: 1; transform: translateY(0); }
        .toast-success { background-color: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
        .toast-danger { background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }
    </style>
</head>
<body>

    <div id="statusToast" class="toast-popup"></div>

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm d-print-none">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold" href="#">Students' Grade Management System</a>
            <div class="ms-auto d-flex align-items-center text-white">
                <span class="me-3 small">Active User: <strong><?php echo htmlspecialchars($username); ?></strong> (<?php echo ucfirst($role); ?>)</span>
                <a href="logout.php" class="btn btn-sm btn-danger fw-bold text-white px-3">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            
            <nav class="col-md-3 col-lg-2 d-md-block sidebar p-3 d-print-none">
                <div class="position-sticky">
                    <ul class="nav flex-column">
                        <?php if ($role === 'teacher' || $role === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($active_tab === 'view') ? 'active' : ''; ?>" href="dashboard.php?tab=view">Dashboard View</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($active_tab === 'enroll') ? 'active' : ''; ?>" href="dashboard.php?tab=enroll">Add Students</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($active_tab === 'marking') ? 'active' : ''; ?>" href="dashboard.php?tab=marking">Marking Student</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($active_tab === 'report') ? 'active' : ''; ?>" href="dashboard.php?tab=report">Generate Report</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link active" href="dashboard.php">My Transcripts</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                
                <?php if ($role === 'teacher' || $role === 'admin'): ?>
                    
                    <?php if ($active_tab === 'view'): ?>
                        <div class="mb-4">
                            <h2 class="h3 fw-bold text-dark">Student Grade Records</h2>
                            <p class="text-muted small">Select options below to load student grades.</p>
                        </div>

                        <div class="card card-custom p-4 bg-white mb-4">
                            <form method="POST" action="dashboard.php?tab=view" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-secondary">Class / Semester</label>
                                    <select name="filter_class" class="form-select" onchange="this.form.submit()" required>
                                        <option value="">-- Select Class --</option>
                                        <?php
                                        $cl_res = $conn->query("SELECT DISTINCT semester FROM users WHERE role='student' AND semester != '' AND semester IS NOT NULL ORDER BY semester ASC");
                                        while($cl = $cl_res->fetch_assoc()) {
                                            $selected = ($sel_class === $cl['semester']) ? 'selected' : '';
                                            echo "<option value='{$cl['semester']}' {$selected}>{$cl['semester']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-secondary">Subject</label>
                                    <select name="filter_subject" class="form-select" required>
                                        <option value="">-- Select Subject --</option>
                                        <?php if ($role === 'admin'): ?>
                                            <option value="All" <?php if($sel_subject === 'All') echo 'selected'; ?>>All Subjects</option>
                                        <?php endif; ?>
                                        <?php
                                        if ($role === 'admin') {
                                            if (!empty($sel_class)) {
                                                $sub_sql = "SELECT DISTINCT s.id, s.subject_name 
                                                            FROM subjects s 
                                                            JOIN subject_enrollments se ON s.id = se.subject_id 
                                                            JOIN users u ON se.student_id = u.id 
                                                            WHERE u.semester = '$sel_class' 
                                                            ORDER BY s.subject_name ASC";
                                            } else {
                                                $sub_sql = "SELECT id, subject_name FROM subjects ORDER BY subject_name ASC";
                                            }
                                        } else {
                                            $sub_sql = "SELECT s.id, s.subject_name FROM subjects s 
                                                        JOIN teacher_subjects ts ON s.id = ts.subject_id 
                                                        WHERE ts.teacher_id = $user_id ORDER BY s.subject_name ASC";
                                        }
                                        $sub_res = $conn->query($sub_sql);
                                        while($sub = $sub_res->fetch_assoc()) {
                                            $selected = ($sel_subject == $sub['id']) ? 'selected' : '';
                                            echo "<option value='{$sub['id']}' {$selected}>{$sub['subject_name']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-secondary">Term</label>
                                    <select name="filter_term" class="form-select" required>
                                        <option value="">-- Select Term --</option>
                                        <option value="1st Term" <?php if($sel_term==='1st Term') echo 'selected'; ?>>1st Term</option>
                                        <option value="2nd Term" <?php if($sel_term==='2nd Term') echo 'selected'; ?>>2nd Term</option>
                                        <option value="3rd Term" <?php if($sel_term==='3rd Term') echo 'selected'; ?>>3rd Term</option>
                                        <option value="Annual" <?php if($sel_term==='Annual') echo 'selected'; ?>>Annual</option>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100 fw-bold">View Records</button>
                                </div>
                            </form>
                        </div>

                        <div class="card card-custom p-4 bg-white">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light text-secondary small text-uppercase">
                                        <tr>
                                            <th>Class / Semester</th>
                                            <th>Symbol No</th>
                                            <th>Student Name</th>
                                            <th>Subject</th>
                                            <th>Term</th>
                                            <th>Score (%)</th>
                                            <th>GPA</th>
                                            <th>Grade</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        if (!empty($sel_class) && !empty($sel_subject) && !empty($sel_term)):
                                            $role_condition = "";
                                            if ($role !== 'admin') {
                                                $role_condition = " AND g.teacher_id = $user_id ";
                                            }

                                            if ($sel_subject === 'All' && $role === 'admin') {
                                                $g_sql = "SELECT g.id, u.username, u.symbol_no, u.semester, s.subject_name, g.term, g.percentage, g.gpa, g.letter_grade 
                                                          FROM grades g 
                                                          JOIN users u ON g.student_id = u.id 
                                                          JOIN subjects s ON g.subject_id = s.id
                                                          WHERE u.semester='$sel_class' AND g.term='$sel_term' 
                                                          ORDER BY u.username ASC, s.subject_name ASC";
                                            } else {
                                                $g_sql = "SELECT g.id, u.username, u.symbol_no, u.semester, s.subject_name, g.term, g.percentage, g.gpa, g.letter_grade 
                                                          FROM grades g 
                                                          JOIN users u ON g.student_id = u.id 
                                                          JOIN subjects s ON g.subject_id = s.id
                                                          WHERE u.semester='$sel_class' AND g.subject_id='$sel_subject' AND g.term='$sel_term' $role_condition 
                                                          ORDER BY u.username ASC";
                                            }
                                            
                                            $g_res = $conn->query($g_sql);
                                            if ($g_res && $g_res->num_rows > 0):
                                                while($row = $g_res->fetch_assoc()):
                                        ?>
                                        <tr>
                                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['semester']); ?></span></td>
                                            <td class="font-monospace small"><?php echo htmlspecialchars($row['symbol_no']); ?></td>
                                            <td class="fw-semibold"><?php echo htmlspecialchars($row['username']); ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['subject_name']); ?></strong></td>
                                            <td><span class="badge bg-primary"><?php echo htmlspecialchars($row['term']); ?></span></td>
                                            <td><?php echo htmlspecialchars($row['percentage']); ?>%</td>
                                            <td><?php echo htmlspecialchars($row['gpa']); ?></td>
                                            <td><span class="badge bg-dark"><?php echo htmlspecialchars($row['letter_grade']); ?></span></td>
                                            <td class="text-end">
                                                <form action="grade_actions.php" method="POST" class="d-inline-block">
                                                    <input type="hidden" name="update_grade" value="1">
                                                    <input type="hidden" name="grade_id" value="<?php echo $row['id']; ?>">
                                                    <input type="number" step="0.01" min="0" max="100" name="percentage" class="form-control form-control-sm d-inline-block mx-1" style="width: 75px;" value="<?php echo $row['percentage']; ?>" required>
                                                    <button type="submit" class="btn btn-sm btn-secondary text-white">Update</button>
                                                </form>
                                                <a href="grade_actions.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger text-white" onclick="return confirm('Remove permanently?')">Remove</a>
                                            </td>
                                        </tr>
                                        <?php 
                                                endwhile;
                                            else:
                                                echo "<tr><td colspan='9' class='text-center text-muted py-3'>No grade records found matching the selected filters.</td></tr>";
                                            endif;
                                        else:
                                            echo "<tr><td colspan='9' class='text-center text-secondary py-3 fw-bold'>Please choose a Class, Subject, and Term to display records.</td></tr>";
                                        endif;
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($active_tab === 'enroll'): ?>
                        <div class="mb-4">
                            <h2 class="h3 fw-bold text-dark">Subject Enrollment Management</h2>
                        </div>

                        <div class="card card-custom p-4 bg-white mb-4">
                            <form method="POST" action="dashboard.php?tab=enroll" class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-secondary">Class / Semester</label>
                                    <select name="filter_class" class="form-select" onchange="this.form.submit()" required>
                                        <option value="">-- Select Class --</option>
                                        <?php
                                        $cl_res = $conn->query("SELECT DISTINCT semester FROM users WHERE role='student' AND semester != '' AND semester IS NOT NULL ORDER BY semester ASC");
                                        while($cl = $cl_res->fetch_assoc()) {
                                            $selected = ($sel_class === $cl['semester']) ? 'selected' : '';
                                            echo "<option value='{$cl['semester']}' {$selected}>{$cl['semester']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold text-secondary">Subject</label>
                                    <select name="filter_subject" class="form-select" required>
                                        <option value="">-- Select Subject --</option>
                                        <?php
                                        if ($role === 'admin') {
                                            // Since Add Students enrollment tab map fresh bindings, we load all database subjects
                                            $sub_sql = "SELECT id, subject_name FROM subjects ORDER BY subject_name ASC";
                                        } else {
                                            $sub_sql = "SELECT s.id, s.subject_name FROM subjects s 
                                                        JOIN teacher_subjects ts ON s.id = ts.subject_id 
                                                        WHERE ts.teacher_id = $user_id ORDER BY s.subject_name ASC";
                                        }
                                        $sub_res = $conn->query($sub_sql);
                                        while($sub = $sub_res->fetch_assoc()) {
                                            $selected = ($sel_subject == $sub['id']) ? 'selected' : '';
                                            echo "<option value='{$sub['id']}' {$selected}>{$sub['subject_name']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100 fw-bold">Load Student List</button>
                                </div>
                            </form>
                        </div>

                        <?php if (!empty($sel_class) && !empty($sel_subject)): ?>
                        <form method="POST" action="grade_actions.php">
                            <input type="hidden" name="enroll_students" value="1">
                            <input type="hidden" name="subject_id" value="<?php echo $sel_subject; ?>">
                            
                            <div class="card card-custom p-4 bg-white">
                                <h5 class="fw-bold mb-3">Unenrolled Students in <?php echo htmlspecialchars($sel_class); ?></h5>
                                <div class="table-responsive">
                                    <table class="table align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="40px">Select</th>
                                                <th>Symbol Number</th>
                                                <th>Student Name</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            $s_sql = "SELECT id, username, symbol_no FROM users 
                                                      WHERE role='student' AND semester='$sel_class' 
                                                      AND id NOT IN (SELECT student_id FROM subject_enrollments WHERE subject_id=$sel_subject)";
                                            $s_res = $conn->query($s_sql);
                                            if ($s_res && $s_res->num_rows > 0):
                                                while($st = $s_res->fetch_assoc()):
                                            ?>
                                            <tr>
                                                <td><input type="checkbox" name="students[]" value="<?php echo $st['id']; ?>" class="form-check-input"></td>
                                                <td class="font-monospace small"><?php echo htmlspecialchars($st['symbol_no']); ?></td>
                                                <td class="fw-semibold"><?php echo htmlspecialchars($st['username']); ?></td>
                                            </tr>
                                            <?php 
                                                endwhile;
                                            else:
                                                echo "<tr><td colspan='3' class='text-center text-muted py-3'>All students in this class are currently enrolled in this subject.</td></tr>";
                                            endif;
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <button type="button" class="btn btn-outline-secondary fw-bold me-2" onclick="document.querySelectorAll('input[name=\'students[]\']').forEach(cb => cb.checked = true)">Select All</button>
                                        <button type="button" class="btn btn-outline-secondary fw-bold" onclick="document.querySelectorAll('input[name=\'students[]\']').forEach(cb => cb.checked = false)">Deselect All</button>
                                    </div>
                                    <button type="submit" class="btn btn-success fw-bold px-4">Save Enrollment</button>
                                </div>
                            </div>
                        </form>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($active_tab === 'marking'): ?>
                        <div class="mb-4">
                            <h2 class="h3 fw-bold text-dark">Submit Student Marks</h2>
                        </div>

                        <div class="card card-custom p-4 bg-white mb-4">
                            <form method="POST" action="dashboard.php?tab=marking" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-secondary">Class / Semester</label>
                                    <select name="filter_class" class="form-select" onchange="this.form.submit()" required>
                                        <option value="">-- Select Class --</option>
                                        <?php
                                        $cl_res = $conn->query("SELECT DISTINCT semester FROM users WHERE role='student' AND semester != '' AND semester IS NOT NULL ORDER BY semester ASC");
                                        while($cl = $cl_res->fetch_assoc()) {
                                            $selected = ($sel_class === $cl['semester']) ? 'selected' : '';
                                            echo "<option value='{$cl['semester']}' {$selected}>{$cl['semester']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-secondary">Subject</label>
                                    <select name="filter_subject" class="form-select" required>
                                        <option value="">-- Select Subject --</option>
                                        <?php
                                        if ($role === 'admin') {
                                            if (!empty($sel_class)) {
                                                $sub_sql = "SELECT DISTINCT s.id, s.subject_name 
                                                            FROM subjects s 
                                                            JOIN subject_enrollments se ON s.id = se.subject_id 
                                                            JOIN users u ON se.student_id = u.id 
                                                            WHERE u.semester = '$sel_class' 
                                                            ORDER BY s.subject_name ASC";
                                            } else {
                                                $sub_sql = "SELECT id, subject_name FROM subjects ORDER BY subject_name ASC";
                                            }
                                        } else {
                                            $sub_sql = "SELECT s.id, s.subject_name FROM subjects s 
                                                        JOIN teacher_subjects ts ON s.id = ts.subject_id 
                                                        WHERE ts.teacher_id = $user_id ORDER BY s.subject_name ASC";
                                        }
                                        $sub_res = $conn->query($sub_sql);
                                        while($sub = $sub_res->fetch_assoc()) {
                                            $selected = ($sel_subject == $sub['id']) ? 'selected' : '';
                                            echo "<option value='{$sub['id']}' {$selected}>{$sub['subject_name']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-secondary">Term</label>
                                    <select name="filter_term" class="form-select" required>
                                        <option value="">-- Select Term --</option>
                                        <option value="1st Term" <?php if($sel_term==='1st Term') echo 'selected'; ?>>1st Term</option>
                                        <option value="2nd Term" <?php if($sel_term==='2nd Term') echo 'selected'; ?>>2nd Term</option>
                                        <option value="3rd Term" <?php if($sel_term==='3rd Term') echo 'selected'; ?>>3rd Term</option>
                                        <option value="Annual" <?php if($sel_term==='Annual') echo 'selected'; ?>>Annual</option>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100 fw-bold">Load Enrolled Students</button>
                                </div>
                            </form>
                        </div>

                        <?php if (!empty($sel_class) && !empty($sel_subject) && !empty($sel_term)): ?>
                        <div class="card card-custom p-4 bg-white">
                            <?php 
                            $heading_sub = $conn->query("SELECT subject_name FROM subjects WHERE id=$sel_subject")->fetch_assoc();
                            ?>
                            <h5 class="fw-bold mb-3"><?php echo htmlspecialchars($heading_sub['subject_name']) . " ($sel_term)"; ?></h5>
                            <div id="markingStatusAlert"></div>
                            <form id="markingForm" class="row g-3">
                                <input type="hidden" name="add_grade" value="1">
                                <input type="hidden" name="ajax" value="1">
                                <input type="hidden" name="subject_id" value="<?php echo $sel_subject; ?>">
                                <input type="hidden" name="term" value="<?php echo $sel_term; ?>">

                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-secondary">Student</label>
                                    <select id="markingStudent" name="student_id" class="form-select" required>
                                        <option value="">-- Choose Enrolled Student --</option>
                                        <?php 
                                        $m_sql = "SELECT u.id, u.username, u.symbol_no FROM users u 
                                                  JOIN subject_enrollments e ON u.id = e.student_id 
                                                  WHERE u.semester='$sel_class' AND e.subject_id=$sel_subject";
                                        $m_res = $conn->query($m_sql);
                                        while($st = $m_res->fetch_assoc()) {
                                            echo "<option value='{$st['id']}'>{$st['username']} ({$st['symbol_no']})</option>";
                                        }
                                        ?>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-secondary">Percentage (%)</label>
                                    <input type="number" step="0.01" min="0" max="100" id="markingPercentage" name="percentage" class="form-control" required>
                                </div>

                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-success w-100 fw-bold">Commit Grade</button>
                                </div>
                            </form>
                        </div>
                        <script>
                            document.getElementById('markingForm').addEventListener('submit', async function(e) {
                                e.preventDefault();
                                const formData = new FormData(this);
                                const alertDiv = document.getElementById('markingStatusAlert');
                                
                                try {
                                    const response = await fetch('grade_actions.php', {
                                        method: 'POST',
                                        body: formData
                                    });
                                    
                                    const data = await response.json();
                                    
                                    if (data.success) {
                                        alertDiv.innerHTML = '<div class="alert alert-success fade show" role="alert"><strong>Success!</strong> ' + data.message + '</div>';
                                        document.getElementById('markingForm').reset();
                                        setTimeout(() => alertDiv.innerHTML = '', 2000);
                                    } else {
                                        alertDiv.innerHTML = '<div class="alert alert-danger fade show" role="alert"><strong>Error!</strong> ' + data.message + '</div>';
                                        setTimeout(() => alertDiv.innerHTML = '', 2000);
                                    }
                                } catch (error) {
                                    alertDiv.innerHTML = '<div class="alert alert-danger fade show" role="alert"><strong>Error!</strong> Failed to submit grade. ' + error.message + '</div>';
                                    setTimeout(() => alertDiv.innerHTML = '', 2000);
                                }
                            });
                        </script>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($active_tab === 'report'): ?>
                        <div class="mb-4">
                            <h2 class="h3 fw-bold text-dark">Student Performance Report</h2>
                        </div>

                        <div class="card card-custom p-4 bg-white mb-4">
                            <form method="POST" action="dashboard.php?tab=report" class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label small fw-bold text-secondary">Class / Semester</label>
                                    <select name="report_class" class="form-select" onchange="this.form.submit()" required>
                                        <option value="">-- Select Class --</option>
                                        <?php 
                                        $cl_res = $conn->query("SELECT DISTINCT semester FROM users WHERE role='student' AND semester != '' AND semester IS NOT NULL ORDER BY semester ASC");
                                        while($cl = $cl_res->fetch_assoc()) {
                                            $selected = ($report_class === $cl['semester']) ? 'selected' : '';
                                            echo "<option value='{$cl['semester']}' {$selected}>{$cl['semester']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-secondary text-white w-100 fw-bold">Filter Students</button>
                                </div>
                            </form>
                        </div>

                        <?php if (!empty($report_class)): ?>
                            <div class="card card-custom p-4 bg-white">
                                <h5 class="fw-bold text-primary mb-3"><?php echo htmlspecialchars($report_class); ?></h5>
                                <form method="GET" action="generate_report.php" target="_blank" class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-secondary">Student</label>
                                        <select name="student_id" class="form-select" required>
                                            <option value="">-- Choose Student --</option>
                                            <?php 
                                            $st_res = $conn->query("SELECT id, username, symbol_no FROM users WHERE role='student' AND semester = '$report_class' ORDER BY username ASC");
                                            if ($st_res && $st_res->num_rows > 0) {
                                                while($st = $st_res->fetch_assoc()) {
                                                    echo "<option value='{$st['id']}'>{$st['username']} ({$st['symbol_no']})</option>";
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold text-secondary">Term</label>
                                        <select name="term" class="form-select" required>
                                            <option value="">-- Choose Term --</option>
                                            <option value="1st Term">1st Term</option>
                                            <option value="2nd Term">2nd Term</option>
                                            <option value="3rd Term">3rd Term</option>
                                            <option value="Annual">Annual</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3 d-flex align-items-end">
                                        <button type="submit" class="btn btn-primary w-100 fw-bold">Generate Report</button>
                                    </div>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info small shadow-sm border-0">
                                Please choose a Class / Semester group first.
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                <?php else: ?>
                    <div id="student-view">
                        <div class="mb-4">
                            <h1 class="h3 fw-bold text-dark">Personal Academic Report Card</h1>
                        </div>

                        <div class="card card-custom p-4 bg-white mb-4">
                            <form method="POST" action="dashboard.php" class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold text-secondary">Semester / Class</label>
                                    <select name="filter_class" class="form-select" required>
                                        <option value="">-- Choose Semester --</option>
                                        <?php
                                        $stud_cl_res = $conn->query("SELECT DISTINCT u.semester FROM grades g JOIN users u ON g.student_id = u.id WHERE g.student_id = $user_id");
                                        if ($stud_cl_res && $stud_cl_res->num_rows > 0) {
                                            while($cl = $stud_cl_res->fetch_assoc()) {
                                                $selected = ($sel_class === $cl['semester']) ? 'selected' : '';
                                                echo "<option value='{$cl['semester']}' {$selected}>{$cl['semester']}</option>";
                                            }
                                        } else {
                                            $profile_res = $conn->query("SELECT semester FROM users WHERE id = $user_id");
                                            $prof = $profile_res->fetch_assoc();
                                            echo "<option value='{$prof['semester']}'>{$prof['semester']} (Current)</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-secondary">Select Term</label>
                                    <select name="filter_term" class="form-select" required>
                                        <option value="">-- Choose Exam Term --</option>
                                        <option value="1st Term" <?php if($sel_term === '1st Term') echo 'selected'; ?>>1st Term</option>
                                        <option value="2nd Term" <?php if($sel_term === '2nd Term') echo 'selected'; ?>>2nd Term</option>
                                        <option value="3rd Term" <?php if($sel_term === '3rd Term') echo 'selected'; ?>>3rd Term</option>
                                        <option value="Annual" <?php if($sel_term === 'Annual') echo 'selected'; ?>>Annual</option>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100 fw-bold">Load Report Card</button>
                                </div>
                            </form>
                        </div>

                        <?php if (!empty($sel_class) && !empty($sel_term)): ?>
                        <div class="card card-custom p-4 bg-white">
                            <?php 
                            $student_info = $conn->query("SELECT username, symbol_no, semester FROM users WHERE id = $user_id AND role = 'student'");
                            $student = $student_info->fetch_assoc();
                            ?>
                            
                            <div class="mb-4 pb-3 border-bottom">
                                <h5 class="fw-bold text-primary mb-3" style="font-size: 18px; letter-spacing: 1px;">ACADEMIC REPORT CARD</h5>
                                <table style="width: 100%; font-size: 14px;">
                                    <tr>
                                        <td width="18%"><strong>Student Name:</strong></td>
                                        <td width="32%"><?php echo htmlspecialchars($student['username']); ?></td>
                                        <td width="15%"><strong>Term Period:</strong></td>
                                        <td width="35%"><?php echo htmlspecialchars($sel_term); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Symbol Number:</strong></td>
                                        <td><?php echo htmlspecialchars($student['symbol_no']); ?></td>
                                        <td><strong>Academic Year:</strong></td>
                                        <td><?php echo date('Y'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Class Group:</strong></td>
                                        <td colspan="3"><?php echo htmlspecialchars($student['semester']); ?></td>
                                    </tr>
                                </table>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light text-secondary small text-uppercase">
                                        <tr>
                                            <th>Subject</th>
                                            <th style="width: 20%;">Percentage (%)</th>
                                            <th style="width: 15%;">GPA</th>
                                            <th style="width: 15%;">Grade</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $st_sql = "SELECT s.subject_name, g.term, g.percentage, g.gpa, g.letter_grade 
                                                   FROM grades g 
                                                   JOIN subjects s ON g.subject_id = s.id
                                                   WHERE g.student_id = $user_id AND g.term = '$sel_term' ORDER BY s.subject_name ASC";
                                        $st_res = $conn->query($st_sql);
                                        
                                        if($st_res && $st_res->num_rows > 0):
                                            $total_percentage = 0;
                                            $count = 0;
                                            $has_ng = false;
                                            
                                            while($row = $st_res->fetch_assoc()):
                                                $total_percentage += $row['percentage'];
                                                $count++;
                                                if ($row['letter_grade'] === 'NG') {
                                                    $has_ng = true;
                                                }
                                        ?>
                                        <tr>
                                            <td class="fw-semibold"><strong><?php echo htmlspecialchars($row['subject_name']); ?></strong></td>
                                            <td><?php echo number_format($row['percentage'], 2); ?>%</td>
                                            <td><?php echo number_format($row['gpa'], 2); ?></td>
                                            <td><span class="badge bg-dark"><?php echo htmlspecialchars($row['letter_grade']); ?></span></td>
                                        </tr>
                                        <?php 
                                            endwhile;
                                            
                                            if ($has_ng) {
                                                $final_percentage = 0;
                                                $final_gpa = 0.00;
                                                $final_letter = "NG";
                                            } else {
                                                $final_percentage = $total_percentage / $count;
                                                $final_gpa = ($final_percentage / 100) * 4.00;
                                                
                                                if ($final_percentage >= 90)       { $final_letter = "A+"; }
                                                elseif ($final_percentage >= 80) { $final_letter = "A";  }
                                                elseif ($final_percentage >= 70) { $final_letter = "B+"; }
                                                elseif ($final_percentage >= 60) { $final_letter = "B";  }
                                                elseif ($final_percentage >= 50) { $final_letter = "C+"; }
                                                elseif ($final_percentage >= 40) { $final_letter = "C";  }
                                                else { $final_letter = "NG"; $final_gpa = 0.00; }
                                            }
                                        ?>
                                        <tr style="background-color: #f0f4f8; font-weight: bold;">
                                            <td>TERM AVERAGE</td>
                                            <td><?php echo number_format($final_percentage, 2); ?>%</td>
                                            <td><?php echo number_format($final_gpa, 2); ?></td>
                                            <td><span class="badge bg-primary" style="font-size: 12px; padding: 5px 10px;"><?php echo $final_letter; ?></span></td>
                                        </tr>
                                        <?php 
                                        else:
                                            echo "<tr><td colspan='4' class='text-center text-muted py-4'>No recorded transcripts found for this term.</td></tr>";
                                        endif;
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info small shadow-sm border-0">
                            Please select both Semester and Term to view your academic report card.
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <script>
        const urlParams = new URLSearchParams(window.location.search);
        const toast = document.getElementById('statusToast');
        const status = urlParams.get('status');

        if (status) {
            toast.classList.remove('toast-success', 'toast-danger');
            
            if (status === 'enrolled') {
                toast.innerText = "Students enrolled successfully!";
                toast.classList.add('toast-success', 'show');
            } else if (status === 'graded') {
                toast.innerText = "Student metrics saved successfully!";
                toast.classList.add('toast-success', 'show');
            } else if (status === 'updated') {
                toast.innerText = "Academic record modified successfully!";
                toast.classList.add('toast-success', 'show');
            } else if (status === 'deleted') {
                toast.innerText = "Grade entry removed permanently!";
                toast.classList.add('toast-danger', 'show');
            }

            setTimeout(() => {
                toast.classList.remove('show');
                window.history.replaceState({}, document.title, window.location.pathname + (urlParams.get('tab') ? '?tab=' + urlParams.get('tab') : ''));
            }, 2500);
        }
    </script>
</body>
</html>