<?php 
// templates/login.php 
$appConfig = require __DIR__ . '/../config/app.php';
$siteName = $appConfig['site_name'] ?? '';
Language::init();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(Language::locale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars('Flex Office' . ($siteName ? " — $siteName" : '') . ' — ' . __('login.title')) ?></title>
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
    <link rel="stylesheet" href="/assets/css/app.min.css">
    <style>
        .login-container {
            max-width: 400px; margin: 100px auto; padding: 40px;
            background: white; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .login-container h1 { text-align: center; margin: 10px 0; font-size: 22px; }
        .login-container p.subtitle { text-align: center; color: #666; margin-bottom: 30px; font-size: 14px; }
        .login-form label { display: block; margin-bottom: 4px; font-weight: 500; font-size: 13px; }
        .login-form input { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 16px; font-size: 14px; box-sizing: border-box; }
        .login-form input:focus { outline: none; border-color: #1976d2; box-shadow: 0 0 0 2px rgba(25,118,210,0.15); }
        .login-form button { width: 100%; padding: 12px; background: #1976d2; color: white; border: none; border-radius: 6px; font-size: 15px; font-weight: 600; cursor: pointer; }
        .login-form button:hover { background: #1565c0; }
        .login-error { background: #ffebee; color: #c62828; padding: 10px; border-radius: 6px; margin-bottom: 16px; font-size: 13px; text-align: center; }
        .login-logo { display: flex; justify-content: space-between; align-items: center; width: 100%; }
        .login-logo img { width: 48px; height: 48px; }
        .login-logo-right { margin-left: auto; }
        .login-footer { border-top: 1px solid #eee; text-align: center; font-size: 12px; color: #999; }
        .login-footer a { color: #666; text-decoration: none; }
        .login-footer a:hover { color: #1976d2; text-decoration: underline; }
    </style>
</head>
<body style="background: #f5f5f5; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
    <div class="login-container">
        <div class="login-logo">
            <img src="/assets/img/favicon.svg" alt="Flex Office" class="login-logo">
            <img src="/assets/img/e.SNCF.svg" alt="e.SNCF" class="login-logo login-logo-right">
        </div>
        <h1><?= htmlspecialchars('Flex Office' . ($siteName ? " — $siteName" : '')) ?></h1>
        <p class="subtitle"><?= __('login.subtitle') ?></p>

        <?php if (!empty($error)): ?>
            <div class="login-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="/login" class="login-form">
            <label for="username"><?= __('login.username') ?></label>
            <input type="text" id="username" name="username" required autofocus
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                   placeholder="">

            <label for="password"><?= __('login.password') ?></label>
            <input type="password" id="password" name="password" required
                   placeholder="">

            <input type="hidden" name="redirect" value="<?= htmlspecialchars($_GET['redirect'] ?? '/') ?>">
            <button type="submit"><?= __('login.submit') ?></button>
        </form>
    </div>
    <footer class="login-footer">
        <p>Flex Office © <?= date('Y') ?> — SNCF</p>
    </footer>
</body>
</html>