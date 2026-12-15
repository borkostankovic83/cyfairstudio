<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, private');
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

$configPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'cyfairstudio_config.php';
require_once $configPath;

$currentAdmin = htmlspecialchars((string) $_SESSION['admin'], ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - CyFair Studio</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" href="../assets/images/favicon-admin.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="background-canvas">
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="dashboard.php">
            <img class="site-logo" src="../assets/images/cyfairstudio-logo-light-web.png" alt="CyFair Studio - Admin Dashboard" width="900" height="300">
        </a>
        <nav class="main-nav" aria-label="Admin navigation">
            <a href="dashboard.php">Dashboard</a>
            <a href="invoices.php">Invoices</a>
            <a href="manage_pricing.php">Pricing</a>
            <a href="seo.php">SEO</a>
            <a href="add_admin.php">Add Admin</a>
            <a href="../index.php">Visit Site</a>
            <a href="logout.php">Logout</a>
        </nav>
        <span style="font-size:12px;color:var(--muted);"><?=$currentAdmin?></span>
    </div>
</header>
