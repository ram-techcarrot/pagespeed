<?php
// Shared utility for computing drop report data used by compare/index.php and compare/send_email.php

/**
 * Normalize incoming threshold value to [0, 100].
 */
function normalize_threshold($value) {
    $t = isset($value) ? (float)$value : 20.0;
    if ($t < 0) { $t = 0; }
    if ($t > 100) { $t = 100; }
    return $t;
}

/**
 * Build the drop report data for all configured URL/source/strategy combinations.
 *
 * @param mysqli $mysqli Active MySQLi connection
 * @param array $pagespeed_urls Mapping of url => logo path
 * @param float $dropThreshold Percentage threshold (0-100)
 * @return array Mapping of section name => list of rows {url, logo, current, avg7, dropPct}
 */
function get_drop_report_data($mysqli, $pagespeed_urls, $dropThreshold) {
    // Combinations to evaluate
    $combinations = [
        ['source' => 'lighthouse', 'strategy' => 'desktop', 'name' => 'Google PageSpeed Desktop'],
        ['source' => 'lighthouse', 'strategy' => 'mobile',  'name' => 'Google PageSpeed Mobile'],
        ['source' => 'gtmetrix',   'strategy' => 'desktop', 'name' => 'GTMetrix Desktop']
    ];

    // Prepare queries
    $stmtLatest = $mysqli->prepare(
        "SELECT t.latest_score_check_date AS latest_date, t.latest_score_calculated AS latest_score\n" .
        " FROM pagespeed_summary t\n" .
        " INNER JOIN (\n" .
        "     SELECT DATE(latest_score_check_date) AS d, MAX(id) AS max_id\n" .
        "     FROM pagespeed_summary\n" .
        "     WHERE url = ? AND source = ? AND strategy = ?\n" .
        "     GROUP BY DATE(latest_score_check_date)\n" .
        "     ORDER BY d DESC\n" .
        "     LIMIT 1\n" .
        " ) x ON t.id = x.max_id\n" .
        " LIMIT 1"
    );
    $stmtSevenAvg = $mysqli->prepare(
        "SELECT AVG(latest_score_calculated) AS avg_score FROM (\n" .
        "    SELECT t.latest_score_calculated\n" .
        "    FROM pagespeed_summary t\n" .
        "    INNER JOIN (\n" .
        "        SELECT DATE(latest_score_check_date) AS d, MAX(id) AS max_id\n" .
        "        FROM pagespeed_summary\n" .
        "        WHERE url = ? AND source = ? AND strategy = ? AND DATE(latest_score_check_date) < ?\n" .
        "        GROUP BY DATE(latest_score_check_date)\n" .
        "        ORDER BY d DESC\n" .
        "        LIMIT 7\n" .
        "    ) x ON t.id = x.max_id\n" .
        " ) s"
    );

    $today = date('Y-m-d');
    $allData = [];

    foreach ($combinations as $combo) {
        $data = [];
        foreach ($pagespeed_urls as $url => $logo) {
            $stmtLatest->bind_param('sss', $url, $combo['source'], $combo['strategy']);
            $stmtLatest->execute();
            $resLatest = $stmtLatest->get_result();
            $rowLatest = $resLatest->fetch_assoc();
            $latestDate = $rowLatest ? $rowLatest['latest_date'] : null;
            $currentScore = $rowLatest ? (int)$rowLatest['latest_score'] : null;

            $compareDate = $latestDate ?: $today;
            $stmtSevenAvg->bind_param('ssss', $url, $combo['source'], $combo['strategy'], $compareDate);
            $stmtSevenAvg->execute();
            $resAvg = $stmtSevenAvg->get_result();
            $rowAvg = $resAvg->fetch_assoc();
            $avg7 = $rowAvg && $rowAvg['avg_score'] !== null ? round((float)$rowAvg['avg_score']) : null;

            $dropPct = null;
            if ($currentScore !== null && $avg7 !== null && $avg7 > 0) {
                $dropPct = round((($avg7 - $currentScore) / $avg7) * 100, 1);
            }

            $data[] = [
                'url' => $url,
                'logo' => $logo,
                'current' => $currentScore,
                'avg7' => $avg7,
                'dropPct' => $dropPct
            ];
        }

        // Filter and sort
        $dropped = array_values(array_filter($data, function ($item) use ($dropThreshold) {
            return $item['dropPct'] !== null && $item['dropPct'] >= $dropThreshold;
        }));
        usort($dropped, function ($a, $b) {
            return ($b['dropPct'] <=> $a['dropPct']);
        });

        $allData[$combo['name']] = $dropped;
    }

    $stmtLatest->close();
    $stmtSevenAvg->close();

    return $allData;
}


