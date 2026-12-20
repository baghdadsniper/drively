<section class="error-page">
  <div class="container">
    <div class="error-code"><?= h($code) ?></div>
    <h1><?= $code === 404 ? 'Lost on the road?' : 'Something stalled.' ?></h1>
    <p><?= h($message) ?></p>
    <a class="btn btn-primary" href="<?= url('') ?>"><?= icon('arrow-left', 15) ?> Back to Drively</a>
  </div>
</section>
