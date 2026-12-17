<?php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'pricing_store.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'seo.php';
seoEnforceCanonicalRequest('pricing');
$pricing = loadPricing();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0A1F44">
    <?php renderSeoHead('pricing'); ?>
    <?php renderAnalytics(); ?>
    <link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="assets/css/style.css?v=<?=filemtime(__DIR__ . '/assets/css/style.css')?>" rel="stylesheet">
    <script src="assets/js/script.js?v=<?=filemtime(__DIR__ . '/assets/js/script.js')?>" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="index.php" aria-label="CyFair Web Studio home">
                <img class="site-logo" src="assets/images/cyfairstudio-logo-light-web.png" alt="CyFair Web Studio logo" width="900" height="300">
            </a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="Open navigation">
                <span></span><span></span>
            </button>
            <nav class="main-nav" id="main-nav" aria-label="Main navigation">
                <a href="index.php#services">Services</a>
                <a href="index.php#approach">Our approach</a>
                <a href="pricing.php" aria-current="page">Pricing</a>
                <a href="index.php#about">About</a>
                <a class="nav-contact" href="index.php#contact">Let's talk</a>
            </nav>
        </div>
    </header>

    <main>
        <section class="pricing-hero">
            <div class="container pricing-heading">
                <p class="section-label"><span><?=e((string) $pricing['eyebrow'])?></span></p>
                <h1><?=e((string) $pricing['heading'])?></h1>
                <p><?=e((string) $pricing['intro'])?></p>
            </div>
        </section>

        <section class="pricing-section">
            <div class="container">
                <div class="pricing-grid">
                    <?php foreach ($pricing['plans'] as $plan): ?>
                        <article class="pricing-card<?=!empty($plan['featured']) ? ' pricing-card-featured' : ''?>">
                            <?php if (!empty($plan['featured'])): ?><span class="pricing-badge">Most popular</span><?php endif; ?>
                            <p class="pricing-plan-name"><?=e((string) $plan['name'])?></p>
                            <p class="pricing-amount"><span><?=e((string) $plan['suffix'])?></span><strong><?=e((string) $plan['price'])?></strong></p>
                            <p class="pricing-description"><?=e((string) $plan['description'])?></p>
                            <ul class="pricing-features">
                                <?php foreach ((array) $plan['features'] as $feature): ?>
                                    <li><?=e((string) $feature)?></li>
                                <?php endforeach; ?>
                            </ul>
                            <a class="button <?=$plan['featured'] ? 'button-light' : 'button-dark'?>" href="index.php?plan=<?=rawurlencode((string) $plan['name'])?>#contact"><?=e((string) $plan['button'])?> <span aria-hidden="true">↗</span></a>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="pricing-note">
                    <div>
                        <span class="service-icon icon-yellow" aria-hidden="true">↻</span>
                        <div><h2><?=e((string) $pricing['care']['name'])?></h2><p><?=e((string) $pricing['care']['description'])?></p></div>
                    </div>
                    <strong><?=e((string) $pricing['care']['price'])?></strong>
                </div>

                <div class="pricing-faq">
                    <div><p class="section-label"><span>GOOD TO KNOW</span></p><h2>No surprise line items.</h2></div>
                    <div class="faq-list">
                        <details><summary>How are the final prices determined?</summary><p>The packages are practical starting points. I confirm the final scope, timeline, content needs, and one-time project total before work starts.</p></details>
                        <details><summary>Are hosting and a domain included?</summary><p>Hosting and domain registration are separate, so you keep ownership and only pay for the setup that fits your business.</p></details>
                        <details><summary>Can I request something outside a package?</summary><p>Absolutely. Custom PHP features, online booking, e-commerce, and other integrations are available with a project-specific quote.</p></details>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container footer-inner">
            <a class="footer-brand" href="index.php"><img class="footer-logo" src="assets/images/cyfairstudio-logo-light-web.png" alt="CyFair Web Studio logo" width="900" height="300" loading="lazy"></a>
            <p>Good ideas start with a hello.</p>
            <a href="index.php#contact">Start a project ↗</a>
        </div>
        <div class="container footer-bottom"><span>© <span id="year">2026</span> CYFAIR WEB STUDIO</span><span>MADE WITH CARE, FOR THE WEB.</span></div>
    </footer>
</body>
</html>
