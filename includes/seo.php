<?php

declare(strict_types=1);

function seoDataPath(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'seo.json';
}

function seoLoadRuntimeConfig(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;
    $root = dirname(__DIR__);
    foreach ([$root . DIRECTORY_SEPARATOR . 'cyfairstudio_config.php', dirname($root) . DIRECTORY_SEPARATOR . 'cyfairstudio_config.php'] as $path) {
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
}

function seoDefaults(): array
{
    return [
        'settings' => [
            'site_name' => 'CyFair Web Studio',
            'base_url' => '',
            'default_og_image' => 'assets/images/cyfair-social-card.jpg',
            'search_console_verification' => '',
            'ga4_measurement_id' => '',
            'analytics_enabled' => false,
        ],
        'pages' => [
            'home' => [
                'path' => '/',
                'file' => 'index.php',
                'title' => 'CyFair Web Studio | PHP Websites for Small Businesses',
                'description' => 'CyFair Web Studio builds clear, mobile-friendly PHP websites for small businesses and local service companies, with personal support from first idea to launch.',
                'canonical_url' => '',
                'index' => true,
                'og_title' => '',
                'og_description' => '',
                'og_image' => '',
            ],
            'pricing' => [
                'path' => '/pricing.php',
                'file' => 'pricing.php',
                'title' => 'Website Pricing and Packages | CyFair Web Studio',
                'description' => 'Explore clear starting prices for one-page, local business, and custom PHP websites, with optional ongoing website care.',
                'canonical_url' => '',
                'index' => true,
                'og_title' => '',
                'og_description' => '',
                'og_image' => '',
            ],
        ],
    ];
}

function loadSeoData(): array
{
    $defaults = seoDefaults();
    $contents = is_file(seoDataPath()) ? file_get_contents(seoDataPath()) : false;
    $saved = $contents === false ? null : json_decode($contents, true);
    if (!is_array($saved)) {
        if ($contents !== false) {
            error_log('Invalid SEO data at ' . seoDataPath());
        }
        return $defaults;
    }

    $savedSettings = is_array($saved['settings'] ?? null) ? $saved['settings'] : [];
    $settings = array_merge($defaults['settings'], $savedSettings);
    $pages = $defaults['pages'];
    if (is_array($saved['pages'] ?? null)) {
        foreach ($saved['pages'] as $key => $savedPage) {
            if (!is_string($key) || !is_array($savedPage)) {
                continue;
            }
            $basePage = $pages[$key] ?? [
                'path' => '',
                'file' => '',
                'title' => '',
                'description' => '',
                'canonical_url' => '',
                'index' => true,
                'og_title' => '',
                'og_description' => '',
                'og_image' => '',
            ];
            $pages[$key] = array_merge($basePage, $savedPage);
        }
    }

    return ['settings' => $settings, 'pages' => $pages];
}

function saveSeoData(array $data): void
{
    $directory = dirname(seoDataPath());
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create the SEO data directory.');
    }

    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $temporaryPath = tempnam($directory, 'seo-');
    if ($temporaryPath === false || file_put_contents($temporaryPath, $json . PHP_EOL, LOCK_EX) === false) {
        throw new RuntimeException('Could not write SEO settings.');
    }
    if (!rename($temporaryPath, seoDataPath())) {
        if (!copy($temporaryPath, seoDataPath())) {
            @unlink($temporaryPath);
            throw new RuntimeException('Could not replace SEO settings.');
        }
        @unlink($temporaryPath);
    }
}

function seoNormalizeBaseUrl(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }
    $parts = parse_url($url);
    if ($parts === false || empty($parts['host'])) {
        return '';
    }
    $host = strtolower((string) $parts['host']);
    $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    $path = isset($parts['path']) ? rtrim((string) $parts['path'], '/') : '';

    return 'https://' . $host . $port . $path;
}

function seoBaseUrl(?array $data = null): string
{
    seoLoadRuntimeConfig();
    $data ??= loadSeoData();
    $configuredUrl = seoExplicitBaseUrl($data);
    if ($configuredUrl !== '') {
        return $configuredUrl;
    }

    $host = trim((string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? ''));
    $host = explode(',', $host)[0];
    if ($host === '') {
        return 'https://example.com';
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $directory = str_replace('\\', '/', dirname($scriptName));
    $directory = rtrim($directory, '/.');
    if ($directory === '/' || $directory === '.') {
        $directory = '';
    }
    if (str_ends_with($directory, '/admin')) {
        $directory = substr($directory, 0, -6);
    }

    return seoNormalizeBaseUrl('https://' . $host . $directory);
}

function seoExplicitBaseUrl(array $data): string
{
    seoLoadRuntimeConfig();
    $environmentUrl = getenv('SEO_SITE_URL');
    if (is_string($environmentUrl) && $environmentUrl !== '') {
        return seoNormalizeBaseUrl($environmentUrl);
    }
    if (defined('SEO_SITE_URL') && SEO_SITE_URL !== '') {
        return seoNormalizeBaseUrl((string) SEO_SITE_URL);
    }

    return seoNormalizeBaseUrl((string) $data['settings']['base_url']);
}

function seoAbsoluteUrl(string $path, ?array $data = null): string
{
    if (preg_match('#^https://#i', $path)) {
        return $path;
    }
    return rtrim(seoBaseUrl($data), '/') . '/' . ltrim($path, '/');
}

function seoPageMetadata(string $pageKey, array $overrides = []): array
{
    $data = loadSeoData();
    $defaults = seoDefaults()['pages'][$pageKey] ?? [
        'path' => '/',
        'title' => $data['settings']['site_name'],
        'description' => 'Professional website design and PHP development for small businesses.',
        'canonical_url' => '',
        'index' => true,
        'og_title' => '',
        'og_description' => '',
        'og_image' => '',
    ];
    $page = array_merge($defaults, $data['pages'][$pageKey] ?? [], $overrides);
    $page['title'] = trim((string) $page['title']);
    $page['description'] = trim((string) $page['description']);
    $page['og_title'] = trim((string) ($page['og_title'] ?: $page['title']));
    $page['og_description'] = trim((string) ($page['og_description'] ?: $page['description']));
    $page['canonical_url'] = trim((string) ($page['canonical_url'] ?: seoAbsoluteUrl((string) $page['path'], $data)));
    $page['canonical_url'] = seoAbsoluteUrl((string) $page['canonical_url'], $data);
    $page['og_image'] = trim((string) ($page['og_image'] ?: $data['settings']['default_og_image']));
    $page['og_image'] = seoAbsoluteUrl($page['og_image'], $data);
    $page['site_name'] = (string) $data['settings']['site_name'];
    $page['_data'] = $data;

    return $page;
}

function seoEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function seoIsStaging(): bool
{
    seoLoadRuntimeConfig();
    $environment = strtolower((string) (getenv('SEO_ENVIRONMENT') ?: (defined('SEO_ENVIRONMENT') ? SEO_ENVIRONMENT : '')));
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $hostname = strtolower((string) (parse_url('http://' . $host, PHP_URL_HOST) ?: $host));
    return in_array($environment, ['staging', 'development', 'local'], true)
        || $hostname === 'localhost'
        || str_starts_with($hostname, '127.')
        || str_ends_with($hostname, '.local')
        || str_contains($hostname, 'staging.');
}

function seoRobotsDirective(array $page): string
{
    return !empty($page['index']) && !seoIsStaging()
        ? 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1'
        : 'noindex,nofollow';
}

function seoJson(array $value): string
{
    return (string) json_encode(
        $value,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
}

function seoStructuredData(string $pageKey, array $page): array
{
    $baseUrl = seoBaseUrl($page['_data']);
    $siteName = $page['site_name'];
    $organization = [
        '@type' => ['Organization', 'ProfessionalService'],
        '@id' => $baseUrl . '/#organization',
        'name' => $siteName,
        'url' => $baseUrl . '/',
        'logo' => seoAbsoluteUrl('assets/images/cyfairstudio-logo-web.png', $page['_data']),
        'description' => 'A solo web studio providing website design and PHP development for small businesses.',
    ];
    $schemas = [
        $organization,
        [
            '@type' => 'WebSite',
            '@id' => $baseUrl . '/#website',
            'url' => $baseUrl . '/',
            'name' => $siteName,
            'inLanguage' => 'en',
        ],
        [
            '@type' => 'WebPage',
            '@id' => rtrim($page['canonical_url'], '/') . '/#webpage',
            'url' => $page['canonical_url'],
            'name' => $page['title'],
            'description' => $page['description'],
            'isPartOf' => ['@id' => $baseUrl . '/#website'],
            'about' => ['@id' => $baseUrl . '/#organization'],
            'inLanguage' => 'en',
        ],
    ];

    if ($pageKey === 'pricing') {
        $schemas[] = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $baseUrl . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Pricing', 'item' => $page['canonical_url']],
            ],
        ];
        $pricingPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'pricing_store.php';
        if (is_file($pricingPath)) {
            require_once $pricingPath;
            $pricing = loadPricing();
            foreach ($pricing['plans'] as $plan) {
                $schemas[] = [
                    '@type' => 'Service',
                    'name' => (string) $plan['name'],
                    'description' => (string) $plan['description'],
                    'provider' => ['@id' => $baseUrl . '/#organization'],
                    'url' => $page['canonical_url'],
                ];
            }
        }
    }

    return [['@context' => 'https://schema.org', '@graph' => $schemas]];
}

function renderSeoHead(string $pageKey, array $overrides = []): void
{
    $page = seoPageMetadata($pageKey, $overrides);
    $data = $page['_data'];
    echo '<meta name="description" content="' . seoEscape($page['description']) . '">' . PHP_EOL;
    echo '<meta name="robots" content="' . seoEscape(seoRobotsDirective($page)) . '">' . PHP_EOL;
    echo '<link rel="canonical" href="' . seoEscape($page['canonical_url']) . '">' . PHP_EOL;
    echo '<title>' . seoEscape($page['title']) . '</title>' . PHP_EOL;
    echo '<meta property="og:type" content="website">' . PHP_EOL;
    echo '<meta property="og:site_name" content="' . seoEscape($page['site_name']) . '">' . PHP_EOL;
    echo '<meta property="og:title" content="' . seoEscape($page['og_title']) . '">' . PHP_EOL;
    echo '<meta property="og:description" content="' . seoEscape($page['og_description']) . '">' . PHP_EOL;
    echo '<meta property="og:url" content="' . seoEscape($page['canonical_url']) . '">' . PHP_EOL;
    echo '<meta property="og:image" content="' . seoEscape($page['og_image']) . '">' . PHP_EOL;
    echo '<meta name="twitter:card" content="summary_large_image">' . PHP_EOL;
    echo '<meta name="twitter:title" content="' . seoEscape($page['og_title']) . '">' . PHP_EOL;
    echo '<meta name="twitter:description" content="' . seoEscape($page['og_description']) . '">' . PHP_EOL;
    echo '<meta name="twitter:image" content="' . seoEscape($page['og_image']) . '">' . PHP_EOL;

    $verification = trim((string) $data['settings']['search_console_verification']);
    if ($verification !== '') {
        echo '<meta name="google-site-verification" content="' . seoEscape($verification) . '">' . PHP_EOL;
    }
    foreach (seoStructuredData($pageKey, $page) as $schema) {
        echo '<script type="application/ld+json">' . seoJson($schema) . '</script>' . PHP_EOL;
    }
}

function renderAnalytics(): void
{
    $data = loadSeoData();
    $measurementId = trim((string) (getenv('GA4_MEASUREMENT_ID') ?: $data['settings']['ga4_measurement_id']));
    $enabled = filter_var(getenv('SEO_ANALYTICS_ENABLED') ?: $data['settings']['analytics_enabled'], FILTER_VALIDATE_BOOL);
    if (!$enabled || !preg_match('/^G-[A-Z0-9]+$/', $measurementId) || seoIsStaging()) {
        return;
    }
    echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . rawurlencode($measurementId) . '"></script>' . PHP_EOL;
    echo '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config",' . seoJson($measurementId) . ',{anonymize_ip:true});</script>' . PHP_EOL;
}

function seoEnforceCanonicalRequest(string $pageKey): void
{
    if (seoIsStaging() || headers_sent()) {
        return;
    }
    $page = seoPageMetadata($pageKey);
    $canonical = parse_url($page['canonical_url']);
    if (!$canonical || empty($canonical['host'])) {
        return;
    }
    $host = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? ''));
    $host = explode(',', $host)[0];
    $scheme = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')));
    $canonicalPath = (string) ($canonical['path'] ?? '/');
    $currentPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/');
    $explicitBase = seoExplicitBaseUrl($page['_data']);
    if ($explicitBase === '') {
        return;
    }
    $canonicalOrigin = strtolower((string) $canonical['host']) . (isset($canonical['port']) ? ':' . $canonical['port'] : '');
    if ($scheme !== 'https' || strtolower($host) !== $canonicalOrigin || ($pageKey === 'home' && basename($currentPath) === 'index.php')) {
        header('Location: ' . $page['canonical_url'], true, 301);
        exit;
    }
}

function validateSeoInput(array $input, array $existing): array
{
    $settings = $existing['settings'];
    $settings['site_name'] = trim((string) ($input['site_name'] ?? ''));
    $settings['base_url'] = trim((string) ($input['base_url'] ?? ''));
    $settings['search_console_verification'] = trim((string) ($input['search_console_verification'] ?? ''));
    $settings['ga4_measurement_id'] = strtoupper(trim((string) ($input['ga4_measurement_id'] ?? '')));
    $settings['analytics_enabled'] = isset($input['analytics_enabled']);
    if ($settings['site_name'] === '' || strlen($settings['site_name']) > 100) {
        throw new InvalidArgumentException('Site name must be between 1 and 100 characters.');
    }
    if ($settings['base_url'] !== '' && seoNormalizeBaseUrl($settings['base_url']) === '') {
        throw new InvalidArgumentException('Enter a valid production website URL.');
    }
    $settings['base_url'] = $settings['base_url'] !== '' ? seoNormalizeBaseUrl($settings['base_url']) : '';
    if ($settings['ga4_measurement_id'] !== '' && !preg_match('/^G-[A-Z0-9]+$/', $settings['ga4_measurement_id'])) {
        throw new InvalidArgumentException('GA4 IDs must use the format G-XXXXXXXXXX.');
    }

    $pageKey = trim((string) ($input['page_key'] ?? ''));
    if (!isset($existing['pages'][$pageKey])) {
        throw new InvalidArgumentException('Choose a valid page to edit.');
    }
    $page = $existing['pages'][$pageKey];
    $page['title'] = trim((string) ($input['title'] ?? ''));
    $page['description'] = trim((string) ($input['description'] ?? ''));
    $page['canonical_url'] = trim((string) ($input['canonical_url'] ?? ''));
    $page['index'] = (($input['index'] ?? 'index') === 'index');
    $page['og_title'] = trim((string) ($input['og_title'] ?? ''));
    $page['og_description'] = trim((string) ($input['og_description'] ?? ''));
    $page['og_image'] = trim((string) ($input['og_image'] ?? ''));

    if ($page['title'] === '' || strlen($page['title']) > 70) {
        throw new InvalidArgumentException('SEO title must be between 1 and 70 characters.');
    }
    if ($page['description'] === '' || strlen($page['description']) > 180) {
        throw new InvalidArgumentException('Meta description must be between 1 and 180 characters.');
    }
    if ($page['canonical_url'] !== '') {
        $normalizedCanonical = seoNormalizeBaseUrl($page['canonical_url']);
        if ($normalizedCanonical === '') {
            throw new InvalidArgumentException('Canonical URL must be a valid absolute URL.');
        }
        $page['canonical_url'] = $normalizedCanonical;
    }
    if ($page['og_title'] !== '' && strlen($page['og_title']) > 95) {
        throw new InvalidArgumentException('Open Graph title must be 95 characters or fewer.');
    }
    if ($page['og_description'] !== '' && strlen($page['og_description']) > 200) {
        throw new InvalidArgumentException('Open Graph description must be 200 characters or fewer.');
    }
    if ($page['og_image'] !== '' && !preg_match('#^(?:https://|assets/)#', $page['og_image'])) {
        throw new InvalidArgumentException('Open Graph image must be an HTTPS URL or a path inside assets/.');
    }
    $existing['settings'] = $settings;
    $existing['pages'][$pageKey] = $page;

    return $existing;
}

function seoDuplicateWarnings(array $data, string $exceptKey = ''): array
{
    $warnings = [];
    $fields = ['title', 'description'];
    foreach ($fields as $field) {
        $seen = [];
        foreach ($data['pages'] as $key => $page) {
            $value = strtolower(trim((string) ($page[$field] ?? '')));
            if ($value === '') {
                continue;
            }
            if (isset($seen[$value]) && $key !== $exceptKey) {
                $warnings[] = ucfirst($field) . ' is duplicated on "' . $seen[$value] . '" and "' . $key . '".';
            } else {
                $seen[$value] = $key;
            }
        }
    }
    return $warnings;
}

function seoPublicPageFile(array $page): ?string
{
    $relativeFile = str_replace('\\', '/', trim((string) ($page['file'] ?? '')));
    if ($relativeFile === '' || str_starts_with($relativeFile, '/') || str_contains($relativeFile, '..')) {
        return null;
    }
    $candidate = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeFile);
    $realPath = realpath($candidate);
    $root = realpath(dirname(__DIR__));
    if ($realPath === false || $root === false || !str_starts_with($realPath, $root . DIRECTORY_SEPARATOR) || !is_file($realPath)) {
        return null;
    }
    return $realPath;
}

