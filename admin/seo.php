<?php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'navbar.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'seo.php';

$data = loadSeoData();
$pageKey = trim((string) ($_GET['page'] ?? 'home'));
if (!isset($data['pages'][$pageKey])) {
    $pageKey = 'home';
}
$errors = [];
$success = false;

if (!isset($_SESSION['seo_csrf'])) {
    $_SESSION['seo_csrf'] = bin2hex(random_bytes(32));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['seo_csrf'], $token)) {
        $errors[] = 'Your session expired. Refresh the page and try again.';
    } else {
        try {
            $data = validateSeoInput($_POST, $data);
            saveSeoData($data);
            $success = true;
            $_SESSION['seo_csrf'] = bin2hex(random_bytes(32));
        } catch (InvalidArgumentException $exception) {
            $errors[] = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('SEO save error: ' . $exception->getMessage());
            $errors[] = 'SEO settings could not be saved. Check that the data directory is writable.';
        }
    }
}

$page = $data['pages'][$pageKey];
$effectiveMetadata = seoPageMetadata($pageKey);
$warnings = seoDuplicateWarnings($data);
$warnings[] = seoExplicitBaseUrl($data) === ''
    ? 'Set the production site URL before launch so canonical URLs and sitemap links are stable.'
    : '';
$warnings[] = strlen((string) $page['title']) < 30 ? 'The SEO title is shorter than the recommended 30 characters.' : '';
$warnings[] = strlen((string) $page['description']) < 100 ? 'The meta description is shorter than the recommended 100 characters.' : '';
$warnings = array_values(array_filter($warnings));
?>
<main class="container section seo-admin-page">
    <div class="invoice-toolbar">
        <div>
            <p class="section-label">SEARCH &amp; SHARING</p>
            <h1>SEO settings</h1>
            <p class="admin-pricing-intro">Manage search metadata, social previews, canonical URLs, and Google integrations.</p>
        </div>
        <a class="button invoice-secondary-action" href="../sitemap.xml" target="_blank" rel="noopener">Open sitemap ↗</a>
    </div>

    <nav class="seo-page-tabs" aria-label="SEO pages">
        <?php foreach ($data['pages'] as $key => $metadata): ?>
            <a href="?page=<?=urlencode($key)?>" class="<?=$key === $pageKey ? 'is-active' : ''?>"><?=htmlspecialchars($metadata['path'] === '/' ? 'Homepage' : ucfirst($key), ENT_QUOTES, 'UTF-8')?></a>
        <?php endforeach; ?>
    </nav>

    <?php foreach ($errors as $error): ?>
        <p class="admin-message admin-message-error"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <p class="admin-message admin-message-success">SEO settings saved successfully.</p>
    <?php endif; ?>
    <?php foreach ($warnings as $warning): ?>
        <p class="seo-warning"><strong>Check:</strong> <?=htmlspecialchars($warning, ENT_QUOTES, 'UTF-8')?></p>
    <?php endforeach; ?>

    <form method="post" class="seo-admin-form">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['seo_csrf'], ENT_QUOTES, 'UTF-8')?>">
        <input type="hidden" name="page_key" value="<?=htmlspecialchars($pageKey, ENT_QUOTES, 'UTF-8')?>">

        <section class="seo-admin-card seo-admin-wide">
            <div class="seo-card-heading"><div><p class="section-label">SITE-WIDE</p><h2>Production and Google settings</h2></div></div>
            <div class="seo-form-grid">
                <div class="span-two">
                    <label for="site-name">Site name</label>
                    <input id="site-name" name="site_name" maxlength="100" value="<?=htmlspecialchars((string) $data['settings']['site_name'], ENT_QUOTES, 'UTF-8')?>" required>
                </div>
                <div>
                    <label for="base-url">Production site URL</label>
                    <input id="base-url" name="base_url" type="url" placeholder="https://www.yourdomain.com" value="<?=htmlspecialchars((string) $data['settings']['base_url'], ENT_QUOTES, 'UTF-8')?>">
                    <small>Use the preferred HTTPS domain, including a subfolder if needed.</small>
                </div>
                <div>
                    <label for="search-verification">Search Console verification token</label>
                    <input id="search-verification" name="search_console_verification" maxlength="255" value="<?=htmlspecialchars((string) $data['settings']['search_console_verification'], ENT_QUOTES, 'UTF-8')?>">
                </div>
                <div>
                    <label for="ga4-id">GA4 Measurement ID</label>
                    <input id="ga4-id" name="ga4_measurement_id" maxlength="30" placeholder="G-XXXXXXXXXX" value="<?=htmlspecialchars((string) $data['settings']['ga4_measurement_id'], ENT_QUOTES, 'UTF-8')?>">
                </div>
                <div class="seo-checkbox">
                    <input id="analytics-enabled" name="analytics_enabled" type="checkbox" value="1" <?=!empty($data['settings']['analytics_enabled']) ? 'checked' : ''?>>
                    <label for="analytics-enabled">Enable GA4 after your consent requirement is configured</label>
                </div>
            </div>
        </section>

        <section class="seo-admin-card">
            <div class="seo-card-heading"><div><p class="section-label">SEARCH RESULT</p><h2><?=htmlspecialchars($pageKey === 'home' ? 'Homepage metadata' : ucfirst($pageKey) . ' metadata', ENT_QUOTES, 'UTF-8')?></h2></div></div>
            <small class="seo-page-path">Page: <?=htmlspecialchars((string) $page['path'], ENT_QUOTES, 'UTF-8')?></small>
            <label for="seo-title">SEO title <span data-count-for="seo-title"></span></label>
            <input id="seo-title" name="title" maxlength="70" data-recommended-min="30" data-recommended-max="60" value="<?=htmlspecialchars((string) $page['title'], ENT_QUOTES, 'UTF-8')?>" required>

            <label for="seo-description">Meta description <span data-count-for="seo-description"></span></label>
            <textarea id="seo-description" name="description" rows="4" maxlength="180" data-recommended-min="120" data-recommended-max="160" required><?=htmlspecialchars((string) $page['description'], ENT_QUOTES, 'UTF-8')?></textarea>

            <label for="canonical-url">Canonical URL</label>
            <input id="canonical-url" name="canonical_url" type="url" placeholder="<?=htmlspecialchars($effectiveMetadata['canonical_url'], ENT_QUOTES, 'UTF-8')?>" value="<?=htmlspecialchars((string) $page['canonical_url'], ENT_QUOTES, 'UTF-8')?>">
            <small>Leave blank to generate it from the page path and production URL.</small>

            <fieldset class="seo-index-options">
                <legend>Search engine visibility</legend>
                <label><input type="radio" name="index" value="index" <?=!empty($page['index']) ? 'checked' : ''?>> Index and follow</label>
                <label><input type="radio" name="index" value="noindex" <?=empty($page['index']) ? 'checked' : ''?>> Noindex and nofollow</label>
            </fieldset>
        </section>

        <section class="seo-admin-card">
            <div class="seo-card-heading"><div><p class="section-label">SOCIAL SHARING</p><h2>Open Graph preview</h2></div></div>
            <label for="og-title">Open Graph title <span data-count-for="og-title"></span></label>
            <input id="og-title" name="og_title" maxlength="95" placeholder="Uses SEO title when blank" value="<?=htmlspecialchars((string) $page['og_title'], ENT_QUOTES, 'UTF-8')?>">

            <label for="og-description">Open Graph description <span data-count-for="og-description"></span></label>
            <textarea id="og-description" name="og_description" rows="4" maxlength="200" placeholder="Uses meta description when blank"><?=htmlspecialchars((string) $page['og_description'], ENT_QUOTES, 'UTF-8')?></textarea>

            <label for="og-image">Open Graph image</label>
            <input id="og-image" name="og_image" placeholder="assets/images/cyfair-social-card.jpg" value="<?=htmlspecialchars((string) $page['og_image'], ENT_QUOTES, 'UTF-8')?>">
            <small>Use an HTTPS image URL or a public path starting with assets/.</small>
        </section>

        <aside class="seo-search-preview seo-admin-wide">
            <p class="section-label">GOOGLE SEARCH PREVIEW</p>
            <div class="seo-preview-url"><?=htmlspecialchars(preg_replace('#^https?://#', '', $effectiveMetadata['canonical_url']), ENT_QUOTES, 'UTF-8')?></div>
            <div class="seo-preview-title" data-preview-title><?=htmlspecialchars((string) $page['title'], ENT_QUOTES, 'UTF-8')?></div>
            <div class="seo-preview-description" data-preview-description><?=htmlspecialchars((string) $page['description'], ENT_QUOTES, 'UTF-8')?></div>
            <small>Preview width is approximate and actual Google snippets may vary.</small>
        </aside>

        <button class="button button-dark" type="submit">Save SEO settings</button>
    </form>
</main>
<script>
    document.querySelectorAll('[data-count-for]').forEach((counter) => {
        const input = document.getElementById(counter.dataset.countFor);
        const update = () => {
            const count = input.value.length;
            const min = Number(input.dataset.recommendedMin || 0);
            const max = Number(input.dataset.recommendedMax || input.maxLength);
            counter.textContent = `${count} / ${max} characters`;
            counter.classList.toggle('is-warning', count < min || count > max);
        };
        input.addEventListener('input', update);
        update();
    });
    const titleInput = document.getElementById('seo-title');
    const descriptionInput = document.getElementById('seo-description');
    titleInput.addEventListener('input', () => document.querySelector('[data-preview-title]').textContent = titleInput.value);
    descriptionInput.addEventListener('input', () => document.querySelector('[data-preview-description]').textContent = descriptionInput.value);
</script>
</body>
</html>
