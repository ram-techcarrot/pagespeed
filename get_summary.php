<?php
header('Content-Type: application/json');
// DB connection
include 'db-config.php';


$query = "SELECT * FROM pagespeed_summary ORDER BY latest_score_calculated DESC";
$result = $mysqli->query($query);

$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

echo json_encode($rows);
$mysqli->close();
?>