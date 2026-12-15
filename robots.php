<?php

declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'seo.php';

header('Content-Type: text/plain; charset=utf-8');
if (seoIsStaging()) {
    echo "User-agent: *\nDisallow: /\n";
    exit;
}

$basePath = rtrim((string) (parse_url(seoBaseUrl(), PHP_URL_PATH) ?: ''), '/');
echo "User-agent: *\n";
echo "Allow: /\n";
echo 'Disallow: ' . $basePath . "/admin/\n";
echo 'Disallow: ' . $basePath . "/contact_form_handler.php\n";
echo 'Disallow: ' . $basePath . "/vendor/\n";
echo "\nSitemap: " . rtrim(seoBaseUrl(), '/') . "/sitemap.xml\n";

