<div class="staff-title-row">
  <div>
    <span class="eyebrow">Vehicle register</span>
    <h1 class="staff-title" style="margin-top:10px"><?= count($cars) ?> car<?= count($cars) !== 1 ? 's' : '' ?> in view.</h1>
    <p class="staff-sub">Register new cars, update status and inspect the full history of every vehicle.</p>
  </div>
  <a class="btn btn-primary" href="<?= url('staff/cars/new') ?>"><?= icon('plus', 16) ?> Register car</a>
</div>

<div class="toolbar">
  <div class="filter-tabs">
    <a class="filter-tab <?= $status === '' ? 'is-active' : '' ?>" href="<?= url('staff/cars', array_filter(['office_id' => $officeId ?: null, 'q' => $q ?: null])) ?>">All</a>
    <a class="filter-tab <?= $status === 'ACTIVE' ? 'is-active' : '' ?>" href="<?= url('staff/cars', array_filter(['status' => 'ACTIVE', 'office_id' => $officeId ?: null, 'q' => $q ?: null])) ?>">Active</a>
    <a class="filter-tab <?= $status === 'RENTED' ? 'is-active' : '' ?>" href="<?= url('staff/cars', array_filter(['status' => 'RENTED', 'office_id' => $officeId ?: null, 'q' => $q ?: null])) ?>">Rented</a>
    <a class="filter-tab <?= $status === 'OUT_OF_SERVICE' ? 'is-active' : '' ?>" href="<?= url('staff/cars', array_filter(['status' => 'OUT_OF_SERVICE', 'office_id' => $officeId ?: null, 'q' => $q ?: null])) ?>">Out of service</a>
  </div>
  <div class="toolbar-spacer"></div>
  <form method="get" action="<?= url('staff/cars') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
    <input type="hidden" name="status" value="<?= h($status) ?>">
    <div class="search-box">
      <?= icon('search', 15) ?>
      <input class="input input-sm" type="search" name="q" value="<?= h($q) ?>" placeholder="Plate or model">
    </div>
    <select class="select input-sm" name="office_id" onchange="this.form.submit()">
      <option value="">All offices</option>
      <?php foreach ($offices as $o): ?>
        <option value="<?= (int) $o['OfficeID'] ?>" <?= (int) $o['OfficeID'] === (int) $officeId ? 'selected' : '' ?>><?= h($o['City']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
  </form>
</div>

<div class="data-card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr><th>Car</th><th>Plate</th><th>Office</th><th>Status</th><th class="num">Odometer</th><th class="num">Daily rate</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($cars as $car): ?>
          <tr>
            <td>
              <div class="person-cell">
                <span class="avatar" style="background:var(--paper-deep);color:var(--ink)"><?= h(mb_substr($car['Manufacturer'], 0, 1) . mb_substr($car['ModelName'], 0, 1)) ?></span>
                <div>
                  <strong><?= h($car['Manufacturer'] . ' ' . $car['ModelName']) ?></strong>
                  <span><?= h($car['ProductionYear'] . ' · ' . $car['Category'] . ' · ' . $car['Color']) ?></span>
                </div>
              </div>
            </td>
            <td><span class="plate"><?= h($car['PlateID']) ?></span></td>
            <td><?= h($car['OfficeName']) ?><div class="cell-muted" style="font-size:9px"><?= h($car['City']) ?></div></td>
            <td><span class="status <?= status_class($car['StatusCode']) ?>"><?= h($statusLabels[$car['StatusCode']] ?? $car['StatusCode']) ?></span></td>
            <td class="num"><?= number_format((int) $car['CurrentOdometer']) ?> km</td>
            <td class="num"><?= h(egp($car['DailyRate'])) ?></td>
            <td class="cell-actions"><a class="table-link" href="<?= url('staff/cars/' . $car['CarID']) ?>">Manage</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$cars): ?>
          <tr><td colspan="7" style="text-align:center;padding:36px;color:var(--muted)">No cars match this view.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
