<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

try {
    // DB connection
    include __DIR__ . '/db-config.php';


    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        echo json_encode(['error' => 'No data received']);
        exit;
    }

    $url = $data['url'] ?? '';
    $source = $data['source'] ?? 'lighthouse';
    $strategy = $data['strategy'] ?? 'desktop';
    $call_date = $data['call_date'] ?? date('Y-m-d H:i:s');

    $fcp_score = $data['fcp_score'] ?? null;
    $fcp_value = $data['fcp_value'] ?? null;
    $si_score = $data['si_score'] ?? null;
    $si_value = $data['si_value'] ?? null;
    $lcp_score = $data['lcp_score'] ?? null;
    $lcp_value = $data['lcp_value'] ?? null;
    $tbt_score = $data['tbt_score'] ?? null;
    $tbt_value = $data['tbt_value'] ?? null;
    $cls_score = $data['cls_score'] ?? null;
    $cls_value = $data['cls_value'] ?? null;
    $tti_score = $data['tti_score'] ?? null;
    $tti_value = $data['tti_value'] ?? null;
    $final_score    = $data['gtmetrix_score'] ?? null;
    $gtmetrix_score = $data['gtmetrix_score'] ?? null;
    $gtmetrix_grade = $data['gtmetrix_grade'] ?? null;
    $gtmetrix_report_url = $data['gtmetrix_report_url'] ?? null;

    // Save to pagespeed_results table
    $stmt = $mysqli->prepare(
        "INSERT INTO pagespeed_results 
        (url, source, strategy, call_date, fcp_score, fcp_value, si_score, si_value, lcp_score, lcp_value, tbt_score, tbt_value, cls_score, cls_value, tti_score, tti_value, final_score, gtmetrix_score, gtmetrix_grade) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    // s = string, d = double, i = integer
    $stmt->bind_param(
        'ssssddddddddddddiss',
        $url,
        $source,
        $strategy,
        $call_date,
        $fcp_score,
        $fcp_value,
        $si_score,
        $si_value,
        $lcp_score,
        $lcp_value,
        $tbt_score,
        $tbt_value,
        $cls_score,
        $cls_value,
        $tti_score,
        $tti_value,
        $final_score,
        $gtmetrix_score,
        $gtmetrix_grade
    );

    if ($stmt->execute()) {
        // Update or insert into pagespeed_summary table
        $stmt2 = $mysqli->prepare(
            "INSERT INTO pagespeed_summary (url, latest_score_check_date, latest_score_calculated, latest_grade_calculated, gtmetrix_report_url, source, strategy, status) 
             VALUES (?, ?, ?, ?, ?, ?, ?, 'ok') 
             ON DUPLICATE KEY UPDATE 
             latest_score_check_date = VALUES(latest_score_check_date), 
             latest_score_calculated = VALUES(latest_score_calculated), 
             latest_grade_calculated = VALUES(latest_grade_calculated),
             gtmetrix_report_url = VALUES(gtmetrix_report_url),
             source = VALUES(source), 
             strategy = VALUES(strategy), 
             status = 'ok'"
        );
        $stmt2->bind_param(
            'sssssss',
            $url,
            date('Y-m-d'),
            $gtmetrix_score,
            $gtmetrix_grade,
            $gtmetrix_report_url,
            $source,
            $strategy
        );
        if ($stmt2->execute()) {
            echo json_encode(['success' => true, 'message' => 'Data saved successfully']);
        } else {
            echo json_encode(['error' => 'Failed to save summary']);
        }
        $stmt2->close();
    } else {
        echo json_encode(['error' => 'Failed to save results']);
    }
    $stmt->close();
    $mysqli->close();
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error occurred']);
}
?>