<?php
// DB connection
include __DIR__ . '/../db-config.php';
include __DIR__ . '/../pagespeed_urls.php';
include __DIR__ . '/drop_report_util.php';

$today = date('Y-m-d');

// Single place to configure drop threshold (percent). Can be overridden via ?threshold=NN
$dropThreshold = normalize_threshold($_GET['threshold'] ?? null);

$allData = get_drop_report_data($mysqli, $pagespeed_urls, $dropThreshold);
$mysqli->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compare Scores - Find Drops</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="../css/styles.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="header header2">
        <div class="container">
            <h2 style="color:#fff;margin:0;">Score Drops (Today vs Last 7 Days, >= <?php echo htmlspecialchars((string)$dropThreshold); ?>%)</h2>
            <a href="../" class="button button3">Back to Dashboard</a>
        </div>
    </div>

    <div class="container" style="padding-top: 80px;">
        <?php foreach ($allData as $sectionName => $dropped): ?>
        <div class="box-container">
            <h3>
                <?php if (strpos($sectionName, 'Google PageSpeed') !== false): ?>
                    <img src="../images/lighthouse.svg" alt="Lighthouse Icon">
                <?php else: ?>
                    <img src="../images/gtmetrix_desktop.svg" alt="GTMetrix Icon">
                <?php endif; ?>
            </h3>
            
            <?php if (strpos($sectionName, 'Mobile') !== false): ?>
                <h4><img src="../images/mobile-icon.svg" alt="Mobile Icon"> Mobile</h4>
            <?php else: ?>
                <h4><img src="../images/desktop-icon.svg" alt="Desktop Icon"> Desktop</h4>
            <?php endif; ?>
            
            <table class="table-container drop-scores-table" cellspacing="0" cellpadding="0">
                <thead>
                    <tr>
                        <th>Website</th>
                        <th style="text-align:center;">7-day Avg</th>
                        <th style="text-align:center;">Today</th>
                        <th style="text-align:center;">Drop %</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dropped)): ?>
                        <tr><td colspan="4" style="text-align:center;">No websites with ≥<?php echo htmlspecialchars((string)$dropThreshold); ?>% drop.</td></tr>
                    <?php else: ?>
                        <?php foreach ($dropped as $row): 
                            $avg = $row['avg7'];
                            $cur = $row['current'];
                            $drop = $row['dropPct'];
                            $scoreClassAvg = 'score-poor';
                            if ($avg !== null) {
                                if ($avg >= 90) $scoreClassAvg = 'score-excellent';
                                elseif ($avg >= 50) $scoreClassAvg = 'score-good';
                            }
                            $scoreClassCur = 'score-poor';
                            if ($cur !== null) {
                                if ($cur >= 90) $scoreClassCur = 'score-excellent';
                                elseif ($cur >= 50) $scoreClassCur = 'score-good';
                            }
                        ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <?php if (!empty($row['logo'])): ?>
                                        <div class="drop-logo">
                                            <img src="<?php echo htmlspecialchars($row['logo']); ?>" alt="logo">
                                        </div>
                                    <?php endif; ?>
                                    <a href="<?php echo htmlspecialchars($row['url']); ?>" target="_blank"><?php echo htmlspecialchars($row['url']); ?></a>
                                </div>
                            </td>
                            <td class="lite-<?php echo $scoreClassAvg; ?>" style="text-align:center;"><span class="<?php echo $scoreClassAvg; ?>"><?php echo $avg!==null?$avg:'N/A'; ?></span></td>
                            <td class="lite-<?php echo $scoreClassCur; ?>" style="text-align:center;"><span class="<?php echo $scoreClassCur; ?>"><?php echo $cur!==null?$cur:'N/A'; ?></span></td>
                            <td style="text-align:center;color:#b91c1c;font-weight:600;">-<?php echo number_format($drop, 1); ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
    </div>
</body>
</html>


