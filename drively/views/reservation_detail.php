<section class="page-head" style="padding-bottom:18px">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= url('') ?>">Home</a><span class="sep">/</span>
      <a href="<?= url('account/reservations') ?>">My reservations</a><span class="sep">/</span>
      <span>#<?= sprintf('%05d', (int) $r['ReservationID']) ?></span>
    </div>
    <div class="page-head-row">
      <div>
        <span class="eyebrow">Reservation detail</span>
        <h1 class="page-title" style="margin-top:12px">Trip #<?= sprintf('%05d', (int) $r['ReservationID']) ?></h1>
      </div>
      <span class="status <?= status_class($r['StatusCode']) ?>" style="font-size:10px;padding:7px 12px"><?= h($r['StatusName']) ?></span>
    </div>
  </div>
</section>

<div class="container">
  <div class="trip-detail-grid">
    <div>
      <div class="panel">
        <div class="trip-hero">
          <div class="trip-thumb">
            <img src="<?= h(car_photo($r)) ?>" alt="<?= h($r['Manufacturer'] . ' ' . $r['ModelName']) ?>">
          </div>
          <div>
            <span class="eyebrow"><?= h($r['Category'] . ' · ' . $r['PlateID']) ?></span>
            <h2 style="font-family:var(--font-serif);font-size:34px;font-weight:400;margin-top:8px"><?= h($r['Manufacturer'] . ' ' . $r['ModelName']) ?></h2>
            <p class="trip-meta"><?= h($r['ProductionYear'] . ' · ' . $r['Color'] . ' · ' . $r['Transmission'] . ' · ' . $r['FuelType']) ?></p>
            <div class="stepper">
              <div class="step done"><span class="step-dot"></span><span>Reserved</span></div>
              <?php if (in_array($r['StatusCode'], ['CANCELLED', 'NO_SHOW'], true)): ?>
                <div class="step cancelled"><span class="step-dot"></span><span><?= $r['StatusCode'] === 'CANCELLED' ? 'Cancelled' : 'No show' ?></span></div>
                <div class="step"><span class="step-dot"></span><span>—</span></div>
              <?php else: ?>
                <div class="step <?= $r['StatusCode'] === 'RETURNED' ? 'done' : ($r['StatusCode'] === 'PICKED_UP' ? 'current' : '') ?>"><span class="step-dot"></span><span>Picked up</span></div>
                <div class="step <?= $r['StatusCode'] === 'RETURNED' ? 'done' : '' ?>"><span class="step-dot"></span><span>Returned</span></div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head">
          <div>
            <h3 class="panel-title">Trip details</h3>
            <p class="panel-sub">Driver, offices and schedule</p>
          </div>
          <?= icon('file', 18) ?>
        </div>
        <div class="detail-list">
          <div class="detail-row"><span>Driver</span><strong><?= h($r['FirstName'] . ' ' . $r['LastName']) ?></strong></div>
          <div class="detail-row"><span>Licence</span><strong><?= h($r['LicenseNumber']) ?></strong></div>
          <div class="detail-row"><span>Pick-up</span><strong><?= h(fmt_dt($r['PickupDateTime'])) ?></strong></div>
          <div class="detail-row"><span>Return</span><strong><?= h(fmt_dt($r['ReturnDateTime'])) ?></strong></div>
          <div class="detail-row"><span>Pick-up office</span><strong><?= h($r['PickupOffice']) ?></strong></div>
          <div class="detail-row"><span>Return office</span><strong><?= h($r['ReturnOffice']) ?></strong></div>
          <div class="detail-row"><span>Daily rate charged</span><strong><?= h(egp($r['DailyRateCharged'], 2)) ?></strong></div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head">
          <div>
            <h3 class="panel-title">Payments</h3>
            <p class="panel-sub"><?= count($payments) ?> record<?= count($payments) !== 1 ? 's' : '' ?> on this reservation</p>
          </div>
          <?= icon('credit-card', 18) ?>
        </div>
        <?php if ($payments): ?>
          <div class="table-wrap">
            <table class="data" style="min-width:0">
              <thead><tr><th>Date</th><th>Type</th><th>Method</th><th class="num">Amount</th></tr></thead>
              <tbody>
                <?php foreach ($payments as $p): ?>
                  <tr>
                    <td><?= h(fmt_date($p['PaymentDate'])) ?></td>
                    <td><span class="cell-strong"><?= h($p['PaymentType']) ?></span><div class="cell-muted" style="font-size:9.5px"><?= h($p['Notes'] ?: '—') ?></div></td>
                    <td><?= h($p['PaymentMethod']) ?></td>
                    <td class="num"><strong><?= h(egp($p['Amount'], 2)) ?></strong></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p class="section-note" style="font-size:12px">No payments recorded yet. A 30% deposit is normally taken at booking.</p>
        <?php endif; ?>
      </div>
    </div>

    <aside>
      <div class="panel">
        <div class="panel-head">
          <div>
            <h3 class="panel-title">Balance</h3>
            <p class="panel-sub">Total for <?= h(fmt_date($r['PickupDateTime'])) ?> → <?= h(fmt_date($r['ReturnDateTime'])) ?></p>
          </div>
        </div>
        <div class="detail-list">
          <div class="detail-row"><span>Reservation total</span><strong><?= h(egp($r['TotalAmount'], 2)) ?></strong></div>
          <div class="detail-row"><span>Paid to date</span><strong><?= h(egp($paid, 2)) ?></strong></div>
          <div class="detail-row total"><span>Balance due</span><strong><?= h(egp($balance, 2)) ?></strong></div>
        </div>

        <?php if (in_array($r['StatusCode'], ['RESERVED', 'PICKED_UP'], true) && $balance > 0): ?>
          <form method="post" action="<?= url('account/reservations/' . $r['ReservationID'] . '/pay') ?>" class="pay-form">
            <h4>Make a payment</h4>
            <div class="form-row">
              <div class="field">
                <label for="amount">Amount</label>
                <input class="input" id="amount" name="amount" type="number" min="1" step="0.01" max="<?= h(number_format($balance, 2, '.', '')) ?>" value="<?= h(number_format($balance, 2, '.', '')) ?>" required>
              </div>
              <div class="field">
                <label for="method">Method</label>
                <select class="select" id="method" name="method">
                  <option>Card</option><option>Cash</option><option>Online</option>
                </select>
              </div>
            </div>
            <button class="btn btn-accent btn-block" type="submit" style="margin-top:10px"><?= icon('credit-card', 15) ?> Pay <?= h(egp($balance, 2)) ?></button>
          </form>
        <?php elseif ($balance <= 0): ?>
          <div class="note-box" style="color:var(--green)"><?= icon('check-circle', 14) ?> This reservation is paid in full. No balance remains.</div>
        <?php endif; ?>

        <?php if ($r['StatusCode'] === 'RESERVED'): ?>
          <form method="post" action="<?= url('account/reservations/' . $r['ReservationID'] . '/cancel') ?>" class="action-row" data-confirm="Cancel this reservation? The deposit is non-refundable.">
            <button class="btn btn-danger-ghost btn-sm btn-block" type="submit">Cancel reservation</button>
          </form>
        <?php endif; ?>
      </div>

      <div class="panel">
        <div class="panel-head">
          <div>
            <h3 class="panel-title">Need a hand?</h3>
            <p class="panel-sub">We are one call away</p>
          </div>
          <?= icon('phone', 18) ?>
        </div>
        <div class="detail-list">
          <div class="detail-row"><span>Reservations</span><strong>+20 2 2555 0101</strong></div>
          <div class="detail-row"><span>Roadside</span><strong>24/7 assistance</strong></div>
          <div class="detail-row"><span>Email</span><strong>hello@drively.example</strong></div>
        </div>
        <div class="note-box"><?= icon('shield', 14) ?> Late returns are charged at 125% of the daily rate for each extra day.</div>
      </div>
    </aside>
  </div>
</div>
