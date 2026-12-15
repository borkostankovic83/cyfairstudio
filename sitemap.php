<?php

declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'seo.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'pricing_store.php';

$data = loadSeoData();
$urls = [];

foreach ($data['pages'] as $pageKey => $page) {
    if (empty($page['index']) || seoIsStaging()) {
        continue;
    }
    $file = seoPublicPageFile($page);
    if ($file === null) {
        continue;
    }
    $modifiedAt = max(
        (int) filemtime($file),
        is_file(seoDataPath()) ? (int) filemtime(seoDataPath()) : 0,
        in_array($pageKey, ['home', 'pricing'], true) ? pricingModifiedAt() : 0
    );
    $urls[] = [
        'loc' => seoAbsoluteUrl((string) ($page['canonical_url'] ?: $page['path']), $data),
        'lastmod' => gmdate('Y-m-d', $modifiedAt),
    ];
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $url): ?>
  <url>
    <loc><?=seoEscape($url['loc'])?></loc>
    <lastmod><?=seoEscape($url['lastmod'])?></lastmod>
  </url>
<?php endforeach; ?>
</urlset>
