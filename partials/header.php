<?php
/**
 * Shared header partial — Estancia MDRRMO IRMS
 * Emits HTTP security headers + HTML <head> + top nav.
 */

// ─── Security Headers ────────────────────────────────────────────────────────
// Only send if headers haven't been sent yet (e.g. during unit tests).
if (!headers_sent()) {
    header("X-Frame-Options: DENY");
    header("X-Content-Type-Options: nosniff");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    // Tighten CSP once you know all asset origins; this is a safe starting point.
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline';");
    // Uncomment after enabling HTTPS:
    // header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
}

$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?>Estancia MDRRMO IRMS</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="app-header">
  <div class="brand">🚨 Estancia MDRRMO — Incident Response Management System</div>
</header>
<nav class="app-nav" role="navigation" aria-label="Main navigation">
  <a href="index.php"  class="<?= $current === 'index.php'  ? 'active' : '' ?>" aria-current="<?= $current === 'index.php'  ? 'page' : 'false' ?>">Dashboard</a>
  <a href="encode.php" class="<?= $current === 'encode.php' ? 'active' : '' ?>" aria-current="<?= $current === 'encode.php' ? 'page' : 'false' ?>">Encode Incident</a>
  <a href="list.php"   class="<?= $current === 'list.php'   ? 'active' : '' ?>" aria-current="<?= $current === 'list.php'   ? 'page' : 'false' ?>">Incident List</a>
  <a href="calendar.php" class="<?= $current === 'calendar.php' ? 'active' : '' ?>" aria-current="<?= $current === 'calendar.php' ? 'page' : 'false' ?>">Calendar</a>
  <a href="settings.php" class="<?= $current === 'settings.php' ? 'active' : '' ?>" aria-current="<?= $current === 'settings.php' ? 'page' : 'false' ?>">Settings</a>
</nav>
<main class="app-main" id="main-content">