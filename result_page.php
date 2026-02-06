<?php
session_start();
include("db.php");

if (!isset($_SESSION['student_id'], $_SESSION['exam_id'])) {
    die("Unauthorized access. Please login again.");
}

$student_id = $_SESSION['student_id'];
$exam_id = $_SESSION['exam_id'];

// Get candidate & result details
$candidate = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM candidates WHERE student_id='$student_id' AND exam_id='$exam_id'"));
$result = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM results WHERE candidate_id='{$candidate['id']}' AND exam_id='$exam_id'"));
$exam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM exams WHERE id='$exam_id'"));

// Fetch logo
$university = $exam['university'];
$universityLogo = $exam['university_logo'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Exam Summary | <?php echo htmlspecialchars($exam['title']); ?></title>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #f0f4f8, #dff1ff);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .card {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 0 40px rgba(0,0,0,0.1);
            width: 90%;
            max-width: 700px;
            text-align: center;
            animation: fadeIn 0.5s ease-in-out;
        }

        .logo {
            height: 80px;
            margin-bottom: 20px;
        }

        h1 {
            font-size: 28px;
            color: #005a8d;
            margin-bottom: 10px;
        }

        .info {
            margin: 20px 0;
            font-size: 18px;
        }

        .highlight {
            font-weight: bold;
            color: #333;
        }

        .note {
            margin-top: 30px;
            font-size: 16px;
            color: #444;
            background: #f1faff;
            padding: 15px;
            border-left: 4px solid #0078d4;
            border-radius: 6px;
        }

        @keyframes fadeIn {
            from {opacity: 0; transform: translateY(20px);}
            to {opacity: 1; transform: translateY(0);}
        }

        @media (max-width: 600px) {
            .card {
                padding: 25px;
            }
            h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="card">
        <?php if ($logoExists): ?>
            <img src="<?php echo $universityLogo; ?>" class="logo" alt="University Logo">
        <?php endif; ?>

        <h1><?php echo htmlspecialchars($exam['title']); ?></h1>

        <div class="info">
            <p><span class="highlight">Name:</span> <?php echo htmlspecialchars($candidate['name']); ?></p>
            <p><span class="highlight">Student ID:</span> <?php echo htmlspecialchars($candidate['student_id']); ?></p>
            <p><span class="highlight">University:</span> <?php echo htmlspecialchars($candidate['university']); ?></p>
        </div>

        <div class="note">
            ✅ You have successfully submitted the exam.  
            📩 Your result will be shared with your organization shortly.
        </div>
    </div>
</body>
</html>
