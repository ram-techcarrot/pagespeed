<?php
// Detect protocol & host for AJAX URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost'; // default for cron
$baseUrl  = $protocol . "://" . $host . dirname($_SERVER['PHP_SELF']);
?>

<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>GTmetrix API Test</title>
    <meta name="robots" content="noindex, nofollow"><!-- Prevent indexing -->
    <link rel="stylesheet" href="css/styles.css?v=<?php echo time(); ?>">
</head>

<body>
    <div class="header">
        <div class="container">
            <h1>GTmetrix API Test</h1>
        </div>
    </div>
    <div class="container">
        <input type="text" id="testUrl" placeholder="Enter URL" size="40">
        <br>
        <div id="results"></div>
    </div>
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
        document.getElementById('results').innerHTML = `
         Running test...
         <!-- Circular spinner -->
         <svg width="24" height="24" viewBox="0 0 48 48" aria-hidden="true" style="vertical-align: middle; margin-left:8px;">
            <style>
               .spin { transform-origin: 24px 24px; animation: rotate 1s linear infinite; }
               .ring { fill: none; stroke-width: 4; stroke-linecap: round; stroke: #000;
                     stroke-dasharray: 80; stroke-dashoffset: 60; animation: dash 1s ease-in-out infinite; }
               @keyframes rotate { 100% { transform: rotate(360deg); } }
               @keyframes dash {
               0% { stroke-dashoffset: 60; stroke-opacity: 1; }
               50% { stroke-dashoffset: 20; stroke-opacity: 0.7; }
               100% { stroke-dashoffset: 60; stroke-opacity: 1; }
               }
            </style>
            <g class="spin">
               <circle class="ring" cx="24" cy="24" r="18"></circle>
            </g>
         </svg>
         `;
        fetch('<?php echo $baseUrl . "/gtmetrix-proxy.php"; ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'url=' + encodeURIComponent(url)
            })
            .then(response => response.json())
            .then(data => {
                //console.log(data); // the actual JSON content from the server
                if (data.error) {
                    document.getElementById('results').innerHTML = data.error;
                } else if (data.test_id) {
                    document.getElementById('results').innerHTML = 'Test started! Test ID: ' + data.test_id;
                    // Optionally, poll for results here
                } else {
                    //document.getElementById('results').innerHTML = JSON.stringify(data, null, 2);
                    document.getElementById("results").innerHTML = jsonToTable(data);



                    // Prepare payload for DB (adjust keys as per your API response)
                    const payload = {
                        url: data.results?.report_url || url,
                        source: 'gtmetrix',
                        strategy: 'desktop', // GTmetrix is desktop by default
                        call_date: new Date().toISOString().slice(0, 19).replace('T', ' '),
                        gtmetrix_score: data.data?.attributes?.performance_score || null,
                        gtmetrix_grade: data.data?.attributes?.gtmetrix_grade || null,
                        gtmetrix_report_url: data.data?.links?.report_url || null,
                    };

                    // Send to backend via AJAX
                    fetch('<?php echo $baseUrl . "/save_gtmetrix.php"; ?>', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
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
                document.getElementById('results').innerHTML = 'Error: ' + err;
            });
    }


    function jsonToTable(obj) {
        let table = "<table><thead><tr><th>Key</th><th>Value</th></tr></thead><tbody>";

        function buildRows(o, parentKey = "") {
            for (let key in o) {
                let value = o[key];
                let newKey = parentKey ? `${parentKey}.${key}` : key;

                if (typeof value === "object" && value !== null) {
                    buildRows(value, newKey);
                } else {
                    table += `<tr><td>${newKey}</td><td>${value}</td></tr>`;
                }
            }
        }

        buildRows(obj);
        table += "</tbody></table>";
        return table;
    }
    </script>
</body>

</html>