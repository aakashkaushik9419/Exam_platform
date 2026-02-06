<?php
session_start();
include('db.php');

$student_id = $_SESSION['student_id'] ?? null;
$exam_id = $_SESSION['exam_id'] ?? null;


if (!$student_id || !$exam_id || !isset($_SESSION['answers'])) {
    die("Invalid session.");
}

$answers = $_SESSION['answers'];
$score = 0;

// Get all relevant questions for this exam
$query = $conn->prepare("SELECT id, correct_answer, marks_mcq, marks_coding, marks_passage, question_type FROM questions WHERE exam_id = ?");
$query->bind_param("i", $exam_id);
$query->execute();
$result = $query->get_result();

$questionMap = [];
while ($q = $result->fetch_assoc()) {
    $questionMap[$q['id']] = $q;
}

// Score calculation
foreach ($answers as $qid => $data) {
    $ans = trim($data['answer']);
    if (!isset($questionMap[$qid])) continue;

    $correct = trim($questionMap[$qid]['correct_answer']);
    $type = $questionMap[$qid]['question_type'];

    if (strcasecmp($ans, $correct) === 0) {
        if ($type === 'MCQ') {
            $score += (int)$questionMap[$qid]['marks_mcq'];
        } elseif ($type === 'Coding') {
            $score += (int)$questionMap[$qid]['marks_coding'];
        } elseif ($type === 'Passage') {
            $score += (int)$questionMap[$qid]['marks_passage'];
        }
    }
}

// Save submission to `submissions` table
$submission_time = date('Y-m-d H:i:s');
$answer_json = json_encode($answers);

$submissionQuery = $conn->prepare("
    INSERT INTO submissions (exam_id, submission_time, answers, score, candidate_id) 
    VALUES (?, ?, ?, ?, ?) 
    ON DUPLICATE KEY UPDATE answers = VALUES(answers), score = VALUES(score), submission_time = VALUES(submission_time)
");
$submissionQuery->bind_param("issis", $exam_id, $submission_time, $answer_json, $score, $student_id);
$submissionQuery->execute();

// Check if result already exists
$checkResult = $conn->prepare("SELECT id FROM results WHERE candidate_id = ? AND exam_id = ?");
$checkResult->bind_param("si", $student_id, $exam_id);
$checkResult->execute();
$checkResult->store_result();

if ($checkResult->num_rows === 0) {
    // Get total marks from exams table
    $examInfo = $conn->prepare("SELECT total_marks FROM exams WHERE id = ?");
    $examInfo->bind_param("i", $exam_id);
    $examInfo->execute();
    $examResult = $examInfo->get_result();
    $total = 0;

    if ($examRow = $examResult->fetch_assoc()) {
        $total = (int)$examRow['total_marks'];
    }

    // Calculate percentage and status
    $percentage = ($total > 0) ? ($score / $total) * 100 : 0;
    $status = ($percentage >= 35) ? 'PASS' : 'FAIL';

    // Insert into results table
    $insertResult = $conn->prepare("
        INSERT INTO results (candidate_id, exam_id, score, result_status) 
        VALUES (?, ?, ?, ?)
    ");
    $insertResult->bind_param("siis", $student_id, $exam_id, $score, $status);
    $insertResult->execute();
}

// Clear relevant session variables
unset($_SESSION['answers']);
unset($_SESSION['exam_end']);
unset($_SESSION['exam_start_' . $student_id . '_' . $exam_id]);


// Redirect to result display page
header("Location: result_display.php?exam_id=$exam_id&student_id=$student_id");
exit;
?>
