<?php

// Database connection
$mysqli = new mysqli('localhost', 'techcar1_arada_pagespeeduser', 'm*S4&n#]]ZVq', 'techcar1_arada_pagespeed');
if ($mysqli->connect_errno) {
    die('Connect Error: ' . $mysqli->connect_error);
}

// Drop and recreate pagespeed_results table with correct structure
$dropResultsTable = "DROP TABLE IF EXISTS pagespeed_results";
$createResultsTable = "CREATE TABLE pagespeed_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    url VARCHAR(255) NOT NULL,
    source ENUM('lighthouse', 'gtmetrix') NOT NULL,
    strategy ENUM('mobile', 'desktop') NOT NULL,
    call_date DATETIME NOT NULL,
    fcp_score DECIMAL(4,3),
    fcp_value DECIMAL(8,3),
    si_score DECIMAL(4,3),
    si_value DECIMAL(8,3),
    lcp_score DECIMAL(4,3),
    lcp_value DECIMAL(8,3),
    tbt_score DECIMAL(4,3),
    tbt_value DECIMAL(8,3),
    cls_score DECIMAL(4,3),
    cls_value DECIMAL(8,6),
    tti_score DECIMAL(4,3),
    tti_value DECIMAL(8,3),
    final_score INT
)";

// Create pagespeed_summary table
$createSummaryTable = "CREATE TABLE IF NOT EXISTS pagespeed_summary (
    id INT AUTO_INCREMENT PRIMARY KEY,
    url VARCHAR(255) NOT NULL UNIQUE,
    latest_score_check_date DATE NOT NULL,
    latest_score_calculated FLOAT,
    source ENUM('lighthouse', 'gtmetrix') NOT NULL,
    strategy ENUM('mobile', 'desktop') NOT NULL,
    date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('ok', 'error', 'pending') NOT NULL DEFAULT 'pending'
)";

// Create both tables
if ($mysqli->query($dropResultsTable) && $mysqli->query($createResultsTable) && $mysqli->query($createSummaryTable)) {
    echo "Tables created/checked successfully.";
} else {
    echo "Error creating tables: " . $mysqli->error;
}

$mysqli->close();
?>