<?php
// Get URLs from config
$pagespeed_urls = [
    'https://arada.com',
    'https://aradabrand.com',
    'https://artalfashions.com',
    'https://baitelowal.com',
    'https://boostjuice.ae',
    'https://everwell.ae',
    'https://hungrywolves.ae',
    'https://kbw-investments.com',
    'https://kbw-ventures.com',
    'https://manbat.ae',
    'https://nestcampus.com',
    'https://ngp-solutions.com',
    'https://raimondi.com',
    'https://shajar.ae',
    'https://visitzad.com',
    'https://wellfit.me',
    'https://yallawheels.com'
];

$mysqli = new mysqli('localhost', 'techcar1_arada_pagespeeduser', 'm*S4&n#]]ZVq', 'techcar1_arada_pagespeed');
if ($mysqli->connect_errno) {
    die('Database connection failed: ' . $mysqli->connect_error);
}

$summaryData = [];
$combinations = [
    ['source' => 'lighthouse', 'strategy' => 'desktop'],
    ['source' => 'lighthouse', 'strategy' => 'mobile'],
    ['source' => 'gtmetrix', 'strategy' => 'desktop']
];

foreach ($pagespeed_urls as $url) {
    foreach ($combinations as $combo) {
        $stmt = $mysqli->prepare("SELECT * FROM pagespeed_summary WHERE url = ? AND source = ? AND strategy = ? ORDER BY latest_score_check_date DESC LIMIT 1");
        $stmt->bind_param('sss', $url, $combo['source'], $combo['strategy']);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        
        if ($row) {
            $summaryData[] = $row;
        } else {
            $summaryData[] = [
                'url' => $url,
                'latest_score_calculated' => null,
                'source' => $combo['source'],
                'strategy' => $combo['strategy'],
                'latest_score_check_date' => 'Never',
                'status' => 'pending'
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
    <link rel="stylesheet" href="css/styles.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;  }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 10px; margin-bottom: 30px; text-align: center; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); text-align: center; }
        .stat-number { font-size: 2.5em; font-weight: bold; color: #667eea;     text-shadow: 0px 0px 3px black; }
        .stat-label { color: #333; margin-top: 5px;     text-shadow: 0px 0px 1px black;}

        .filters { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .filter-group { display: inline-block; margin-right: 20px; }
        .filter-group label { display: block; margin-bottom: 5px; color: #333; font-weight: bold; }
        .filter-group select { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .table-container { background: white; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #667eea; color: white; padding: 15px; text-align: left; }
        td { padding: 12px 15px; border-bottom: 1px solid #eee; color: #333; }
        tr:hover { background: #f8f9ff; }
        .score { font-weight: bold; padding: 5px 10px; border-radius: 20px; color: white; }
        .score-excellent { background: #4CAF50; }
        .score-good { background: #FF9800; }
        .score-poor { background: #F44336; }
        .status-ok { color: #2E7D32; font-weight: bold; }
        .status-error { color: #C62828; font-weight: bold; }
        button { padding: 5px 10px; margin: 2px; border: none; border-radius: 4px; background: #667eea; color: white; cursor: pointer; font-size: 12px; }
        button:hover { background: #5a67d8; }
        .status-pending { color: #E65100; font-weight: bold; }
        .url-link { color: #3F51B5; text-decoration: none; }
        .url-link:hover { text-decoration: underline; }
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>PageSpeed Performance Dashboard</h1>
            <p>Real-time monitoring of website performance metrics</p>
        </div>

        <div class="stats-grid" id="statsGrid">
            <!-- Stats will be populated by JavaScript -->
        </div>

        <div class="filters">
            <div class="filter-group">
                <label>Website:</label>
                <select id="websiteFilter" onchange="filterTable()">
                    <option value="">All Websites</option>
                    <?php foreach ($pagespeed_urls as $url): ?>
                    <option value="<?php echo $url; ?>"><?php echo parse_url($url, PHP_URL_HOST); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Source:</label>
                <select id="sourceFilter" onchange="filterTable()">
                    <option value="">All Sources</option>
                    <option value="lighthouse">Lighthouse</option>
                    <option value="gtmetrix">GTmetrix</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Strategy:</label>
                <select id="strategyFilter" onchange="filterTable()">
                    <option value="">All Strategies</option>
                    <option value="desktop">Desktop</option>
                    <option value="mobile">Mobile</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Status:</label>
                <select id="statusFilter" onchange="filterTable()">
                    <option value="">All Status</option>
                    <option value="ok">OK</option>
                    <option value="pending">Pending</option>
                    <option value="error">Error</option>
                </select>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Website</th>
                        <th>Latest Score</th>
                        <th>Source</th>
                        <th>Strategy</th>
                        <th>Last Check</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="summaryTable">
                    <!-- Table rows will be populated by JavaScript -->
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const summaryData = <?php echo json_encode($summaryData); ?>;
        console.log('Summary Data:', summaryData);

        function updateDashboard() {
            updateStats();
            updateTable();
        }

        function updateStats() {
            const totalEntries = filteredData.length;
            const testedEntries = filteredData.filter(item => item.latest_score_calculated !== null);
            const avgScore = testedEntries.length > 0 ? testedEntries.reduce((sum, item) => sum + item.latest_score_calculated, 0) / testedEntries.length : 0;
            const okEntries = filteredData.filter(item => item.status === 'ok').length;
            const pendingEntries = filteredData.filter(item => item.status === 'pending').length;

            document.getElementById('statsGrid').innerHTML = `
                <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <div class="stat-number" style="color: white;">${totalEntries}</div>
                    <div class="stat-label" style="color: #e2e8f0;">Total Entries</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                    <div class="stat-number" style="color: white;">${Math.round(avgScore)}</div>
                    <div class="stat-label" style="color: #e2e8f0;">Average Score</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
                    <div class="stat-number" style="color: white;">${okEntries}</div>
                    <div class="stat-label" style="color: #e2e8f0;">Tested Entries</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white;">
                    <div class="stat-number" style="color: white;">${pendingEntries}</div>
                    <div class="stat-label" style="color: #e2e8f0;">Pending Tests</div>
                </div>
            `;
        }



        let filteredData = summaryData;

        function updateTable() {
            const tbody = document.getElementById('summaryTable');
            tbody.innerHTML = filteredData.map(item => {
                const score = item.latest_score_calculated;
                const domain = new URL(item.url).hostname;
                let scoreDisplay, scoreClass;
                
                if (score === null) {
                    scoreDisplay = 'N/A';
                    scoreClass = 'score-poor';
                } else {
                    scoreDisplay = Math.round(score);
                    scoreClass = score >= 90 ? 'score-excellent' : score >= 50 ? 'score-good' : 'score-poor';
                }
                
                return `
                    <tr>
                        <td><a href="${item.url}" target="_blank" class="url-link">${domain}</a></td>
                        <td><span class="score ${scoreClass}">${scoreDisplay}</span></td>
                        <td>${item.source || 'N/A'}</td>
                        <td>${item.strategy || 'N/A'}</td>
                        <td>${item.latest_score_check_date}</td>
                        <td><span class="status-${item.status}">${item.status.toUpperCase()}</span></td>
                        <td>
                            ${item.source === 'lighthouse' ? 
                                `<button onclick="runTest('${item.url}', 'lighthouse', '${item.strategy}')">Lighthouse ${item.strategy}</button>` : 
                                `<button onclick="runTest('${item.url}', 'gtmetrix', 'desktop')">GTmetrix</button>`
                            }
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function filterTable() {
            const websiteFilter = document.getElementById('websiteFilter').value;
            const sourceFilter = document.getElementById('sourceFilter').value;
            const strategyFilter = document.getElementById('strategyFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;
            
            filteredData = summaryData.filter(item => {
                return (!websiteFilter || item.url === websiteFilter) &&
                       (!sourceFilter || item.source === sourceFilter) &&
                       (!strategyFilter || item.strategy === strategyFilter) &&
                       (!statusFilter || item.status === statusFilter);
            });
            
            updateTable();
            updateStats();
        }

        function runTest(url, source, strategy) {
            if (source === 'lighthouse') {
                window.open(`lighthouse.php?url=${encodeURIComponent(url)}&strategy=${strategy}`, '_blank');
            } else {
                window.open(`gtmetrix.php?url=${encodeURIComponent(url)}`, '_blank');
            }
        }

        // Initialize dashboard
        updateDashboard();
    </script>
    <h2>Performance Chart</h2>
    <div id="chartContainer" style="width: 100%; height: 400px;"></div>
    <!-- Add Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        function createChart(url, source, strategy) {
            const chartData = filteredData
                .filter(item => item.url === url && item.source === source && item.strategy === strategy)
                .slice(-3)
                .map(item => ({
                    date: item.latest_score_check_date,
                    score: item.latest_score_calculated
                }));

            const ctx = document.getElementById('chartContainer').getContext('2d');
            const chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.map(entry => entry.date),
                    datasets: [{
                        label: 'Performance Score',
                        data: chartData.map(entry => entry.score),
                        borderColor: 'rgba(75, 192, 192, 1)',
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        borderWidth: 1
                    }]
                },
                options: {
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

    </script>

</body>
</html>