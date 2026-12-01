<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>PageSpeed Insights API Test</title>
    <link rel="stylesheet" href="css/styles.css">
  <style>
    table { border-collapse: collapse; margin-bottom: 2em; }
    th, td { border: 1px solid #ccc; padding: 8px; }
    th { background: #f0f0f0; color: brown; }
    .url-header { margin-top: 2em; }
  </style>
</head>
<body>
  <h1>PageSpeed Insights API Test</h1>
  <div id="results"></div>
  <script>
    // Get URL and strategy from query parameters
    const urlParams = new URLSearchParams(window.location.search);
    const testUrl = urlParams.get('url') || 'https://arada.com/en';
    const strategy = urlParams.get('strategy') || 'desktop';

    // Your Google API Key
    const apiKey = 'DUMMY_API_KEY';

    // Metrics to display
    const metricKeys = [
      { key: 'first-contentful-paint', label: 'First Contentful Paint' },
      { key: 'largest-contentful-paint', label: 'Largest Contentful Paint' },
      { key: 'speed-index', label: 'Speed Index' },
      { key: 'total-blocking-time', label: 'Total Blocking Time' },
      { key: 'cumulative-layout-shift', label: 'Cumulative Layout Shift' },
      { key: 'interactive', label: 'Time To Interactive' }
    ];

    // Test the specific URL
    fetchAndDisplay(testUrl);

    async function fetchAndDisplay(url) {
      const resultsDiv = document.getElementById('results');
      // Add URL header
      const urlHeader = document.createElement('h2');
      urlHeader.className = 'url-header';
      urlHeader.textContent = `Page tested: ${url}`;
      resultsDiv.appendChild(urlHeader);

      try {
        const apiUrl = `https://www.googleapis.com/pagespeedonline/v5/runPagespeed?url=${encodeURIComponent(url)}&key=${apiKey}&strategy=${strategy}`;
        const response = await fetch(apiUrl);
        if (!response.ok) throw new Error('Network response was not ok');
        const data = await response.json();

        // Extract Lighthouse metrics
        const audits = data.lighthouseResult.audits;
        const lighthouseMetrics = {};
        metricKeys.forEach(({ key, label }) => {
          const numericValue = audits[key]?.numericValue;
          lighthouseMetrics[label] = numericValue !== undefined ? numericValue : 'N/A';
        });

        // Calculate performance score as percentage
        const score = data.lighthouseResult.categories.performance.score;
        const performanceScore = typeof score === 'number' ? Math.round(score * 100) : 'N/A';

        // Prepare data for save_pagespeed.php
        const payload = {
          url,
          source: 'lighthouse',
          strategy: strategy,
          call_date: new Date().toISOString().slice(0, 19).replace('T', ' '),
          fcp_score: audits['first-contentful-paint']?.score ?? null,
          fcp_value: audits['first-contentful-paint']?.numericValue ?? null,
          si_score: audits['speed-index']?.score ?? null,
          si_value: audits['speed-index']?.numericValue ?? null,
          lcp_score: audits['largest-contentful-paint']?.score ?? null,
          lcp_value: audits['largest-contentful-paint']?.numericValue ?? null,
          tbt_score: audits['total-blocking-time']?.score ?? null,
          tbt_value: audits['total-blocking-time']?.numericValue ?? null,
          cls_score: audits['cumulative-layout-shift']?.score ?? null,
          cls_value: audits['cumulative-layout-shift']?.numericValue ?? null,
          tti_score: audits['interactive']?.score ?? null,
          tti_value: audits['interactive']?.numericValue ?? null,
          final_score: typeof score === 'number' ? Math.round(score * 100) : null
        };

        // Send to backend via AJAX
        fetch('save_pagespeed.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(apiResult => {
          console.log('Save response:', apiResult);
          if (apiResult.error) {
            alert('Error saving to database: ' + apiResult.error);
          } else {
            alert('Data saved successfully!');
          }
        })
        .catch(err => {
          console.error('Error saving to DB:', err);
          alert('Network error saving to database');
        });

        // Build table
        const table = document.createElement('table');
        const thead = document.createElement('thead');
        thead.innerHTML = `<tr><th> ${url} Metric</th><th>Value</th></tr>`;
        table.appendChild(thead);

        const tbody = document.createElement('tbody');
        for (const [metric, value] of Object.entries(lighthouseMetrics)) {
          const row = document.createElement('tr');
          row.innerHTML = `<td>${metric}</td><td>${value}</td>`;
          tbody.appendChild(row);
        }
        // Add performance score row
        const scoreRow = document.createElement('tr');
        scoreRow.innerHTML = `<td><strong>Performance Score</strong></td><td><strong>${performanceScore}%</strong></td>`;
        tbody.appendChild(scoreRow);

        table.appendChild(tbody);
        resultsDiv.appendChild(table);

      } catch (error) {
        const errorMsg = document.createElement('p');
        errorMsg.style.color = 'red';
        errorMsg.textContent = `Failed to fetch PageSpeed data for ${url}. Check the console for errors.`;
        resultsDiv.appendChild(errorMsg);
        console.error('Error fetching PageSpeed data:', error);
      }
    }


  </script>
</body>
</html>