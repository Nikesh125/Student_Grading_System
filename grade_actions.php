<?php
require_once 'db.php';
require_once 'session_auth.php';

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

if ($role !== 'teacher' && $role !== 'admin') {
    if (isset($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest')) {
        header('Content-Type: application/json');
        echo json_encode(["success" => false, "message" => "Unauthorized access."]);
        exit();
    }
    header("Location: dashboard.php");
    exit();
}

function calculateAcademicMetrics($percentage) {
    $gpa = ($percentage / 100) * 4.00;
    $gpa = round($gpa, 2);

    if ($percentage >= 90) { 
        $letter = "A+"; 
    } elseif ($percentage >= 80) { 
        $letter = "A";  
    } elseif ($percentage >= 70) { 
        $letter = "B+"; 
    } elseif ($percentage >= 60) { 
        $letter = "B";  
    } elseif ($percentage >= 50) { 
        $letter = "C+"; 
    } elseif ($percentage >= 40) { 
        $letter = "C";  
    } else { 
        $gpa = 0.00;
        $letter = "NG"; 
    }

    return ['gpa' => $gpa, 'letter' => $letter];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_grade'])) {
    $student_id = (int)$_POST['student_id'];
    $subject_id = (int)$_POST['subject_id'];
    $term = $conn->real_escape_string(trim($_POST['term']));
    $percentage = (float)$_POST['percentage'];

    $metrics = calculateAcademicMetrics($percentage);
    $gpa = $metrics['gpa'];
    $letter_grade = $metrics['letter'];

    $check_exists = $conn->query("SELECT id FROM grades WHERE student_id=$student_id AND subject_id=$subject_id AND term='$term'");
    
    if ($check_exists && $check_exists->num_rows > 0) {
        header('Content-Type: application/json');
        echo json_encode(["success" => false, "message" => "This student already has a recorded grade for this subject and term."]);
        exit();
    }

    $sql = "INSERT INTO grades (student_id, teacher_id, subject_id, term, percentage, gpa, letter_grade) 
            VALUES ($student_id, $user_id, $subject_id, '$term', $percentage, $gpa, '$letter_grade')";

    header('Content-Type: application/json');
    if ($conn->query($sql)) {
        echo json_encode(["success" => true, "message" => "Grade recorded successfully!"]);
        exit();
    } else {
        echo json_encode(["success" => false, "message" => "Database error: " . $conn->error]);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_grade'])) {
    $grade_id = (int)$_POST['grade_id'];
    $percentage = (float)$_POST['percentage'];

    $metrics = calculateAcademicMetrics($percentage);
    $gpa = $metrics['gpa'];
    $letter_grade = $metrics['letter'];

    if ($role === 'admin') {
        $update_sql = "UPDATE grades SET percentage=$percentage, gpa=$gpa, letter_grade='$letter_grade' WHERE id=$grade_id";
    } else {
        $update_sql = "UPDATE grades SET percentage=$percentage, gpa=$gpa, letter_grade='$letter_grade' WHERE id=$grade_id AND teacher_id=$user_id";
    }

    if ($conn->query($update_sql)) {
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit();
    } else {
        echo "Error updating record: " . $conn->error;
    }
}

if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];

    if ($role === 'admin') {
        $delete_sql = "DELETE FROM grades WHERE id=$delete_id";
    } else {
        $delete_sql = "DELETE FROM grades WHERE id=$delete_id AND teacher_id=$user_id";
    }

    if ($conn->query($delete_sql)) {
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit();
    } else {
        echo "Error deleting record: " . $conn->error;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll_students'])) {
    $subject_id = (int)$_POST['subject_id'];

    if (isset($_POST['students']) && is_array($_POST['students'])) {
        foreach ($_POST['students'] as $student_id) {
            $student_id = (int)$student_id;
            $conn->query("INSERT INTO subject_enrollments (student_id, subject_id) VALUES ($student_id, $subject_id)");
        }
    }

    header("Location: dashboard.php?tab=enroll&status=enrolled");
    exit();
}
?>