<html>
    <link rel="stylesheet" href="css/styles.css">
<body>
   <h2>GTmetrix API Test</h2>
   <input type="text" id="testUrl" placeholder="Enter URL" size="40">
   <button onclick="runGtmetrixTest()">Run Test</button>
   <div id="result"></div>
   <script>
      // Get URL from query parameter and populate input
      const urlParams = new URLSearchParams(window.location.search);
      const testUrl = urlParams.get('url');
      if (testUrl) {
         document.getElementById('testUrl').value = testUrl;
         // Auto-run test if URL is provided
         runGtmetrixTest();
      }

      function runGtmetrixTest() {
         const url = document.getElementById('testUrl').value;
         document.getElementById('result').innerHTML = 'Running test...';
         fetch('gtmetrix-proxy.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'url=' + encodeURIComponent(url)
         })
         .then(res => res.json())
         .then(data => {
            if (data.error) {
               document.getElementById('result').innerHTML = 'Error: ' + data.error;
            } else if (data.test_id) {
               document.getElementById('result').innerHTML = 'Test started! Test ID: ' + data.test_id;
               // Optionally, poll for results here
            } else {
               document.getElementById('result').innerHTML = JSON.stringify(data, null, 2);

               // Prepare payload for DB (adjust keys as per your API response)
               const payload = {
                  url: data.results?.report_url || url,
                  source: 'gtmetrix',
                  strategy: 'desktop', // GTmetrix is desktop by default
                  call_date: new Date().toISOString().slice(0, 19).replace('T', ' '),
                  fcp_score: null,
                  fcp_value: data.results?.first_contentful_paint || null,
                  si_score: null,
                  si_value: data.results?.speed_index || null,
                  lcp_score: null,
                  lcp_value: data.results?.largest_contentful_paint || null,
                  tbt_score: null,
                  tbt_value: data.results?.total_blocking_time || null,
                  cls_score: null,
                  cls_value: data.results?.cumulative_layout_shift || null,
                  tti_score: null,
                  tti_value: data.results?.time_to_interactive || null,
                  final_score: data.results?.performance_score || null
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
                     alert('GTmetrix data saved successfully!');
                  }
               })
               .catch(err => {
                  console.error('Error saving to DB:', err);
                  alert('Network error saving to database');
               });
            }
         })
         .catch(err => {
            document.getElementById('result').innerHTML = 'Error: ' + err;
         });
      }


   </script>
</body>
</html>

