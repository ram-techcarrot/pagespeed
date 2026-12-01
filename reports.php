<?php
// DB connection
include 'db-config.php';

// Include URLs and logos
include 'pagespeed_urls.php';

$url = isset($_GET['url']) ? $_GET['url'] : '';
$comparisonData = [];

if ($url) {
    $combinations = [
        ['source' => 'lighthouse', 'strategy' => 'desktop'],
        ['source' => 'lighthouse', 'strategy' => 'mobile'],
        ['source' => 'gtmetrix', 'strategy' => 'desktop']
    ];
    
    foreach ($combinations as $combo) {
        $stmt = $mysqli->prepare("
            SELECT * FROM (
                SELECT t.latest_score_check_date, t.latest_score_calculated, t.latest_grade_calculated, t.gtmetrix_report_url
                FROM pagespeed_summary t
                INNER JOIN (
                    SELECT DATE(latest_score_check_date) as score_date, MAX(id) as max_id
                    FROM pagespeed_summary
                    WHERE url = ? AND source = ? AND strategy = ?
                    GROUP BY DATE(latest_score_check_date)
                ) x ON t.id = x.max_id
                ORDER BY t.latest_score_check_date DESC
                LIMIT 7
            ) sub
            ORDER BY latest_score_check_date DESC
        ");
        $stmt->bind_param('sss', $url, $combo['source'], $combo['strategy']);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $comparisonData[$combo['source'] . '_' . $combo['strategy']] = $rows;
    }
}
$mysqli->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PageSpeed Latest 7 Tests</title>
    <meta name="robots" content="noindex, nofollow"><!-- Prevent indexing -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/styles.css?v=<?php echo time(); ?>">
</head>

<body>

    <div class="header header2">
        <div class="container">
            <img src="<?php echo $pagespeed_urls[$url] ?? ''; ?>" alt="Logo" style="vertical-align:middle;">
            <a href="./" class="button button3">Back to Dashboard</a>
        </div>
    </div>

    <div class="container">

        <div class="url-input">
            <label for="form">Website</label>
            <form method="get">
                <select name="url" onchange="this.form.submit()">
                    <option value="">-- Select Website --</option>
                    <?php foreach ($pagespeed_urls as $siteUrl => $logo): ?>
                    <option value="<?php echo htmlspecialchars($siteUrl); ?>"
                        <?php echo ($url === $siteUrl) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($siteUrl); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if ($url): ?>

        <!-- <canvas id="scoreChart" height="120"></canvas> -->

        <!-- Lighthouse Container -->
        <?php if (!empty($comparisonData['lighthouse_desktop']) || !empty($comparisonData['lighthouse_mobile'])): ?>
        <div class="box-container">
            <h3>
                <img src="images/lighthouse.svg" alt="Lighthouse Icon">
            </h3>

            <!-- Desktop -->
            <div class="lighthouse-container-each">
                <?php if (!empty($comparisonData['lighthouse_desktop'])): ?>
                <h4><img src="images/desktop-icon.svg" alt="icon"> Desktop</h4>
                <table class="table-container" cellspacing="0" cellpadding="0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comparisonData['lighthouse_desktop'] as $row): 
                        $score = $row['latest_score_calculated'];
                        $scoreClass = 'score-poor';
                        if ($score >= 90) $scoreClass = 'score-excellent';
                        elseif ($score >= 50) $scoreClass = 'score-good';
                    ?>
                        <tr>
                            <td><?php echo date('Y-m-d', strtotime($row['latest_score_check_date'])); ?></td>
                            <td class="lite-<?php echo $scoreClass; ?>"><span
                                    class="<?php echo $scoreClass; ?>"><?php echo $score !== null ? $score : 'N/A'; ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <div class="lighthouse-container-each">
                <!-- Mobile -->
                <?php if (!empty($comparisonData['lighthouse_mobile'])): ?>
                <h4><img src="images/mobile-icon.svg" alt="icon"> Mobile</h4>
                <table class="table-container" cellspacing="0" cellpadding="0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comparisonData['lighthouse_mobile'] as $row): 
                        $score = $row['latest_score_calculated'];
                        $scoreClass = 'score-poor';
                        if ($score >= 90) $scoreClass = 'score-excellent';
                        elseif ($score >= 50) $scoreClass = 'score-good';
                    ?>
                        <tr>
                            <td><?php echo date('Y-m-d', strtotime($row['latest_score_check_date'])); ?></td>
                            <td class="lite-<?php echo $scoreClass; ?>"><span
                                    class="<?php echo $scoreClass; ?>"><?php echo $score !== null ? $score : 'N/A'; ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- GTMetrix -->
        <?php if (!empty($comparisonData['gtmetrix_desktop'])): ?>
        <div class="box-container">
            <h3><img src="images/gtmetrix_desktop.svg" alt="GTMetrix Icon"></h3>
            <div class="gtmetrix-container-each">
                <h4><img src="images/desktop-icon.svg" alt="icon"> Desktop</h4>
                <table class="table-container" cellspacing="0" cellpadding="0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Score</th>
                            <th>Grade</th>
                            <th>Report</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comparisonData['gtmetrix_desktop'] as $row): 
                    $score = $row['latest_score_calculated'];
                    $grade = $row['latest_grade_calculated'];
                    $report = $row['gtmetrix_report_url'];
                    $scoreClass = 'score-poor';
                    if ($score >= 90 || $grade === 'A' || $grade === 'B') $scoreClass = 'score-excellent';
                    elseif ($score >= 50 || $grade === 'C') $scoreClass = 'score-good';
                ?>
                        <tr>
                            <td><?php echo date('Y-m-d', strtotime($row['latest_score_check_date'])); ?></td>
                            <td class="lite-<?php echo $scoreClass; ?>"><span
                                    class="<?php echo $scoreClass; ?>"><?php echo $score !== null ? $score : 'N/A'; ?></span>
                            </td>
                            <td><?php echo $grade ?: 'N/A'; ?></td>
                            <td><?php echo $report ? "<a href='$report' target='_blank'>View Report</a>" : 'N/A'; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <?php /*
        <script>
        const chartData = {
            labels: [],
            datasets: []
        };
        let datesSet = new Set();
        <?php foreach ($comparisonData as $label => $records): ?>
        <?php foreach ($records as $row): ?>
        datesSet.add("<?php echo date('Y-m-d', strtotime($row['latest_score_check_date'])); ?>");
        <?php endforeach; ?>
        <?php endforeach; ?>
        chartData.labels = Array.from(datesSet).sort();

        <?php foreach ($comparisonData as $label => $records): ?>
        chartData.datasets.push({
        label: "<?php echo ucfirst(str_replace('_', ' ', $label)); ?>",
        data: chartData.labels.map(date => {
        const row = <?php echo json_encode($records); ?>.find(r => r.latest_score_check_date
        .startsWith(date));
        return row ? Number(row.latest_score_calculated) : null;
        }),
        borderColor:
        "<?php echo (strpos($label,'mobile')!==false ? '#F59E0B' : (strpos($label,'desktop')!==false && strpos($label,'lighthouse')!==false ? '#2563EB' : '#10B981')); ?>",
        backgroundColor: "transparent",
        tension: 0.3
        });
        <?php endforeach; ?>

        new Chart(document.getElementById('scoreChart'), {
        type: 'line',
        data: chartData,
        options: {
        responsive: true,
        plugins: {
        title: {
        display: true,
        text: 'Latest 7 Tests (Oldest → Newest)'
        }
        },
        scales: {
        y: {
        beginAtZero: true,
        max: 100
        }
        }
        }
        });
        </script>
        */?>

        <?php endif; ?>
    </div>
</body>

</html>