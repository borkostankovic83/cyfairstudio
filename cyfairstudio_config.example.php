<?php

// Copy this file to cyfairstudio_config.php in the parent directory of the
// public website folder, then fill in real values. Never commit that file.

define('DB_HOST', 'localhost');
define('DB_NAME', 'cyfairstudio');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');

define('SMTP_HOST', 'smtp.example.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'hello@example.com');
define('SMTP_PASS', 'your_smtp_password_or_app_password');
define('SMTP_FROM', 'hello@example.com');
define('SMTP_FROM_NAME', 'CyFair Web Studio');
define('RECIPIENTS', ['hello@example.com']);

// Google reCAPTCHA v3. It runs on public hosts and is bypassed for local hosts.
// Create v3 keys at https://www.google.com/recaptcha/admin and keep the secret private.
define('RECAPTCHA_SITE_KEY', '');
define('RECAPTCHA_SECRET_KEY', '');
define('RECAPTCHA_ACTION', 'contact');
define('RECAPTCHA_MIN_SCORE', '0.5');
// Set to "local" only if automatic localhost/private-IP detection is not sufficient.
define('RECAPTCHA_ENVIRONMENT', 'local');

// Optional server-level SEO overrides. The admin SEO page is also configurable.
define('SEO_SITE_URL', '');
define('SEO_ENVIRONMENT', 'production');

