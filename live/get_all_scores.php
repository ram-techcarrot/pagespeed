<?php
header('Content-Type: application/json');
$mysqli = new mysqli('localhost', 'root', '', 'pagespeed');
if ($mysqli->connect_errno) {
    echo json_encode(['error' => $mysqli->connect_error]);
    exit;
}

$date = $_GET['date'] ?? date('Y-m-d');

$query = "SELECT * FROM pagespeed_results WHERE DATE(call_date) = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param('s', $date);
$stmt->execute();
$result = $stmt->get_result();

$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

echo json_encode($rows);
$stmt->close();
$mysqli->close();
?>