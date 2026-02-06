<?php
session_start();
include("db.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disqualify'])) {
    // Mark as disqualified and calculate result
    $student_id = $_SESSION['student_id'];
    $exam_id = $_SESSION['exam_id'];

    // Avoid duplicate result entry
    $check_result = mysqli_query($conn, "SELECT * FROM results WHERE candidate_id='$student_id' AND exam_id='$exam_id'");
    if (mysqli_num_rows($check_result) == 0) {
        // Pull submission data if any
        $sub = mysqli_query($conn, "SELECT * FROM submissions WHERE candidate_id='$student_id' AND exam_id='$exam_id'");
        if ($row = mysqli_fetch_assoc($sub)) {
            $score = $row['score'];
        } else {
            $score = 0;
        }

        $examMeta = mysqli_fetch_assoc(mysqli_query($conn, "SELECT total_marks FROM exams WHERE id='$exam_id'"));
        $percentage = ($examMeta['total_marks'] > 0) ? ($score / $examMeta['total_marks']) * 100 : 0;
        $status = ($percentage >= 35) ? 'PASS' : 'FAIL';

        mysqli_query($conn, "INSERT INTO results (candidate_id, exam_id, score, result_status) VALUES ('$student_id', '$exam_id', '$score', '$status')");
    }

    // Set flag in candidates table
    mysqli_query($conn, "UPDATE candidates SET disqualified=1 WHERE student_id='$student_id' AND exam_id='$exam_id'");
    
    session_unset();
    session_destroy();
    header("Location: result_display.php?exam_id=$exam_id&student_id=$student_id");
    exit;
}

if (!isset($_SESSION['student_name'], $_SESSION['student_email'], $_SESSION['student_id'], $_SESSION['exam_id'])) {
    if (!isset($_POST['student_name'], $_POST['student_email'], $_POST['student_id'], $_POST['exam_id'])) {
        die("Invalid Access. Please restart the exam.");
    }
    $_SESSION['student_name'] = $_POST['student_name'];
    $_SESSION['student_email'] = $_POST['student_email'];
    $_SESSION['student_id'] = $_POST['student_id'];
    $_SESSION['exam_id'] = $_POST['exam_id'];
}

$exam_id = $_SESSION['exam_id'];
$student_id = $_SESSION['student_id'];

// Check if already submitted or disqualified
$checkDisqualified = mysqli_query($conn, "SELECT disqualified FROM candidates WHERE student_id='$student_id' AND exam_id='$exam_id'");
$disqRow = mysqli_fetch_assoc($checkDisqualified);
$disqualified = isset($disqRow['disqualified']) && $disqRow['disqualified'] == 1;

$alreadySubmitted = mysqli_query($conn, "SELECT * FROM submissions WHERE candidate_id='$student_id' AND exam_id='$exam_id'");
if ($disqualified || mysqli_num_rows($alreadySubmitted) > 0) {
    header("Location: result_display.php?exam_id=$exam_id&student_id=$student_id");
    exit;
}

// Get exam info
$examData = mysqli_fetch_assoc(mysqli_query($conn, "SELECT duration, title, university FROM exams WHERE id='$exam_id'"));
$duration = $examData['duration'];
$exam_name = $examData['title'];
$university = $examData['university'];

$session_exam_key = 'exam_start_' . $student_id . '_' . $exam_id;
$submissionCheck = mysqli_query($conn, "SELECT * FROM submissions WHERE candidate_id='$student_id' AND exam_id='$exam_id'");
$alreadySubmitted = mysqli_num_rows($submissionCheck) > 0;

// If already submitted or disqualified, redirect & clear time
if ($disqualified || $alreadySubmitted) {
    unset($_SESSION[$session_exam_key]);
    unset($_SESSION['exam_end']);
    header("Location: result_display.php?exam_id=$exam_id&student_id=$student_id");
    exit;
}

// Set fresh timer for valid student-exam only if not already
if (!isset($_SESSION[$session_exam_key])) {
    $_SESSION[$session_exam_key] = time();
}
$exam_start_time = $_SESSION[$session_exam_key];
$exam_end_time = $exam_start_time + ($duration * 60);
$_SESSION['exam_end'] = $exam_end_time;



// Insert candidate if not exists
$check = mysqli_query($conn, "SELECT * FROM candidates WHERE student_id='$student_id' AND exam_id='$exam_id'");
if (mysqli_num_rows($check) == 0) {
    $name = mysqli_real_escape_string($conn, $_SESSION['student_name']);
    $email = mysqli_real_escape_string($conn, $_SESSION['student_email']);
    mysqli_query($conn, "INSERT INTO candidates (university, name, email, student_id, exam_id) VALUES ('$university', '$name', '$email', '$student_id', '$exam_id')");
}

// Load and lock shuffled question IDs
if (!isset($_SESSION['question_ids']) || $_SESSION['qid_session_key'] !== $student_id . '_' . $exam_id) {
    $question_ids = [];
    $result = mysqli_query($conn, "SELECT id FROM questions WHERE exam_id='$exam_id'");
    while ($row = mysqli_fetch_assoc($result)) {
        $question_ids[] = $row['id'];
    }
    shuffle($question_ids);
    $_SESSION['question_ids'] = $question_ids;
    $_SESSION['qid_session_key'] = $student_id . '_' . $exam_id;
}

// Get all question details and order them
$questions = [];
$idList = implode(",", array_map('intval', $_SESSION['question_ids']));
$qdata = mysqli_query($conn, "SELECT * FROM questions WHERE id IN ($idList)");
while ($row = mysqli_fetch_assoc($qdata)) {
    $questions[$row['id']] = $row;
}
$orderedQuestions = [];
foreach ($_SESSION['question_ids'] as $qid) {
    if (isset($questions[$qid])) {
        $orderedQuestions[] = $questions[$qid];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?php echo htmlspecialchars($exam_name); ?> - <?php echo htmlspecialchars($university); ?></title>
  <link rel="stylesheet" href="style.css">
  <style>
  .watermark-container {
    position: fixed;
    top: 0;
    left: 0;
    width: 200%;
    height: 200%;
    pointer-events: none;
    z-index: 0;
    background-repeat: repeat;
    opacity: 0.07;
  }

  .watermark-text {
    position: absolute;
    transform: rotate(-30deg);
    color: black;
    font-size: 20px;
    width: 300px;
    height: 100px;
    text-align: center;
    line-height: 100px;
    white-space: nowrap;
    font-weight: bold;
  }

  body, html { margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
  header { background: #004aad; color: white; padding: 10px 20px; display: flex; justify-content: space-between; align-items: center; }
  .container { display: flex; height: calc(100vh - 60px); }
  .question-section {
  flex: 3;
  overflow-y: auto;
  background: #fff;
  display: flex;
  flex-direction: column;
  max-height: 100%;
  padding: 30px;
}
  .sidebar { flex: 1; background: #f1f1f1; border-left: 2px solid #ccc; padding: 20px; display: flex; flex-direction: column; justify-content: space-between; }
  .question-box {
  font-size: 18px;
  margin-bottom: 15px;
  flex-shrink: 0;
}
.actions {
  margin-top: auto;
  flex-shrink: 0;
}
  .options label { display: block; margin: 10px 0; cursor: pointer; }
  .actions button { padding: 10px 20px; border: none; background: #004aad; color: white; cursor: pointer; border-radius: 4px; margin-right: 10px; }
  .palette { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin-bottom: 20px; }
  .qbtn { width: 40px; height: 40px; background: #e0e0e0; border: 1px solid #004aad; text-align: center; line-height: 40px; cursor: pointer; }
  .qbtn.active { background: #004aad; color: white; }
  .qbtn.marked { background: #ff9800; color: #fff; }
  .qbtn.answered { background: #4caf50; color: #fff; }
  #timer { font-weight: bold; font-size: 18px; }
  .webcam-box {
  position: sticky;
  bottom: 0;
  background: #f1f1f1;
  padding-top: 10px;
}
.webcam-box video {
  width: 100%;
  height: auto;
  border-radius: 5px;
}
.student-icon {
  display: inline-flex;
  align-items: center;
  gap: 5px;
}
.student-icon i {
  font-style: normal;
  background: #fff;
  color: #004aad;
  border-radius: 50%;
  padding: 4px 7px;
  font-weight: bold;
}
  </style>
</head>
<body oncontextmenu="return false">
<div class="watermark-container">
  <?php
    $watermarkText = strtoupper($_SESSION['student_name'] . ' - ' . $university);
    for ($y = 0; $y < 1000; $y += 150) {
      for ($x = 0; $x < 2000; $x += 300) {
        echo "<div class='watermark-text' style='top: {$y}px; left: {$x}px;'>$watermarkText</div>";
      }
    }
  ?>
</div>

<header>
  <div><?php echo htmlspecialchars($exam_name); ?> - <?php echo htmlspecialchars($university); ?></div>
  <div>
    Time Left: <span id="timer">Loading...</span> |
    <span class="student-icon"><i>👤</i> <strong><?php echo $_SESSION['student_name']; ?></strong></span>
  </div>
</header>

<div id="fsPrompt" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:#000;color:#fff;z-index:9999;align-items:center;justify-content:center;flex-direction:column;text-align:center;">
  <p style="font-size:1.5em">Click below to start the exam in fullscreen mode</p>
  <button onclick="enterFullscreen()" style="font-size:1.2em;padding:10px 20px;">Enter Fullscreen</button>
</div>

<script>
  function enterFullscreen() {
    attemptFullscreen();
    document.getElementById('fsPrompt').style.display = 'none';
  }

  // Show prompt if fullscreen still not active after 5 seconds
  setTimeout(() => {
    if (!document.fullscreenElement) {
      document.getElementById('fsPrompt').style.display = 'flex';
    }
  }, 5000);
</script>

<div class="container">
  <div class="question-section">
    <div class="question-box">
      <h3 id="question-number">Loading...</h3>
      <p id="question-text"></p>
      <div id="options" class="options"></div>
    </div>
    <!-- Trigger button will only show if coding question -->
<button id="runCodeBtn" onclick="document.getElementById('codeModal').style.display='flex'" style="display:none;position:fixed;bottom:20px;right:20px;padding:10px 15px;background:#004aad;color:white;border:none;border-radius:5px;z-index:999">Run Code</button>

<!-- Add code execution modal -->
<div id="codeModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:#000000cc; z-index:9999; justify-content:center; align-items:center;">
  <div style="background:#fff; padding:20px; border-radius:8px; width:90%; max-width:700px; max-height:90%; overflow:auto; display: flex; flex-direction: column;">
    <h3>Run Your Code</h3>
    <textarea id="codeInput" style="width:100%; height:150px; font-family:monospace;"></textarea>
    <br>
    <label>Language: </label>
    <select id="langSelect">
      <option value="python">Python</option>
      <option value="cpp">C++</option>
      <option value="java">Java</option>
      <option value="javascript">JavaScript</option>
    </select>
    <br>
    <label>Input (optional):</label>
    <textarea id="inputText" style="width:100%; height:50px; font-family:monospace;"></textarea>
    <br>
    <div>
      <button onclick="executeCode()">Run</button>
      <button onclick="document.getElementById('codeModal').style.display='none'">Close</button>
    </div>
    <pre id="outputArea" style="background:#eee; padding:10px; margin-top:15px;"></pre>
  </div>
</div>

    <div class="actions">
      <button id="nextBtn">Save & Next</button>
      <button id="markBtn" style="background:#ff9800;">Mark for Review</button>
      <button id="clearBtn" style="background:#757575;">Clear Response</button>
    </div>
  </div>
  <div class="sidebar">
    <div>
      <h3>Question Palette</h3>
      <div class="palette" id="palette"></div>
      <div style="margin-top:10px; font-size:14px;">
        <span style="display:inline-block;width:15px;height:15px;background:#004aad;margin-right:5px;"></span> Current<br>
        <span style="display:inline-block;width:15px;height:15px;background:#ff9800;margin-right:5px;"></span> Marked for Review<br>
        <span style="display:inline-block;width:15px;height:15px;background:#4caf50;margin-right:5px;"></span> Answered<br>
        <span style="display:inline-block;width:15px;height:15px;background:#e0e0e0;margin-right:5px;border:1px solid #004aad;"></span> Not Visited
      </div>
    </div>
    <div class="webcam-box">
      <video id="webcam" autoplay muted playsinline></video>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
  attemptFullscreen();

  // Try fullscreen every 3 seconds if not active
  const fullscreenInterval = setInterval(() => {
    if (!document.fullscreenElement) {
      attemptFullscreen();
    } else {
      clearInterval(fullscreenInterval); // Stop trying if fullscreen entered
    }
  }, 3000);
});

function attemptFullscreen() {
  const el = document.documentElement;
  if (!document.fullscreenElement) {
    if (el.requestFullscreen) {
      el.requestFullscreen().catch(() => {});
    } else if (el.webkitRequestFullscreen) {
      el.webkitRequestFullscreen();
    } else if (el.msRequestFullscreen) {
      el.msRequestFullscreen();
    }
  }
}
document.addEventListener("fullscreenchange", () => {
  if (!document.fullscreenElement) {
    attemptFullscreen();
  }
});


  // Enforce fullscreen continuously
  function enforceFullscreen() {
    if (!document.fullscreenElement) {
      document.documentElement.requestFullscreen().catch(err => console.warn("Fullscreen error:", err));
    }
  }
  enforceFullscreen();
  setInterval(enforceFullscreen, 3000); // Recheck every 3 seconds

  // Disable inspect, copy/paste, dev tools
  document.addEventListener('contextmenu', e => e.preventDefault());
  ['copy', 'cut', 'paste'].forEach(evt =>
    document.addEventListener(evt, e => e.preventDefault())
  );
  document.addEventListener('keydown', function(e) {
    if (
      e.key === 'F12' ||
      (e.ctrlKey && ['U', 'S', 'C'].includes(e.key.toUpperCase())) ||
      (e.ctrlKey && e.shiftKey)
    ) {
      e.preventDefault();
    }
  });

  // Tab switch and app switch detection
  let warningCount = 0;
  let focusLost = false;

  function giveWarning(reason) {
    warningCount++;
    alert(`Warning ${warningCount}/2: ${reason}`);
    if (warningCount >= 2) disqualifyCandidate();
  }

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) giveWarning("Tab or app switch is not allowed.");
  });

  window.addEventListener("blur", () => {
    focusLost = true;
    setTimeout(() => {
      if (focusLost) giveWarning("Switching away from the exam is not allowed.");
    }, 200);
  });

  window.addEventListener("focus", () => {
    focusLost = false;
  });

  function disqualifyCandidate() {
    showDisqualificationOverlay();
    fetch('', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'disqualify=1'
    }).then(() => {
      setTimeout(() => {
        window.location.href = 'result_display.php?exam_id=<?php echo $exam_id; ?>&student_id=<?php echo $student_id; ?>';
      }, 3000);
    });
  }

  function showDisqualificationOverlay() {
    const overlay = document.createElement('div');
    overlay.style = `
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0,0,0,0.95);
      z-index: 9999;
      color: white;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    `;
    overlay.innerHTML = `
      <h1 style="color: red; font-size: 3em;">Disqualified</h1>
      <p style="font-size: 1.5em;">You switched tabs or apps during the exam.</p>
      <p style="font-size: 1.2em;">This session is now terminated.</p>
    `;
    document.body.innerHTML = '';
    document.body.appendChild(overlay);
  }

  // Webcam enforcement
  navigator.mediaDevices.getUserMedia({ video: true, audio: false })
    .then(stream => {
      document.getElementById('webcam').srcObject = stream;
    })
    .catch(err => console.error("Webcam error:", err));

  // Timer & question logic
  const questions = <?php echo json_encode($orderedQuestions); ?>;
  let currentIndex = 0;
  let answers = {};
  const examEndTime = <?php echo $_SESSION['exam_end'] - time(); ?>;
  const timerEl = document.getElementById("timer");
  let remaining = examEndTime;

  const countdown = setInterval(() => {
    if (remaining <= 0) {
      clearInterval(countdown);
      alert("Time's up! Submitting the exam.");
      window.location.href = 'submit_exam.php';
    } else {
      const mins = Math.floor(remaining / 60);
      const secs = remaining % 60;
      timerEl.innerText = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
      remaining--;
    }
  }, 1000);

  function renderQuestion(index) {
    const q = questions[index];
    document.getElementById('question-number').innerText = `Question ${index + 1}`;
    const qText = q.question_text || '';
    const qImg = q.image_url ? `<img src="https://erp.interndesire.com/main/${q.image_url}" alt="Question Image" style="max-width:100%;margin:10px 0;border:1px solid #ccc;border-radius:6px;" />` : '';
    document.getElementById('question-text').innerHTML = qText + qImg;

    const optionsDiv = document.getElementById('options');
    optionsDiv.innerHTML = '';
    const opts = q.options.split(',');
    opts.forEach((opt, i) => {
      const input = document.createElement('input');
      input.type = 'radio';
      input.name = 'answer';
      input.value = opt.trim();
      input.id = 'opt' + i;
      if (answers[q.id] === opt.trim()) input.checked = true;
      const label = document.createElement('label');
      label.htmlFor = input.id;
      label.innerText = opt.trim();
      label.prepend(input);
      optionsDiv.appendChild(label);
    });

    document.querySelectorAll('.qbtn').forEach((btn, i) => {
      btn.classList.remove('active');
      if (i === index) btn.classList.add('active');
    });
  }

  function saveAnswer(qid, ans, markReview = false) {
    answers[qid] = ans;
    fetch('save_answer.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `question_id=${qid}&answer=${encodeURIComponent(ans)}&mark_review=${markReview ? 1 : 0}`
    });
    const btn = document.getElementById('qbtn' + currentIndex);
    btn.classList.remove('marked', 'answered');
    if (markReview) btn.classList.add('marked');
    else if (ans !== '') btn.classList.add('answered');
  }

  document.getElementById('nextBtn').onclick = () => {
    const qid = questions[currentIndex].id;
    const selected = document.querySelector('[name="answer"]:checked')?.value || '';
    saveAnswer(qid, selected, false);
    if (currentIndex < questions.length - 1) {
      currentIndex++;
      renderQuestion(currentIndex);
    } else {
      alert("End of questions. Submitting.");
      window.location.href = 'submit_exam.php';
    }
  };

  document.getElementById('markBtn').onclick = () => {
    const qid = questions[currentIndex].id;
    const selected = document.querySelector('[name="answer"]:checked')?.value || '';
    saveAnswer(qid, selected, true);
  };

  document.getElementById('clearBtn').onclick = () => {
    const qid = questions[currentIndex].id;
    delete answers[qid];
    document.getElementsByName('answer').forEach(input => input.checked = false);
    const btn = document.getElementById('qbtn' + currentIndex);
    btn.classList.remove('answered', 'marked');
  };

  const palette = document.getElementById('palette');
  questions.forEach((q, i) => {
    const btn = document.createElement('div');
    btn.className = 'qbtn';
    btn.id = 'qbtn' + i;
    btn.innerText = i + 1;
    btn.onclick = () => {
      currentIndex = i;
      renderQuestion(i);
    };
    palette.appendChild(btn);
  });

  renderQuestion(currentIndex);
</script>

<script>
function executeCode() {
  const code = document.getElementById("codeInput").value;
  const language = document.getElementById("langSelect").value;
  const input = document.getElementById("inputText").value;
  const output = document.getElementById("outputArea");
  output.innerText = "Running...";

  fetch("run_code.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams({
      code: code,
      language: language,
      input: input
    })
  })
  .then(res => res.json())
  .then(data => {
    const result = data.run.output || data.run.stderr || "No output";
    output.innerText = result;

    // Also save result as answer
    const qid = questions[currentIndex]?.id;
    if (qid) {
      fetch('save_answer.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `question_id=${qid}&answer=${encodeURIComponent(result)}&mark_review=0`
      });
    }
  })
  .catch(err => {
    output.innerText = "Error: " + err.message;
  });
}

// Detect coding question type and update view
function checkQuestionTypeAndToggleCodeButton(q) {
  const isCoding = q.question_type?.toLowerCase() === 'coding';
  document.getElementById('runCodeBtn').style.display = isCoding ? 'block' : 'none';
  document.getElementById('codeModal').style.display = 'none';
  document.getElementById('options').style.display = isCoding ? 'none' : 'block';
}

// Hook into renderQuestion
const originalRenderQuestion = window.renderQuestion;
window.renderQuestion = function(index) {
  const q = questions[index];
  checkQuestionTypeAndToggleCodeButton(q);
  originalRenderQuestion(index);
};
</script>

</body>
</html>
