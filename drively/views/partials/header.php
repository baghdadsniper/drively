<?php
$isFleet = $currentPath === '/fleet' || str_starts_with($currentPath, '/cars');
$isReports = str_starts_with($currentPath, '/staff/reports');
?>
<header class="site-header" data-header>
  <div class="container header-inner">
    <a class="brand" href="<?= url('') ?>" aria-label="Drively home">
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

    <nav class="main-nav" aria-label="Primary">
      <a href="<?= url('fleet') ?>" class="<?= $isFleet ? 'is-active' : '' ?>">The fleet</a>
      <a href="<?= url('') ?>#how">How it works</a>
      <a href="<?= url('') ?>#offices">Offices</a>
      <?php if ($userType === 'staff'): ?>
        <a href="<?= url('staff/reports') ?>" class="<?= $isReports ? 'is-active' : '' ?>">Reports</a>
      <?php endif; ?>
    </nav>

    <div class="header-actions">
      <?php if ($userType === 'customer' && $user): ?>
        <a class="btn btn-ghost btn-sm" href="<?= url('account/reservations') ?>">
          <?= icon('clipboard', 15) ?> My trips
          <?php if ($navCount): ?><span class="nav-badge"><?= $navCount ?></span><?php endif; ?>
        </a>
        <details class="account">
          <summary aria-label="Account menu">
            <span class="avatar"><?= h(initials($user['FirstName'] . ' ' . $user['LastName'])) ?></span>
            <span class="account-name"><?= h($user['FirstName']) ?></span>
            <?= icon('chevron-down', 13) ?>
          </summary>
          <div class="account-menu">
            <div class="account-menu-head">
              <strong><?= h($user['FirstName'] . ' ' . $user['LastName']) ?></strong>
              <span><?= h($user['Email']) ?></span>
            </div>
            <a href="<?= url('account/reservations') ?>"><?= icon('clipboard', 16) ?> My reservations <?php if ($navCount): ?><span class="badge-count nav-badge"><?= $navCount ?></span><?php endif; ?></a>
            <a href="<?= url('fleet') ?>"><?= icon('car', 16) ?> Browse the fleet</a>
            <a href="<?= url('') ?>#offices"><?= icon('pin', 16) ?> Our offices</a>
            <a class="is-danger" href="<?= url('logout') ?>"><?= icon('logout', 16) ?> Sign out</a>
          </div>
        </details>
      <?php elseif ($userType === 'staff' && $user): ?>
        <a class="btn btn-ghost btn-sm" href="<?= url('staff') ?>">
          <?= icon('grid', 15) ?> Console
        </a>
        <details class="account">
          <summary aria-label="Account menu">
            <span class="avatar"><?= h(initials($user['FullName'])) ?></span>
            <span class="account-name"><?= h(explode(' ', $user['FullName'])[0]) ?></span>
            <?= icon('chevron-down', 13) ?>
          </summary>
          <div class="account-menu">
            <div class="account-menu-head">
              <strong><?= h($user['FullName']) ?></strong>
              <span><?= h(ucfirst(strtolower($user['Role'])) . ' · ' . $user['OfficeName']) ?></span>
            </div>
            <a href="<?= url('staff') ?>"><?= icon('grid', 16) ?> Dashboard</a>
            <a href="<?= url('staff/reports') ?>"><?= icon('chart', 16) ?> Reports</a>
            <a href="<?= url('') ?>"><?= icon('car', 16) ?> Public site</a>
            <a class="is-danger" href="<?= url('logout') ?>"><?= icon('logout', 16) ?> Sign out</a>
          </div>
        </details>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm" href="<?= url('login') ?>">Sign in</a>
        <span class="header-divider"></span>
        <a class="btn btn-primary btn-sm" href="<?= url('register') ?>">Create account <?= icon('arrow-up-right', 14) ?></a>
      <?php endif; ?>

      <details class="mobile-menu">
        <summary class="round-btn" aria-label="Open menu"><?= icon('menu', 18) ?></summary>
        <div class="mobile-panel">
          <a href="<?= url('fleet') ?>"><?= icon('car', 17) ?> The fleet</a>
          <a href="<?= url('') ?>#how"><?= icon('spark', 17) ?> How it works</a>
          <a href="<?= url('') ?>#offices"><?= icon('pin', 17) ?> Offices</a>
          <?php if ($userType === 'customer'): ?>
            <a href="<?= url('account/reservations') ?>"><?= icon('clipboard', 17) ?> My reservations</a>
            <a href="<?= url('logout') ?>"><?= icon('logout', 17) ?> Sign out</a>
          <?php elseif ($userType === 'staff'): ?>
            <a href="<?= url('staff') ?>"><?= icon('grid', 17) ?> Staff console</a>
            <a href="<?= url('logout') ?>"><?= icon('logout', 17) ?> Sign out</a>
          <?php else: ?>
            <a href="<?= url('login') ?>"><?= icon('user', 17) ?> Sign in</a>
            <a class="mobile-cta" href="<?= url('register') ?>">Create account <?= icon('arrow-up-right', 15) ?></a>
          <?php endif; ?>
        </div>
      </details>
    </div>
  </div>
</header>
