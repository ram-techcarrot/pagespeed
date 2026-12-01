<?php
// Replace with your GTmetrix API credentials
$email = 'webmaster@website.com';
$api_key = 'DUMMY_API_KEY';

$url = $_POST['url'] ?? 'http://localhost/kb/';

if (!$url) {
    http_response_code(400);
    echo json_encode(['error' => 'No URL provided']);
    exit;
}

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, 'https://gtmetrix.com/api/2.0/tests');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, "$api_key:");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/vnd.api+json"
]);
curl_setopt($ch, CURLOPT_POST, true);

// Test payload
$data = [
    "data" => [
        "type" => "test",
        "attributes" => [
            "url" => $url
        ]
    ]
];

curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

//curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['url' => $url]));

// Fix SSL certificate issues
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

$response = curl_exec($ch);

if ($response === false) {
    $error_msg = curl_error($ch);
    curl_close($ch);
    http_response_code(500);
    echo json_encode(['error' => 'cURL error: ' . $error_msg]);
    exit;
}

$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if ($httpcode !== 200 && $httpcode !== 202) {
    curl_close($ch);
    http_response_code($httpcode);
    echo $response;// .' Yo';
    
    $test_id = $response['data']['id'];
    //$test_id = "MmTZgQ6C";

    do {
        $ch = curl_init("https://gtmetrix.com/api/2.0/tests/$test_id");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, "$api_key:");
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);
        $state = $result["data"]["attributes"]["state"];

        echo "Current state: $state\n";

        if ($state !== "completed") {
            sleep(5); // wait before retrying
        }
    } while ($state !== "completed");

    echo "Test finished!\n";
    print_r($result);

    exit;
}

echo $response; 
curl_close($ch);
?>