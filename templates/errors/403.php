<?php // templates/errors/403.php ?>
<!DOCTYPE html>
<html lang="<?= Language::locale() ?>">
  <head>
    <meta charset="UTF-8">
    <title><?= __('error.403.page_title') ?></title>
    <link rel="stylesheet" href="/assets/css/app.min.css">
  </head>
  <body style="background:#f5f5f5;display:flex;align-items:center;justify-content:center;min-height:100vh;">
    <div style="text-align:center;">
      <h1 style="font-size:48px;">🚫</h1>
      <h2><?= __('error.403.title') ?></h2>
      <p class="text-muted"><?= __('error.403.message') ?></p>
      <a href="/" class="btn btn-primary mt-2"><?= __('error.403.back') ?></a>
    </div>
  </body>
</html>