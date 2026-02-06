<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

$code = $_POST['code'] ?? '';
$language = $_POST['language'] ?? 'python';
$input = $_POST['input'] ?? '';

if (empty($code)) {
    echo json_encode(['error' => 'No code provided']);
    exit;
}

// Map languages to Piston identifiers
$langMap = [
    'python' => 'python3',
    'cpp' => 'cpp',
    'java' => 'java',
    'javascript' => 'javascript'
];

$mappedLang = $langMap[strtolower($language)] ?? 'python3';

// Prepare payload
$payload = json_encode([
    'language' => $mappedLang,
    'version' => '*',
    'files' => [['name' => 'main', 'content' => $code]],
    'stdin' => $input
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://emkc.org/api/v2/piston/execute");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($err) {
    echo json_encode(['error' => 'cURL Error: ' . $err]);
    exit;
}

echo $response;
?>