<?php
header('Content-Type: application/json');
// List of URLs to retrieve scores for
$pagespeed_urls = [
'https://alsimrah.com/',
'https://www.arada.com/en/',
'https://www.aradafoundation.org/en/',
'https://www.boostjuice.ae/en/',
'https://everwell.ae/',
'https://fitcodeclub.com/',
'https://fitnglam.ae/',
'https://formative.me/',
'https://wellfit.me/en/',
'https://manbat.ae/',
'https://visitzad.com/en/',
'https://kbw-ventures.com/',
'https://www.nestcampus.com/',
'https://shajar.ae/en/',
'https://theplatformstudios.com/',
'https://ngp-solutions.com/en/',
'https://hungrywolves.me/en/',
'https://raimondi.com/en/',
'https://aradabrand.com/',
'https://baitelowal.com/en/',
'https://nest-hotel.com/',
'https://khaledbinalwaleed.com/en/',
'https://yallabikes.com/en/'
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