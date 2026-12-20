<?php $chartMax = $chart ? max(array_column($chart, 'amount')) : 0; ?>
<div class="staff-title-row">
  <div>
    <span class="eyebrow">Live operations</span>
    <h1 class="staff-title" style="margin-top:10px">Fleet at a glance.</h1>
    <p class="staff-sub">Everything that needs attention today, in one place.</p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a class="btn btn-ghost btn-sm" href="<?= url('staff/reports') ?>"><?= icon('chart', 15) ?> Reports</a>
    <a class="btn btn-primary btn-sm" href="<?= url('staff/cars/new') ?>"><?= icon('plus', 15) ?> Add car</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Cars on rent <?= icon('car', 15) ?></div>
    <div class="stat-value"><?= (int) $counts['rented'] ?></div>
    <div class="stat-delta"><span class="up"><?= (int) $counts['utilization'] ?>%</span> of the <?= (int) $counts['total'] ?>-car fleet</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Available now <?= icon('check-circle', 15) ?></div>
    <div class="stat-value"><?= (int) $counts['active'] ?></div>
    <div class="stat-delta">Ready to be booked at any office</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Revenue this month <?= icon('credit-card', 15) ?></div>
    <div class="stat-value" style="font-size:29px"><?= h(egp($counts['month_revenue'])) ?></div>
    <div class="stat-delta">All payments recorded since the 1st</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Open reservations <?= icon('clipboard', 15) ?></div>
    <div class="stat-value"><?= (int) $counts['open_res'] ?></div>
    <div class="stat-delta"><span class="stat-warn"><?= (int) $counts['today_returns'] ?></span> returns due today</div>
  </div>
</div>

<div class="dash-grid">
  <div class="panel-flat">
    <div class="panel-head">
      <div>
        <h3 class="panel-title">Payments · last 7 days</h3>
        <p class="panel-sub">Daily collected amount across all offices</p>
      </div>
      <a class="btn-link" href="<?= url('staff/payments') ?>">All payments <?= icon('arrow-right', 12) ?></a>
    </div>
    <div class="chart-wrap">
      <div class="chart-axis">
        <span>EGP</span>
        <span><?= h(egp($chartMax)) ?></span>
        <span>0</span>
      </div>
      <div class="chart-bars">
        <?php foreach ($chart as $c): ?>
          <div class="bar-col">
            <div class="bar-tip"><?= h(egp($c['amount'])) ?></div>
            <div class="bar" style="height: <?= (int) $c['height'] ?>%"></div>
            <span><?= h($c['day']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="dash-stack">
    <div class="panel-flat">
      <div class="panel-head">
        <div>
          <h3 class="panel-title">Out of service</h3>
          <p class="panel-sub">Cars blocked from the rental pool</p>
        </div>
        <span class="nav-badge" style="background:var(--danger)"><?= count($outCars) ?></span>
      </div>
      <?php if ($outCars): ?>
        <div class="mini-list">
          <?php foreach ($outCars as $car): ?>
            <div class="mini-row">
              <span class="mini-plate"><?= h($car['PlateID']) ?></span>
              <span class="mini-name"><?= h($car['Manufacturer'] . ' ' . $car['ModelName']) ?></span>
              <a class="table-link" href="<?= url('staff/cars/' . $car['CarID']) ?>">View</a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="section-note" style="font-size:11px">Every car is currently in the rental pool.</p>
      <?php endif; ?>
    </div>

    <div class="panel-flat">
      <div class="panel-head">
        <div>
          <h3 class="panel-title">Quick actions</h3>
          <p class="panel-sub">Common counter tasks</p>
        </div>
      </div>
      <div class="quick-grid">
        <a class="quick-action" href="<?= url('staff/reservations', ['status' => 'RESERVED']) ?>"><?= icon('key', 19) ?> Process pickup</a>
        <a class="quick-action" href="<?= url('staff/reservations', ['status' => 'PICKED_UP']) ?>"><?= icon('refresh', 19) ?> Process return</a>
        <a class="quick-action" href="<?= url('staff/payments') ?>"><?= icon('credit-card', 19) ?> Record payment</a>
        <a class="quick-action" href="<?= url('staff/cars/new') ?>"><?= icon('plus', 19) ?> Register car</a>
      </div>
    </div>
  </div>
</div>

<div class="data-card" style="margin-top:16px">
  <div class="data-card-head">
    <div>
      <div class="data-card-title">Latest reservations</div>
      <div class="data-card-sub">Newest bookings across all offices</div>
    </div>
    <a class="btn-link" href="<?= url('staff/reservations') ?>">View all <?= icon('arrow-right', 12) ?></a>
  </div>
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr><th>Ref</th><th>Customer</th><th>Car</th><th>Pick-up</th><th>Status</th><th class="num">Total</th><th class="num">Balance</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td class="cell-mono">#<?= sprintf('%05d', (int) $r['ReservationID']) ?></td>
            <td>
              <div class="person-cell">
                <span class="avatar"><?= h(initials($r['FirstName'] . ' ' . $r['LastName'])) ?></span>
                <div><strong><?= h($r['FirstName'] . ' ' . $r['LastName']) ?></strong><span><?= h($r['Phone']) ?></span></div>
              </div>
            </td>
            <td><span class="cell-strong"><?= h($r['Manufacturer'] . ' ' . $r['ModelName']) ?></span><div class="cell-mono"><?= h($r['PlateID']) ?></div></td>
            <td><?= h(short_dt($r['PickupDateTime'])) ?></td>
            <td><span class="status <?= status_class($r['StatusCode']) ?>"><?= h($r['StatusName']) ?></span></td>
            <td class="num"><?= h(egp($r['TotalAmount'])) ?></td>
            <td class="num <?= $r['balance'] <= 0 ? 'cell-muted' : '' ?>"><?= h(egp($r['balance'])) ?></td>
            <td class="cell-actions"><a class="table-link" href="<?= url('staff/reservations/' . $r['ReservationID']) ?>">Open</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
