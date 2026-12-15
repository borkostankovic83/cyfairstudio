<?php
session_start();
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, private');
header('Location: ' . (isset($_SESSION['admin']) ? 'dashboard.php' : 'login.php'));
exit;
