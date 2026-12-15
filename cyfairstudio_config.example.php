<?php

// Copy this file to cyfairstudio_config.php beside it, then fill in real values.
// Never commit the copied file; it contains credentials.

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

// Optional server-level SEO overrides. The admin SEO page is also configurable.
define('SEO_SITE_URL', '');
define('SEO_ENVIRONMENT', 'production');

