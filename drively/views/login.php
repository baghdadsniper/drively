<div class="container">
  <div class="auth-wrap">
    <aside class="auth-panel">
      <div class="auth-quote">
        <span class="eyebrow eyebrow-light">Welcome back</span>
        <h2>The best journeys start with the <em>keys in your hand.</em></h2>
        <p>Sign in to manage your reservations, settle a balance or book your next car in a few clicks.</p>
        <div class="auth-benefits">
          <span class="auth-benefit"><?= icon('check-circle', 15) ?> Availability checked in real time</span>
          <span class="auth-benefit"><?= icon('check-circle', 15) ?> Deposit and final payment recorded</span>
          <span class="auth-benefit"><?= icon('check-circle', 15) ?> Cancel free up to 24 hours before</span>
        </div>
      </div>
      <img class="auth-car" src="<?= asset('img/cars/mercedes-b-class.webp') ?>" alt="">
    </aside>

    <div class="auth-form-wrap">
      <div class="auth-form">
        <span class="eyebrow">Account access</span>
        <h1 style="margin-top:14px">Welcome<br>back.</h1>
        <p class="sub">Sign in with the email you registered with.</p>

        <form method="post" action="<?= $next !== '' ? url('login', ['next' => $next]) : url('login') ?>">
          <input type="hidden" name="next" value="<?= h($next) ?>">
          <div class="field">
            <label for="email">Email address</label>
            <input class="input" id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" required autofocus>
          </div>
          <div class="field">
            <label for="password">Password</label>
            <input class="input" id="password" name="password" type="password" autocomplete="current-password" placeholder="Your password" required>
          </div>
          <button class="btn btn-primary btn-block btn-lg" type="submit">Sign in <?= icon('arrow-right', 16) ?></button>
        </form>

        <div class="demo-box">
          <h4>Demo accounts · click to fill</h4>
          <div class="demo-grid">
            <button type="button" class="demo-btn" data-demo-email="ahmed.ali@example.com" data-demo-password="Customer@123">
              <span>Customer</span><strong>ahmed.ali@example.com · Customer@123</strong>
            </button>
            <button type="button" class="demo-btn" data-demo-email="admin@drively.com" data-demo-password="Admin@123">
              <span>Admin</span><strong>admin@drively.com · Admin@123</strong>
            </button>
            <button type="button" class="demo-btn" data-demo-email="agent@drively.com" data-demo-password="Agent@123">
              <span>Agent</span><strong>agent@drively.com · Agent@123</strong>
            </button>
          </div>
        </div>

        <p class="form-foot" style="margin-top:20px">New to Drively? <a href="<?= url('register') ?>">Create an account</a></p>
      </div>
    </div>
  </div>
</div>
