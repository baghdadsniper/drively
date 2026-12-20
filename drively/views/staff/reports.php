<div class="staff-title-row">
  <div>
    <span class="eyebrow">Required reports</span>
    <h1 class="staff-title" style="margin-top:10px">The numbers, on demand.</h1>
    <p class="staff-sub">Four operational reports, each generated directly from the database with your chosen parameters.</p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()"><?= icon('download', 14) ?> Print</button>
    <a class="btn btn-primary btn-sm" href="<?= url('staff/reports/export', ['report' => $report, 'start' => $start, 'end' => $end, 'day' => $day, 'customer_id' => $customerId]) ?>"><?= icon('download', 14) ?> Export CSV</a>
  </div>
</div>

<div class="report-tabs" role="tablist">
  <a class="report-tab <?= $report === 'r1' ? 'is-active' : '' ?>" href="<?= url('staff/reports', ['report' => 'r1', 'start' => $start, 'end' => $end]) ?>"><span class="rt-num">R1</span> Reservations in period</a>
  <a class="report-tab <?= $report === 'r2' ? 'is-active' : '' ?>" href="<?= url('staff/reports', ['report' => 'r2', 'day' => $day]) ?>"><span class="rt-num">R2</span> Car status on a day</a>
  <a class="report-tab <?= $report === 'r3' ? 'is-active' : '' ?>" href="<?= url('staff/reports', ['report' => 'r3', 'customer_id' => $customerId]) ?>"><span class="rt-num">R3</span> Customer reservations</a>
  <a class="report-tab <?= $report === 'r4' ? 'is-active' : '' ?>" href="<?= url('staff/reports', ['report' => 'r4', 'start' => $start, 'end' => $end]) ?>"><span class="rt-num">R4</span> Daily payments</a>
</div>

<form class="report-filter-card" method="get" action="<?= url('staff/reports') ?>">
  <input type="hidden" name="report" value="<?= h($report) ?>">
  <?php if (in_array($report, ['r1', 'r4'], true)): ?>
    <div class="field">
      <label for="start">From</label>
      <input class="input input-sm" id="start" type="date" name="start" value="<?= h($start) ?>" required>
    </div>
    <div class="field">
      <label for="end">To</label>
      <input class="input input-sm" id="end" type="date" name="end" value="<?= h($end) ?>" required>
    </div>
  <?php elseif ($report === 'r2'): ?>
    <div class="field grow">
      <label for="day">Status on date</label>
      <input class="input input-sm" id="day" type="date" name="day" value="<?= h($day) ?>" required>
    </div>
    <div class="field grow" style="max-width:420px">
      <label>How it works</label>
      <div class="summary-pill" style="width:100%;justify-content:flex-start"><?= icon('clock', 14) ?> Latest status log entry before midnight</div>
    </div>
  <?php else: ?>
    <div class="field grow" style="max-width:380px">
      <label for="customer_id">Customer</label>
      <select class="select input-sm" id="customer_id" name="customer_id" required>
        <?php foreach ($customers as $c): ?>
          <option value="<?= (int) $c['CustomerID'] ?>" <?= (int) $c['CustomerID'] === (int) $customerId ? 'selected' : '' ?>><?= h($c['FirstName'] . ' ' . $c['LastName'] . ' · ' . $c['Email']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php endif; ?>
  <button class="btn btn-primary btn-sm" type="submit"><?= icon('search', 14) ?> Run report</button>
</form>

<?php if ($report === 'r1'): ?>
  <div class="report-summary">
    <div class="report-stat"><span>Reservations</span><strong><?= (int) $summary['count'] ?></strong></div>
    <div class="report-stat"><span>Reservation value</span><strong style="font-size:20px"><?= h(egp($summary['total'])) ?></strong></div>
    <div class="report-stat"><span>Period</span><strong style="font-size:16px"><?= h(fmt_date($start)) ?> → <?= h(fmt_date($end)) ?></strong></div>
    <div class="report-stat"><span>Includes</span><strong style="font-size:14px">All car & customer fields</strong></div>
  </div>
<?php elseif ($report === 'r2'): ?>
  <div class="report-summary">
    <div class="report-stat"><span>Cars tracked</span><strong><?= (int) $summary['count'] ?></strong></div>
    <?php foreach ($summary as $k => $v): ?>
      <?php if ($k !== 'count'): ?>
        <div class="report-stat"><span><?= h($k) ?></span><strong><?= (int) $v ?></strong></div>
      <?php endif; ?>
    <?php endforeach; ?>
    <div class="report-stat"><span>Snapshot date</span><strong style="font-size:16px"><?= h(fmt_date($day)) ?></strong></div>
  </div>
<?php elseif ($report === 'r3'): ?>
  <?php if ($customer): ?>
    <div class="data-card" style="margin-bottom:16px">
      <div class="report-customer">
        <span class="avatar avatar-lg"><?= h(initials($customer['FirstName'] . ' ' . $customer['LastName'])) ?></span>
        <div>
          <h3><?= h($customer['FirstName'] . ' ' . $customer['LastName']) ?></h3>
          <p><?= h($customer['Email'] . ' · ' . $customer['Phone'] . ' · ' . $customer['AddressLine'] . ', ' . $customer['City']) ?></p>
        </div>
        <div class="rc-meta">
          <div><span>Licence</span><strong><?= h($customer['LicenseNumber']) ?></strong></div>
          <div><span>Reservations</span><strong><?= (int) $summary['count'] ?></strong></div>
          <div><span>Total value</span><strong><?= h(egp($summary['total'])) ?></strong></div>
        </div>
      </div>
    </div>
  <?php endif; ?>
<?php else: ?>
  <div class="report-summary">
    <div class="report-stat"><span>Days with payments</span><strong><?= (int) $summary['count'] ?></strong></div>
    <div class="report-stat"><span>Payments recorded</span><strong><?= (int) $summary['payments'] ?></strong></div>
    <div class="report-stat"><span>Total collected</span><strong style="font-size:20px"><?= h(egp($summary['total'])) ?></strong></div>
    <div class="report-stat"><span>Period</span><strong style="font-size:16px"><?= h(fmt_date($start)) ?> → <?= h(fmt_date($end)) ?></strong></div>
  </div>
<?php endif; ?>

<div class="data-card">
  <div class="report-head">
    <div>
      <h3>
        <?php if ($report === 'r1'): ?>R1 · Reservations from <?= h(fmt_date($start)) ?> to <?= h(fmt_date($end)) ?>
        <?php elseif ($report === 'r2'): ?>R2 · Car status on <?= h(fmt_date($day)) ?>
        <?php elseif ($report === 'r3'): ?>R3 · Reservations for <?= h($customer ? $customer['FirstName'] . ' ' . $customer['LastName'] : 'customer') ?>
        <?php else: ?>R4 · Daily payments from <?= h(fmt_date($start)) ?> to <?= h(fmt_date($end)) ?><?php endif; ?>
      </h3>
      <p><?= count($rows) ?> row<?= count($rows) !== 1 ? 's' : '' ?> · generated from live data · export includes all columns</p>
    </div>
    <div class="report-head-actions">
      <a class="btn btn-ghost btn-sm" href="<?= url('staff/reports/export', ['report' => $report, 'start' => $start, 'end' => $end, 'day' => $day, 'customer_id' => $customerId]) ?>"><?= icon('download', 13) ?> CSV</a>
    </div>
  </div>

  <?php if ($rows): ?>
    <div class="table-wrap">
      <?php if ($report === 'r1'): ?>
        <table class="data">
          <thead><tr><th>Ref</th><th>Pick-up</th><th>Return</th><th>Customer</th><th>Contact</th><th>Car</th><th>Plate</th><th>Offices</th><th>Status</th><th class="num">Total</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td class="cell-mono">#<?= sprintf('%05d', (int) $r['ReservationID']) ?></td>
                <td><?= h(short_dt($r['PickupDateTime'])) ?></td>
                <td><?= h(short_dt($r['ReturnDateTime'])) ?></td>
                <td><span class="cell-strong"><?= h($r['FirstName'] . ' ' . $r['LastName']) ?></span><div class="cell-muted" style="font-size:9px">Licence <?= h($r['LicenseNumber']) ?></div></td>
                <td><?= h($r['Email']) ?><div class="cell-muted" style="font-size:9px"><?= h($r['Phone']) ?></div></td>
                <td><?= h($r['Manufacturer'] . ' ' . $r['ModelName']) ?><div class="cell-muted" style="font-size:9px"><?= h($r['Category'] . ' · ' . $r['Transmission']) ?></div></td>
                <td><span class="plate"><?= h($r['PlateID']) ?></span></td>
                <td><?= h($r['PickupOffice']) ?><div class="cell-muted" style="font-size:9px">→ <?= h($r['ReturnOffice']) ?></div></td>
                <td><span class="status <?= status_class($r['StatusCode']) ?>"><?= h($r['ReservationStatus']) ?></span></td>
                <td class="num"><?= h(egp($r['TotalAmount'], 2)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php elseif ($report === 'r2'): ?>
        <table class="data">
          <thead><tr><th>Plate</th><th>Car</th><th>Home office</th><th>Status on day</th><th>Last change</th><th>Reason</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><span class="plate"><?= h($r['PlateID']) ?></span></td>
                <td><span class="cell-strong"><?= h($r['Manufacturer'] . ' ' . $r['ModelName']) ?></span><div class="cell-muted" style="font-size:9px"><?= h($r['ProductionYear'] . ' · ' . $r['Color']) ?></div></td>
                <td><?= h($r['OfficeName']) ?></td>
                <td><span class="status <?= status_class(str_replace(' ', '_', $r['StatusOnDay'])) ?>"><?= h($r['StatusOnDay']) ?></span></td>
                <td><?= h($r['ChangedAt'] ? short_dt($r['ChangedAt']) : '—') ?></td>
                <td class="cell-muted"><?= h($r['Reason'] ?: '—') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php elseif ($report === 'r3'): ?>
        <table class="data">
          <thead><tr><th>Ref</th><th>Pick-up</th><th>Return</th><th>Car model</th><th>Plate</th><th>Status</th><th class="num">Total</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td class="cell-mono">#<?= sprintf('%05d', (int) $r['ReservationID']) ?></td>
                <td><?= h(short_dt($r['PickupDateTime'])) ?></td>
                <td><?= h(short_dt($r['ReturnDateTime'])) ?></td>
                <td><span class="cell-strong"><?= h($r['Manufacturer'] . ' ' . $r['ModelName']) ?></span></td>
                <td><span class="plate"><?= h($r['PlateID']) ?></span></td>
                <td><span class="status <?= status_class($r['StatusCode']) ?>"><?= h($r['ReservationStatus']) ?></span></td>
                <td class="num"><?= h(egp($r['TotalAmount'], 2)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <table class="data">
          <thead><tr><th>Date</th><th class="num">Payments</th><th class="num">Collected</th><th class="num">Average</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><span class="cell-strong"><?= h(fmt_date($r['PaymentDate'])) ?></span></td>
                <td class="num"><?= (int) $r['NumberOfPayments'] ?></td>
                <td class="num"><strong><?= h(egp($r['TotalCollected'], 2)) ?></strong></td>
                <td class="num"><?= h(egp((float) $r['TotalCollected'] / max(1, (int) $r['NumberOfPayments']), 2)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div style="padding:48px 24px;text-align:center">
      <span class="empty-icon"><?= icon('chart', 22) ?></span>
      <h3 style="font-family:var(--font-serif);font-size:28px;font-weight:400">No rows for these parameters.</h3>
      <p style="color:var(--muted);font-size:12px;margin-top:6px">Try a wider date range or a different customer.</p>
    </div>
  <?php endif; ?>
</div>

<p class="section-note" style="margin-top:14px;font-size:11px">
  R1 returns every reservation whose pickup falls in the period, with all car and customer fields.
  R2 reconstructs the status at the end of the chosen day from the append-only status log.
  R3 filters by customer and includes model and plate. R4 groups payments by date.
</p>
