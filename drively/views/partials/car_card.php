<?php
function car_card(array $car, string $pickup = '', string $ret = '', ?int $days = null, ?float $estimate = null, bool $showStatus = false): string
{
    $params = [];
    if ($pickup !== '') {
        $params['pickup'] = $pickup;
    }
    if ($ret !== '') {
        $params['return'] = $ret;
    }
    $href = url('cars/' . $car['CarID'], $params);
    $img = car_photo($car);
    ob_start();
    ?>
<article class="car-card">
  <a href="<?= h($href) ?>" aria-label="View <?= h($car['Manufacturer'] . ' ' . $car['ModelName']) ?>">
    <div class="car-media">
      <span class="car-badge"><?= h($car['Category']) ?></span>
      <?php if ($showStatus && $car['StatusCode'] === 'ACTIVE'): ?>
        <span class="car-status-dot">Available</span>
      <?php endif; ?>
      <img src="<?= h($img) ?>" alt="<?= h($car['Manufacturer'] . ' ' . $car['ModelName']) ?>" loading="lazy">
    </div>
  </a>
  <div class="car-body">
    <div class="car-title-row">
      <div>
        <h3 class="car-name"><?= h($car['Manufacturer'] . ' ' . $car['ModelName']) ?>
          <span><?= h($car['ProductionYear'] . ' · ' . $car['Color'] . ' · ' . $car['OfficeName']) ?></span>
        </h3>
      </div>
      <span class="car-plate"><?= h($car['PlateID']) ?></span>
    </div>
    <div class="spec-row">
      <span class="spec"><?= icon('users', 13) ?> <?= (int) $car['Seats'] ?> seats</span>
      <span class="spec"><?= icon('gear', 13) ?> <?= h($car['Transmission']) ?></span>
      <span class="spec"><?= icon('fuel', 13) ?> <?= h($car['FuelType']) ?></span>
    </div>
    <div class="car-foot">
      <div class="price">
        <?php if ($estimate !== null): ?>
          <small><?= (int) $days ?> day<?= (int) $days !== 1 ? 's' : '' ?> total</small><?= h(egp($estimate)) ?>
        <?php else: ?>
          <small>Daily rate</small><?= h(egp($car['DailyRate'])) ?> <span>/ day</span>
        <?php endif; ?>
      </div>
      <a class="round-btn" href="<?= h($href) ?>" aria-label="View car"><?= icon('arrow-up-right', 16) ?></a>
    </div>
  </div>
</article>
    <?php
    return (string) ob_get_clean();
}
