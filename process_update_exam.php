<?php
session_start();
include("auth.php");
include("db.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $exam_id = intval($_POST['exam_id']);
    $title = trim($_POST['title']);
    $duration = intval($_POST['duration']);
    $available_from = $_POST['available_from'];
    $available_to = $_POST['available_to'];
    $total_marks = intval($_POST['total_marks']);
    $exam_type = $_POST['exam_type'];
    $instructions = $_POST['instructions'];
    $candidate_login_required = isset($_POST['candidate_login_required']) ? intval($_POST['candidate_login_required']) : 0;

    // Basic validation
    if (empty($title) || $duration <= 0 || $total_marks <= 0 || !$available_from || !$available_to) {
        die("Invalid input. Please go back and fill all required fields properly.");
    }

    // Prepare update query
    $sql = "UPDATE exams SET 
                title = ?, 
                duration = ?, 
                available_from = ?, 
                available_to = ?, 
                total_marks = ?, 
                exam_type = ?, 
                instructions = ?, 
                candidate_login_required = ?
            WHERE id = ? ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "sississsi",
        $title,
        $duration,
        $available_from,
        $available_to,
        $total_marks,
        $exam_type,
        $instructions,
        $candidate_login_required,
        $exam_id
    );

    if ($stmt->execute()) {
        // ✅ Success: Redirect to exams page
        header("Location: exams.php");
        exit;
    } else {
        echo "Failed to update exam. Please try again.";
    }
} else {
    echo "Invalid request.";
}
?>
