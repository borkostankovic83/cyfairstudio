<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'pricing_store.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'seo.php';
seoEnforceCanonicalRequest('home');
$contactPricing = loadPricing();
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'recaptcha.php';
$recaptchaEnabled = recaptchaIsEnabled();
$recaptchaSiteKey = recaptchaSiteKey();
$recaptchaAction = recaptchaAction();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0A1F44">
    <?php renderSeoHead('home'); ?>
    <?php renderAnalytics(); ?>
    <?php if ($recaptchaEnabled): ?>
        <script src="https://www.google.com/recaptcha/api.js?render=<?=rawurlencode($recaptchaSiteKey)?>" async defer></script>
    <?php endif; ?>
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
            <a class="brand" href="#top" aria-label="CyFair Web Studio home">
                <img class="site-logo" src="assets/images/cyfairstudio-logo-light-web.png" alt="CyFair Web Studio logo" width="900" height="300">
            </a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="Open navigation">
                <span></span><span></span>
            </button>
            <nav class="main-nav" id="main-nav" aria-label="Main navigation">
                <a href="#services">Services</a>
                <a href="#approach">Our approach</a>
                <a href="pricing.php">Pricing</a>
                <a href="#about">About</a>
                <a class="nav-contact" href="#contact">Let's talk</a>
            </nav>
        </div>
    </header>

    <main id="top">
        <section class="hero">
            <div class="container hero-grid">
                <div class="hero-copy">
                    <div class="eyebrow"><span class="status-dot"></span> YOUR FRIENDLY NEIGHBORHOOD WEB STUDIO</div>
                    <h1>Good ideas deserve a <span>great website<span class="period">.</span></span></h1>
                    <p class="hero-description">I build clear, practical PHP websites that help small businesses earn trust, explain what they do, and get more inquiries.</p>
                    <div class="hero-actions">
                        <a class="button button-dark" href="#contact">Let's build something <span aria-hidden="true">↗</span></a>
                        <a class="text-link" href="#services">Explore what we do <span aria-hidden="true">↓</span></a>
                    </div>
                    <div class="hero-note">
                        <div class="note-icon" aria-hidden="true">✳</div>
                        <p><strong>Made for real people.</strong><br>Thoughtful design, personal attention.</p>
                    </div>
                </div>
                <div class="hero-art" aria-label="Illustration of a thoughtfully designed website">
                    <div class="art-orbit orbit-one"></div>
                    <div class="art-orbit orbit-two"></div>
                    <span class="art-spark spark-one" aria-hidden="true">✳</span>
                    <span class="art-spark spark-two" aria-hidden="true">✦</span>
                    <div class="browser-card">
                        <div class="browser-bar">
                            <div class="browser-dots"><i></i><i></i><i></i></div>
                            <div class="browser-address"><span>◈</span> your-next-big-idea.com</div>
                            <span class="browser-menu">☰</span>
                        </div>
                        <div class="mock-site">
                            <div class="mock-nav"><strong><span>✳</span> goodform.</strong><div><i></i><i></i><i></i></div><b>Let's talk ↗</b></div>
                            <div class="mock-content">
                                <span class="mock-label">A LITTLE DIFFERENT. A LOT MORE YOU.</span>
                                <div class="mock-heading">Make room<br>for <em>better.</em></div>
                                <div class="mock-lines"><i></i><i></i></div>
                                <span class="mock-button">Explore the good <b>↗</b></span>
                            </div>
                            <div class="mock-shape"><div class="shape-inner"><span>MADE WITH<br>INTENTION</span><b>✳</b></div></div>
                            <div class="mock-bottom"><span>GOOD THINGS START HERE</span><span>01 — 03</span></div>
                        </div>
                    </div>
                    <div class="floating-tag"><span>✦</span><div><strong>Looking good!</strong><small>And built to work.</small></div></div>
                    <div class="art-caption"><span>DESIGNED WITH PURPOSE</span><span>✳</span><span>BUILT WITH CARE</span></div>
                </div>
            </div>
            <div class="container hero-bottom"><span>GOOD DESIGN. GOOD CODE. GOOD PEOPLE.</span><span>SCROLL TO EXPLORE <b>↓</b></span></div>
        </section>

        <section class="intro-strip" aria-label="Our focus">
            <div class="container strip-inner">
                <span>For the dreamers, doers &amp; small business owners.</span>
                <span class="strip-star">✳</span>
                <span>Let's make something worth clicking.</span>
            </div>
        </section>

        <section class="section services" id="services">
            <div class="container">
                <div class="section-heading">
                    <div><p class="section-label"><span>01 / WHAT WE DO</span></p><h2>A little help goes<br><em>a long way.</em></h2></div>
                    <p>Whether you're starting from scratch or need a hand with the tricky stuff, I'll make the web work for you.</p>
                </div>
                <div class="service-grid">
                    <article class="service-card">
                        <div class="service-top"><span class="service-icon icon-peach">✳</span><span>01 / 03</span></div>
                        <h3>Website design<br>&amp; development</h3>
                        <p>A beautiful, easy-to-use website that tells your story and gives your business a place to shine.</p>
                        <a href="#contact">Let's create <span>↗</span></a>
                    </article>
                    <article class="service-card">
                        <div class="service-top"><span class="service-icon icon-lilac">&lt;/&gt;</span><span>02 / 03</span></div>
                        <h3>Coding help<br>&amp; problem solving</h3>
                        <p>Stuck on a bug or need a feature brought to life? Let's untangle it and get you moving again.</p>
                        <a href="#contact">Let's solve it <span>↗</span></a>
                    </article>
                    <article class="service-card">
                        <div class="service-top"><span class="service-icon icon-yellow">↗</span><span>03 / 03</span></div>
                        <h3>Website updates<br>&amp; improvements</h3>
                        <p>Give your existing site some love, from small changes to a fresh new look and feel.</p>
                        <a href="#contact">Let's improve it <span>↗</span></a>
                    </article>
                </div>
            </div>
        </section>

        <section class="section approach" id="approach">
            <div class="container approach-grid">
                <div class="approach-copy">
                    <p class="section-label"><span>02 / THE PROCESS</span></p>
                    <h2>Big ideas.<br><em>No big headaches.</em></h2>
                    <p>Making something great shouldn't feel complicated. I'll keep the scope clear, the communication direct, and the work focused on what matters to your business.</p>
                    <a class="button button-dark" href="#contact">Start a conversation <span aria-hidden="true">↗</span></a>
                </div>
                <div class="steps">
                    <div class="step"><span>01</span><div><h3>Tell me your idea</h3><p>Share what your business does, what you need, and who you want to reach.</p></div><b>↗</b></div>
                    <div class="step"><span>02</span><div><h3>I'll make a clear plan</h3><p>You'll get a recommended scope, starting price, and a straightforward timeline.</p></div><b>↗</b></div>
                    <div class="step"><span>03</span><div><h3>Bring it to life</h3><p>I build it, keep you in the loop, and make the details count.</p></div><b>↗</b></div>
                </div>
            </div>
        </section>

        <section class="about" id="about">
            <div class="container about-inner">
                <div class="about-stamp" aria-hidden="true"><span>✳</span><small>GOOD WORK<br>GOOD PEOPLE</small></div>
                <div><p class="section-label"><span>03 / A LITTLE ABOUT ME</span></p><h2>One person.<br><em>One direct point of contact.</em></h2><p>CyFair Web Studio is a solo web studio for small businesses that want personal service without agency overhead. I handle the design, PHP development, and launch details, so the person you talk to is the person building your website.</p></div>
            </div>
        </section>

        <section class="contact-section" id="contact">
            <div class="container contact-inner">
                <div>
                    <p class="section-label"><span>04 / LET'S MAKE IT HAPPEN</span></p>
                    <h2>Have an idea?<br><em>We're all ears.</em></h2>
                    <p>Tell me a little about what you're working on. I'll reply with a practical next step.</p>
                </div>
                <form class="contact-form" action="contact_form_handler.php" method="post"<?=$recaptchaEnabled ? ' data-recaptcha-site-key="' . htmlspecialchars($recaptchaSiteKey, ENT_QUOTES, 'UTF-8') . '" data-recaptcha-action="' . htmlspecialchars($recaptchaAction, ENT_QUOTES, 'UTF-8') . '"' : ''?>>
                    <label for="name">Your name</label>
                    <input id="name" name="name" type="text" placeholder="What should we call you?" required>
                    <label for="email">Your email</label>
                    <input id="email" name="email" type="email" placeholder="you@example.com" required>
                    <label for="plan">Which package interests you? <span class="field-optional">(optional)</span></label>
                    <div class="select-field">
                        <select id="plan" name="plan">
                            <option value="">Not sure yet — help me choose</option>
                            <?php foreach ($contactPricing['plans'] as $contactPlan): ?>
                                <option value="<?=htmlspecialchars((string) $contactPlan['name'], ENT_QUOTES, 'UTF-8')?>"><?=htmlspecialchars((string) $contactPlan['name'] . ' — starting at ' . (string) $contactPlan['price'], ENT_QUOTES, 'UTF-8')?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <label for="project">What's on your mind?</label>
                    <textarea id="project" name="message" rows="3" placeholder="Tell us a little about your project..." required></textarea>
                    <?php if ($recaptchaEnabled): ?>
                        <p class="recaptcha-notice">This site is protected by reCAPTCHA and the Google <a href="https://policies.google.com/privacy">Privacy Policy</a> and <a href="https://policies.google.com/terms">Terms of Service</a> apply.</p>
                    <?php endif; ?>
                    <button class="button button-dark" type="submit">Send your idea <span aria-hidden="true">↗</span></button>
                    <p id="contact-result" role="status" aria-live="polite"></p>
                </form>
            </div>
        </section>
    </main>
    <footer>
        <div class="container footer-inner">
            <a class="footer-brand" href="#top"><img class="footer-logo" src="assets/images/cyfairstudio-logo-light-web.png" alt="CyFair Web Studio logo" width="900" height="300" loading="lazy"></a>
            <p>Good ideas start with a hello.</p>
            <a href="#top">Back to top ↑</a>
        </div>
        <div class="container footer-bottom"><span>© <span id="year">2026</span> CYFAIR WEB STUDIO</span><span>MADE WITH CARE, FOR THE WEB.</span></div>
    </footer>
</body>
</html>
