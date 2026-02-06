<?php
session_start();
include("db.php");

$exam_id = $_GET['exam_id'] ?? null;
$student_id = $_GET['student_id'] ?? null;
$is_disqualified = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disqualify']));

// Candidate info
$candidateQuery = $conn->prepare("SELECT * FROM candidates WHERE student_id = ? AND exam_id = ?");
$candidateQuery->bind_param("si", $student_id, $exam_id);
$candidateQuery->execute();
$candidateResult = $candidateQuery->get_result();
$candidate = $candidateResult->fetch_assoc();

// Exam info
$examQuery = $conn->prepare("SELECT * FROM exams WHERE id = ?");
$examQuery->bind_param("i", $exam_id);
$examQuery->execute();
$examResult = $examQuery->get_result();
$exam = $examResult->fetch_assoc();

$university_logo = $exam['university_logo'];

// Fetch score from submissions
$scoreQuery = $conn->prepare("SELECT score FROM submissions WHERE exam_id = ? AND candidate_id = ?");
$scoreQuery->bind_param("is", $exam_id, $candidate['student_id']);
$scoreQuery->execute();
$scoreResult = $scoreQuery->get_result();
$submission = $scoreResult->fetch_assoc();

$score = $submission['score'] ?? 'N/A';
$total_marks = $exam['total_marks'] ?? 'N/A';
// Fetch result status
$statusQuery = $conn->prepare("SELECT result_status FROM results WHERE exam_id = ? AND candidate_id = ?");
$statusQuery->bind_param("is", $exam_id, $candidate['student_id']);
$statusQuery->execute();
$statusResult = $statusQuery->get_result();
$statusRow = $statusResult->fetch_assoc();

$result_status = $statusRow['result_status'] ?? ($is_disqualified ? 'DISQUALIFIED' : 'PENDING');

// Capitalize for display
$displayStatus = strtoupper($result_status);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Result | InternDesire</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    * {
      box-sizing: border-box;
    }
    body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(to right, #e8f0ff, #f0f9ff);
      color: #2d3436;
    }

    header {
      background: linear-gradient(135deg, #007bff, #00bcd4);
      color: white;
      text-align: center;
      padding: 40px 20px 60px;
      position: relative;
    }

    header::after {
      content: "";
      position: absolute;
      bottom: -1px;
      left: 0;
      width: 100%;
      height: 80px;
      background: url('https://svgshare.com/i/10fd.svg') no-repeat bottom center;
      background-size: cover;
      z-index: 1;
    }

    .result-box {
      max-width: 800px;
      margin: -80px auto 30px;
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(6px);
      padding: 40px;
      border-radius: 18px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
      position: relative;
      z-index: 2;
    }

    .logo {
      text-align: center;
      margin-bottom: 20px;
    }

    .logo img {
      max-height: 80px;
      object-fit: contain;
    }

    .status-title {
      text-align: center;
      font-size: 26px;
      font-weight: 700;
      margin-bottom: 15px;
      color: #2f3542;
    }

    .disqualified {
      color: #e74c3c !important;
    }

    .info {
      font-size: 16px;
      margin-top: 20px;
      line-height: 1.8;
    }

    .info p {
      margin: 8px 0;
    }

    .info span {
      font-weight: 600;
      color: #34495e;
    }

    .msg {
      margin-top: 30px;
      font-size: 17px;
      text-align: center;
      background: #f1f6fb;
      border-left: 5px solid #3498db;
      padding: 20px;
      border-radius: 10px;
      color: #2c3e50;
    }

    .score-card {
      margin-top: 25px;
      background: #ecfaff;
      padding: 20px;
      text-align: center;
      border-radius: 12px;
      font-size: 18px;
      font-weight: bold;
      border: 2px dashed #00bcd4;
      color: #007bff;
    }

    footer {
      background: #1f2d3d;
      color: #dcdcdc;
      text-align: center;
      padding: 20px;
      margin-top: 60px;
    }

    footer span {
      color: #00d1b2;
      font-weight: bold;
    }

    footer small {
      display: block;
      margin-top: 6px;
      color: #bbb;
      font-size: 13px;
    }

    @media (max-width: 600px) {
      .result-box {
        margin: -60px 20px 30px;
        padding: 25px;
      }

      .status-title {
        font-size: 22px;
      }

      .msg, .score-card {
        font-size: 16px;
      }
    }
  </style>
</head>
<body>
  <header>
    <h1>InternDesire Examination Result</h1>
  </header>

  <div class="result-box">
    <div class="logo">
      <?php if ($university_logo): ?>
        <img src="<?php echo htmlspecialchars($university_logo); ?>" alt="University Logo">
      <?php endif; ?>
    </div>

    <h2 class="status-title <?php echo ($displayStatus === 'DISQUALIFIED') ? 'disqualified' : ''; ?>">
  <?php
    if ($displayStatus === 'DISQUALIFIED') {
        echo "⚠️ Disqualified from Exam";
    } elseif ($displayStatus === 'FAIL') {
        echo "❌ Exam Completed - Result: FAIL";
    } elseif ($displayStatus === 'PASS') {
        echo "🎉 Congratulations! You Passed";
    } else {
        echo "✅ Exam Submitted Successfully";
    }
  ?>
</h2>


    <div class="info">
      <p><span>Exam:</span> <?php echo htmlspecialchars($exam['title']); ?></p>
      <p><span>Candidate:</span> <?php echo htmlspecialchars($candidate['name']); ?></p>
      <p><span>Email:</span> <?php echo htmlspecialchars($candidate['email']); ?></p>
      <p><span>University:</span> <?php echo htmlspecialchars($candidate['university']); ?></p>
      <p><span>Student ID:</span> <?php echo htmlspecialchars($candidate['student_id']); ?></p>
    </div>

    <?php if (!$is_disqualified): ?>
      <div class="score-card">
        Your Score: <strong><?php echo $score . ' / ' . $total_marks; ?></strong>
      </div>
    <?php endif; ?>

    <div class="msg">
  <?php
    if ($displayStatus === 'DISQUALIFIED') {
        echo "You were disqualified from the examination due to a rule violation such as tab switching or unauthorized actions.";
    } elseif ($displayStatus === 'FAIL') {
        echo "Your submission has been successfully recorded. Unfortunately, you did not pass this time. Don't give up—keep learning and try again!";
    } elseif ($displayStatus === 'PASS') {
        echo "Your answers have been successfully submitted. Congratulations on passing the exam! Your efforts are commendable.";
    } else {
        echo "Your response has been recorded successfully and is under evaluation.";
    }
  ?>
  <br>📨 The result has been shared with the concerned organization.
</div>

  </div>

  <footer>
    Powered by <span>InternDesire</span>
    <small>&copy; <?php echo date('Y'); ?> InternDesire.com | All rights reserved</small>
  </footer>
</body>
</html>
