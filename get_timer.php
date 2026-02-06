<?php
session_start();
header('Content-Type: application/json');
if (isset($_SESSION['exam_end'])) {
    $remaining = $_SESSION['exam_end'] - time();
    echo json_encode(['remaining' => max(0, $remaining)]);
} else {
    echo json_encode(['remaining' => 0]);
}
?>
