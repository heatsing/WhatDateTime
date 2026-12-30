<?php
namespace WhatDateTime;
// Both document formats point to the same clean URL and social preview.
$image = Site::DOMAIN . '/assets/whatdatetime-share.png';
$description = 'WhatDateTime date and time calculators, world clock and time zone converter.';
?>
<meta property="og:type" content="website">
<meta property="og:locale" content="en_US">
<meta property="og:site_name" content="WhatDateTime">
<meta property="og:title" content="<?= h($page['title']) ?>">
<meta property="og:description" content="<?= h($page['description']) ?>">
<meta property="og:url" content="<?= h($canonical) ?>">
<meta property="og:image" content="<?= h($image) ?>">
<meta property="og:image:secure_url" content="<?= h($image) ?>">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="<?= h($description) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= h($page['title']) ?>">
<meta name="twitter:description" content="<?= h($page['description']) ?>">
<meta name="twitter:image" content="<?= h($image) ?>">
<meta name="twitter:image:alt" content="<?= h($description) ?>">
<meta name="theme-color" content="#102b3d">
<meta name="application-name" content="WhatDateTime">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="WhatDateTime">
<link rel="apple-touch-icon" sizes="180x180" href="/icons/apple-touch-icon.png">
<link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
<link rel="manifest" href="/manifest.webmanifest">
<?php if (!$preview): ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:wght@600&amp;family=Source+Sans+3:wght@400..700&amp;display=swap">
<?php endif; ?>
