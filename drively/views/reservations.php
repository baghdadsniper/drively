<?php
$reserved = count(array_filter($reservations, static fn ($r) => $r['StatusCode'] === 'RESERVED'));
$active = count(array_filter($reservations, static fn ($r) => $r['StatusCode'] === 'PICKED_UP'));
$completed = count(array_filter($reservations, static fn ($r) => $r['StatusCode'] === 'RETURNED'));
?>
<section class="page-head">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= url('') ?>">Home</a><span class="sep">/</span><span>My reservations</span>
    </div>
    <div class="page-head-row">
      <div>
        <span class="eyebrow">Your account</span>
        <h1 class="page-title" style="margin-top:12px">My trips.</h1>
        <p class="page-lede">Every booking, deposit and balance in one place. Cancel a reserved car, settle a balance or review a past trip.</p>
      </div>
      <a class="btn btn-primary" href="<?= url('fleet') ?>"><?= icon('plus', 16) ?> Book another car</a>
    </div>
  </div>
</section>

<div class="container">
  <div class="summary-strip">
    <span class="summary-pill"><strong><?= count($reservations) ?></strong> total bookings</span>
    <span class="summary-pill"><strong><?= $reserved ?></strong> reserved</span>
    <span class="summary-pill"><strong><?= $active ?></strong> on the road</span>
    <span class="summary-pill"><strong><?= $completed ?></strong> completed</span>
  </div>

  <?php if ($reservations): ?>
    <div class="trip-list">
      <?php foreach ($reservations as $r): ?>
        <article class="trip-card">
          <a class="trip-thumb" href="<?= url('account/reservations/' . $r['ReservationID']) ?>">
            <img src="<?= h(car_photo($r)) ?>" alt="<?= h($r['Manufacturer'] . ' ' . $r['ModelName']) ?>">
          </a>
          <div class="trip-main">
            <div class="trip-kicker">
              <span class="status <?= status_class($r['StatusCode']) ?>"><?= h($r['StatusName']) ?></span>
              <span class="ref">#<?= sprintf('%05d', (int) $r['ReservationID']) ?></span>
            </div>
            <h2 class="trip-title"><?= h($r['Manufacturer'] . ' ' . $r['ModelName']) ?></h2>
            <p class="trip-meta"><?= h($r['PlateID'] . ' · ' . $r['Category'] . ' · ' . $r['PickupOffice'] . ' → ' . $r['ReturnOffice']) ?></p>
          </div>
          <div class="trip-dates">
            <strong><?= h(short_dt($r['PickupDateTime'])) ?></strong>
            <span><?= icon('arrow-right', 11) ?> return <?= h(short_dt($r['ReturnDateTime'])) ?></span>
          </div>
          <div class="trip-side">
            <div class="price"><?= h(egp($r['TotalAmount'])) ?></div>
            <?php if ($r['balance'] > 0 && in_array($r['StatusCode'], ['RESERVED', 'PICKED_UP'], true)): ?>
              <div class="balance">Balance <?= h(egp($r['balance'])) ?></div>
            <?php else: ?>
              <div class="balance">Paid in full</div>
            <?php endif; ?>
            <div class="trip-actions">
              <a class="btn btn-ghost btn-sm" href="<?= url('account/reservations/' . $r['ReservationID']) ?>">View trip <?= icon('arrow-right', 13) ?></a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state" style="margin-bottom:40px">
      <span class="empty-icon"><?= icon('car', 24) ?></span>
      <h3>No trips yet.</h3>
      <p>Your reservations will appear here as soon as you book. Pick a car and your dates — it only takes a minute.</p>
      <a class="btn btn-primary" href="<?= url('fleet') ?>">Browse the fleet</a>
    </div>
  <?php endif; ?>
</div>
