<?php
header('Content-Type: application/json');
$mysqli = new mysqli('localhost', 'root', '', 'pagespeed');
if ($mysqli->connect_errno) {
    echo json_encode(['error' => $mysqli->connect_error]);
    exit;
}

$url = $_GET['url'] ?? '';
$source = $_GET['source'] ?? '';
$date = $_GET['date'] ?? date('Y-m-d');

if (!$url || !$source) {
    echo json_encode(['error' => 'Missing url or source']);
    exit;
}

$stmt = $mysqli->prepare(
    "SELECT * FROM pagespeed_results 
     WHERE url = ? AND source = ? AND DATE(call_date) = ? 
     ORDER BY call_date DESC LIMIT 1"
);
$stmt->bind_param('sss', $url, $source, $date);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

echo json_encode($row ?: []);
$stmt->close();
$mysqli->close();
?>