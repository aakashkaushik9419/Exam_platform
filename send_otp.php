<?php
session_start();
require 'db.php';
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $exam_id = isset($_POST['exam_id']) ? intval($_POST['exam_id']) : 0;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Invalid email";
        exit;
    }

    if (!$exam_id) {
        echo "Exam ID missing";
        exit;
    }

    $_SESSION['exam_id'] = $exam_id; 

    $exam_query = "SELECT title, university, university_logo FROM exams WHERE id = $exam_id LIMIT 1";
    $exam_result = mysqli_query($conn, $exam_query);

    if (!$exam_result || mysqli_num_rows($exam_result) === 0) {
        echo "Exam details not found.";
        exit;
    }

    $exam = mysqli_fetch_assoc($exam_result);
    $_SESSION['exam_title'] = $exam['title'];
    $_SESSION['university'] = $exam['university'];

    $exam_title = $exam['title'];
    $university = $exam['university'];
    $university_logo = $exam['university_logo'];

    $otp = strval(rand(100000, 999999));
    $_SESSION['email_otp'] = $otp;

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtpout.secureserver.net';
        $mail->SMTPAuth = true;
        $mail->Username = 'info@interndesire.com'; // Replace with your email
        $mail->Password = 'intern@sajal'; // Replace with your email password
        $mail->SMTPSecure = 'ssl';
        $mail->Port = 465;

        $mail->setFrom('no-reply@interndesire.com', 'InternDesire Exam Portal');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "Email Verification - $university | $exam_title";

        $mail->Body = "
<div style='font-family: \"Segoe UI\", Tahoma, Geneva, Verdana, sans-serif; color: #2c3e50; font-size: 15px; line-height: 1.6; background-color: #f9f9f9; padding: 30px; border-radius: 8px; max-width: 600px; margin: auto; box-shadow: 0 0 10px rgba(0,0,0,0.08);'>

    <div style='text-align: center; margin-bottom: 25px;'>
        " . (!empty($university_logo) ? "<img src='$university_logo' alt='University Logo' style='max-height: 70px; margin-bottom: 10px;'>" : "") . "
        <h2 style='margin: 5px 0; color: #004aad;'>$university</h2>
        <p style='margin: 0; font-size: 17px; color: #444;'>$exam_title</p>
    </div>

    <p>Dear Candidate,</p>

    <p>You are about to appear for the <strong>$exam_title</strong> organized by <strong>$university</strong>.</p>

    <p>Please use the following One Time Password (OTP) to verify your email address and start your exam:</p>

    <div style='text-align: center; margin: 30px 0;'>
        <div style='display: inline-block; background: #eef3ff; border: 2px dashed #004aad; padding: 15px 30px; border-radius: 10px; font-size: 28px; color: #004aad; font-weight: bold; letter-spacing: 5px;'>
            $otp
        </div>
    </div>

    <p>This OTP is valid for one-time use only. Please do not share it with anyone.</p>

    <p>If you did not request this, you may safely ignore this message. For any issues, feel free to contact our tech support.</p>

    <br>
    <p>Wishing you the best for your exam!</p>
    <p style='margin-bottom: 30px;'>Regards,<br><strong>$university</strong><br>InternDesire Assessment Platform</p>

    <div style='border-top: 1px solid #ddd; padding-top: 20px; text-align: center; font-size: 13px; color: #888;'>
        <img src='https://interndesire.com/logo.png' alt='InternDesire Logo' style='height: 45px; margin-bottom: 10px;'>
        <p>&copy; " . date("Y") . " InternDesire.com — All Rights Reserved<br>
        <a href='mailto:support@interndesire.com' style='color: #004aad; text-decoration: none;'>Contact Support: support@interndesire.com</a><br>
        <a href='https://interndesire.com' style='color: #004aad; text-decoration: none;'>www.interndesire.com</a></p>
    </div>
</div>
";


        $mail->send();
        echo 'success';
    } catch (Exception $e) {
        echo 'Mailer Error: ' . $mail->ErrorInfo;
    }
}
?>
