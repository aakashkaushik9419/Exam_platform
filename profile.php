<?php
session_start();
include("auth.php");
include("db.php");

$institute = $_SESSION['institute'];
$uni = $institute['university'] ?? 'Institute';
$logo_url = $institute['university_logo'] ?? 'https://interndesire.com/logo.png';
$email = $institute['email'];
$name = $institute['name'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Profile | <?= htmlspecialchars($uni) ?> | InternDesire</title>
  <link rel="icon" href="https://interndesire.com/id.jpg" type="image/jpg">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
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
    }

    header h1 {
      font-size: 22px;
      font-weight: 600;
    }

    main {
      padding: 40px 24px;
      max-width: 600px;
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

    input {
      width: 100%;
      padding: 12px;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      font-size: 15px;
      background-color: #fff;
    }

    input:focus {
      outline: none;
      border-color: var(--primary);
    }

    input[readonly] {
      background-color: #f1f5f9;
      color: #475569;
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
  </style>
</head>
<body>

<header>
  <img src="<?= htmlspecialchars($logo_url) ?>" alt="University Logo">
  <h1>My Profile | <?= htmlspecialchars($uni) ?></h1>
</header>

<main>
  <h2>🔒 Change Password</h2>
  <form method="POST" action="update_profile.php">
    <div class="form-section">
      <h3>👤 Profile Info</h3>

      <label for="name">Name</label>
      <input type="text" id="name" readonly value="<?= htmlspecialchars($name) ?>">

      <label for="email">Email</label>
      <input type="email" id="email" readonly value="<?= htmlspecialchars($email) ?>">
    </div>

    <div class="form-section">
  <h3>🔐 Change Password</h3>

  <?php if (isset($_GET['status'])): ?>
    <div id="status-message" style="
      background-color: <?= $_GET['status'] === 'success' ? '#d1fae5' : '#fee2e2' ?>;
      color: <?= $_GET['status'] === 'success' ? '#065f46' : '#b91c1c' ?>;
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 20px;
      border: 1px solid <?= $_GET['status'] === 'success' ? '#10b981' : '#f87171' ?>;
      text-align: center;
      font-weight: 600;
    ">
      <?= htmlspecialchars($_GET['message']) ?>
    </div>
  <?php endif; ?>

  <label for="current_password">Current Password <span style="color:red">*</span></label>
  <div style="position: relative;">
  <input type="password" name="current_password" id="current_password" required>
  <i class="fas fa-eye toggle-password" data-target="current_password" style="position: absolute; top: 50%; right: 12px; transform: translateY(-50%); cursor: pointer; color: #64748b;"></i>
</div>

  <label for="new_password">New Password <span style="color:red">*</span></label>
  <div style="position: relative;">
  <input type="password" name="new_password" id="new_password" required minlength="8">
  <i class="fas fa-eye toggle-password" data-target="new_password" style="position: absolute; top: 50%; right: 12px; transform: translateY(-50%); cursor: pointer; color: #64748b;"></i>
</div>

  <label for="confirm_password">Confirm New Password <span style="color:red">*</span></label>
  <div style="position: relative;">
  <input type="password" name="confirm_password" id="confirm_password" required minlength="8">
  <i class="fas fa-eye toggle-password" data-target="confirm_password" style="position: absolute; top: 50%; right: 12px; transform: translateY(-50%); cursor: pointer; color: #64748b;"></i>
</div>
</div>

<div style="text-align:center;">
  <button type="submit" onclick="return validatePasswords()">🔄 Update Password</button>
</div>

  </form>
</main>

<footer>
  Powered by <span>InternDesire</span> — Powering Your Vision. &copy; <?= date("Y") ?>
</footer>
<script>
  // Disable right-click
  document.addEventListener('contextmenu', function (e) {
    e.preventDefault();
  });

  // Disable common inspect shortcuts
  document.addEventListener('keydown', function (e) {
    if (
      e.key === 'F12' ||
      (e.ctrlKey && e.shiftKey && ['I', 'J', 'C'].includes(e.key)) ||
      (e.ctrlKey && e.key === 'U')
    ) {
      e.preventDefault();
    }
  });

  // Hide alert after 8s
  setTimeout(() => {
    const alertBox = document.getElementById('status-message');
    if (alertBox) alertBox.style.display = 'none';
  }, 8000);

  // Password match validation
  function validatePasswords() {
    const newPass = document.getElementById('new_password').value;
    const confirmPass = document.getElementById('confirm_password').value;

    if (newPass.length < 8) {
      alert("New password must be at least 8 characters long.");
      return false;
    }

    if (newPass !== confirmPass) {
      alert("New password and confirm password do not match.");
      return false;
    }

    return true;
  }
  document.querySelectorAll('.toggle-password').forEach(icon => {
  icon.addEventListener('click', () => {
    const input = document.getElementById(icon.dataset.target);
    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
    input.setAttribute('type', type);
    icon.classList.toggle('fa-eye');
    icon.classList.toggle('fa-eye-slash');
  });
});

</script>

</body>
</html>
