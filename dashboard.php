<?php
session_start();
if (!isset($_SESSION['institute'])) {
    header("Location: login.php");
    exit();
}
$institute = $_SESSION['institute'];
$name = $institute['name'] ?? 'Faculty';
$uni = $institute['university'] ?? 'Institute';
$logo_url = $institute['university_logo'] ?? 'https://interndesire.com/logo.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>InternDesire | Institute Panel</title>
  <link rel="icon" href="https://interndesire.com/id.jpg" type="image/jpg">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', sans-serif;
      display: flex;
      height: 100vh;
      overflow: hidden;
      background: #e2e8f0;
    }

    aside {
      width: 220px;
      background: #0f172a;
      color: #fff;
      display: flex;
      flex-direction: column;
      padding: 24px 0;
    }

    aside h1 {
      text-align: center;
      font-size: 20px;
      font-weight: 700;
      color: #38bdf8;
      margin-bottom: 32px;
    }

    .nav-link {
      padding: 14px 20px;
      font-weight: 500;
      color: #cbd5e1;
      display: flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      transition: 0.2s ease;
    }

    .nav-link:hover,
    .nav-link.active {
      background: #1e293b;
      color: #fff;
    }

    main {
      flex: 1;
      background: linear-gradient(to right, #1e3a8a, #1e40af);
      color: white;
      display: flex;
      flex-direction: column;
      padding: 30px;
      overflow-y: auto;
    }

    .welcome {
      font-size: 20px;
      font-weight: 600;
      margin-bottom: 20px;
    }

    .uni-logo {
      margin-bottom: 30px;
      text-align: center;
    }

    .uni-logo img {
      max-height: 60px;
      max-width: 220px;
      object-fit: contain;
      display: inline-block;
    }

    .dashboard-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 20px;
    }

    .card {
      background: #f8fafc;
      color: #1e293b;
      border-radius: 14px;
      padding: 24px 18px;
      box-shadow: 0 6px 16px rgba(0,0,0,0.1);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      cursor: pointer;
    }

    .card:hover {
      transform: translateY(-6px);
      box-shadow: 0 10px 22px rgba(0,0,0,0.15);
    }

    .card i {
      font-size: 24px;
      color: #1e40af;
      margin-bottom: 10px;
    }

    .card h3 {
      font-size: 18px;
      font-weight: 600;
      margin-bottom: 6px;
    }

    .card p {
      font-size: 14px;
      color: #475569;
    }

    footer {
      text-align: center;
      padding: 20px;
      font-size: 13px;
      background: #0f172a;
      color: #cbd5e1;
      margin-top: auto;
    }

    footer span {
      color: #38bdf8;
      font-weight: 600;
    }

    @media (max-width: 768px) {
      aside {
        display: none;
      }

      main {
        padding: 20px;
      }

      .uni-logo img {
        max-width: 100%;
        height: auto;
      }
    }
  </style>
</head>
<body>

<aside>
  <h1><span style="color:blue">Intern</span><span style="color:red">Desire</span></h1>
  <a href="#" class="nav-link active"><i class="fa-solid fa-house"></i> Dashboard</a>
  <a href="add_exam.php" class="nav-link"><i class="fa-solid fa-circle-plus"></i> Add Exam</a>
  <!--<a href="submissions.php" class="nav-link"><i class="fa-solid fa-inbox"></i> Submissions</a>-->
  <a href="results.php" class="nav-link"><i class="fa-solid fa-chart-column"></i> Results</a>
  <a href="profile.php" class="nav-link"><i class="fa-solid fa-gear"></i> Settings</a>
</aside>

<main>
  <div class="welcome">Welcome, <?= htmlspecialchars($name) ?> - Faculty of <?= htmlspecialchars($uni) ?>!</div>
  <div class="uni-logo">
    <img src="<?= htmlspecialchars($logo_url) ?>" alt="University Logo" />
  </div>

  <div class="dashboard-grid">
    <div class="card" onclick="location.href='add_exam.php'">
      <i class="fa-solid fa-circle-plus"></i>
      <h3>Add Exam</h3>
      <p>Create exams with timer, university, and types</p>
    </div>

    <div class="card" onclick="location.href='exams.php'">
      <i class="fa-solid fa-pen-to-square"></i>
      <h3>Edit/View Exams</h3>
      <p>View, Edit or update the existing exams</p>
    </div>

    <!--<div class="card" onclick="location.href='add_questions.php'">
      <i class="fa-solid fa-question"></i>
      <h3>Add Questions</h3>
      <p>Add MCQs, Coding, and Passage-based sections</p>
    </div>

    <div class="card" onclick="location.href='submissions.php'">
      <i class="fa-solid fa-inbox"></i>
      <h3>Submissions</h3>
      <p>See all student responses per exam</p>
    </div>-->

    <div class="card" onclick="location.href='results.php'">
      <i class="fa-solid fa-chart-column"></i>
      <h3>Results</h3>
      <p>Publish results and control visibility</p>
    </div>

    <div class="card" onclick="location.href='profile.php'">
      <i class="fa-solid fa-gear"></i>
      <h3>Admin Settings</h3>
      <p>Update credentials & preferences</p>
    </div>
  </div>

  <footer>
    Powered by <span>InternDesire</span> — Powering Your Vision.
  </footer>
</main>
<script>
// Disable right-click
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
