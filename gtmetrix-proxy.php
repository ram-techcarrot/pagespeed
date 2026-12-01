<?php
// Replace with your GTmetrix API credentials
$email = 'webmaster@websites.com';
$api_key = 'DUMMY_API_KEY';

header('Content-Type: application/json');

$url = $_POST['url'] ?? 'http://www.website.com/eng/';

if (!$url) {
    http_response_code(400);
    echo json_encode(['error' => 'No URL provided']);
    exit;
}

// Prepare cURL for test creation
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://gtmetrix.com/api/2.0/tests');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, "$api_key:");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/vnd.api+json"
]);
curl_setopt($ch, CURLOPT_POST, true);

$data = [
    "data" => [
        "type" => "test",
        "attributes" => [
            "url" => $url,
            "location" => "22" // Dubai, UAE location ID
        ]
    ]
];
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

$response = curl_exec($ch);
//$response = '{ "meta": { "credits_used": 1, "credits_left": 24 }, "data": { "type": "test", "attributes": { "state": "queued", "location": "1", "source": "api", "created": 1757655721, "browser": "3" }, "id": "27IkbFFC" }, "links": { "self": "https://gtmetrix.com/api/2.0/tests/27IkbFFC" } }';
if ($response === false) {
    $error_msg = curl_error($ch);
    curl_close($ch);
    http_response_code(500);
    echo json_encode(['error' => 'cURL error: ' . $error_msg]);
    exit;
}

$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
//$httpcode = 200; // Simulate success for testing
curl_close($ch);

if ($httpcode !== 200 && $httpcode !== 202) {
    http_response_code($httpcode);
    echo json_encode(['error' => 'GTmetrix API limit exceeded try again tomorrow', 'response' => $response]);
    exit;
}

// Decode response and check for errors
$response_json = json_decode($response, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    echo json_encode(['error' => 'Invalid JSON response from GTmetrix']);
    exit;
}

$test_id = $response_json['data']['id'] ?? null;
if (!$test_id) {
    http_response_code(500);
    echo json_encode(['error' => 'Test ID not found in response']);
    exit;
}

// Poll for test completion
do {
    sleep(5);
    $ch = curl_init("https://gtmetrix.com/api/2.0/tests/$test_id");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, "$api_key:");
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $test_response = curl_exec($ch);
    if ($test_response === false) {
        $error_msg = curl_error($ch);
        curl_close($ch);
        http_response_code(500);
        echo json_encode(['error' => 'cURL error: ' . $error_msg]);
        exit;
    }
    curl_close($ch);

    $test_result = json_decode($test_response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(500);
        echo json_encode(['error' => 'Invalid JSON while polling test']);
        exit;
    }

    $state = $test_result["data"]["attributes"]["state"] ?? null;
    if (!$state) {
        http_response_code(500);
        echo json_encode(['error' => 'Test state not found']);
        exit;
    }
} while ($state !== "completed");

// Get report ID
$report_id = $test_result['data']['attributes']['report'] ?? null;
if (!$report_id) {
    http_response_code(500);
    echo json_encode(['error' => 'Report ID not found']);
    exit;
}

// Fetch report
$ch = curl_init("https://gtmetrix.com/api/2.0/reports/$report_id");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, "$api_key:");
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

$report_response = curl_exec($ch);
if ($report_response === false) {
    $error_msg = curl_error($ch);
    curl_close($ch);
    http_response_code(500);
    echo json_encode(['error' => 'cURL error: ' . $error_msg]);
    exit;
}
curl_close($ch);

$report_result = json_decode($report_response, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    echo json_encode(['error' => 'Invalid JSON in report response']);
    exit;
}

// Output final report
echo json_encode($report_result);