<?php
header('Content-Type: application/json');
$mysqli = new mysqli('localhost', 'root', '', 'pagespeed');
if ($mysqli->connect_errno) {
    echo json_encode(['error' => $mysqli->connect_error]);
    exit;
}

$query = "SELECT * FROM pagespeed_summary ORDER BY latest_score_calculated DESC";
$result = $mysqli->query($query);

$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

echo json_encode($rows);
$mysqli->close();
?>