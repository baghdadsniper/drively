<div class="container">
  <div class="auth-wrap">
    <aside class="auth-panel">
      <div class="auth-quote">
        <span class="eyebrow eyebrow-light">Join Drively</span>
        <h2>One account. <em>Every road.</em></h2>
        <p>Tell us who you are and bring your licence. Your profile is used for every reservation, so check-in takes seconds.</p>
        <div class="auth-benefits">
          <span class="auth-benefit"><?= icon('check-circle', 15) ?> Keep all your trips in one place</span>
          <span class="auth-benefit"><?= icon('check-circle', 15) ?> See your balance before you pay</span>
          <span class="auth-benefit"><?= icon('check-circle', 15) ?> Rebook a car you already know</span>
        </div>
      </div>
      <img class="auth-car" src="<?= asset('img/cars/toyota-camry.webp') ?>" alt="">
    </aside>

    <div class="auth-form-wrap">
      <div class="auth-form">
        <span class="eyebrow">New customer</span>
        <h1 style="font-size:46px;margin-top:12px">Create your<br>account.</h1>
        <p class="sub">It takes two minutes. Fields marked required must be completed.</p>

        <form method="post" action="<?= url('register') ?>">
          <div class="form-row">
            <div class="field">
              <label for="first_name">First name</label>
              <input class="input" id="first_name" name="first_name" autocomplete="given-name" required>
            </div>
            <div class="field">
              <label for="last_name">Last name</label>
              <input class="input" id="last_name" name="last_name" autocomplete="family-name" required>
            </div>
          </div>
          <div class="form-row">
            <div class="field">
              <label for="email">Email</label>
              <input class="input" id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" required>
            </div>
            <div class="field">
              <label for="phone">Phone</label>
              <input class="input" id="phone" name="phone" type="tel" autocomplete="tel" placeholder="0100 000 0000" required>
            </div>
          </div>

          <div class="form-section-label">Home address</div>
          <div class="field">
            <label for="address">Address</label>
            <input class="input" id="address" name="address" autocomplete="street-address" placeholder="Street, building, apartment" required>
          </div>
          <div class="form-row">
            <div class="field">
              <label for="city">City</label>
              <input class="input" id="city" name="city" autocomplete="address-level2" required>
            </div>
            <div class="field">
              <label for="country">Country</label>
              <input class="input" id="country" name="country" value="Egypt" autocomplete="country-name" required>
            </div>
          </div>

          <div class="form-section-label">Driving licence</div>
          <div class="form-row">
            <div class="field">
              <label for="license">Licence number</label>
              <input class="input" id="license" name="license" placeholder="LIC-1234" required>
            </div>
            <div class="field">
              <label for="license_expiry">Expiry date</label>
              <input class="input" id="license_expiry" name="license_expiry" type="date" required>
            </div>
          </div>

          <div class="form-section-label">Security</div>
          <div class="form-row">
            <div class="field">
              <label for="password">Password</label>
              <input class="input" id="password" name="password" type="password" autocomplete="new-password" minlength="8" placeholder="At least 8 characters" required>
            </div>
            <div class="field">
              <label for="confirm">Confirm password</label>
              <input class="input" id="confirm" name="confirm" type="password" autocomplete="new-password" minlength="8" required>
            </div>
          </div>

          <label class="checkline">
            <input type="checkbox" name="terms" required>
            <span>I confirm my details are correct and I accept the rental terms, including the licence and deposit requirements.</span>
          </label>

          <button class="btn btn-primary btn-block btn-lg" type="submit">Create account <?= icon('arrow-right', 16) ?></button>
        </form>

        <p class="form-foot" style="margin-top:20px">Already have an account? <a href="<?= url('login') ?>">Sign in</a></p>
      </div>
    </div>
  </div>
</div>
