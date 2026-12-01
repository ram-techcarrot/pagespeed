<?php
// DB connection
include 'db-config.php';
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
<style>
*{ box-sizing: border-box; }
body { font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#f5f5f5; margin:0; padding:0; }
.container { max-width:1400px; margin:0 auto; padding:20px; }
.header { background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); color:white; padding:30px; border-radius:10px; margin-bottom:20px; text-align:center; }

.filters { background:white; padding:20px; border-radius:10px; box-shadow:0 4px 6px rgba(0,0,0,0.1); margin-bottom:20px; }
.filter-group { display:inline-block; margin-right:20px; }
.filter-group label { display:block; margin-bottom:5px; color:#333; font-weight:bold; }
.filter-group select { padding:8px; border:1px solid #ddd; border-radius:4px; }

.cards-grid { display:flex; flex-direction:column; gap:20px; }
.card { background:white; border-radius:10px; padding:20px; box-shadow:0 4px 6px rgba(0,0,0,0.1); width:100%; }
.card-title { font-size:1.2em; font-weight:bold; margin-bottom:10px; color:#333; display:flex; align-items:center; gap:10px; }

.sub-cards-container { display: grid; grid-template-columns: repeat(auto-fill, minmax(32%, 1fr)); gap: 15px; }
.sub-card { border:1px solid #eee; padding:10px; border-radius:8px; background:#fafafa; display:flex; }
.sub-card .info { display:flex; flex-direction: column; flex:1; }
.sub-card h4 { margin-bottom:5px; font-size:1em; }
.sub-card .sub-title { font-size:0.85em; color:#555; margin-bottom:10px; }

.score-wrapper { display:flex; align-items:center; gap:8px; margin:8px 0; }
.score-circle { width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: white; font-size: 0.9em; box-shadow: 0 2px 5px rgba(0,0,0,0.2); flex-shrink: 0; text-align: center; padding: 5px; }
.score-circle a{ color: #fff; text-decoration:none; }
.score-excellent { background:#4CAF50; }
.score-good { background:#FF9800; }
.score-poor { background:#F44336; }

.arrow-change { font-size:0.85em; font-weight:bold; white-space:nowrap; }
.arrow-up { color:green; }
.arrow-down { color:red; }
.arrow-stable { color:#555; }

.sub-card button, .sub-card a.button { padding:5px 10px; margin:2px; border:none; border-radius:4px; background:#667eea; color:white; cursor:pointer; font-size:12px; text-decoration:none; display:inline-block; }
.sub-card button:hover, .sub-card a.button:hover { background:#5a67d8; }

@media (max-width: 700px) { .sub-cards-container { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h1>Performance Dashboard</h1>
    <p>Real-time monitoring of website performance metrics</p>
  </div>

  <!-- Filters -->
  <div class="filters">
    <div class="filter-group">
      <label>Website:</label>
      <select id="websiteFilter" onchange="updateTable()">
        <option value="">All Websites</option>
        <?php foreach($pagespeed_urls as $url => $logo): ?>
          <option value="<?php echo $url; ?>"><?php echo parse_url($url, PHP_URL_HOST); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label>Source:</label>
      <select id="sourceFilter" onchange="updateTable()">
        <option value="">All Sources</option>
        <option value="lighthouse">Lighthouse</option>
        <option value="gtmetrix">GTmetrix</option>
      </select>
    </div>
    <div class="filter-group">
      <label>Strategy:</label>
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

    let cardHTML = '<div class="card">';
    cardHTML += `<div class="card-title"><img src="${group[0].latest.logo}" alt="Logo" style="height:28px;"> ${url}</div>`;
    cardHTML += `<div class="sub-cards-container">`;

    group.forEach(item => {
      const latest = item.latest;
      const previous = item.previous;

      const lastCheck = latest.latest_score_check_date || 'Never';
      let scoreDisplay = 'N/A', scoreClass = 'score-poor', arrow = '';

      if (latest.latest_score_calculated != null) {
        const latestScore = Math.round(latest.latest_score_calculated);
        scoreDisplay = latestScore + (latest.latest_grade_calculated ? ` (${latest.latest_grade_calculated})` : '');
        scoreClass = latestScore >= 90 ? 'score-excellent' :
                     latestScore >= 50 ? 'score-good' : 'score-poor';
        if (latest.gtmetrix_report_url) {
          scoreDisplay = `<a href="${latest.gtmetrix_report_url}" target="_blank">${scoreDisplay}</a>`;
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
          arrow = `<span class="arrow-change ${arrowClass}">${arrowSymbol} ${changeText}</span>`;
        }
      }

      cardHTML += `
        <div class="sub-card">
          <div class="info">
            <h4>${latest.source} <span>${latest.strategy}</span></h4>
            <div class="sub-title">Last Check: ${lastCheck}</div>
            <div class="score-wrapper">
              <div class="score-circle ${scoreClass}">${scoreDisplay}</div>
              ${arrow}
            </div>
            <div>
              <button onclick="runTest('${encodeURIComponent(latest.url)}','${latest.source}','${latest.strategy}')">
                ${latest.source==='lighthouse'?'Run Lighthouse':'Run GTmetrix'}
              </button>
              <a href="reports.php?url=${encodeURIComponent(latest.url)}" class="button" target="_blank">Reports</a>
            </div>
          </div>
        </div>
      `;
    });

    cardHTML += `</div></div>`;
    container.innerHTML += cardHTML;
  });
}

function runTest(url,source,strategy){
  url = decodeURIComponent(url);
  if(source==='lighthouse'){
    window.open(`lighthouse.php?url=${encodeURIComponent(url)}&strategy=${strategy}`,'_blank');
  } else {
    window.open(`gtmetrix.php?url=${encodeURIComponent(url)}`,'_blank');
  }
}

updateTable();
</script>
</body>
</html>
