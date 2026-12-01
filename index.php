<?php
// DB connection
include 'db-config.php';

// Include URLs and logos
include 'pagespeed_urls.php';

$summaryData = [];
$combinations = [
    ['source'=>'lighthouse','strategy'=>'desktop'],
    ['source'=>'lighthouse','strategy'=>'mobile'],
    ['source'=>'gtmetrix','strategy'=>'desktop']
];

foreach ($pagespeed_urls as $url => $logo) {
    $summaryData[$url] = [];
    foreach ($combinations as $combo) {
        $stmt = $mysqli->prepare("SELECT * FROM pagespeed_summary WHERE url=? AND source=? AND strategy=? ORDER BY id DESC LIMIT 2");
        $stmt->bind_param('sss', $url, $combo['source'], $combo['strategy']);
        $stmt->execute();
        $result = $stmt->get_result();

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();

        // Safely assign logo to latest row if exists
        if (count($rows) > 0) {
            $rows[0]['logo'] = $logo;
            $summaryData[$url][] = [
                'latest' => $rows[0],
                'previous' => $rows[1] ?? null
            ];
        } else {
            $summaryData[$url][] = [
                'latest' => [
                    'url' => $url,
                    'latest_score_calculated' => null,
                    'latest_grade_calculated' => null,
                    'gtmetrix_report_url' => null,
                    'source' => $combo['source'],
                    'strategy' => $combo['strategy'],
                    'latest_score_check_date' => 'Never',
                    'status' => 'pending',
                    'logo' => $logo
                ],
                'previous' => null
            ];
        }
    }
}
$mysqli->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PageSpeed Dashboard</title>
    <meta name="robots" content="noindex, nofollow"><!-- Prevent indexing -->
    <link rel="stylesheet" href="css/styles.css?v=<?php echo time(); ?>">
</head>

<body>
    <div class="header">
        <div class="container">
            <h1><img src="https://www.arada.com/wp-content/uploads/2024/01/arada-footer-logo.svg"
                    alt="Performance Dashboard">Performance Dashboard</h1>
            <p>Real-time monitoring of website performance metrics</p>
        </div>
    </div>
    <div class="container">

        <!-- Filters -->
        <div class="filters">
            <div class="filter-group">
                <label>Website</label>
                <select id="websiteFilter" onchange="updateTable()">
                    <option value="">All Websites</option>
                    <?php foreach($pagespeed_urls as $url => $logo): ?>
                    <option value="<?php echo $url; ?>"><?php echo parse_url($url, PHP_URL_HOST); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Source</label>
                <select id="sourceFilter" onchange="updateTable()">
                    <option value="">All Sources</option>
                    <option value="lighthouse">Lighthouse</option>
                    <option value="gtmetrix">GTmetrix</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Strategy</label>
                <select id="strategyFilter" onchange="updateTable()">
                    <option value="">All Strategies</option>
                    <option value="desktop">Desktop</option>
                    <option value="mobile">Mobile</option>
                </select>
            </div>
        </div>

        <div class="cards-grid" id="summaryCards"></div>
    </div>

    <script>
    const summaryData = <?php echo json_encode($summaryData); ?>;

    function updateTable() {
        const container = document.getElementById('summaryCards');
        container.innerHTML = '';

        const websiteFilter = document.getElementById('websiteFilter').value;
        const sourceFilter = document.getElementById('sourceFilter').value;
        const strategyFilter = document.getElementById('strategyFilter').value;

        Object.keys(summaryData).forEach(url => {
            const group = summaryData[url].filter(item => {
                return (!websiteFilter || item.latest.url === websiteFilter) &&
                    (!sourceFilter || item.latest.source === sourceFilter) &&
                    (!strategyFilter || item.latest.strategy === strategyFilter);
            });

            if (group.length === 0) return;

            const safeClass = url.replace(/[^a-z0-9_-]/gi, "_");

            let cardHTML = '<div class="card">';
            cardHTML +=
                `<div class="card-title"><img src="${group[0].latest.logo}" alt="Logo" class="${safeClass}"> <a href="${url}" target="_blank">${url}</a></div>`;
            cardHTML += `<div class="sub-cards-container">`;

            group.forEach(item => {
                const latest = item.latest;
                const previous = item.previous;

                const lastCheck = latest.latest_score_check_date || 'Never';
                let scoreDisplay = 'N/A',
                    scoreClass = 'score-poor',
                    arrow = '';

                if (latest.latest_score_calculated != null) {
                    const latestScore = Math.round(latest.latest_score_calculated);
                    scoreDisplay = latestScore + (latest.latest_grade_calculated ?
                        ` (${latest.latest_grade_calculated})` : '');
                    scoreClass = latestScore >= 90 ? 'score-excellent' :
                        latestScore >= 70 ? 'score-good' : 'score-poor';
                    if (latest.gtmetrix_report_url) {
                        scoreDisplay =
                            `<a href="${latest.gtmetrix_report_url}" target="_blank">${scoreDisplay}</a>`;
                    }

                    if (previous && previous.latest_score_calculated != null) {
                        const prevScore = Math.round(previous.latest_score_calculated);
                        const arrowSymbol = latestScore > prevScore ? '↑' :
                            latestScore < prevScore ? '↓' : '→';
                        let percentChange = 0;
                        if (prevScore > 0) {
                            percentChange = (((latestScore - prevScore) / prevScore) * 100).toFixed(1);
                        }
                        const changeText = percentChange == 0 ? '0%' :
                            (percentChange > 0 ? '+' : '') + percentChange + '%';
                        const arrowClass = latestScore > prevScore ? 'arrow-up' :
                            latestScore < prevScore ? 'arrow-down' : 'arrow-stable';
                        arrow =
                            `<span class="arrow-change ${arrowClass}">${arrowSymbol} ${changeText}</span>`;
                    }
                }
                if (scoreDisplay == 'N/A') {
                    scoreClass = 'score-none';
                }
                cardHTML += `
        <div class="sub-card">
          <div class="info">
            <h4><span><img src="images/${latest.source}.svg" alt="icon"></span> <span><img src="images/${latest.strategy}-icon.svg" alt="icon"> ${latest.strategy}</span></h4>
            <div class="sub-title">Last Check: ${lastCheck}</div>
            <div class="score-wrapper">
              <div class="score-circle ${scoreClass}">${scoreDisplay}</div>
              ${arrow}
            </div>
            <div class="score-actions">
              <a href="reports.php?url=${encodeURIComponent(latest.url)}" class="button button2" target="_blank">Reports</a>
              <button onclick="runTest('${encodeURIComponent(latest.url)}','${latest.source}','${latest.strategy}')">
                ${latest.source==='lighthouse'?'Run':'Run'}
              </button>
            </div>
          </div>
        </div>
      `;
            });

            cardHTML += `</div></div>`;
            container.innerHTML += cardHTML;
        });
    }

    function runTest(url, source, strategy) {
        url = decodeURIComponent(url);
        if (source === 'lighthouse') {
            window.open(`lighthouse.php?url=${encodeURIComponent(url)}&strategy=${strategy}`, '_blank');
        } else {
            window.open(`gtmetrix.php?url=${encodeURIComponent(url)}`, '_blank');
        }
    }

    updateTable();
    </script>
</body>

</html>