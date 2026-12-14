<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CyFair Web Studio builds thoughtful websites and provides practical coding help for businesses and big ideas.">
    <meta name="theme-color" content="#0A1F44">
    <title>CyFair Web Studio | Good ideas deserve a great website</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <script src="assets/js/script.js" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="#top" aria-label="CyFair Web Studio home">
                <img class="site-logo" src="assets/images/cyfairstudio-logo-light.png" alt="CyFair Studio - Creative Development">
            </a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="Open navigation">
                <span></span><span></span>
            </button>
            <nav class="main-nav" id="main-nav" aria-label="Main navigation">
                <a href="#services">Services</a>
                <a href="#approach">Our approach</a>
                <a href="#about">About</a>
                <a class="nav-contact" href="#contact">Let's talk</a>
                <!-- Admin link in header – add link to /admin/login.php
                 Insert into navigation before closing </nav>
                 Removed login link from header – keep separate /admin/login.php -->
            </nav>
        </div>
    </header>

    <main id="top">
        <section class="hero">
            <div class="container hero-grid">
                <div class="hero-copy">
                    <div class="eyebrow"><span class="status-dot"></span> YOUR FRIENDLY NEIGHBORHOOD WEB STUDIO</div>
                    <h1>Good ideas deserve a <span>great website<span class="period">.</span></span></h1>
                    <p class="hero-description">From the first spark to the final click, we turn your ideas into digital experiences that look good and work even better.</p>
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
                    <p>Whether you're starting from scratch or need a hand with the tricky stuff, we're here to make the web work for you.</p>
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
                    <p>Making something great shouldn't feel complicated. We'll keep things clear, collaborative, and focused on what matters to you.</p>
                    <a class="button button-dark" href="#contact">Start a conversation <span aria-hidden="true">↗</span></a>
                </div>
                <div class="steps">
                    <div class="step"><span>01</span><div><h3>Tell us your idea</h3><p>Share what you're dreaming up, what you need, and where you want to go.</p></div><b>↗</b></div>
                    <div class="step"><span>02</span><div><h3>We'll make a plan</h3><p>Together, we'll figure out the right next steps for your project.</p></div><b>↗</b></div>
                    <div class="step"><span>03</span><div><h3>Bring it to life</h3><p>We get to work, keep you in the loop, and make the details count.</p></div><b>↗</b></div>
                </div>
            </div>
        </section>

        <section class="about" id="about">
            <div class="container about-inner">
                <div class="about-stamp" aria-hidden="true"><span>✳</span><small>GOOD WORK<br>GOOD PEOPLE</small></div>
                <div><p class="section-label"><span>03 / A LITTLE ABOUT US</span></p><h2>Behind every great website<br>is a <em>good conversation.</em></h2><p>CyFair Web Studio is here for the people behind the ideas. We believe great websites should feel like you, work for your goals, and be made with care from start to finish.</p></div>
            </div>
        </section>

        <section class="contact-section" id="contact">
            <div class="container contact-inner">
                <div>
                    <p class="section-label"><span>04 / LET'S MAKE IT HAPPEN</span></p>
                    <h2>Have an idea?<br><em>We're all ears.</em></h2>
                    <p>Tell us a little about what you're working on. We'd love to hear about it.</p>
                    <!-- Removed legacy mailto link -->
                </div>
                <form class="contact-form" action="contact_form_handler.php" method="post">
                    <label for="name">Your name</label>
                    <input id="name" name="name" type="text" placeholder="What should we call you?" required>
                    <label for="email">Your email</label>
                    <input id="email" name="email" type="email" placeholder="you@example.com" required>
                    <label for="project">What's on your mind?</label>
                    <textarea id="project" name="message" rows="3" placeholder="Tell us a little about your project..." required></textarea>
                    <button class="button button-dark" type="submit">Send your idea <span aria-hidden="true">↗</span></button>
                    <p id="contact-result" role="status" aria-live="polite"></p>
                </form>
            </div>
        </section>
    </main>
    <footer>
        <div class="container footer-inner">
            <a class="footer-brand" href="#top"><img class="footer-logo" src="assets/images/cyfairstudio-logo-light.png" alt="CyFair Studio - Creative Development"></a>
            <p>Good ideas start with a hello.</p>
            <a href="#top">Back to top ↑</a>
        </div>
        <div class="container footer-bottom"><span>© <span id="year">2026</span> CYFAIR WEB STUDIO</span><span>MADE WITH CARE, FOR THE WEB.</span></div>
    </footer>
</body>
</html>
