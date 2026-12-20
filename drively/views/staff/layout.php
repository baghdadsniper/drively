<?php
$isDashboard = $currentPath === '/staff';
$isFleet = str_starts_with($currentPath, '/staff/cars');
$isReservations = str_starts_with($currentPath, '/staff/reservations');
$isPayments = str_starts_with($currentPath, '/staff/payments');
$isCustomers = str_starts_with($currentPath, '/staff/customers');
$isReports = str_starts_with($currentPath, '/staff/reports');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?></title>
  <meta name="description" content="<?= h($description) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= asset('img/favicon.svg') ?>">
  <link rel="preload" href="<?= asset('fonts/font_manrope-400.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= asset('fonts/font_sora-600.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
  <script>document.documentElement.classList.add('js');</script>
</head>
<body class="staff-body">
  <div class="staff-shell">
    <aside class="staff-sidebar">
      <a class="brand" href="<?= url('staff') ?>">
        <span class="brand-mark" style="background:rgba(245,242,234,.1)">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="8.6" stroke="currentColor" stroke-width="1.5"/>
            <circle cx="12" cy="12" r="2.3" fill="#e4572e"/>
            <path d="M12 14.3V21M9.8 10.3 4.2 7M14.2 10.3 19.8 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
        </span>
        <span>
          <span class="brand-word">drively<i>.</i></span>
          <span class="brand-sub">Staff console</span>
        </span>
      </a>

      <div class="side-group">
        <div class="side-label">Operate</div>
        <nav class="side-nav">
          <a class="side-link <?= $isDashboard ? 'is-active' : '' ?>" href="<?= url('staff') ?>"><?= icon('grid', 17) ?> <span>Overview</span></a>
          <a class="side-link <?= $isFleet ? 'is-active' : '' ?>" href="<?= url('staff/cars') ?>"><?= icon('car', 17) ?> <span>Fleet</span></a>
          <a class="side-link <?= $isReservations ? 'is-active' : '' ?>" href="<?= url('staff/reservations') ?>"><?= icon('clipboard', 17) ?> <span>Reservations</span></a>
          <a class="side-link <?= $isPayments ? 'is-active' : '' ?>" href="<?= url('staff/payments') ?>"><?= icon('credit-card', 17) ?> <span>Payments</span></a>
          <a class="side-link <?= $isCustomers ? 'is-active' : '' ?>" href="<?= url('staff/customers') ?>"><?= icon('users', 17) ?> <span>Customers</span></a>
        </nav>
      </div>

      <div class="side-group">
        <div class="side-label">Analyse</div>
        <nav class="side-nav">
          <a class="side-link <?= $isReports ? 'is-active' : '' ?>" href="<?= url('staff/reports') ?>"><?= icon('chart', 17) ?> <span>Reports</span></a>
          <a class="side-link" href="<?= url('') ?>"><?= icon('arrow-up-right', 17) ?> <span>Public site</span></a>
        </nav>
      </div>

      <div class="side-note">Signed in as <?= h(ucfirst(strtolower($user['Role']))) ?>. All actions are recorded against your staff account.</div>

      <div class="side-user">
        <div class="side-user-card">
          <span class="avatar"><?= h(initials($user['FullName'])) ?></span>
          <div>
            <div class="side-user-name"><?= h($user['FullName']) ?></div>
            <div class="side-user-role"><?= h($user['Role'] . ' · ' . $user['OfficeName']) ?></div>
          </div>
          <a class="side-logout" href="<?= url('logout') ?>" aria-label="Sign out"><?= icon('logout', 16) ?></a>
        </div>
      </div>
    </aside>

    <div class="staff-main">
      <header class="staff-topbar">
        <div class="staff-topbar-left">
          <div>
            <div class="staff-topbar-crumb">Drively / <?= h($pageCrumb) ?></div>
            <div class="staff-topbar-title"><?= h($pageTitle) ?></div>
          </div>
        </div>
        <div class="staff-topbar-right">
          <span class="topbar-date"><?= $year ?> · Staff</span>
          <a class="btn btn-ghost btn-sm" href="<?= url('') ?>"><?= icon('arrow-up-right', 14) ?> View site</a>
          <span class="avatar"><?= h(initials($user['FullName'])) ?></span>
        </div>
      </header>

      <div class="staff-content">
        <?= $content ?>
      </div>
    </div>
  </div>

  <div class="toast-stack" id="toast-stack" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
      <div class="toast toast-<?= h($flash['category']) ?>" role="status">
        <?= icon($flash['category'] === 'success' ? 'check-circle' : (in_array($flash['category'], ['danger', 'warning'], true) ? 'alert' : 'spark'), 17) ?>
        <span><?= h($flash['message']) ?></span>
        <button type="button" aria-label="Dismiss notification" data-toast-close><?= icon('close', 14) ?></button>
      </div>
    <?php endforeach; ?>
  </div>

  <script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
