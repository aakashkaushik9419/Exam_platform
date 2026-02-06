<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qid = $_POST['question_id'] ?? null;
    $answer = $_POST['answer'] ?? '';
    $markReview = $_POST['mark_review'] ?? 0;

    if ($qid !== null) {
        $_SESSION['answers'][$qid] = [
            'answer' => $answer,
            'mark_review' => $markReview
        ];
    }
}
?>
