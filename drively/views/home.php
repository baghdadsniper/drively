<?php require_once __DIR__ . '/partials/car_card.php'; ?>
<section class="hero">
  <div class="container">
    <div class="hero-grid">
      <div class="hero-copy" data-reveal>
        <span class="eyebrow">Alexandria · Cairo · Giza · New Cairo</span>
        <h1 class="hero-title">
          <span class="line">The road,</span>
          <span class="line"><em>ready</em> when</span>
          <span class="line">you are.</span>
        </h1>
        <p class="hero-lede">
          Skip the counter. Choose a car, pick your dates and drive away.
          Transparent daily rates, four offices and a fleet that is always
          checked before it reaches you.
        </p>
        <div class="hero-actions">
          <a class="btn btn-primary btn-lg" href="<?= url('fleet') ?>">
            Find a car <?= icon('arrow-right', 16) ?>
          </a>
          <a class="btn btn-ghost btn-lg" href="#how">How it works</a>
        </div>
        <div class="hero-stats">
          <div class="hero-stat"><strong><?= (int) $stats['cars'] ?></strong><span>Vehicles in fleet</span></div>
          <div class="hero-stat"><strong><?= (int) $stats['offices'] ?></strong><span>Offices</span></div>
          <div class="hero-stat"><strong><?= (int) $stats['reservations'] ?></strong><span>Trips booked</span></div>
          <div class="hero-stat"><strong>24/7</strong><span>Roadside cover</span></div>
        </div>
      </div>

      <div class="hero-stage" aria-hidden="true">
        <div class="hero-halo"></div>
        <img class="hero-car" src="<?= asset('img/cars/toyota-camry.webp') ?>" alt="">
        <div class="float-card float-price">
          <small>From</small>
          <strong>EGP 1,200 <span>/ day</span></strong>
        </div>
        <div class="float-card float-cancel">
          <span class="tick"><?= icon('check', 13) ?></span>
          <div>
            <small>Flexible plans</small>
            <strong>Free cancellation</strong>
          </div>
        </div>
      </div>
    </div>

    <div class="search-panel" id="search" data-reveal data-reveal-delay="1">
      <form action="<?= url('fleet') ?>" method="get" class="search-panel" style="display:contents">
        <div class="search-field">
          <label for="hero-office"><?= icon('pin', 11) ?> Pick-up office</label>
          <select id="hero-office" name="office_id">
            <?php foreach ($offices as $o): ?>
              <option value="<?= (int) $o['OfficeID'] ?>"><?= h($o['OfficeName']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="search-field">
          <label for="hero-pickup"><?= icon('calendar', 11) ?> Pick-up</label>
          <input id="hero-pickup" type="datetime-local" name="pickup" value="<?= h($defaultPickup) ?>">
        </div>
        <div class="search-field">
          <label for="hero-return"><?= icon('calendar', 11) ?> Return</label>
          <input id="hero-return" type="datetime-local" name="return" value="<?= h($defaultReturn) ?>">
        </div>
        <button class="btn btn-accent" type="submit"><?= icon('search', 16) ?> Search</button>
      </form>
    </div>
    <div class="search-meta">
      <span>No hidden fees. The price you see is the price you pay.</span>
      <a href="<?= url('fleet') ?>">Browse all <?= (int) $stats['cars'] ?> cars <?= icon('arrow-up-right', 12) ?></a>
    </div>
  </div>
</section>

<section class="section section-tight" aria-labelledby="categories-title">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow">Pick your shape</span>
        <h2 class="section-title" id="categories-title" style="margin-top:12px">A car for every <em>kind of day.</em></h2>
      </div>
      <p class="section-note">From a compact city run to a seven-day family trip — every category is priced by the day, with unlimited kilometres on the road.</p>
    </div>
    <div class="category-grid">
      <?php
      $categoryMeta = [
          'Sedan' => 'City & beyond',
          'SUV' => 'Room for everyone',
          'Luxury' => 'Arrive in style',
          'Economy' => 'Easy on the wallet',
          'Van' => 'Group travel',
      ];
      foreach (['Sedan', 'SUV', 'Luxury', 'Economy', 'Van'] as $name):
      ?>
        <a class="category-card" href="<?= url('fleet', ['category' => $name, 'office_id' => 'all']) ?>" data-reveal>
          <img src="<?= asset('img/cars/' . car_img($name)) ?>" alt="">
          <span class="cat-name"><?= h($name) ?></span>
          <span class="cat-meta"><?= h($categoryMeta[$name]) ?></span>
          <span class="cat-arrow"><?= icon('arrow-up-right', 12) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="featured-title">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow">From the fleet</span>
        <h2 class="section-title" id="featured-title" style="margin-top:12px">Well-kept cars, <em>ready to go.</em></h2>
      </div>
      <a class="btn-link" href="<?= url('fleet') ?>">See all cars <?= icon('arrow-right', 15) ?></a>
    </div>
    <div class="cars-grid">
      <?php foreach ($featured as $car): ?>
        <?= car_card($car, $defaultPickup, $defaultReturn) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-dark" id="how" aria-labelledby="how-title">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow eyebrow-light">Three steps</span>
        <h2 class="section-title" id="how-title" style="margin-top:12px;color:var(--paper)">From screen to <em>street</em> in minutes.</h2>
      </div>
      <p class="section-note">Every step is handled by the system — availability, pricing, deposits and the final invoice.</p>
    </div>
    <div class="values-grid">
      <article class="value-card" data-reveal>
        <span class="value-num">01</span>
        <span class="value-icon"><?= icon('search', 20) ?></span>
        <h3>Find your car</h3>
        <p>Filter by office, dates, category, gearbox, fuel, seats and budget. Only cars that are genuinely free appear.</p>
      </article>
      <article class="value-card" data-reveal data-reveal-delay="1">
        <span class="value-num">02</span>
        <span class="value-icon"><?= icon('calendar', 20) ?></span>
        <h3>Book in a minute</h3>
        <p>Choose your pick-up and return offices, confirm the dates and secure the car with a 30% deposit.</p>
      </article>
      <article class="value-card" data-reveal data-reveal-delay="2">
        <span class="value-num">03</span>
        <span class="value-icon"><?= icon('key', 20) ?></span>
        <h3>Pick up and drive</h3>
        <p>Show your licence at the counter. The car status, payment and return are updated automatically by the system.</p>
      </article>
    </div>
  </div>
</section>

<section class="section" id="offices" aria-labelledby="offices-title">
  <div class="container">
    <div class="offices-grid">
      <div>
        <span class="eyebrow">Where to find us</span>
        <h2 class="section-title" id="offices-title" style="margin: 12px 0 16px">Four doors. <em>One fleet.</em></h2>
        <p class="section-note" style="margin-bottom: 26px">Pick up in one city and return in another. Your reservation records both offices, so one-way trips are priced and tracked correctly.</p>
        <div class="office-list">
          <?php foreach ($offices as $i => $o): ?>
            <div class="office-row" data-reveal>
              <span class="office-index"><?= sprintf('%02d', $i + 1) ?></span>
              <div>
                <div class="office-name"><?= h($o['OfficeName']) ?></div>
                <div class="office-address"><?= h($o['AddressLine'] . ', ' . $o['City']) ?></div>
              </div>
              <a class="office-phone" href="tel:<?= h(str_replace('-', '', $o['Phone'])) ?>"><?= h($o['Phone']) ?></a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="map-card" aria-hidden="true" data-reveal>
        <?php require __DIR__ . '/partials/office_map.php'; ?>
        <span class="map-compass">N</span>
        <span class="map-pin pin-1"><span class="dot">01</span> Alexandria</span>
        <span class="map-pin pin-2"><span class="dot">02</span> Cairo</span>
        <span class="map-pin pin-3"><span class="dot">03</span> Giza</span>
        <span class="map-pin pin-4"><span class="dot">04</span> New Cairo</span>
        <span class="map-note">EGYPT · 30.04° N, 31.24° E</span>
      </div>
    </div>
  </div>
</section>

<section class="section-tight">
  <div class="container">
    <div class="cta-band" data-reveal>
      <div class="cta-copy">
        <span class="eyebrow eyebrow-light">Ready when you are</span>
        <h2 class="cta-title">Your next drive is <em>already parked.</em></h2>
        <p>Create an account in under two minutes, or sign in and pick up where you left off. The fleet is waiting.</p>
      </div>
      <div class="cta-actions">
        <a class="btn btn-accent btn-lg" href="<?= url('register') ?>">Create account <?= icon('arrow-up-right', 15) ?></a>
        <a class="btn btn-outline-light btn-lg" href="<?= url('fleet') ?>">Browse the fleet</a>
      </div>
      <img class="cta-car" src="<?= asset('img/cars/kia-sportage.webp') ?>" alt="">
    </div>
  </div>
</section>
