<?php
session_start();
include("db.php");

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $inputPassword = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM institutes WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($inputPassword, $user['password'])) {
            $_SESSION['institute'] = $user;
            header("Location: dashboard.php");
            exit();
        } else {
            $msg = "Incorrect password.";
        }
    } else {
        $msg = "No account found with this email.";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>InternDesire Institute Panel</title>
  <link rel="icon" href="https://interndesire.com/id.jpg" type="image/jpg">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      margin: 0;
      font-family: 'Inter', sans-serif;
      background: linear-gradient(135deg, #f2f6fc, #dbeafe);
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      overflow: hidden;
    }

    .panel {
      background: #fff;
      padding: 40px;
      border-radius: 20px;
      box-shadow: 0 20px 40px rgba(0,0,0,0.1);
      transform: perspective(1000px) rotateX(5deg);
      width: 100%;
      max-width: 420px;
      transition: all 0.3s ease-in-out;
    }

    .panel:hover {
      transform: perspective(1000px) rotateX(0deg);
    }

    .logo {
      text-align: center;
      margin-bottom: 20px;
    }

    .logo img {
      width: 80px;
    }

    .title {
      text-align: center;
      font-size: 28px;
      font-weight: bold;
      margin-bottom: 30px;
    }

    .title span:first-child {
      color: #1e3a8a; /* Intern - Blue */
    }

    .title span:last-child {
      color: #b91c1c; /* Desire - Red */
    }

    form {
      display: flex;
      flex-direction: column;
    }

    input {
      padding: 12px 16px;
      margin-bottom: 20px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 16px;
      outline: none;
      transition: all 0.2s;
    }

    input:focus {
      border-color: #1e3a8a;
      box-shadow: 0 0 0 3px rgba(30,58,138,0.1);
    }

    button {
      padding: 12px;
      background: linear-gradient(45deg, #1e3a8a, #3b82f6);
      border: none;
      border-radius: 8px;
      color: white;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
      transition: background 0.3s;
    }

    button:hover {
      background: linear-gradient(45deg, #2563eb, #1d4ed8);
    }

    .error {
      color: red;
      font-size: 14px;
      text-align: center;
      margin-bottom: 10px;
    }

    footer {
      position: fixed;
      bottom: 10px;
      text-align: center;
      width: 100%;
      font-size: 14px;
      color: #64748b;
      font-style: italic;
    }

    @media (max-width: 500px) {
      .panel {
        margin: 20px;
        padding: 30px 20px;
      }
    }
  </style>
</head>
<body>
  <div class="panel">
    <div class="logo">
      <img src="https://interndesire.com/logo.png" alt="InternDesire Logo" />
    </div>
    <div class="title"><span>Intern</span><span style="color:red">Desire</span><br/>Institute Login</div>

    <?php if ($msg): ?>
      <div class="error"><?= $msg ?></div>
    <?php endif; ?>

    <form method="post">
      <input type="email" name="email" placeholder="Institute Email" required />
      <input type="password" name="password" placeholder="Password" required />
      <button type="submit">Login</button>
    </form>
  </div>

  <footer>
    © <?= date("Y") ?> InternDesire. Empowering Institutions Towards Excellence.
  </footer>
  <script>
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
