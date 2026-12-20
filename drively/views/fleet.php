<?php require_once __DIR__ . '/partials/car_card.php'; ?>
<section class="page-head">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= url('') ?>">Home</a><span class="sep">/</span><span>The fleet</span>
    </div>
    <div class="page-head-row">
      <div>
        <span class="eyebrow">Available cars</span>
        <h1 class="page-title" style="margin-top:12px">Find your drive.</h1>
        <p class="page-lede">Every result below is free for your dates. Filter by what matters — the system checks reservations and maintenance before showing a car.</p>
      </div>
      <div class="results-count"><?= icon('shield', 14) ?> Live availability · <?= (int) $search['days'] ?> day<?= (int) $search['days'] !== 1 ? 's' : '' ?> rental</div>
    </div>
  </div>
</section>

<div class="container">
  <div class="fleet-layout">
    <aside>
      <form class="filter-card" method="get" action="<?= url('fleet') ?>">
        <div class="filter-head">
          <h3>Filters</h3>
          <a href="<?= url('fleet') ?>">Reset</a>
        </div>
        <div class="filter-stack">
          <div class="field">
            <label for="office_id">Pick-up office</label>
            <select class="select input-sm" id="office_id" name="office_id">
              <option value="all" <?= (int) $search['office_id'] === 0 ? 'selected' : '' ?>>All offices</option>
              <?php foreach ($offices as $o): ?>
                <option value="<?= (int) $o['OfficeID'] ?>" <?= (int) $o['OfficeID'] === (int) $search['office_id'] ? 'selected' : '' ?>><?= h($o['OfficeName']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="pickup">Pick-up</label>
            <input class="input input-sm" id="pickup" type="datetime-local" name="pickup" value="<?= h($search['pickup']) ?>" data-pickup>
          </div>
          <div class="field">
            <label for="return">Return</label>
            <input class="input input-sm" id="return" type="datetime-local" name="return" value="<?= h($search['return']) ?>" data-return>
          </div>
          <div class="field">
            <label for="category">Category</label>
            <select class="select input-sm" id="category" name="category">
              <option value="">Any category</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= h($c) ?>" <?= $c === $search['category'] ? 'selected' : '' ?>><?= h($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="transmission">Transmission</label>
            <select class="select input-sm" id="transmission" name="transmission">
              <option value="">Any</option>
              <?php foreach ($transmissions as $t): ?>
                <option value="<?= h($t) ?>" <?= $t === $search['transmission'] ? 'selected' : '' ?>><?= h($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="fuel">Fuel</label>
            <select class="select input-sm" id="fuel" name="fuel">
              <option value="">Any</option>
              <?php foreach ($fuels as $f): ?>
                <option value="<?= h($f) ?>" <?= $f === $search['fuel'] ? 'selected' : '' ?>><?= h($f) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="seats">Minimum seats</label>
            <input class="input input-sm" id="seats" type="number" min="1" max="20" name="seats" value="<?= h($search['seats']) ?>" placeholder="Any">
          </div>
          <div class="field">
            <label for="max_price">Max daily rate <span class="optional">EGP</span></label>
            <input class="input input-sm" id="max_price" type="number" min="0" step="100" name="max_price" value="<?= h($search['max_price']) ?>" placeholder="Any">
          </div>
          <div class="field">
            <label for="q">Search</label>
            <input class="input input-sm" id="q" type="search" name="q" value="<?= h($search['q']) ?>" placeholder="Model or plate">
          </div>
        </div>
        <div class="filter-actions">
          <button class="btn btn-primary btn-sm" type="submit"><?= icon('search', 15) ?> Apply filters</button>
        </div>
        <div class="filter-note"><?= icon('check-circle', 14) ?> Out-of-service and already-booked cars are excluded automatically.</div>
      </form>
    </aside>

    <section>
      <div class="results-bar">
        <p class="results-count"><strong><?= count($cars) ?></strong> car<?= count($cars) !== 1 ? 's' : '' ?> available for your dates</p>
        <form class="results-sort" method="get" action="<?= url('fleet') ?>">
          <input type="hidden" name="office_id" value="<?= $search['office_id'] ? (int) $search['office_id'] : 'all' ?>">
          <input type="hidden" name="pickup" value="<?= h($search['pickup']) ?>">
          <input type="hidden" name="return" value="<?= h($search['return']) ?>">
          <input type="hidden" name="category" value="<?= h($search['category']) ?>">
          <input type="hidden" name="transmission" value="<?= h($search['transmission']) ?>">
          <input type="hidden" name="fuel" value="<?= h($search['fuel']) ?>">
          <input type="hidden" name="seats" value="<?= h($search['seats']) ?>">
          <input type="hidden" name="max_price" value="<?= h($search['max_price']) ?>">
          <input type="hidden" name="q" value="<?= h($search['q']) ?>">
          <span>Sorted by</span>
          <select class="select" name="sort" aria-label="Sort results" onchange="this.form.submit()">
            <option value="price_asc" <?= $search['sort'] === 'price_asc' ? 'selected' : '' ?>>Daily rate · low to high</option>
            <option value="price_desc" <?= $search['sort'] === 'price_desc' ? 'selected' : '' ?>>Daily rate · high to low</option>
            <option value="year_desc" <?= $search['sort'] === 'year_desc' ? 'selected' : '' ?>>Newest model year</option>
            <option value="seats_desc" <?= $search['sort'] === 'seats_desc' ? 'selected' : '' ?>>Most seats</option>
          </select>
        </form>
      </div>

      <?php if ($search['category'] || $search['transmission'] || $search['fuel'] || $search['seats'] || $search['max_price'] || $search['q']): ?>
        <div class="active-filters">
          <?php if ($search['category']): ?><a class="chip" href="#" data-remove-param="category"><?= h($search['category']) ?> <?= icon('close', 10) ?></a><?php endif; ?>
          <?php if ($search['transmission']): ?><a class="chip" href="#" data-remove-param="transmission"><?= h($search['transmission']) ?> <?= icon('close', 10) ?></a><?php endif; ?>
          <?php if ($search['fuel']): ?><a class="chip" href="#" data-remove-param="fuel"><?= h($search['fuel']) ?> <?= icon('close', 10) ?></a><?php endif; ?>
          <?php if ($search['seats']): ?><a class="chip" href="#" data-remove-param="seats"><?= h($search['seats']) ?>+ seats <?= icon('close', 10) ?></a><?php endif; ?>
          <?php if ($search['max_price']): ?><a class="chip" href="#" data-remove-param="max_price">≤ EGP <?= h($search['max_price']) ?> <?= icon('close', 10) ?></a><?php endif; ?>
          <?php if ($search['q']): ?><a class="chip" href="#" data-remove-param="q">“<?= h($search['q']) ?>” <?= icon('close', 10) ?></a><?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($cars): ?>
        <div class="cars-grid cars-grid-2">
          <?php foreach ($cars as $car): ?>
            <?= car_card($car, $search['pickup'], $search['return'], (int) $car['days'], (float) $car['estimate'], true) ?>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <span class="empty-icon"><?= icon('search', 24) ?></span>
          <h3>No cars match those filters.</h3>
          <p>Try a different office or remove a filter. All four offices hold their own fleet, and one-way rentals are available.</p>
          <a class="btn btn-primary" href="<?= url('fleet') ?>">Clear filters</a>
        </div>
      <?php endif; ?>

      <p class="section-note" style="margin-top:18px;font-size:11.5px">
        Prices shown are for the selected <?= (int) $search['days'] ?> day<?= (int) $search['days'] !== 1 ? 's' : '' ?> and exclude the refundable deposit. A 30% deposit is taken at booking; the balance is settled at the counter.
      </p>
    </section>
  </div>
</div>
