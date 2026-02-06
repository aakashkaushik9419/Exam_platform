<?php
session_start();
include("auth.php");
include("db.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = $_SESSION['institute']['email'];
  $current_password = $_POST['current_password'];
  $new_password = $_POST['new_password'];
  $confirm_password = $_POST['confirm_password'];

  if ($new_password !== $confirm_password) {
    header("Location: profile.php?status=error&message=Passwords+do+not+match");
    exit;
  }

  $stmt = $conn->prepare("SELECT password FROM institutes WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $stmt->bind_result($hashed_password);
  $stmt->fetch();
  $stmt->close();

  if (!password_verify($current_password, $hashed_password)) {
    header("Location: profile.php?status=error&message=Current+password+is+incorrect");
    exit;
  }

  $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
  $update = $conn->prepare("UPDATE institutes SET password = ? WHERE email = ?");
  $update->bind_param("ss", $new_hashed, $email);
  $update->execute();

  if ($update->affected_rows > 0) {
    header("Location: profile.php?status=success&message=Password+updated+successfully");
  } else {
    header("Location: profile.php?status=error&message=No+changes+made");
  }

  $update->close();
  exit;
}
?>
