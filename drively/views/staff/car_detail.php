<?php
$openBookings = count(array_filter($reservations, static fn ($r) => in_array($r['StatusCode'], ['RESERVED', 'PICKED_UP'], true)));
?>
<div class="car-head">
  <div>
    <div class="breadcrumb" style="margin-bottom:12px">
      <a href="<?= url('staff/cars') ?>">Fleet</a><span class="sep">/</span><span><?= h($car['PlateID']) ?></span>
    </div>
    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
      <h1><?= h($car['Manufacturer'] . ' ' . $car['ModelName']) ?></h1>
      <span class="status <?= status_class($car['StatusCode']) ?>" style="font-size:10px;padding:7px 12px"><?= h($statusLabels[$car['StatusCode']] ?? $car['StatusCode']) ?></span>
    </div>
    <div class="sub">
      <span class="plate"><?= h($car['PlateID']) ?></span>
      <span><?= (int) $car['ProductionYear'] ?></span><span>·</span>
      <span><?= h($car['Color']) ?></span><span>·</span>
      <span><?= h($car['Category']) ?></span><span>·</span>
      <span><?= h($car['OfficeName']) ?></span>
    </div>
  </div>
  <div style="display:flex;gap:8px">
    <a class="btn btn-ghost btn-sm" href="<?= url('staff/cars') ?>"><?= icon('arrow-left', 14) ?> Fleet</a>
    <a class="btn btn-primary btn-sm" href="<?= url('staff/cars/new') ?>"><?= icon('plus', 14) ?> Add car</a>
  </div>
</div>

<div class="detail-cols">
  <div>
    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Vehicle record</h3><p class="panel-sub">Attributes stored in the Car and CarModel tables</p></div>
        <?= icon('car', 18) ?>
      </div>
      <div class="info-grid">
        <div class="info-cell"><span>Plate</span><strong><?= h($car['PlateID']) ?></strong></div>
        <div class="info-cell"><span>Make & model</span><strong><?= h($car['Manufacturer'] . ' ' . $car['ModelName']) ?></strong></div>
        <div class="info-cell"><span>Production year</span><strong><?= (int) $car['ProductionYear'] ?></strong></div>
        <div class="info-cell"><span>Category</span><strong><?= h($car['Category']) ?></strong></div>
        <div class="info-cell"><span>Transmission</span><strong><?= h($car['Transmission']) ?></strong></div>
        <div class="info-cell"><span>Fuel</span><strong><?= h($car['FuelType']) ?></strong></div>
        <div class="info-cell"><span>Seats</span><strong><?= (int) $car['Seats'] ?></strong></div>
        <div class="info-cell"><span>Odometer</span><strong><?= number_format((int) $car['CurrentOdometer']) ?> km</strong></div>
        <div class="info-cell"><span>Daily rate</span><strong><?= h(egp($car['DailyRate'], 2)) ?></strong></div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Status history</h3><p class="panel-sub">Append-only audit trail · <?= count($logs) ?> entries</p></div>
        <?= icon('refresh', 18) ?>
      </div>
      <div class="timeline">
        <?php foreach ($logs as $i => $log): ?>
          <div class="timeline-item <?= $i === 0 ? 'is-current' : '' ?>">
            <span class="timeline-dot"></span>
            <div class="timeline-body">
              <strong><?= h($log['StatusName']) ?></strong>
              <span><?= h(($log['Reason'] ?: 'No reason recorded') . ' · by ' . $log['ChangedBy']) ?></span>
            </div>
            <span class="timeline-time"><?= h(short_dt($log['ChangedAt'])) ?></span>
          </div>
        <?php endforeach; ?>
        <?php if (!$logs): ?>
          <p class="section-note" style="font-size:11px">No status entries yet.</p>
        <?php endif; ?>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Reservations</h3><p class="panel-sub"><?= count($reservations) ?> booking<?= count($reservations) !== 1 ? 's' : '' ?> for this car</p></div>
        <a class="btn-link" href="<?= url('staff/reservations', ['q' => $car['PlateID']]) ?>">Open list <?= icon('arrow-right', 12) ?></a>
      </div>
      <?php if ($reservations): ?>
        <div class="table-wrap">
          <table class="data" style="min-width:0">
            <thead><tr><th>Ref</th><th>Customer</th><th>Dates</th><th>Status</th><th class="num">Total</th></tr></thead>
            <tbody>
              <?php foreach ($reservations as $r): ?>
                <tr>
                  <td class="cell-mono">#<?= sprintf('%05d', (int) $r['ReservationID']) ?></td>
                  <td><?= h($r['FirstName'] . ' ' . $r['LastName']) ?></td>
                  <td><?= h(short_dt($r['PickupDateTime']) . ' → ' . short_dt($r['ReturnDateTime'])) ?></td>
                  <td><span class="status <?= status_class($r['StatusCode']) ?>"><?= h($r['StatusName']) ?></span></td>
                  <td class="num"><?= h(egp($r['TotalAmount'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="section-note" style="font-size:11.5px">This car has not been rented yet.</p>
      <?php endif; ?>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Maintenance</h3><p class="panel-sub"><?= count($maintenance) ?> record<?= count($maintenance) !== 1 ? 's' : '' ?></p></div>
        <?= icon('wrench', 18) ?>
      </div>
      <?php if ($maintenance): ?>
        <div class="table-wrap">
          <table class="data" style="min-width:0">
            <thead><tr><th>Period</th><th>Description</th><th>Office</th><th class="num">Cost</th></tr></thead>
            <tbody>
              <?php foreach ($maintenance as $m): ?>
                <tr>
                  <td><?= h(fmt_date($m['StartDate']) . ' → ' . ($m['EndDate'] ? fmt_date($m['EndDate']) : 'Open')) ?></td>
                  <td><?= h($m['Description']) ?></td>
                  <td><?= h($m['OfficeName']) ?></td>
                  <td class="num"><?= h(egp($m['Cost'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="section-note" style="font-size:11.5px">No maintenance recorded. The car is in the rental pool.</p>
      <?php endif; ?>
    </div>
  </div>

  <aside>
    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Car photo</h3><p class="panel-sub">Shown on the public car page</p></div>
        <?= icon('car', 18) ?>
      </div>
      <img src="<?= h(car_photo($car)) ?>" alt="<?= h($car['Manufacturer'] . ' ' . $car['ModelName']) ?>" style="width:100%;max-height:190px;object-fit:contain;background:#fff;border:1px solid #e3ded3;border-radius:10px;margin-bottom:12px">
      <form method="post" enctype="multipart/form-data" action="<?= url('staff/cars/' . $car['CarID'] . '/photo') ?>">
        <div class="field">
          <label for="image">Replace photo</label>
          <input class="input" id="image" name="image" type="file" accept="image/jpeg,image/png" required>
          <p class="help">JPG or PNG, up to 5 MB. Resized automatically.</p>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Upload photo</button>
      </form>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Update status</h3><p class="panel-sub">Writes a new audit row</p></div>
      </div>
      <?php if ($activeRental): ?>
        <div class="note-box" style="margin-top:0;margin-bottom:12px"><?= icon('alert', 14) ?> This car has an active rental. Process the return before changing its status.</div>
      <?php endif; ?>
      <form method="post" action="<?= url('staff/cars/' . $car['CarID'] . '/status') ?>" class="status-form">
        <div class="field">
          <label for="status">New status</label>
          <select class="select" id="status" name="status">
            <option value="ACTIVE" <?= $car['StatusCode'] === 'ACTIVE' ? 'selected' : '' ?>>Active</option>
            <option value="RENTED" <?= $car['StatusCode'] === 'RENTED' ? 'selected' : '' ?>>Rented</option>
            <option value="OUT_OF_SERVICE" <?= $car['StatusCode'] === 'OUT_OF_SERVICE' ? 'selected' : '' ?>>Out of service</option>
          </select>
        </div>
        <div class="field">
          <label for="reason">Reason</label>
          <input class="input" id="reason" name="reason" placeholder="e.g. scheduled maintenance" maxlength="120">
        </div>
        <button class="btn btn-primary btn-block" type="submit">Save status</button>
      </form>
      <div class="note-box"><?= icon('shield', 14) ?> Status changes are transactional: the car row and the log entry commit together or not at all.</div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Rental readiness</h3><p class="panel-sub">Derived from current data</p></div>
      </div>
      <div class="detail-list">
        <div class="detail-row"><span>Current status</span><strong><?= h($statusLabels[$car['StatusCode']] ?? $car['StatusCode']) ?></strong></div>
        <div class="detail-row"><span>Open bookings</span><strong><?= $openBookings ?></strong></div>
        <div class="detail-row"><span>Lifetime bookings</span><strong><?= count($reservations) ?></strong></div>
        <div class="detail-row"><span>Maintenance records</span><strong><?= count($maintenance) ?></strong></div>
      </div>
    </div>
  </aside>
</div>
