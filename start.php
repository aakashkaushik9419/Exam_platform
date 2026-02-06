<?php
session_start();
include("db.php");
date_default_timezone_set('Asia/Kolkata');

$exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
if (!$exam_id) die("Invalid Exam ID.");

$sql = "SELECT * FROM exams WHERE id = $exam_id LIMIT 1";
$result = mysqli_query($conn, $sql);
if (!$result || mysqli_num_rows($result) === 0) die("Exam not found.");

$exam = mysqli_fetch_assoc($result);
$available_from = strtotime($exam['available_from']);
$end_time = strtotime($exam['available_to']);
$now = time();

$show_form = ($available_from - $now <= 600); 
$exam_started = $now >= $available_from;
$exam_ended = $now > $end_time;
$duration_in_seconds = intval($exam['duration']) * 60;
$insufficient_time = ($end_time - $now) < $duration_in_seconds;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($exam_ended) die("You are late. Exam time is over.");
    if ($insufficient_time) {
    die("Insufficient time left to start the exam.");
}
    $exam_title = $exam['title']; 


    $name = mysqli_real_escape_string($conn, $_POST['student_name']);
    $email = mysqli_real_escape_string($conn, $_POST['student_email']);
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    $entered_otp = mysqli_real_escape_string($conn, $_POST['otp']);
    $university = mysqli_real_escape_string($conn, $exam['university']);

     if (!isset($_SESSION['email_otp'])) {
        echo "<script>alert('OTP session expired or not generated. Please resend OTP.'); history.back();</script>";
        exit;
    }

    if ($entered_otp !== $_SESSION['email_otp']) {
        echo "<script>alert('Invalid OTP. Please try again.'); history.back();</script>";
        exit;
    }

    // OTP matched: allow submission
    unset($_SESSION['email_otp']);

    $_SESSION['exam_id'] = $exam_id;
    $_SESSION['student_name'] = $name;
    $_SESSION['student_email'] = $email;
    $_SESSION['student_id'] = $student_id;
    $_SESSION['university'] = $university;

    $check = "SELECT id FROM candidates WHERE exam_id = $exam_id AND student_id = '$student_id' LIMIT 1";
    $check_result = mysqli_query($conn, $check);
    if (mysqli_num_rows($check_result) === 0) {
        $insert = "INSERT INTO candidates (name, email, student_id, university, exam_id)
                   VALUES ('$name', '$email', '$student_id', '$university', $exam_id)";
        mysqli_query($conn, $insert);
    }

    echo "
    <script>
        function launchFullScreen() {
            var el = document.documentElement;
            if (el.requestFullscreen) el.requestFullscreen();
            else if (el.mozRequestFullScreen) el.mozRequestFullScreen();
            else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
            else if (el.msRequestFullscreen) el.msRequestFullscreen();
        }
        launchFullScreen();
        setTimeout(() => {
        const url = 'exam_window.php?university=" . urlencode($university) . "&title=" . urlencode($exam_title) . "';
        window.location.href = url;
    }, 800);
    </script>";
    exit;
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($exam['title']); ?> | Start Exam</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    :root {
      --primary: #004aad;
      --dark: #002c6a;
      --light: #f4f7fc;
      --text: #333;
      --muted: #777;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
      background-color: var(--light);
      color: var(--text);
    }
    .header {
      background-color: #fff;
      border-bottom: 2px solid #eee;
      padding: 20px 0;
      text-align: center;
    }
    .header img {
      height: 80px;
      margin-bottom: 10px;
    }
    .header h2 {
      margin: 5px 0 0;
      font-size: 22px;
      color: var(--primary);
    }
    .container {
      max-width: 960px;
      background: #fff;
      margin: 30px auto;
      padding: 40px;
      border-radius: 12px;
      box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
    }
    h1 {
      text-align: center;
      font-size: 26px;
      color: var(--primary);
      margin-bottom: 20px;
    }
    .section-title {
      font-size: 18px;
      color: var(--dark);
      margin-top: 35px;
      margin-bottom: 15px;
      border-bottom: 2px solid #eee;
      padding-bottom: 4px;
    }
    .exam-info p, .instructions-box, p, li {
      font-size: 15px;
      line-height: 1.6;
    }
    .instructions-box {
      background: #f9f9f9;
      border-left: 5px solid var(--primary);
      padding: 20px;
      border-radius: 8px;
      margin-top: 10px;
    }
    form { margin-top: 25px; }
    .form-group {
      margin-bottom: 20px;
    }
    label {
      display: block;
      margin-bottom: 6px;
      font-weight: 600;
    }
    input[type="text"], input[type="email"] {
      width: 100%;
      padding: 10px 14px;
      font-size: 15px;
      border: 1px solid #ccc;
      border-radius: 6px;
    }
    .btn {
      background-color: var(--primary);
      color: #fff;
      padding: 12px 22px;
      border: none;
      font-size: 16px;
      border-radius: 6px;
      cursor: pointer;
      margin-top: 10px;
    }
    .btn:disabled {
      background-color: #ccc;
      cursor: not-allowed;
    }
    footer {
      text-align: center;
      margin-top: 50px;
      font-size: 14px;
      color: var(--muted);
    }
    .webcam-box {
      margin-top: 20px;
      border: 3px solid var(--primary);
      border-radius: 8px;
      overflow: hidden;
      width: 100%;
      max-width: 400px;
      margin-left: auto;
      margin-right: auto;
    }
    video {
      width: 100%;
      height: auto;
      background: #000;
    }
    @media (max-width: 600px) {
      .container { padding: 25px; }
      .header img { height: 60px; }
      .header h2 { font-size: 18px; }
      h1 { font-size: 22px; }
      .section-title { font-size: 16px; }
    }
  </style>
</head>


<body>
<div style="background: var(--primary); color: white; text-align: center; padding: 10px 0; font-weight: bold;">
  🔐 InternDesire Secure Exam Portal
</div>

<div class="header">
  <?php if (!empty($exam['university_logo'])): ?>
    <img src="<?= htmlspecialchars($exam['university_logo']); ?>" alt="University Logo">
  <?php endif; ?>
  <h2><?= htmlspecialchars($exam['university']); ?></h2>
</div>

<div class="container">
  <h1><?= htmlspecialchars($exam['title']); ?></h1>

  <div class="exam-info">
    <div class="section-title">📝 Exam Details</div>
    <p><strong>Duration:</strong> <?= htmlspecialchars($exam['duration']); ?> minutes</p>
    <p><strong>Total Marks:</strong> <?= htmlspecialchars($exam['total_marks']); ?></p>
    <p><strong>Exam Type:</strong> <?= htmlspecialchars($exam['exam_type']); ?></p>
    <p><strong>Start Time:</strong> <?= date("h:i A, d M Y", $available_from); ?></p>
  </div>

  <div class="instructions">
    <div class="section-title">📋 Instructions</div>
    <div class="instructions-box"><?= ($exam['instructions']); ?></div>
  </div>

  <?php if ($exam_ended): ?>
  <p style="color:red; text-align:center; font-weight:bold;">❌ You are late. Exam is over.</p>
<?php elseif ($insufficient_time): ?>
  <p style="color:red; text-align:center; font-weight:bold;">
  ⚠️ The exam has already started and there's not enough time left to complete it. Please contact <?= htmlspecialchars($exam['university']); ?> for further assistance.
</p>

<?php else: ?>

    <div class="section-title">📸 Webcam Preview</div>
    <div class="webcam-box">
      <video id="webcam" autoplay muted playsinline></video>
    </div>
    <p id="webcam-alert" style="text-align: center; margin-top: 10px; font-weight: bold; display: none;"></p>
     <!-- Inside .container, before form section -->
<?php if (!$exam_started && !$exam_ended && $show_form): ?>
  <div class="section-title">⏱ Countdown to Start</div>
  <p id="countdown" style="text-align:center; font-size: 18px; font-weight: bold; color: var(--primary);"></p>
<?php endif; ?>


    <?php if ($show_form): ?>
      <div class="student-info">
        <div class="section-title">👤 Student Information</div>
        <form method="POST" id="examForm">
          <input type="hidden" name="exam_id" value="<?= $exam['id']; ?>">
          <div class="form-group">
            <label for="student_name">Full Name</label>
            <input type="text" name="student_name" id="student_name" required>
          </div>
          <div class="form-group">
  <label for="student_email">Email</label>
  <input type="email" name="student_email" id="student_email" required>
  <input type="hidden" name="exam_id" id="exam_id" value="<?= $exam['id']; ?>">
  <button type="button" class="btn" onclick="sendOtp()" id="send_otp">Send OTP</button>
</div>

<div class="form-group">
  <label for="otp">Enter OTP (Sent to your Email)</label>
  <input type="text" name="otp" id="otp" required>
</div>


          <div class="form-group">
            <label for="student_id">Student ID / Enrollment No.</label>
            <input type="text" name="student_id" id="student_id" required style="text-transform: uppercase;">
          </div>
          <button type="submit" class="btn" id="startBtn" disabled>🚀 Start Exam</button>
        </form>
      </div>
    <?php else: ?>
      <p style="text-align:center; color:#555;">⏳ Exam form will be available 10 minutes before start time.</p>
    <?php endif; ?>
  <?php endif; ?>
</div>

<footer style="text-align: center; padding: 20px 10px;">
  <div>
    <a href="https://interndesire.com" target="_blank">
      <img src="https://interndesire.com/logo.png" alt="InternDesire Logo" style="height: 80px;">
    </a>
  </div>
  <p style="font-size: 14px; color: #777; margin-top: 10px;">
    &copy; <?= date("Y"); ?> 
    <a href="https://exam.interndesire.com" target="_blank" style="color: #004aad; text-decoration: none;">InternDesire Exam Portal</a> —
    Designed & Powered by 
    <a href="https://interndesire.com" target="_blank" style="color: #004aad; text-decoration: none;">InternDesire</a>
  </p>
</footer>


<script>
const video = document.getElementById("webcam");
const startBtn = document.getElementById("startBtn");
const form = document.getElementById("examForm");
const webcamAlert = document.getElementById("webcam-alert");

let webcamGranted = false;

// ⏱ JavaScript Countdown Logic
function startCountdown() {
  const countdownElement = document.getElementById("countdown");
  const startBtn = document.getElementById("startBtn");
  const examStartTime = <?php echo $available_from * 1000; ?>;

  function updateCountdown() {
    const now = new Date().getTime();
    const timeLeft = examStartTime - now;

    if (timeLeft <= 0) {
      countdownElement.innerText = "✅ Exam Started!";
      countdownElement.style.color = "green";
      if (webcamGranted) startBtn.disabled = false;
      clearInterval(timer);
    } else {
      const minutes = Math.floor((timeLeft / 1000 / 60) % 60);
      const seconds = Math.floor((timeLeft / 1000) % 60);
      countdownElement.innerText = `Starting in ${minutes}m ${seconds}s`;
    }
  }

  updateCountdown(); // Initial call
  const timer = setInterval(updateCountdown, 1000);
}


async function requestWebcamAccess() {
  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    showAlert("❌ Your browser does not support webcam access.");
    hideForm();
    return;
  }

  try {
    const stream = await navigator.mediaDevices.getUserMedia({ video: true });
    video.srcObject = stream;
    video.play();
    webcamGranted = true;
    startBtn.setAttribute("data-webcam", "enabled");
    showAlert("✅ Webcam access granted.", true);
  } catch (err) {
    webcamGranted = false;
    /*showAlert("❌ Webcam access denied. Please enable camera to proceed.");*/
    hideForm();
  }
}

function enableStartIfTimeReached() {
  const examStartTime = <?= $available_from * 1000; ?>;
  const now = new Date().getTime();

  if (now >= examStartTime && webcamGranted) {
    startBtn.disabled = false;
  } else {
    const interval = setInterval(() => {
      const current = new Date().getTime();
      if (current >= examStartTime && webcamGranted) {
        startBtn.disabled = false;
        clearInterval(interval);
      }
    }, 1000);
  }
}

function showAlert(message, success = false) {
  if (webcamAlert) {
    webcamAlert.innerText = message;
    webcamAlert.style.color = success ? 'green' : 'red';
    webcamAlert.style.display = "block";
  }
}

function hideForm() {
  if (form) form.style.display = "none";
}

document.addEventListener("DOMContentLoaded", () => {
  if (<?= $exam_ended ? 'true' : 'false'; ?>) {
    showAlert("❌ You are late. Exam is over.");
    hideForm();
    return;
  }

  if (location.protocol === 'https:' || location.hostname === 'localhost') {
    requestWebcamAccess().then(() => {
  enableStartIfTimeReached();
  startCountdown(); // Start live countdown
});

  } else {
    showAlert("❗ Webcam access requires HTTPS or localhost.");
    hideForm();
  }
});
document.getElementById("student_id").addEventListener("input", function () {
  this.value = this.value.toUpperCase();
});

function sendOtp() {
  const email = document.getElementById('student_email').value;
  const exam_id = document.getElementById('exam_id').value;
  const button = document.getElementById('send_otp');

  if (!email || !exam_id) {
    alert("Email or Exam ID missing.");
    return;
  }

  button.disabled = true;
  button.innerText = "Sending...";

  fetch('send_otp.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
     body: `email=${encodeURIComponent(email)}&exam_id=${encodeURIComponent(exam_id)}`
  })
  .then(res => res.text())
  .then(response => {
    if (response.trim() === 'success') {
      alert("✅ OTP sent to your email.");
    } else {
      alert("❌ Error sending OTP: " + response);
    }
    button.disabled = false;
    button.innerText = "Send OTP";
  })
  .catch(err => {
    alert("Error: " + err);
    button.disabled = false;
    button.innerText = "Send OTP";
  });
}
const insufficientTime = <?= $insufficient_time ? 'true' : 'false'; ?>;
  if (insufficientTime) {
    showAlert("⚠️ Not enough time left to complete the exam.");
    hideForm();
  }

  document.addEventListener('contextmenu', event => event.preventDefault());

// Disable certain key combos
document.addEventListener('keydown', function (event) {
    if (event.keyCode === 123 || // F12
        (event.ctrlKey && event.shiftKey && event.keyCode === 73) || // Ctrl+Shift+I
        (event.ctrlKey && event.shiftKey && event.keyCode === 74) || // Ctrl+Shift+J
        (event.ctrlKey && event.keyCode === 85)) { // Ctrl+U
        event.preventDefault();
        return false;
    }
});
</script>


</body>
</html>