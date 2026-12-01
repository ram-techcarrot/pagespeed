<?php
// Build drop report and send via email if there are any websites to report

include __DIR__ . '/../db-config.php';
include __DIR__ . '/../pagespeed_urls.php';
include __DIR__ . '/sendgrid-config.php';
include __DIR__ . '/drop_report_util.php';
// Load Composer autoloader for PHPMailer and other dependencies
require_once __DIR__ . '/../vendor/autoload.php';

// Inputs
$dropThreshold = normalize_threshold($_GET['threshold'] ?? null);

// Multiple recipient addresses - add or remove as needed
$recipients = [
    'a@example.com',
    // Add more email addresses here:
    // 'example1@domain.com',
    // 'example2@domain.com',
];
$subject    = 'PageSpeed Drop Report';

// Compute data via shared utility
$allData = get_drop_report_data($mysqli, $pagespeed_urls, $dropThreshold);
$mysqli->close();

// Determine if there is anything to send
$hasAny = false;
foreach ($allData as $section => $rows) {
    if (!empty($rows)) { $hasAny = true; break; }
}

if (!$hasAny) {
    header('Content-Type: application/json');
    echo json_encode(['sent' => false, 'reason' => 'No websites met the drop threshold', 'threshold' => $dropThreshold]);
    exit;
}

// Build HTML email
$html = '<html><body style="font-family:Arial,sans-serif;">';
$html .= '<h2>Score Drops (>=' . htmlspecialchars((string)$dropThreshold) . '%)</h2>';

foreach ($allData as $sectionName => $rows) {
    if (empty($rows)) { continue; }
    $html .= '<h3 style="margin-top:24px;">' . htmlspecialchars($sectionName) . '</h3>';
    $html .= '<table cellpadding="6" cellspacing="0" border="1" style="border-collapse:collapse;min-width:600px;">';
    $html .= '<thead><tr>' .
             '<th align="left">Website</th>' .
             '<th align="center">7-day Avg</th>' .
             '<th align="center">Latest</th>' .
             '<th align="center">Drop %</th>' .
             '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr>' .
                 '<td><a href="' . htmlspecialchars($row['url']) . '">' . htmlspecialchars($row['url']) . '</a></td>' .
                 '<td align="center">' . ($row['avg7']!==null ? (int)$row['avg7'] : 'N/A') . '</td>' .
                 '<td align="center">' . ($row['current']!==null ? (int)$row['current'] : 'N/A') . '</td>' .
                 '<td align="center" style="color:#b91c1c;font-weight:600;">-' . number_format((float)$row['dropPct'], 1) . '%</td>' .
                 '</tr>';
    }
    $html .= '</tbody></table>';
}

$html .= '</body></html>';

// If no recipients given, output preview instead of sending
if (empty($recipients)) {
    header('Content-Type: text/html; charset=UTF-8');
    echo $html;
    exit;
}

// Send email using PHPMailer if available, otherwise fallback to mail()
$sent = false;
$error = '';
$usedMethod = '';

// Prefer SendGrid Web API if enabled
if (EMAIL_ENABLED && defined('SENDGRID_USE_API') && SENDGRID_USE_API) {
    $apiUrl = 'https://api.sendgrid.com/v3/mail/send';
    $payload = [
        'from' => [
            'email' => SENDGRID_FROM_EMAIL,
            'name' => SENDGRID_FROM_NAME
        ],
        'personalizations' => [
            [
                'to' => array_map(function ($r) { return ['email' => $r]; }, $recipients),
                'subject' => $subject
            ]
        ],
        'content' => [
            [
                'type' => 'text/html',
                'value' => $html
            ]
        ]
    ];
    if (defined('SENDGRID_REPLY_TO_EMAIL') && SENDGRID_REPLY_TO_EMAIL) {
        $payload['reply_to'] = ['email' => SENDGRID_REPLY_TO_EMAIL];
    }

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $apiUrl,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . SENDGRID_PASSWORD,
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20
    ]);
    $responseBody = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlErr) {
        $sent = false;
        $error = 'SendGrid API curl error: ' . $curlErr;
    } else if ($httpStatus >= 200 && $httpStatus < 300) {
        $sent = true;
    } else {
        $sent = false;
        $error = 'SendGrid API HTTP ' . $httpStatus . ' response: ' . $responseBody;
    }
    $usedMethod = 'SendGrid API';
} else if (class_exists('PHPMailer\\PHPMailer\\PHPMailer') && EMAIL_ENABLED) {
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);

        // Enable SMTP debugging if configured
        if (EMAIL_DEBUG) {
            $mail->SMTPDebug = PHPMailer\PHPMailer\SMTP::DEBUG_SERVER;
        }

        // SendGrid SMTP Configuration
        $mail->isSMTP();
        $mail->Host = SENDGRID_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SENDGRID_USERNAME;
        $mail->Password = SENDGRID_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SENDGRID_PORT;

        // Set sender and recipients
        $mail->setFrom(SENDGRID_FROM_EMAIL, SENDGRID_FROM_NAME);
        foreach ($recipients as $recipient) {
            $mail->addAddress($recipient);
        }
        if (defined('SENDGRID_REPLY_TO_EMAIL') && SENDGRID_REPLY_TO_EMAIL) {
            $mail->addReplyTo(SENDGRID_REPLY_TO_EMAIL);
        }

        // Email content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;

        $sent = $mail->send();
        $usedMethod = 'PHPMailer (SMTP)';
    } catch (Exception $e) {
        $error = 'PHPMailer error: ' . $e->getMessage();
    }
} else if (!EMAIL_ENABLED) {
    $error = 'Email sending is disabled in configuration';
} else {
    // Fallback to mail() function
    $headers = "MIME-Version: 1.0\r\n" .
               "Content-type:text/html;charset=UTF-8\r\n" .
               "From: noreply@arada-pagespeed.local\r\n";
    
    // Send to each recipient individually using mail() function
    $sent = true;
    $to_string = implode(', ', $recipients);
    foreach ($recipients as $recipient) {
        if (!@mail($recipient, $subject, $html, $headers)) {
            $sent = false;
            $error = 'mail() function failed for recipient: ' . $recipient . ' - check server mail configuration';
            break;
        }
    }
    $usedMethod = 'mail()';
}

header('Content-Type: application/json');
echo json_encode([
    'sent' => (bool)$sent, 
    //'to' => $recipients, 
    'recipients_count' => count($recipients),
    'threshold' => $dropThreshold,
    'error' => $error,
    'mail_method' => !EMAIL_ENABLED ? 'disabled' : ($usedMethod ?: (class_exists('PHPMailer\\PHPMailer\\PHPMailer') ? 'PHPMailer (SMTP)' : 'mail()')),
    //'sendgrid_configured' => defined('SENDGRID_PASSWORD') && SENDGRID_PASSWORD !== 'YOUR_SENDGRID_API_KEY_HERE',
    //'using_api' => defined('SENDGRID_USE_API') ? (bool)SENDGRID_USE_API : false
]);