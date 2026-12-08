<?php
// templates/layout.php

$appConfig = require __DIR__ . '/../config/app.php';
$siteName = $appConfig['site_name'] ?? '';
$dateFmt = new IntlDateFormatter(Language::intlLocale(), IntlDateFormatter::FULL, IntlDateFormatter::NONE, 'Europe/Paris', IntlDateFormatter::GREGORIAN, 'EEEE d MMMM yyyy');
$selectedDate = $_SESSION['selected_date'] ?? date('Y-m-d');
if (!Validator::isDate($selectedDate)) $selectedDate = date('Y-m-d');
$isToday = ($selectedDate === date('Y-m-d'));
$isPast = ($selectedDate < date('Y-m-d'));
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(Language::locale()) ?>">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(CsrfMiddleware::token()) ?>">
    <script src="/assets/js/csrf.min.js"></script>
    <title><?= htmlspecialchars(($pageTitle ?? 'Flex Office') . ($siteName ? " — $siteName" : '')) ?></title>
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
    <link rel="stylesheet" href="/assets/css/app.min.css">
    <?php if (!empty($extraCss)): foreach ((array)$extraCss as $css): ?><link rel="stylesheet" href="/assets/css/<?= $css ?>"><?php endforeach; endif; ?>
</head>
<body>
    <header class="site-header">
        <nav class="main-nav">
            <a href="/" class="nav-logo"><img src="/assets/img/favicon.svg" alt="" width="28" height="28"><span>Flex Office<?= $siteName ? ' — ' . htmlspecialchars($siteName) : '' ?></span></a>
            <ul class="nav-links">
                <li><a href="/" class="<?= ($uri === '/' || $uri === '/dashboard') ? 'active' : '' ?>"><?= __('nav.home') ?></a></li>
                <?php foreach ($_SESSION['floors'] ?? [] as $f): ?>
                <li><a href="/floor/<?= $f['id'] ?>" class="<?= (isset($floor) && $floor['id'] == $f['id']) ? 'active' : '' ?>"><?= __('nav.floor') ?> <?= htmlspecialchars($f['label'] ?? $f['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <div class="nav-user">
                <span class="nav-username">👤 <a href="/profile" class="nav-username-link"><?= htmlspecialchars($_SESSION['user']['display_name'] ?? '') ?></a></span>
                <?php if (!empty($_SESSION['user']['is_admin'])): ?><a href="/admin" class="nav-admin-link">⚙️ <?= __('nav.admin') ?></a><?php endif; ?>
                <a href="/logout" class="nav-logout"><?= __('nav.logout') ?></a>
            </div>
        </nav>
        <div class="date-selector-bar">
            <span class="date-label">📅</span>
            <div class="datepicker-wrapper">
                <button type="button" class="datepicker-toggle" id="datepicker-toggle">
                    <span class="datepicker-value"><?= ucfirst($dateFmt->format(strtotime($selectedDate))) ?></span>
                    <span class="datepicker-arrow">▾</span>
                </button>
                <div class="datepicker-dropdown" id="datepicker-dropdown"></div>
            </div>
            <?php if (!$isToday): ?><button type="button" class="btn-today" id="btn-today"><?= __('nav.today') ?></button><?php endif; ?>
        </div>
    </header>
    <main class="site-content">
    <script>
        window.FLEX_SELECTED_DATE = '<?= $selectedDate ?>';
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
    <script src="/assets/js/datepicker.min.js"></script>