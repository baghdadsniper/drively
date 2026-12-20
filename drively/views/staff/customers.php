<div class="staff-title-row">
  <div>
    <span class="eyebrow">Customer register</span>
    <h1 class="staff-title" style="margin-top:10px"><?= count($customers) ?> customers.</h1>
    <p class="staff-sub">Accounts, contact details, rental counts and lifetime value.</p>
  </div>
  <a class="btn btn-ghost" href="<?= url('staff/reports', ['report' => 'r3']) ?>"><?= icon('file', 15) ?> Customer report</a>
</div>

<div class="toolbar">
  <div class="search-box" style="max-width:340px">
    <?= icon('search', 15) ?>
    <input class="input input-sm" type="search" placeholder="Search name, email or city" data-table-filter="customers-table">
  </div>
  <div class="toolbar-spacer"></div>
  <span class="results-count"><?= count($customers) ?> accounts</span>
</div>

<div class="data-card">
  <div class="table-wrap">
    <table class="data" id="customers-table" data-filter-table>
      <thead>
        <tr><th>Customer</th><th>Contact</th><th>Location</th><th>Licence</th><th class="num">Bookings</th><th class="num">Lifetime value</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
          <tr data-search="<?= h(strtolower($c['FirstName'] . ' ' . $c['LastName'] . ' ' . $c['Email'] . ' ' . $c['City'])) ?>">
            <td>
              <div class="person-cell">
                <span class="avatar"><?= h(initials($c['FirstName'] . ' ' . $c['LastName'])) ?></span>
                <div><strong><?= h($c['FirstName'] . ' ' . $c['LastName']) ?></strong><span>Joined <?= h(fmt_date(substr($c['CreatedAt'], 0, 10))) ?></span></div>
              </div>
            </td>
            <td><?= h($c['Email']) ?><div class="cell-muted" style="font-size:9.5px"><?= h($c['Phone']) ?></div></td>
            <td><?= h($c['City']) ?><div class="cell-muted" style="font-size:9px"><?= h($c['Country']) ?></div></td>
            <td><span class="cell-mono"><?= h($c['LicenseNumber']) ?></span></td>
            <td class="num"><?= (int) $c['reservations'] ?></td>
            <td class="num"><strong><?= h(egp($c['spent'])) ?></strong></td>
            <td class="cell-actions"><a class="table-link" href="<?= url('staff/reports', ['report' => 'r3', 'customer_id' => $c['CustomerID']]) ?>">Report</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
