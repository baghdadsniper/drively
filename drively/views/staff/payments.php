<?php
$outstanding = array_sum(array_map(static fn ($r) => (float) $r['balance'], $openReservations));
$collectedToday = array_sum(array_map(
    static fn ($p) => $p['PaymentDate'] === $today ? (float) $p['Amount'] : 0.0,
    $payments
));
?>
<div class="staff-title-row">
  <div>
    <span class="eyebrow">Cash desk</span>
    <h1 class="staff-title" style="margin-top:10px">Record a payment.</h1>
    <p class="staff-sub">Every payment is attached to a reservation, so revenue and balances stay in sync.</p>
  </div>
  <a class="btn btn-ghost" href="<?= url('staff/reports', ['report' => 'r4']) ?>"><?= icon('chart', 15) ?> Daily payments report</a>
</div>

<div class="report-summary" style="margin-bottom:16px">
  <div class="report-stat"><span>Open balances</span><strong><?= count($openReservations) ?></strong></div>
  <div class="report-stat"><span>Outstanding</span><strong style="font-size:20px"><?= h(egp($outstanding)) ?></strong></div>
  <div class="report-stat"><span>Collected today</span><strong style="font-size:20px"><?= h(egp($collectedToday)) ?></strong></div>
</div>

<form method="post" class="form-card pay-desk">
  <div class="form-card-head">
    <h3>New payment</h3>
    <p>Apply a payment to an open reservation. The amount cannot exceed the remaining balance.</p>
  </div>
  <div class="form-grid form-grid-3">
    <div class="field span-2">
      <label for="reservation_id">Reservation</label>
      <select class="select" id="reservation_id" name="reservation_id" required data-balance-select>
        <option value="">Choose an open reservation</option>
        <?php foreach ($openReservations as $r): ?>
          <option value="<?= (int) $r['ReservationID'] ?>" data-balance="<?= h(number_format((float) $r['balance'], 2, '.', '')) ?>">
            #<?= sprintf('%05d', (int) $r['ReservationID']) ?> · <?= h($r['FirstName'] . ' ' . $r['LastName'] . ' · ' . $r['PlateID'] . ' · ' . egp($r['balance']) . ' due') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="amount">Amount <span class="optional">EGP</span></label>
      <input class="input" id="amount" name="amount" type="number" min="1" step="0.01" required data-balance-target placeholder="0.00">
    </div>
    <div class="field">
      <label for="date">Payment date</label>
      <input class="input" id="date" name="date" type="date" value="<?= h($today) ?>" required>
    </div>
    <div class="field">
      <label for="method">Method</label>
      <select class="select" id="method" name="method">
        <option>Cash</option><option>Card</option><option>Online</option>
      </select>
    </div>
    <div class="field">
      <label for="type">Type</label>
      <select class="select" id="type" name="type">
        <option>Deposit</option><option>Rental</option><option>Late fee</option><option>Damage</option>
      </select>
    </div>
    <div class="field span-3">
      <label for="notes">Notes <span class="optional">optional</span></label>
      <input class="input" id="notes" name="notes" placeholder="Reference or note">
    </div>
  </div>
  <div class="form-actions">
    <span class="help" style="margin-right:auto"><?= icon('shield', 13) ?> Payments commit in a transaction with the reservation.</span>
    <button class="btn btn-primary" type="submit"><?= icon('credit-card', 15) ?> Record payment</button>
  </div>
</form>

<div class="data-card" style="margin-top:16px">
  <div class="data-card-head">
    <div>
      <div class="data-card-title">Recent payments</div>
      <div class="data-card-sub">Last 100 transactions across all offices</div>
    </div>
    <a class="btn-link" href="<?= url('staff/reports', ['report' => 'r4']) ?>">Daily totals <?= icon('arrow-right', 12) ?></a>
  </div>
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>Date</th><th>Reservation</th><th>Customer</th><th>Method</th><th class="num">Amount</th></tr></thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td><?= h(fmt_date($p['PaymentDate'])) ?></td>
            <td class="cell-mono">#<?= sprintf('%05d', (int) $p['ReservationID']) ?></td>
            <td>
              <span class="cell-strong"><?= h($p['FirstName'] . ' ' . $p['LastName']) ?></span>
              <div class="cell-muted" style="font-size:9px"><span class="plate" style="font-size:8.5px;padding:2px 5px"><?= h($p['PlateID']) ?></span> · <?= h($p['PaymentType']) ?></div>
            </td>
            <td><?= h($p['PaymentMethod']) ?></td>
            <td class="num"><strong><?= h(egp($p['Amount'], 2)) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$payments): ?>
          <tr><td colspan="5" style="text-align:center;padding:36px;color:var(--muted)">No payments recorded yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
