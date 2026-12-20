<div class="car-head">
  <div>
    <div class="breadcrumb" style="margin-bottom:12px">
      <a href="<?= url('staff/reservations') ?>">Reservations</a><span class="sep">/</span><span>#<?= sprintf('%05d', (int) $r['ReservationID']) ?></span>
    </div>
    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
      <h1><?= h($r['Manufacturer'] . ' ' . $r['ModelName']) ?></h1>
      <span class="status <?= status_class($r['StatusCode']) ?>" style="font-size:10px;padding:7px 12px"><?= h($r['StatusName']) ?></span>
    </div>
    <div class="sub">
      <span class="plate"><?= h($r['PlateID']) ?></span>
      <span><?= h($r['FirstName'] . ' ' . $r['LastName']) ?></span><span>·</span>
      <span><?= h(short_dt($r['PickupDateTime']) . ' → ' . short_dt($r['ReturnDateTime'])) ?></span>
    </div>
  </div>
  <div style="display:flex;gap:8px">
    <a class="btn btn-ghost btn-sm" href="<?= url('staff/reservations') ?>"><?= icon('arrow-left', 14) ?> All reservations</a>
  </div>
</div>

<div class="detail-cols">
  <div>
    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Trip details</h3><p class="panel-sub">Customer, car and schedule</p></div>
        <?= icon('clipboard', 18) ?>
      </div>
      <div class="trip-hero">
        <div class="trip-thumb">
          <img src="<?= h(car_photo($r)) ?>" alt="">
        </div>
        <div>
          <h2 style="font-family:var(--font-serif);font-size:34px;font-weight:400"><?= h($r['Manufacturer'] . ' ' . $r['ModelName']) ?></h2>
          <p class="trip-meta"><?= h($r['ProductionYear'] . ' · ' . $r['Color'] . ' · ' . $r['Transmission'] . ' · ' . $r['FuelType'] . ' · ' . $r['Seats'] . ' seats') ?></p>
          <div class="stepper" style="margin-top:18px">
            <div class="step done"><span class="step-dot"></span><span>Reserved</span></div>
            <?php if (in_array($r['StatusCode'], ['CANCELLED', 'NO_SHOW'], true)): ?>
              <div class="step cancelled"><span class="step-dot"></span><span><?= h($r['StatusName']) ?></span></div>
              <div class="step"><span class="step-dot"></span><span>—</span></div>
            <?php else: ?>
              <div class="step <?= $r['StatusCode'] === 'RETURNED' ? 'done' : ($r['StatusCode'] === 'PICKED_UP' ? 'current' : '') ?>"><span class="step-dot"></span><span>Picked up</span></div>
              <div class="step <?= $r['StatusCode'] === 'RETURNED' ? 'done' : '' ?>"><span class="step-dot"></span><span>Returned</span></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="info-grid" style="margin-top:18px">
        <div class="info-cell"><span>Pick-up</span><strong><?= h(fmt_dt($r['PickupDateTime'])) ?></strong></div>
        <div class="info-cell"><span>Return</span><strong><?= h(fmt_dt($r['ReturnDateTime'])) ?></strong></div>
        <div class="info-cell"><span>Duration</span><strong>See rate below</strong></div>
        <div class="info-cell"><span>Pick-up office</span><strong><?= h($r['PickupOffice']) ?></strong></div>
        <div class="info-cell"><span>Return office</span><strong><?= h($r['ReturnOffice']) ?></strong></div>
        <div class="info-cell"><span>Daily rate charged</span><strong><?= h(egp($r['DailyRateCharged'], 2)) ?></strong></div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Payments</h3><p class="panel-sub"><?= count($payments) ?> record<?= count($payments) !== 1 ? 's' : '' ?> · <?= h(egp($paid, 2)) ?> collected</p></div>
        <a class="btn-link" href="<?= url('staff/payments') ?>">Record payment <?= icon('arrow-right', 12) ?></a>
      </div>
      <?php if ($payments): ?>
        <div class="table-wrap">
          <table class="data" style="min-width:0">
            <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Notes</th><th class="num">Amount</th></tr></thead>
            <tbody>
              <?php foreach ($payments as $p): ?>
                <tr>
                  <td><?= h(fmt_date($p['PaymentDate'])) ?></td>
                  <td><?= h($p['PaymentType']) ?></td>
                  <td><?= h($p['PaymentMethod']) ?></td>
                  <td class="cell-muted"><?= h($p['Notes'] ?: '—') ?></td>
                  <td class="num"><strong><?= h(egp($p['Amount'], 2)) ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="section-note" style="font-size:11.5px">No payment has been recorded for this reservation.</p>
      <?php endif; ?>
    </div>
  </div>

  <aside>
    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Counter actions</h3><p class="panel-sub">State transitions are transactional</p></div>
      </div>

      <?php if ($r['StatusCode'] === 'RESERVED'): ?>
        <form method="post" action="<?= url('staff/reservations/' . $r['ReservationID'] . '/pickup') ?>" data-confirm="Confirm pickup for reservation #<?= sprintf('%05d', (int) $r['ReservationID']) ?>?">
          <button class="btn btn-accent btn-block" type="submit"><?= icon('key', 16) ?> Confirm pickup</button>
        </form>
        <p class="help" style="margin-top:7px">Sets the reservation to Picked Up, the car to Rented and writes a status log entry.</p>
      <?php elseif ($r['StatusCode'] === 'PICKED_UP'): ?>
        <form method="post" action="<?= url('staff/reservations/' . $r['ReservationID'] . '/return') ?>" data-confirm="Confirm return? Any outstanding balance will be recorded as paid.">
          <div class="field" style="margin-bottom:9px">
            <label for="method">Payment method for balance</label>
            <select class="select" id="method" name="method">
              <option>Cash</option><option>Card</option><option>Online</option>
            </select>
          </div>
          <button class="btn btn-primary btn-block" type="submit"><?= icon('refresh', 16) ?> Process return</button>
        </form>
        <p class="help" style="margin-top:7px">Sets the car back to Active and records the final payment, including any late fee.</p>
      <?php elseif ($r['StatusCode'] === 'RETURNED'): ?>
        <div class="note-box" style="margin-top:0;color:var(--green)"><?= icon('check-circle', 14) ?> This rental is complete. The car is back in the pool.</div>
      <?php else: ?>
        <div class="note-box" style="margin-top:0"><?= icon('alert', 14) ?> This reservation is <?= h(strtolower($r['StatusName'])) ?>. No counter action is available.</div>
      <?php endif; ?>

      <?php if ($r['StatusCode'] === 'RESERVED'): ?>
        <form method="post" action="<?= url('staff/reservations/' . $r['ReservationID'] . '/cancel') ?>" data-confirm="Cancel this reservation? This cannot be undone." style="margin-top:9px">
          <button class="btn btn-danger-ghost btn-block btn-sm" type="submit">Cancel reservation</button>
        </form>
      <?php endif; ?>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Customer</h3><p class="panel-sub">Account holder</p></div>
        <span class="avatar avatar-lg"><?= h(initials($r['FirstName'] . ' ' . $r['LastName'])) ?></span>
      </div>
      <div class="detail-list">
        <div class="detail-row"><span>Name</span><strong><?= h($r['FirstName'] . ' ' . $r['LastName']) ?></strong></div>
        <div class="detail-row"><span>Email</span><strong><?= h($r['Email']) ?></strong></div>
        <div class="detail-row"><span>Phone</span><strong><?= h($r['Phone']) ?></strong></div>
        <div class="detail-row"><span>Licence</span><strong><?= h($r['LicenseNumber']) ?></strong></div>
      </div>
      <a class="btn btn-ghost btn-sm btn-block" style="margin-top:12px" href="<?= url('staff/reservations', ['q' => $r['LastName']]) ?>">Other bookings</a>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div><h3 class="panel-title">Invoice</h3><p class="panel-sub">Snapshot of the agreed price</p></div>
      </div>
      <div class="detail-list">
        <div class="detail-row"><span>Reservation total</span><strong><?= h(egp($r['TotalAmount'], 2)) ?></strong></div>
        <div class="detail-row"><span>Paid to date</span><strong><?= h(egp($paid, 2)) ?></strong></div>
        <div class="detail-row total"><span>Balance</span><strong><?= h(egp($balance, 2)) ?></strong></div>
      </div>
      <div class="note-box"><?= icon('credit-card', 14) ?> Cancel or return actions update the reservation, the car status, the status log and the payment together.</div>
    </div>
  </aside>
</div>
