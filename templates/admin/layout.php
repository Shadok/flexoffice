<?php 
// templates/admin/layout.php 
$appConfig = require __DIR__ . '/../../config/app.php';
$siteName = $appConfig['site_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(Language::locale()) ?>">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(CsrfMiddleware::token()) ?>">
    <script src="/assets/js/csrf.min.js"></script>
    <title><?= htmlspecialchars(($pageTitle ?? 'Flex Office') . ($siteName ? " — " . __('nav.admin') . " — $siteName" : '')) ?></title>
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
    <link rel="stylesheet" href="/assets/css/app.min.css">
    <link rel="stylesheet" href="/assets/css/admin.min.css">
</head>
<body>
    <header class="site-header">
        <nav class="main-nav">
            <a href="/admin" class="nav-logo"><img src="/assets/img/favicon.svg" alt="" width="28" height="28"><span><?= __('nav.admin') ?></span></a>
            <ul class="nav-links">
                <li><a href="/admin" class="<?= $uri==='/admin' ? 'active' : '' ?>">📊 <?= __('admin.dashboard') ?></a></li>
                <li><a href="/admin/floors" class="<?= $uri==='/admin/floors' ? 'active' : '' ?>">🏢 <?= __('admin.floors') ?></a></li>
                <li><a href="/admin/sectors" class="<?= str_contains($uri,'/admin/sectors') ? 'active' : '' ?>">📐 <?= __('admin.sectors') ?></a></li>
                <li><a href="/admin/offices" class="<?= $uri==='/admin/offices' ? 'active' : '' ?>">🪑 <?= __('admin.offices') ?></a></li>
                <li><a href="/admin/rooms" class="<?= $uri==='/admin/rooms' ? 'active' : '' ?>">🚪 <?= __('admin.rooms') ?></a></li>
                <li class="nav-dropdown">
                    <a href="#" class="nav-dropdown-toggle <?= in_array($uri, ['/admin/teams','/admin/assignments','/admin/bookings','/admin/access']) ? 'active' : '' ?>"><?= __('admin.more') ?> ▾</a>
                    <ul class="nav-dropdown-menu">
                        <li><a href="/admin/teams" class="<?= $uri==='/admin/teams' ? 'active' : '' ?>">👥 <?= __('admin.teams') ?></a></li>
                        <li><a href="/admin/assignments" class="<?= $uri==='/admin/assignments' ? 'active' : '' ?>">📌 <?= __('admin.assignments') ?></a></li>
                        <li><a href="/admin/bookings" class="<?= $uri==='/admin/bookings' ? 'active' : '' ?>">📅 <?= __('admin.bookings') ?></a></li>
                        <li><a href="/admin/access" class="<?= $uri==='/admin/access' ? 'active' : '' ?>">🔑 <?= __('admin.access') ?></a></li>
                        <li><a href="/admin/logs" class="<?= $uri==='/admin/logs' ? 'active' : '' ?>">📓 <?= __('admin.logs') ?></a></li>
                    </ul>
                </li>
            </ul>
            <div class="nav-user">
                <span class="nav-username">👤 <a href="/profile" class="nav-username-link"><?= htmlspecialchars($_SESSION['user']['display_name'] ?? '') ?></a></span>
                <a href="/" class="nav-admin-link">← <?= __('admin.site') ?></a>
                <a href="/logout" class="nav-logout"><?= __('nav.logout') ?></a>
            </div>
        </nav>
    </header>
    <main class="site-content">
    <script>
        window.FLEX_LOCALE = <?= json_encode(Language::locale(), JSON_THROW_ON_ERROR) ?>;
        window.FLEX_INTL_LOCALE = <?= json_encode(Language::jsLocale(), JSON_THROW_ON_ERROR) ?>;
        window.FLEX_I18N = <?= Language::javascript() ?>;
        window.flexT = (key, values = {}) => {
            let text = window.FLEX_I18N[key] || key;
            Object.entries(values).forEach(([name, value]) => {
                text = text.replace(`{${name}}`, value);
            });
            return text;
        };
    </script>