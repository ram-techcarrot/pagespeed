<?php
// Unified cron endpoint: runs Google PSI (desktop+mobile) and GTmetrix for all URLs
// Outputs line-by-line status so it can be run via browser or CLI cron

error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: text/plain');

include __DIR__ . '/pagespeed_urls.php';

// Absolute endpoints (live host) so cron works without relying on HTTP_HOST
$hostBase = 'http://localhost/pagespeed';

$psiKey = 'DUMMY_API_KEY';

function http_get($url, $timeout = 120) {
	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
	$response = curl_exec($ch);
	$error = curl_errno($ch) ? curl_error($ch) : null;
	$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);
	return [$response, $error, $code];
}

function http_post_json($url, $payload, $timeout = 60) {
	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
	curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
	$response = curl_exec($ch);
	$error = curl_errno($ch) ? curl_error($ch) : null;
	$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);
	return [$response, $error, $code];
}

foreach ($pagespeed_urls as $siteUrl => $logo) {
	echo "URL: $siteUrl\n";

	// Run Google PSI for both strategies
	foreach (['desktop', 'mobile'] as $strategy) {
		$psiUrl = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?url=' . urlencode($siteUrl) . '&key=' . $psiKey . '&strategy=' . $strategy;
		echo " PSI $strategy: fetching...\n";
		list($psiResponse, $psiErr, $psiCode) = http_get($psiUrl, 180);
		if ($psiErr || $psiCode !== 200) {
			echo "  PSI error ($psiCode): " . ($psiErr ?: 'HTTP error') . "\n";
			continue;
		}
		$data = json_decode($psiResponse, true);
		$audits = $data['lighthouseResult']['audits'] ?? [];
		$score = $data['lighthouseResult']['categories']['performance']['score'] ?? null;
		$payload = [
			'url' => $siteUrl,
			'source' => 'lighthouse',
			'strategy' => $strategy,
			'call_date' => date('Y-m-d H:i:s'),
			'fcp_score' => $audits['first-contentful-paint']['score'] ?? null,
			'fcp_value' => $audits['first-contentful-paint']['numericValue'] ?? null,
			'si_score' => $audits['speed-index']['score'] ?? null,
			'si_value' => $audits['speed-index']['numericValue'] ?? null,
			'lcp_score' => $audits['largest-contentful-paint']['score'] ?? null,
			'lcp_value' => $audits['largest-contentful-paint']['numericValue'] ?? null,
			'tbt_score' => $audits['total-blocking-time']['score'] ?? null,
			'tbt_value' => $audits['total-blocking-time']['numericValue'] ?? null,
			'cls_score' => $audits['cumulative-layout-shift']['score'] ?? null,
			'cls_value' => $audits['cumulative-layout-shift']['numericValue'] ?? null,
			'tti_score' => $audits['interactive']['score'] ?? null,
			'tti_value' => $audits['interactive']['numericValue'] ?? null,
			'final_score' => is_numeric($score) ? round($score * 100) : null
		];
		echo "  PSI $strategy: saving...\n";
		list($saveRes, $saveErr, $saveCode) = http_post_json($hostBase . '/save_pagespeed.php', $payload);
		echo "   -> save HTTP $saveCode " . ($saveErr ? ("err: $saveErr") : '') . "\n";
		sleep(3);
	}

	// Run GTmetrix via proxy, then save
	echo " GTmetrix: fetching...\n";
	$ch = curl_init($hostBase . '/gtmetrix-proxy.php');
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
	curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['url' => $siteUrl]));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_TIMEOUT, 300);
	$gtResponse = curl_exec($ch);
	$gtErr = curl_errno($ch) ? curl_error($ch) : null;
	$gtCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);
	if ($gtErr || $gtCode !== 200) {
		echo "  GTmetrix error ($gtCode): " . ($gtErr ?: 'HTTP error') . "\n";
		continue;
	}
	$report = json_decode($gtResponse, true);
	$payload = [
		'url' => $report['results']['report_url'] ?? $siteUrl,
		'source' => 'gtmetrix',
		'strategy' => 'desktop',
		'call_date' => date('Y-m-d H:i:s'),
		'gtmetrix_score' => $report['data']['attributes']['performance_score'] ?? null,
		'gtmetrix_grade' => $report['data']['attributes']['gtmetrix_grade'] ?? null,
		'gtmetrix_report_url' => $report['data']['links']['report_url'] ?? ($report['results']['report_url'] ?? null),
	];
		echo "  GTmetrix: saving...\n";
	list($saveRes, $saveErr, $saveCode) = http_post_json($hostBase . '/save_gtmetrix.php', $payload);
	echo "   -> save HTTP $saveCode " . ($saveErr ? ("err: $saveErr") : '') . "\n";
	sleep(3);

	// Small delay between sites to avoid rate limits
	sleep(5);
}

echo "Done.";
?>


