<?php require_once __DIR__ . '/partials/car_card.php'; ?>
<section class="page-head" style="padding-bottom:18px">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= url('') ?>">Home</a><span class="sep">/</span>
      <a href="<?= url('fleet') ?>">Fleet</a><span class="sep">/</span>
      <span><?= h($car['Manufacturer'] . ' ' . $car['ModelName']) ?></span>
    </div>
  </div>
</section>

<div class="container">
  <div class="detail-grid">
    <div>
      <div class="detail-media">
        <span class="car-badge"><?= h($car['Category']) ?></span>
        <?php if ($available): ?>
          <span class="car-status-dot">Available for your dates</span>
        <?php else: ?>
          <span class="car-status-dot" style="color:var(--danger)"><?= h(ucwords(strtolower(str_replace('_', ' ', $car['StatusCode'])))) ?></span>
        <?php endif; ?>
        <img src="<?= h(car_photo($car)) ?>" alt="<?= h($car['Manufacturer'] . ' ' . $car['ModelName']) ?>">
      </div>

      <div class="detail-copy">
        <span class="eyebrow"><?= h($car['Manufacturer'] . ' · ' . $car['ProductionYear'] . ' · ' . $car['OfficeName']) ?></span>
        <h1 class="detail-title" style="margin-top:12px"><?= h($car['ModelName']) ?></h1>
        <div class="detail-sub">
          <span><?= h($car['Category']) ?></span><span class="dot"></span>
          <span><?= h($car['Color']) ?></span><span class="dot"></span>
          <span class="car-plate"><?= h($car['PlateID']) ?></span>
        </div>

        <div class="spec-grid">
          <div class="spec-block"><span>Transmission</span><strong><?= h($car['Transmission']) ?></strong></div>
          <div class="spec-block"><span>Fuel type</span><strong><?= h($car['FuelType']) ?></strong></div>
          <div class="spec-block"><span>Seats</span><strong><?= (int) $car['Seats'] ?> people</strong></div>
          <div class="spec-block"><span>Model year</span><strong><?= (int) $car['ProductionYear'] ?></strong></div>
          <div class="spec-block"><span>Category</span><strong><?= h($car['Category']) ?></strong></div>
          <div class="spec-block"><span>Odometer</span><strong><?= number_format((int) $car['CurrentOdometer']) ?> km</strong></div>
        </div>

        <p class="detail-desc">
          The <?= h($car['Manufacturer'] . ' ' . $car['ModelName']) ?> is a <?= h(strtolower($car['Category'])) ?> car with
          <?= (int) $car['Seats'] ?> seats, <?= h(strtolower($car['Transmission'])) ?> transmission and a <?= h(strtolower($car['FuelType'])) ?> engine.
          It is based at <?= h($car['OfficeName']) ?> and can be returned to any Drively office. Every car is cleaned
          and inspected between rentals, and comes with 24/7 roadside assistance.
        </p>

        <div class="detail-perks">
          <span class="detail-perk"><?= icon('check-circle', 17) ?> Unlimited kilometres</span>
          <span class="detail-perk"><?= icon('check-circle', 17) ?> Basic insurance included</span>
          <span class="detail-perk"><?= icon('check-circle', 17) ?> Free cancellation 24h before</span>
        </div>
      </div>
    </div>

    <div>
      <div class="booking-card">
        <div class="booking-price">
          <div class="price"><small>Daily rate</small><?= h(egp($car['DailyRate'])) ?> <span>/ day</span></div>
          <span class="avail <?= $available ? '' : 'unavailable' ?>"><?= $available ? 'Available' : 'Unavailable' ?></span>
        </div>

        <form method="post" action="<?= url('reserve/' . $car['CarID']) ?>" class="booking-fields">
          <div class="field">
            <label for="pickup">Pick-up date & time</label>
            <input class="input" id="pickup" type="datetime-local" name="pickup" value="<?= h($pickup) ?>" required data-pickup>
          </div>
          <div class="field">
            <label for="return">Return date & time</label>
            <input class="input" id="return" type="datetime-local" name="return" value="<?= h($ret) ?>" required data-return>
          </div>
          <div class="booking-row">
            <div class="field">
              <label for="pickup_office">Pick-up office</label>
              <select class="select" id="pickup_office" name="pickup_office">
                <?php foreach ($offices as $o): ?>
                  <option value="<?= (int) $o['OfficeID'] ?>" <?= (int) $o['OfficeID'] === (int) $car['HomeOfficeID'] ? 'selected' : '' ?>><?= h($o['City']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="return_office">Return office</label>
              <select class="select" id="return_office" name="return_office">
                <?php foreach ($offices as $o): ?>
                  <option value="<?= (int) $o['OfficeID'] ?>" <?= (int) $o['OfficeID'] === (int) $car['HomeOfficeID'] ? 'selected' : '' ?>><?= h($o['City']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="estimate">
            <div class="estimate-row"><span><?= h(egp($car['DailyRate'])) ?> × <?= (int) $days ?> day<?= (int) $days !== 1 ? 's' : '' ?></span><strong><?= h(egp($estimate, 2)) ?></strong></div>
            <div class="estimate-row"><span>Deposit at booking (30%)</span><strong><?= h(egp($estimate * 0.3, 2)) ?></strong></div>
            <div class="estimate-row estimate-total"><span>Estimated total</span><strong><?= h(egp($estimate, 2)) ?></strong></div>
          </div>

          <?php if ($userType === 'customer'): ?>
            <button class="btn btn-accent btn-block btn-lg" type="submit" <?= $available ? '' : 'disabled' ?>><?= icon('key', 17) ?> Reserve this car</button>
          <?php else: ?>
            <a class="btn btn-primary btn-block btn-lg" href="<?= url('login', ['next' => url('cars/' . $car['CarID'], ['pickup' => $pickup, 'return' => $ret])]) ?>">Sign in to reserve <?= icon('arrow-right', 16) ?></a>
          <?php endif; ?>
          <p class="booking-note"><?= icon('shield', 12) ?> The 30% deposit (<?= h(egp($estimate * 0.3, 2)) ?>) is recorded now. The balance is settled at the counter.</p>
        </form>

        <?php if (!$available): ?>
          <div class="note-box"><?= icon('alert', 14) ?> This car is not free for the selected dates. Change the dates above or browse <a href="<?= url('fleet') ?>" style="text-decoration:underline">other available cars</a>.</div>
        <?php endif; ?>
      </div>

      <div class="panel" style="margin-top:16px">
        <div class="panel-head">
          <div>
            <h3 class="panel-title">Pick-up office</h3>
            <p class="panel-sub">Where this car lives</p>
          </div>
          <?= icon('pin', 18) ?>
        </div>
        <div class="detail-list">
          <div class="detail-row"><span>Office</span><strong><?= h($car['OfficeName']) ?></strong></div>
          <div class="detail-row"><span>Location</span><strong><?= h($car['City']) ?></strong></div>
          <div class="detail-row"><span>Assistance</span><strong>24/7 roadside cover</strong></div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($similar): ?>
    <section class="section-tight">
      <div class="section-head">
        <div>
          <span class="eyebrow">You may also like</span>
          <h2 class="section-title" style="margin-top:10px;font-size:34px">Similar cars, <em>same easy booking.</em></h2>
        </div>
      </div>
      <div class="similar-grid">
        <?php foreach ($similar as $item): ?>
          <?= car_card($item, $pickup, $ret, (int) $days) ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>
