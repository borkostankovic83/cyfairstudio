<?php

declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'seo.php';
http_response_code(404);
header('X-Robots-Tag: noindex, nofollow');
$seoPage = seoPageMetadata('home', [
    'title' => 'Page Not Found | CyFair Web Studio',
    'description' => 'The requested page could not be found.',
    'canonical_url' => seoAbsoluteUrl('/404.php'),
    'index' => false,
]);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php renderSeoHead('home', [
        'title' => $seoPage['title'],
        'description' => $seoPage['description'],
        'canonical_url' => $seoPage['canonical_url'],
        'index' => false,
    ]); ?>
    <link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?=filemtime(__DIR__ . '/assets/css/style.css')?>">
</head>
<body>
    <main class="container section not-found-page">
        <p class="section-label"><span>404 / PAGE NOT FOUND</span></p>
        <h1>This page took a wrong turn.</h1>
        <p>The address may have changed, or the page may no longer exist.</p>
        <a class="button button-dark" href="index.php">Back to the homepage <span aria-hidden="true">↗</span></a>
    </main>
</body>
</html>
