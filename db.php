<?php
$host = 'sql212.infinityfree.com';
$user = 'if0_35065140';
$pass = 'ATX5wM8tlJaYRoL'; 
$dbname = 'if0_35065140_exam';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
