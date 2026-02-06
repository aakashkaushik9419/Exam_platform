<?php
session_start();
include("auth.php");
include("db.php");

$institute = $_SESSION['institute'];
$uni = $institute['university'] ?? 'Institute';
$logo_url = $institute['university_logo'] ?? 'https://interndesire.com/logo.png';
$email = $institute['email'];

// Fetch exams by this user/email
$sql = "SELECT * FROM exams WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$exams = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Exams | <?= htmlspecialchars($uni) ?> | InternDesire</title>
  <link rel="icon" href="https://interndesire.com/id.jpg" type="image/jpg">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
  <style>
    :root {
      --primary: #1e3a8a;
      --light-bg: #f8fafc;
      --text: #1e293b;
      --accent: #38bdf8;
    }

    body {
      font-family: 'Inter', sans-serif;
      margin: 0;
      background: var(--light-bg);
    }

    header {
      background: var(--primary);
      color: #fff;
      display: flex;
      align-items: center;
      padding: 16px 30px;
      gap: 20px;
    }

    header img {
      height: 50px;
    }

    header h1 {
      font-size: 22px;
      font-weight: 600;
    }

    main {
      padding: 30px 20px;
      max-width: 1100px;
      margin: auto;
    }

    h2 {
      text-align: center;
      color: var(--primary);
      margin-bottom: 30px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: white;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
      border-radius: 10px;
      overflow: hidden;
    }

    th, td {
      padding: 14px 18px;
      text-align: left;
      border-bottom: 1px solid #e2e8f0;
      font-size: 15px;
    }

    th {
      background: #f1f5f9;
      color: #1e293b;
      font-weight: 600;
    }

    td:last-child {
      white-space: nowrap;
    }

    a.button {
      background: var(--primary);
      color: white;
      padding: 8px 12px;
      border-radius: 6px;
      font-size: 14px;
      text-decoration: none;
      margin-right: 6px;
      display: inline-block;
    }

    a.button:hover {
      background: #172554;
    }

    footer {
      background: #0f172a;
      color: #cbd5e1;
      text-align: center;
      padding: 16px 0;
      margin-top: 50px;
      font-size: 14px;
    }

    footer span {
      color: var(--accent);
      font-weight: 600;
    }

    @media (max-width: 768px) {
      table, thead, tbody, th, td, tr {
        display: block;
      }

      thead {
        display: none;
      }

      td {
        padding: 10px;
        border: none;
        border-bottom: 1px solid #ccc;
        position: relative;
      }

      td:before {
        content: attr(data-label);
        font-weight: bold;
        display: block;
        color: #334155;
        margin-bottom: 6px;
      }
    }
  </style>
</head>
<body>

<header>
  <img src="<?= htmlspecialchars($logo_url) ?>" alt="Logo">
  <h1>Manage Exams | <?= htmlspecialchars($uni) ?></h1>
</header>

<main>
  <h2>📋 Scheduled Exams</h2>

  <?php if ($exams->num_rows > 0): ?>
    <table>
      <thead>
        <tr>
          <th>Title</th>
          <th>Duration</th>
          <th>From</th>
          <th>To</th>
          <th>Total Marks</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($exam = $exams->fetch_assoc()): ?>
          <tr>
            <td data-label="Title"><?= htmlspecialchars($exam['title']) ?></td>
            <td data-label="Duration"><?= $exam['duration'] ?> min</td>
            <td data-label="From"><?= date("d M Y, h:i A", strtotime($exam['available_from'])) ?></td>
            <td data-label="To"><?= date("d M Y, h:i A", strtotime($exam['available_to'])) ?></td>
            <td data-label="Total Marks"><?= $exam['total_marks'] ?></td>
            <td data-label="Actions">
              <a class="button" target="_blank" href="https://exam.interndesire.com/start.php?exam_id=<?= $exam['id'] ?>&institute=<?= urlencode($uni) ?>">Link</a>
              <a class="button" href="edit_exam.php?id=<?= $exam['id'] ?>">Edit</a>
              <a class="button" href="https://erp.interndesire.com/main/manage_questions.php?exam_id=<?= $exam['id'] ?>">Questions</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p style="text-align:center; font-size: 16px; color: #64748b;">No exams found. <a href="add_exam.php" style="color: var(--primary); text-decoration: underline;">Create one now</a>.</p>
  <?php endif; ?>
</main>

<footer>
  Powered by <span>InternDesire</span> — Powering Your Vision. &copy; <?= date("Y") ?>
</footer>

</body>
</html>
