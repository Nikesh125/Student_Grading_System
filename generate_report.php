<?php
require_once 'db.php';
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'admin')) {
    header("Location: index.html");
    exit();
}

$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$term = isset($_GET['term']) ? $conn->real_escape_string($_GET['term']) : '';

$user_sql = "SELECT username, symbol_no, email, semester FROM users WHERE id = $student_id AND role = 'student'";
$user_res = $conn->query($user_sql);

if (!$user_res || $user_res->num_rows === 0) {
    die("<h3 style='text-align:center; margin-top:50px;'>Error: Student record not found.</h3>");
}

$student = $user_res->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report_Card_<?php echo $student['symbol_no']; ?></title>
    <style>
        body { font-family: 'Arial', sans-serif; color: #333; margin: 0; padding: 30px; background-color: #fff; }
        .report-wrapper { max-width: 750px; margin: 0 auto; border: 2px solid #333; padding: 30px; border-radius: 8px; }
        .header-section { text-align: center; margin-bottom: 25px; border-bottom: 2px dashed #333; padding-bottom: 15px; }
        .header-section h1 { margin: 0; font-size: 26px; text-transform: uppercase; letter-spacing: 1px; color: #111; }
        .header-section p { margin: 5px 0 0 0; font-size: 14px; color: #555; font-style: italic; }
        
        .meta-table { width: 100%; margin-bottom: 25px; font-size: 15px; line-height: 1.6; }
        .meta-table td { padding: 4px 0; }
        
        .grades-table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 15px; }
        .grades-table th, .grades-table td { border: 1px solid #333; padding: 10px 12px; text-align: left; }
        .grades-table th { background-color: #f2f2f2; font-weight: bold; text-transform: uppercase; font-size: 13px; }
        
        .footer-signatures { margin-top: 60px; display: flex; justify-content: space-between; padding: 0 10px; }
        .signature-line { border-top: 1px solid #333; width: 200px; text-align: center; padding-top: 5px; font-size: 14px; font-weight: bold; color: #444; }
        
        @media print {
            body { padding: 0; background-color: #fff; }
            .report-wrapper { border: 2px solid #000; box-shadow: none; padding: 20px; }
            .d-print-none { display: none; }
        }
        .print-btn-container { text-align: center; margin-bottom: 20px; }
        .print-btn { background-color: #007bff; color: #fff; border: none; padding: 10px 25px; font-size: 15px; font-weight: bold; border-radius: 4px; cursor: pointer; }
        .print-btn:hover { background-color: #0056b3; }
    </style>
</head>
<body>

    <div class="print-btn-container d-print-none">
        <button class="print-btn" onclick="window.print()">Print Report Card</button>
    </div>

    <div class="report-wrapper">
        <div class="header-section">
            <h1>Official Academic Progress Report</h1>
            <p>Institutional Grading Evaluation Summary</p>
        </div>

        <table class="meta-table">
            <tr>
                <td width="20%"><strong>Student Name:</strong></td>
                <td width="35%"><?php echo htmlspecialchars($student['username']); ?></td>
                <td width="15%"><strong>Term:</strong></td>
                <td width="30%"><?php echo htmlspecialchars($term); ?></td>
            </tr>
            <tr>
                <td><strong>Symbol Number:</strong></td>
                <td><?php echo htmlspecialchars($student['symbol_no']); ?></td>
                <td><strong>Year:</strong></td>
                <td><?php echo date('Y'); ?></td>
            </tr>
            <tr>
                <td><strong>Class / Semester:</strong></td>
                <td colspan="3"><?php echo htmlspecialchars($student['semester']); ?></td>
            </tr>
        </table>

        <table class="grades-table">
            <thead>
                <tr>
                    <th>Subject Name</th>
                    <th style="width: 20%;">Percentage</th>
                    <th style="width: 15%;">GPA</th>
                    <th style="width: 15%;">Grade</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $grades_sql = "SELECT s.subject_name, g.percentage, g.gpa, g.letter_grade 
                               FROM grades g 
                               JOIN subjects s ON g.subject_id = s.id 
                               WHERE g.student_id = $student_id AND g.term = '$term' 
                               ORDER BY s.subject_name ASC";
                $grades_res = $conn->query($grades_sql);

                if ($grades_res && $grades_res->num_rows > 0):
                    $total_percentage = 0;
                    $subject_count = 0;
                    $has_ng = false;

                    while ($row = $grades_res->fetch_assoc()):
                        $total_percentage += $row['percentage'];
                        $subject_count++;
                        if ($row['letter_grade'] === 'NG') {
                            $has_ng = true;
                        }
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($row['subject_name']); ?></strong></td>
                    <td><?php echo number_format($row['percentage'], 2); ?>%</td>
                    <td><?php echo number_format($row['gpa'], 2); ?></td>
                    <td><strong><?php echo htmlspecialchars($row['letter_grade']); ?></strong></td>
                </tr>
                <?php 
                    endwhile;

                    if ($has_ng) {
                        $average_percentage = 0;
                        $final_gpa = 0.00;
                        $final_letter = "NG";
                    } else {
                        $average_percentage = $total_percentage / $subject_count;
                        $final_gpa = ($average_percentage / 100) * 4.00;

                        if ($average_percentage >= 90)       { $final_letter = "A+"; }
                        elseif ($average_percentage >= 80) { $final_letter = "A";  }
                        elseif ($average_percentage >= 70) { $final_letter = "B+"; }
                        elseif ($average_percentage >= 60) { $final_letter = "B";  }
                        elseif ($average_percentage >= 50) { $final_letter = "C+"; }
                        elseif ($average_percentage >= 40) { $final_letter = "C";  }
                        else { $final_letter = "NG"; $final_gpa = 0.00; }
                    }
                ?>
                <tr style="background-color: #f9f9f9; font-weight: bold;">
                    <td>TOTAL AVERAGE</td>
                    <td><?php echo number_format($average_percentage, 2); ?>%</td>
                    <td><?php echo number_format($final_gpa, 2); ?></td>
                    <td><span style="border: 1px solid #000; padding: 2px 8px;"><?php echo $final_letter; ?></span></td>
                </tr>
                <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center; color: #555; padding: 20px;">
                        No validated grade logs recorded for this student within the chosen term.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="footer-signatures">
            <div class="signature-line">Principal</div>
            <div class="signature-line">Seal of Institute</div>
        </div>
    </div>

</body>
</html>