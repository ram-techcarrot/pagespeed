<?php
$mysqli = new mysqli('localhost', 'root', 'root', 'pagespeed');

if ($mysqli->connect_errno) {
    die('Database connection failed: ' . $mysqli->connect_error);
}
?>