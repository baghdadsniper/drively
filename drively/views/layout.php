<?php /** Public page shell. */ ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?></title>
  <meta name="description" content="<?= h($description) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= asset('img/favicon.svg') ?>">
  <link rel="preload" href="<?= asset('fonts/font_manrope-400.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= asset('fonts/font_sora-600.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
  <script>document.documentElement.classList.add('js');</script>
</head>
<body class="<?= h($bodyClass) ?>">
  <a class="skip-link" href="#main">Skip to content</a>
  <?php require __DIR__ . '/partials/header.php'; ?>

  <main id="main">
    <?= $content ?>
  </main>

  <?php require __DIR__ . '/partials/footer.php'; ?>

  <div class="toast-stack" id="toast-stack" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
      <div class="toast toast-<?= h($flash['category']) ?>" role="status">
        <?= icon($flash['category'] === 'success' ? 'check-circle' : (in_array($flash['category'], ['danger', 'warning'], true) ? 'alert' : 'spark'), 17) ?>
        <span><?= h($flash['message']) ?></span>
        <button type="button" aria-label="Dismiss notification" data-toast-close><?= icon('close', 14) ?></button>
      </div>
    <?php endforeach; ?>
  </div>

  <script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
