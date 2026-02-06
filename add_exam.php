<?php
session_start();
include("auth.php");
include("db.php");

// Get institute data from session
$institute = $_SESSION['institute'];
$email = $_SESSION['email'];
$uni = $institute['university'] ?? 'Institute';
$logo_url = $institute['university_logo'] ?? 'https://interndesire.com/logo.png';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Exam | <?= htmlspecialchars($uni) ?> | InternDesire</title>
  <link rel="icon" href="https://interndesire.com/id.jpg" type="image/jpg">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #1e3a8a;
      --secondary: #f1f5f9;
      --text-dark: #1e293b;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Inter', sans-serif;
      background: linear-gradient(to right, #e0f2fe, #ffffff);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    header {
      background: var(--primary);
      color: white;
      padding: 16px 30px;
      display: flex;
      align-items: center;
      gap: 20px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    header img {
      height: 50px;
      object-fit: contain;
      max-width: 200px;
    }

    header h1 {
      font-size: 22px;
      font-weight: 600;
    }

    main {
      padding: 40px 24px;
      max-width: 900px;
      margin: auto;
    }

    h2 {
      font-size: 24px;
      color: var(--primary);
      margin-bottom: 30px;
      text-align: center;
    }

    .form-section {
      background: white;
      padding: 28px;
      margin-bottom: 30px;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
    }

    .form-section h3 {
      margin-bottom: 20px;
      font-size: 18px;
      color: var(--text-dark);
      border-bottom: 1px solid #ccc;
      padding-bottom: 8px;
    }

    label {
      font-weight: 600;
      display: block;
      margin-top: 16px;
      margin-bottom: 6px;
      color: #334155;
    }

    input, select, textarea {
      width: 100%;
      padding: 12px;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      font-size: 15px;
      background-color: #fff;
    }

    input:focus, textarea:focus, select:focus {
      outline: none;
      border-color: var(--primary);
    }

    button {
      background: var(--primary);
      color: white;
      padding: 12px 28px;
      border: none;
      border-radius: 6px;
      font-size: 16px;
      cursor: pointer;
      margin-top: 20px;
    }

    button:hover {
      background-color: #172554;
    }

    footer {
      background: #0f172a;
      color: #cbd5e1;
      text-align: center;
      padding: 16px 0;
      font-size: 14px;
      margin-top: auto;
    }

    footer span {
      color: #38bdf8;
      font-weight: 600;
    }

    @media (max-width: 600px) {
      main {
        padding: 20px;
      }

      header h1 {
        font-size: 18px;
      }
    }
  </style>
</head>
<body>

<header>
  <img src="<?= htmlspecialchars($logo_url) ?>" alt="University Logo">
  <h1>InternDesire | <?= htmlspecialchars($uni) ?></h1>
</header>

<main>
  <h2>➕ Create a New Exam</h2>
  <form method="POST" action="process_add_exam.php">

    <div class="form-section">
      <h3>📘 Exam Details</h3>

      <label for="title">Exam Title <span style="color:red">*</span></label>
      <input type="text" name="title" id="title" required>

      <label for="university">University Name</label>
      <input type="text" name="university" id="university" value="<?= htmlspecialchars($uni) ?>" readonly>

      <label for="duration">Duration (in minutes) <span style="color:red">*</span></label>
      <input type="number" name="duration" id="duration" min="1" required>

      <label for="available_from">Available From:</label>
      <input type="datetime-local" name="available_from" required>

      <label for="available_to">Available To:</label>
      <input type="datetime-local" name="available_to" required>

      <label for="total_marks">Total Marks:</label>
      <input type="number" name="total_marks" min="1" required>
    </div>

    <div class="form-section">
      <h3>🧠 Exam Configuration</h3>

      <label for="exam_type">Exam Type</label>
      <select name="exam_type" id="exam_type">
        <option value="MCQ">MCQ</option>
        <option value="Coding">Coding</option>
        <option value="Mixed">Mixed</option>
      </select>

      <label for="instructions">Instructions </label>
      <textarea name="instructions" id="instructions" rows="5" placeholder="(use <br> tag for new line & <p>for para</p>) Include rules, programming languages, etc."></textarea>

      <label for="candidate_login_required">Require Candidate Login?</label>
      <select name="candidate_login_required" id="candidate_login_required">
        <option value="0">No</option>
        <option value="1">Yes</option>
      </select>
    </div>

    <div style="text-align:center;">
      <button type="submit">➕ Create Exam</button>
    </div>
  </form>
</main>

<footer>
  Powered by <span>InternDesire</span> — Powering Your Vision. &copy; <?= date("Y") ?>
</footer>
<script>
document.addEventListener('contextmenu', event => event.preventDefault());

// Disable certain key combos
document.addEventListener('keydown', function (event) {
    if (event.keyCode === 123 || // F12
        (event.ctrlKey && event.shiftKey && event.keyCode === 73) || 
        (event.ctrlKey && event.shiftKey && event.keyCode === 74) || 
        (event.ctrlKey && event.keyCode === 85)) { 
        event.preventDefault();
        return false;
    }
});
</script>
</body>
</html>
