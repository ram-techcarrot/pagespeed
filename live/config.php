<?php
header('Content-Type: application/json');
// List of URLs to retrieve scores for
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
echo json_encode($pagespeed_urls);
?>
<script>
fetch('config.php')
  .then(res => res.json())
  .then(urlsToTest => {
    // Use urlsToTest for further processing
  });
</script>