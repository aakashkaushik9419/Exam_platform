<?php
session_start();
include("auth.php");
include("db.php");

// Check if institute session exists
if (!isset($_SESSION['institute'])) {
    die("Unauthorized access.");
}

$institute = $_SESSION['institute'];
$university = $institute['university'] ?? '';
$university_logo = $institute['university_logo'] ?? '';
$email = $institute['email']; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize form data
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $duration = (int) $_POST['duration'];
    $available_from = mysqli_real_escape_string($conn, $_POST['available_from']);
    $available_to = mysqli_real_escape_string($conn, $_POST['available_to']);
    $total_marks = (int) $_POST['total_marks'];
    $exam_type = mysqli_real_escape_string($conn, $_POST['exam_type']);
    $instructions = mysqli_real_escape_string($conn, $_POST['instructions']);
    $candidate_login_required = (int) $_POST['candidate_login_required'];

    // SQL Insert
    $query = "INSERT INTO exams 
        (title, university, university_logo, duration, available_from, available_to, total_marks, exam_type, instructions, candidate_login_required, email) 
        VALUES 
        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "sssississss", 
            $title, 
            $university, 
            $university_logo, 
            $duration, 
            $available_from, 
            $available_to, 
            $total_marks, 
            $exam_type, 
            $instructions, 
            $candidate_login_required,
            $email
        );

        if (mysqli_stmt_execute($stmt)) {
            echo "<script>alert('✅ Exam created successfully!'); window.location.href='exams.php';</script>";
        } else {
            echo "<script>alert('❌ Failed to create exam. Please try again.'); window.history.back();</script>";
        }

        mysqli_stmt_close($stmt);
    } else {
        echo "<script>alert('❌ Database error: Could not prepare statement.'); window.history.back();</script>";
    }

    mysqli_close($conn);
} else {
    echo "Invalid request.";
}
