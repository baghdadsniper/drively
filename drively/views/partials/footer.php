<footer class="site-footer">
  <div class="container">
    <div class="footer-top">
      <div class="footer-brand">
        <a class="brand" href="<?= url('') ?>">
          <span class="brand-mark">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
              <circle cx="12" cy="12" r="8.6" stroke="currentColor" stroke-width="1.5"/>
              <circle cx="12" cy="12" r="2.3" fill="#e4572e"/>
              <path d="M12 14.3V21M9.8 10.3 4.2 7M14.2 10.3 19.8 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
          </span>
          <span>
            <span class="brand-word">drively<i>.</i></span>
            <span class="brand-sub">Car rental</span>
          </span>
        </a>
        <p>Four offices. One fleet. A simpler way to get on the road in Egypt.</p>
        <div class="footer-contact" style="margin-top:18px">
          <a href="tel:+20225550101">+20 2 2555 0101</a><br>
          <a href="mailto:hello@drively.example">hello@drively.example</a>
        </div>
      </div>

      <div class="footer-col">
        <h4>Explore</h4>
        <a href="<?= url('fleet') ?>">All cars</a>
        <a href="<?= url('fleet', ['category' => 'Economy']) ?>">Economy</a>
        <a href="<?= url('fleet', ['category' => 'SUV']) ?>">SUVs</a>
        <a href="<?= url('fleet', ['category' => 'Luxury']) ?>">Luxury</a>
        <a href="<?= url('fleet', ['category' => 'Van']) ?>">Vans</a>
      </div>

      <div class="footer-col">
        <h4>Company</h4>
        <a href="<?= url('') ?>#how">How it works</a>
        <a href="<?= url('') ?>#offices">Offices</a>
        <a href="<?= url('account/reservations') ?>">My reservations</a>
        <a href="<?= url('staff') ?>">Staff console</a>
      </div>

      <div class="footer-col">
        <h4>Support</h4>
        <p>Sun–Thu, 8:00–22:00</p>
        <p>Fri–Sat, 9:00–20:00</p>
        <p>24/7 roadside assistance for active rentals.</p>
        <a href="mailto:hello@drively.example" style="margin-top:4px">hello@drively.example</a>
      </div>
    </div>

    <div class="footer-bottom">
      <p>© <?= $year ?> Drively Car Rental · Database Systems project, Alexandria National University</p>
      <div class="footer-legal">
        <a href="<?= url('') ?>#offices">Locations</a>
        <a href="<?= url('') ?>#how">Rental terms</a>
        <a href="<?= url('login') ?>">Staff access</a>
      </div>
    </div>
  </div>
</footer>
