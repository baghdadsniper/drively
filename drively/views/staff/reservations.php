<div class="staff-title-row">
  <div>
    <span class="eyebrow">Booking ledger</span>
    <h1 class="staff-title" style="margin-top:10px"><?= count($reservations) ?> reservation<?= count($reservations) !== 1 ? 's' : '' ?>.</h1>
    <p class="staff-sub">Process pickups and returns, record payments and keep the booking states clean.</p>
  </div>
  <a class="btn btn-ghost" href="<?= url('staff/reports') ?>"><?= icon('chart', 15) ?> Reservation report</a>
</div>

<div class="toolbar">
  <div class="filter-tabs">
    <a class="filter-tab <?= $status === '' ? 'is-active' : '' ?>" href="<?= url('staff/reservations', array_filter(['q' => $q ?: null])) ?>">All</a>
    <a class="filter-tab <?= $status === 'RESERVED' ? 'is-active' : '' ?>" href="<?= url('staff/reservations', array_filter(['status' => 'RESERVED', 'q' => $q ?: null])) ?>">Reserved</a>
    <a class="filter-tab <?= $status === 'PICKED_UP' ? 'is-active' : '' ?>" href="<?= url('staff/reservations', array_filter(['status' => 'PICKED_UP', 'q' => $q ?: null])) ?>">On the road</a>
    <a class="filter-tab <?= $status === 'RETURNED' ? 'is-active' : '' ?>" href="<?= url('staff/reservations', array_filter(['status' => 'RETURNED', 'q' => $q ?: null])) ?>">Returned</a>
    <a class="filter-tab <?= $status === 'CANCELLED' ? 'is-active' : '' ?>" href="<?= url('staff/reservations', array_filter(['status' => 'CANCELLED', 'q' => $q ?: null])) ?>">Cancelled</a>
    <a class="filter-tab <?= $status === 'NO_SHOW' ? 'is-active' : '' ?>" href="<?= url('staff/reservations', array_filter(['status' => 'NO_SHOW', 'q' => $q ?: null])) ?>">No-show</a>
  </div>
  <div class="toolbar-spacer"></div>
  <form method="get" action="<?= url('staff/reservations') ?>" style="display:flex;gap:8px">
    <input type="hidden" name="status" value="<?= h($status) ?>">
    <div class="search-box">
      <?= icon('search', 15) ?>
      <input class="input input-sm" type="search" name="q" value="<?= h($q) ?>" placeholder="Name, plate or ref">
    </div>
    <button class="btn btn-ghost btn-sm" type="submit">Search</button>
  </form>
</div>

<div class="data-card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr><th>Ref</th><th>Customer</th><th>Car</th><th>Schedule</th><th>Status</th><th class="num">Total</th><th class="num">Balance</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($reservations as $r): ?>
          <tr>
            <td class="cell-mono">#<?= sprintf('%05d', (int) $r['ReservationID']) ?></td>
            <td>
              <div class="person-cell">
                <span class="avatar"><?= h(initials($r['FirstName'] . ' ' . $r['LastName'])) ?></span>
                <div><strong><?= h($r['FirstName'] . ' ' . $r['LastName']) ?></strong><span><?= h($r['Phone']) ?></span></div>
              </div>
            </td>
            <td><span class="cell-strong"><?= h($r['Manufacturer'] . ' ' . $r['ModelName']) ?></span><div class="cell-mono"><?= h($r['PlateID']) ?></div></td>
            <td>
              <span class="cell-strong"><?= h(short_dt($r['PickupDateTime'])) ?></span>
              <div class="cell-muted" style="font-size:9px">→ <?= h(short_dt($r['ReturnDateTime'])) ?></div>
            </td>
            <td><span class="status <?= status_class($r['StatusCode']) ?>"><?= h($r['StatusName']) ?></span></td>
            <td class="num"><?= h(egp($r['TotalAmount'])) ?></td>
            <td class="num <?= $r['balance'] <= 0 ? 'cell-muted' : '' ?>"><?= h(egp($r['balance'])) ?></td>
            <td class="cell-actions"><a class="table-link" href="<?= url('staff/reservations/' . $r['ReservationID']) ?>">Open</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$reservations): ?>
          <tr><td colspan="8" style="text-align:center;padding:36px;color:var(--muted)">No reservations match this view.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
