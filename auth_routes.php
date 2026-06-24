<?php
require_once 'db.php';
session_start();

if (isset($_POST['Reg-teacher-Submit'])) {
    $symbol_no = $conn->real_escape_string(trim($_POST['symbol_no'])); 
    $username = $conn->real_escape_string(trim($_POST['username']));
    $password = trim($_POST['password']);
    $phone = $conn->real_escape_string(trim($_POST['phone']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $role = 'teacher';

    if (!isset($_POST['subjects']) || !is_array($_POST['subjects']) || count($_POST['subjects']) === 0) {
        header("Location: register-teacher.php?error=no_subjects");
        exit();
    }

    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        header("Location: register-teacher.php?error=invalid_phone");
        exit();
    }

    $check = $conn->query("SELECT id FROM users WHERE symbol_no='$symbol_no'");
    if ($check->num_rows > 0) {
        header("Location: register-teacher.php?error=duplicate");
        exit();
    }

    $sql = "INSERT INTO users (symbol_no, username, password, role, phone, email_or_class) 
            VALUES ('$symbol_no', '$username', SHA2('$password', 256), '$role', '$phone', '$email')";

    if ($conn->query($sql)) {
        $teacher_id = $conn->insert_id;

        foreach ($_POST['subjects'] as $subject_id) {
            $subject_id = (int)$subject_id;
            $conn->query("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES ($teacher_id, $subject_id)");
        }

        header("Location: index.html?success=registered");
        exit();
    } else {
        echo "Registration error: " . $conn->error;
    }
}

if (isset($_POST['Reg-student-Submit'])) {
    $symbol_no = $conn->real_escape_string(trim($_POST['symbol_no'])); 
    $username = $conn->real_escape_string(trim($_POST['username']));
    $password = trim($_POST['password']);
    $phone = $conn->real_escape_string(trim($_POST['phone']));
    
    $class_input = isset($_POST['semester']) ? $_POST['semester'] : $_POST['class'];
    $class_value = $conn->real_escape_string(trim($class_input));
    $role = 'student';

    $check = $conn->query("SELECT id FROM users WHERE symbol_no='$symbol_no'");
    if ($check->num_rows > 0) {
        header("Location: register-student.php?error=duplicate");
        exit();
    }

    $sql = "INSERT INTO users (symbol_no, username, password, role, phone, email_or_class) 
            VALUES ('$symbol_no', '$username', SHA2('$password', 256), '$role', '$phone', '$class_value')";

    if ($conn->query($sql)) {
        header("Location: index.html?success=registered");
        exit();
    } else {
        echo "Registration error: " . $conn->error;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['symbol_no']) && isset($_POST['password'])) {
    $symbol_no = $conn->real_escape_string(trim($_POST['symbol_no']));
    $password = trim($_POST['password']);

    $sql = "SELECT id, username, role, email, semester FROM users 
            WHERE symbol_no='$symbol_no' AND password=SHA2('$password', 256)";
    
    $result = $conn->query($sql);

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username']; 
        $_SESSION['role'] = $user['role'];
        $_SESSION['LAST_ACTIVITY'] = time();

        header("Location: dashboard.php");
        exit();
    } else {
        header("Location: index.html?error=invalid");
        exit();
    }
}
?>