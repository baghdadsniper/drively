<?php
/**
 * Drively — Car Rental System
 * Front controller. Apache serves this file for every application URL.
 *
 * SQL safety: every user-supplied value reaches MySQL through a bound PDO
 * placeholder (`?`), and every statement runs as a native prepared statement
 * (`PDO::ATTR_EMULATE_PREPARES => false` in config.php) — either through dbq()
 * or through an explicit prepare()/execute() inside the transactions below.
 * Statements are listed with demo values in app_queries.sql.
 */

declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/views/partials/icons.php';

// ---------------------------------------------------------------------------
// Public pages
// ---------------------------------------------------------------------------
function page_home(): void
{
    // Home page: offices and categories feed the search form.
    $offices = dbq('SELECT * FROM Office ORDER BY OfficeID') ?: [];
    // Featured strip: the six most expensive active cars from the shared fleet projection.
    $featured = array_slice(car_rows("WHERE c.StatusCode = 'ACTIVE'", [], 'm.DailyRate DESC'), 0, 6);
    // Distinct model categories populate the home page category shortcuts.
    $categories = array_column(dbq('SELECT DISTINCT Category FROM CarModel ORDER BY Category') ?: [], 'Category');
    // Headline counts; each COUNT(*) is a scalar query so it can share the page read.
    $stats = [
        'cars' => (int) (dbq('SELECT COUNT(*) AS n FROM Car', [], true)['n'] ?? 0),
        'offices' => count($offices),
        'customers' => (int) (dbq('SELECT COUNT(*) AS n FROM Customer', [], true)['n'] ?? 0),
        'reservations' => (int) (dbq('SELECT COUNT(*) AS n FROM Reservation', [], true)['n'] ?? 0),
    ];
    [$pickup, $ret] = default_dates();
    render('home', [
        'title' => 'Drively — The road, ready when you are',
        'offices' => $offices,
        'featured' => $featured,
        'categories' => $categories,
        'stats' => $stats,
        'defaultPickup' => local_value($pickup),
        'defaultReturn' => local_value($ret),
    ]);
}

function page_fleet(): void
{
    // Offices populate the branch selector; the first office is the default.
    $offices = dbq('SELECT * FROM Office ORDER BY OfficeID') ?: [];
    if (!$offices) {
        throw new RuntimeException('No offices configured.');
    }
    [$pickup, $ret] = default_dates();
    $officeParam = (string) ($_GET['office_id'] ?? '');
    $allOffices = $officeParam === 'all' || $officeParam === '0';
    $officeId = $allOffices ? 0 : ((int) $officeParam ?: (int) $offices[0]['OfficeID']);
    $pickupDt = parse_dt($_GET['pickup'] ?? null) ?: $pickup;
    $returnDt = parse_dt($_GET['return'] ?? null) ?: $ret;
    if ($returnDt <= $pickupDt) {
        $returnDt = $pickupDt->modify('+1 day');
    }

    $category = trim((string) ($_GET['category'] ?? ''));
    $transmission = trim((string) ($_GET['transmission'] ?? ''));
    $fuel = trim((string) ($_GET['fuel'] ?? ''));
    $seats = (int) ($_GET['seats'] ?? 0);
    $maxPrice = (float) ($_GET['max_price'] ?? 0);
    $q = trim((string) ($_GET['q'] ?? ''));
    $sort = (string) ($_GET['sort'] ?? 'price_asc');
    $sortOptions = [
        'price_asc' => 'm.DailyRate ASC, c.PlateID',
        'price_desc' => 'm.DailyRate DESC, c.PlateID',
        'year_desc' => 'c.ProductionYear DESC, m.DailyRate, c.PlateID',
        'seats_desc' => 'm.Seats DESC, m.DailyRate, c.PlateID',
    ];
    $orderBy = $sortOptions[$sort] ?? $sortOptions['price_asc'];
    if (!isset($sortOptions[$sort])) {
        $sort = 'price_asc';
    }

    // Fleet search: active cars (optionally at one office) with no overlapping
    // RESERVED/PICKED_UP booking and no overlapping maintenance.
    $sql = "SELECT c.*, m.Manufacturer, m.ModelName, m.Category, m.Transmission,
                   m.FuelType, m.Seats, m.DailyRate, o.OfficeName, o.City
            FROM Car c
            JOIN CarModel m ON m.ModelID = c.ModelID
            JOIN Office o ON o.OfficeID = c.HomeOfficeID
            WHERE c.StatusCode = 'ACTIVE'";
    $args = [];
    // Optional office and spec filters are appended only when supplied; every value stays bound.
    if ($officeId) {
        $sql .= ' AND c.HomeOfficeID = ?';
        $args[] = $officeId;
    }
    $sql .= " AND NOT EXISTS (
                  SELECT 1 FROM Reservation r
                  WHERE r.CarID = c.CarID
                    AND r.StatusCode IN ('RESERVED', 'PICKED_UP')
                    AND r.PickupDateTime < ? AND r.ReturnDateTime > ?
              )
              AND NOT EXISTS (
                  SELECT 1 FROM Maintenance mt
                  WHERE mt.CarID = c.CarID
                    AND mt.StartDate < ? AND (mt.EndDate IS NULL OR mt.EndDate >= ?)
              )";
    array_push(
        $args,
        $returnDt->format('Y-m-d H:i:s'),
        $pickupDt->format('Y-m-d H:i:s'),
        $returnDt->format('Y-m-d'),
        $pickupDt->format('Y-m-d')
    );
    if ($category !== '') {
        $sql .= ' AND m.Category = ?';
        $args[] = $category;
    }
    if ($transmission !== '') {
        $sql .= ' AND m.Transmission = ?';
        $args[] = $transmission;
    }
    if ($fuel !== '') {
        $sql .= ' AND m.FuelType = ?';
        $args[] = $fuel;
    }
    if ($seats > 0) {
        $sql .= ' AND m.Seats >= ?';
        $args[] = $seats;
    }
    if ($maxPrice > 0) {
        $sql .= ' AND m.DailyRate <= ?';
        $args[] = $maxPrice;
    }
    if ($q !== '') {
        $sql .= ' AND (m.Manufacturer LIKE ? OR m.ModelName LIKE ? OR c.PlateID LIKE ?)';
        array_push($args, "%{$q}%", "%{$q}%", "%{$q}%");
    }
    $sql .= ' ORDER BY ' . $orderBy;
    // Execute the assembled, fully parameterized availability search.
    $cars = dbq($sql, $args) ?: [];

    $days = days_between($pickupDt, $returnDt);
    foreach ($cars as &$car) {
        $car['days'] = $days;
        $car['estimate'] = round((float) $car['DailyRate'] * $days, 2);
    }
    unset($car);

    render('fleet', [
        'title' => 'The fleet — Drively',
        'offices' => $offices,
        'cars' => $cars,
        'search' => [
            'office_id' => $officeId,
            'pickup' => local_value($pickupDt),
            'return' => local_value($returnDt),
            'category' => $category,
            'transmission' => $transmission,
            'fuel' => $fuel,
            'seats' => $seats ?: '',
            'max_price' => $maxPrice ?: '',
            'q' => $q,
            'sort' => $sort,
            'days' => $days,
        ],
        // Distinct spec values populate the filter dropdowns on the results page.
        'categories' => array_column(dbq('SELECT DISTINCT Category FROM CarModel ORDER BY Category') ?: [], 'Category'),
        'transmissions' => array_column(dbq('SELECT DISTINCT Transmission FROM CarModel ORDER BY Transmission') ?: [], 'Transmission'),
        'fuels' => array_column(dbq('SELECT DISTINCT FuelType FROM CarModel ORDER BY FuelType') ?: [], 'FuelType'),
    ]);
}

function page_car_detail(int $carId): void
{
    // Load the car with its model and office; 404 when the id is unknown.
    $car = find_car($carId);
    if (!$car) {
        abort_404();
        return;
    }
    // Office list for the pickup/return selectors.
    $offices = dbq('SELECT * FROM Office ORDER BY OfficeID') ?: [];
    $pickupDt = parse_dt($_GET['pickup'] ?? null);
    $returnDt = parse_dt($_GET['return'] ?? null);
    if (!$pickupDt || !$returnDt || $returnDt <= $pickupDt) {
        [$pickupDt, $returnDt] = default_dates();
    }
    // Availability combines the current status with the interval checks in is_available().
    $available = $car['StatusCode'] === 'ACTIVE' && is_available($carId, $pickupDt, $returnDt);
    $days = days_between($pickupDt, $returnDt);
    $estimate = round((float) $car['DailyRate'] * $days, 2);
    // Up to three other active cars from the same category.
    $similar = array_slice(
        car_rows("WHERE c.StatusCode = 'ACTIVE' AND c.CarID <> ? AND m.Category = ?", [$carId, $car['Category']]),
        0,
        3
    );
    render('car_detail', [
        'title' => $car['Manufacturer'] . ' ' . $car['ModelName'] . ' — Drively',
        'car' => $car,
        'offices' => $offices,
        'pickup' => local_value($pickupDt),
        'ret' => local_value($returnDt),
        'available' => $available,
        'days' => $days,
        'estimate' => $estimate,
        'similar' => $similar,
    ]);
}

// ---------------------------------------------------------------------------
// Authentication
// ---------------------------------------------------------------------------
function page_login(): void
{
    if (current_user()) {
        redirect(user_type() === 'staff' ? url('staff') : url(''));
    }
    $next = (string) ($_GET['next'] ?? $_POST['next'] ?? '');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        // Try customer accounts first, matching the email case-insensitively.
        $customer = dbq('SELECT * FROM Customer WHERE lower(Email) = ?', [$email], true);
        if ($customer && password_verify($password, $customer['PasswordHash'])) {
            session_regenerate_id(true);
            $_SESSION['user_type'] = 'customer';
            $_SESSION['user_id'] = (int) $customer['CustomerID'];
            flash('Welcome back, ' . $customer['FirstName'] . '.', 'success');
            redirect(safe_next($next) ?: url('fleet'));
        }
        // Then staff accounts; both compare against the stored bcrypt hash.
        $staff = dbq('SELECT * FROM Staff WHERE lower(Email) = ?', [$email], true);
        if ($staff && password_verify($password, $staff['PasswordHash'])) {
            session_regenerate_id(true);
            $_SESSION['user_type'] = 'staff';
            $_SESSION['user_id'] = (int) $staff['StaffID'];
            flash('Welcome back, ' . $staff['FullName'] . '.', 'success');
            redirect(url('staff'));
        }
        flash('That email and password combination was not found.', 'danger');
    }
    render('login', [
        'title' => 'Sign in — Drively',
        'bodyClass' => 'auth-page',
        'next' => $next,
    ]);
}

function page_register(): void
{
    if (current_user()) {
        redirect(url(''));
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $f = $_POST;
        $required = ['first_name', 'last_name', 'email', 'phone', 'address', 'city', 'license', 'license_expiry', 'password', 'confirm'];
        $missing = [];
        foreach ($required as $key) {
            if (trim((string) ($f[$key] ?? '')) === '') {
                $missing[] = $key;
            }
        }
        if ($missing) {
            flash('Please complete all required fields.', 'danger');
        } elseif (($f['password'] ?? '') !== ($f['confirm'] ?? '')) {
            flash('The two passwords do not match.', 'danger');
        } elseif (strlen((string) ($f['password'] ?? '')) < 8) {
            flash('Use a password with at least 8 characters.', 'danger');
        } elseif (!preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', trim((string) ($f['email'] ?? '')))) {
            flash('Enter a valid email address.', 'danger');
        } elseif (($f['terms'] ?? '') !== 'on') {
            flash('Please accept the rental terms.', 'danger');
        } else {
            try {
                // Insert the new customer; UNIQUE email/licence failures are caught below.
                $st = db()->prepare(
                    'INSERT INTO Customer
                     (FirstName, LastName, Email, Phone, AddressLine, City, Country,
                      LicenseNumber, LicenseExpiry, PasswordHash)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $st->execute([
                    trim((string) $f['first_name']),
                    trim((string) $f['last_name']),
                    strtolower(trim((string) $f['email'])),
                    trim((string) $f['phone']),
                    trim((string) $f['address']),
                    trim((string) $f['city']),
                    trim((string) ($f['country'] ?? 'Egypt')) ?: 'Egypt',
                    strtoupper(trim((string) $f['license'])),
                    (string) $f['license_expiry'],
                    password_hash((string) $f['password'], PASSWORD_DEFAULT),
                ]);
                $customerId = (int) db()->lastInsertId();
                session_regenerate_id(true);
                $_SESSION['user_type'] = 'customer';
                $_SESSION['user_id'] = $customerId;
                flash('Your account is ready. Find your next drive.', 'success');
                redirect(url('fleet'));
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    flash('That email or license number is already registered.', 'danger');
                } else {
                    throw $e;
                }
            }
        }
    }
    render('register', [
        'title' => 'Create your account — Drively',
        'bodyClass' => 'auth-page',
    ]);
}

function page_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) ($params['secure'] ?? false), (bool) ($params['httponly'] ?? true));
    }
    session_destroy();
    session_start();
    flash('You have been signed out.', 'info');
    redirect(url(''));
}

// ---------------------------------------------------------------------------
// Customer reservations and payments
// ---------------------------------------------------------------------------
function action_reserve(int $carId): void
{
    require_customer();
    // Load the car through the shared fleet projection before validating the request.
    $car = find_car($carId);
    if (!$car) {
        abort_404();
        return;
    }
    $pickup = parse_dt($_POST['pickup'] ?? null);
    $ret = parse_dt($_POST['return'] ?? null);
    $pickupOffice = (int) ($_POST['pickup_office'] ?? 0) ?: (int) $car['HomeOfficeID'];
    $returnOffice = (int) ($_POST['return_office'] ?? 0) ?: $pickupOffice;

    if (!$pickup || !$ret || $ret <= $pickup) {
        flash('Choose a valid pickup and return date.', 'danger');
        redirect(url('cars/' . $carId));
    }
    if ($pickup < new DateTimeImmutable('-30 minutes')) {
        flash('Pickup time cannot be in the past.', 'danger');
        redirect(url('cars/' . $carId, ['pickup' => local_value($pickup), 'return' => local_value($ret)]));
    }
    if ($car['StatusCode'] !== 'ACTIVE') {
        flash('This car is not currently available.', 'danger');
        redirect(url('cars/' . $carId));
    }

    $days = days_between($pickup, $ret);
    $total = round((float) $car['DailyRate'] * $days, 2);
    try {
        $pdo = db();
        $pdo->beginTransaction();
        // Lock the car row so two concurrent bookings for the same car serialize.
        $lock = $pdo->prepare('SELECT CarID FROM Car WHERE CarID = ? FOR UPDATE');
        $lock->execute([$carId]);
        // Re-check overlap and maintenance inside the same transaction.
        if (!is_available($carId, $pickup, $ret)) {
            $pdo->rollBack();
            flash('Sorry — that car was just booked for those dates. Try another car.', 'warning');
            redirect(url('fleet'));
        }
        // Create the reservation with the rate and total frozen at booking time.
        $st = $pdo->prepare(
            "INSERT INTO Reservation
             (CustomerID, CarID, PickupOfficeID, ReturnOfficeID, PickupDateTime, ReturnDateTime,
              StatusCode, DailyRateCharged, TotalAmount)
             VALUES (?, ?, ?, ?, ?, ?, 'RESERVED', ?, ?)"
        );
        $st->execute([
            current_user()['CustomerID'],
            $carId,
            $pickupOffice,
            $returnOffice,
            $pickup->format('Y-m-d H:i:s'),
            $ret->format('Y-m-d H:i:s'),
            (float) $car['DailyRate'],
            $total,
        ]);
        $reservationId = (int) $pdo->lastInsertId();
        $deposit = round($total * 0.30, 2);
        if ($deposit > 0) {
            // Record the 30% deposit in the same transaction, so no reservation exists unpaid by the deposit.
            $pay = $pdo->prepare(
                "INSERT INTO Payment (ReservationID, PaymentDate, Amount, PaymentMethod, PaymentType, Notes)
                 VALUES (?, ?, ?, 'Card', 'Deposit', '30% deposit at booking')"
            );
            $pay->execute([$reservationId, date('Y-m-d'), $deposit]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Reservation failed: ' . $e->getMessage());
        flash('We could not create the reservation. Please try again.', 'danger');
        redirect(url('cars/' . $carId));
    }

    flash('Reservation confirmed. A 30% deposit secures the car.', 'success');
    redirect(url('account/reservations/' . $reservationId));
}

function page_my_reservations(): void
{
    require_customer();
    // Customer's bookings: PICKED_UP first, then RESERVED, then history.
    $rows = with_balances(reservation_rows(
        'WHERE r.CustomerID = ?',
        [current_user()['CustomerID']],
        "CASE r.StatusCode WHEN 'PICKED_UP' THEN 0 WHEN 'RESERVED' THEN 1 ELSE 2 END, r.PickupDateTime DESC"
    ));
    render('reservations', ['title' => 'My reservations — Drively', 'reservations' => $rows]);
}

function page_reservation_detail(int $reservationId): void
{
    require_customer();
    $r = find_reservation($reservationId);
    if (!$r || (int) $r['CustomerID'] !== (int) current_user()['CustomerID']) {
        abort_404();
        return;
    }
    // Payment ledger rows for this reservation, oldest first.
    $payments = payments_for($reservationId);
    $paid = array_sum(array_column($payments, 'Amount'));
    $balance = max(0.0, (float) $r['TotalAmount'] - $paid);
    render('reservation_detail', [
        'title' => 'Reservation #' . sprintf('%05d', $reservationId) . ' — Drively',
        'r' => $r,
        'payments' => $payments,
        'paid' => $paid,
        'balance' => $balance,
    ]);
}

function action_pay_reservation(int $reservationId): void
{
    require_customer();
    $r = find_reservation($reservationId);
    if (!$r || (int) $r['CustomerID'] !== (int) current_user()['CustomerID']) {
        abort_404();
        return;
    }
    if (!in_array($r['StatusCode'], ['RESERVED', 'PICKED_UP'], true)) {
        flash('This reservation can no longer accept payments.', 'warning');
        redirect(url('account/reservations/' . $reservationId));
    }
    $paid = paid_amount($reservationId);
    $balance = max(0.0, (float) $r['TotalAmount'] - $paid);
    $amount = (float) ($_POST['amount'] ?? 0);
    $method = in_array($_POST['method'] ?? '', ['Card', 'Cash', 'Online'], true) ? $_POST['method'] : 'Card';
    if ($amount <= 0) {
        flash('Enter a payment amount greater than zero.', 'danger');
    } elseif ($amount > $balance + 0.01) {
        flash('The remaining balance is ' . egp($balance) . '.', 'danger');
    } else {
        // Append a customer payment; the type is Deposit before the first payment, Rental after.
        $st = db()->prepare(
            "INSERT INTO Payment (ReservationID, PaymentDate, Amount, PaymentMethod, PaymentType, Notes)
             VALUES (?, ?, ?, ?, ?, 'Customer payment')"
        );
        $st->execute([$reservationId, date('Y-m-d'), round($amount, 2), $method, $paid == 0 ? 'Deposit' : 'Rental']);
        flash('Payment recorded. Thank you.', 'success');
    }
    redirect(url('account/reservations/' . $reservationId));
}

function action_cancel_reservation(int $reservationId): void
{
    require_customer();
    $r = find_reservation($reservationId);
    if (!$r || (int) $r['CustomerID'] !== (int) current_user()['CustomerID']) {
        abort_404();
        return;
    }
    if ($r['StatusCode'] !== 'RESERVED') {
        flash('Only a reserved (not yet picked up) booking can be cancelled.', 'warning');
    } else {
        // Cancelling changes only the status; any paid deposit stays in the ledger.
        $st = db()->prepare("UPDATE Reservation SET StatusCode = 'CANCELLED' WHERE ReservationID = ?");
        $st->execute([$reservationId]);
        flash('Reservation cancelled. Any deposit is non-refundable.', 'info');
    }
    redirect(url('account/reservations/' . $reservationId));
}

// ---------------------------------------------------------------------------
// Staff dashboard and fleet
// ---------------------------------------------------------------------------
function dashboard_data(): array
{
    $today = date('Y-m-d');
    $monthStart = date('Y-m-01');
    // Dashboard KPIs: fleet status counts, open rentals, returns due today,
    // month-to-date revenue and open bookings. Each is a single scalar query.
    $counts = [
        'total' => (int) (dbq('SELECT COUNT(*) AS n FROM Car', [], true)['n'] ?? 0),
        'active' => (int) (dbq("SELECT COUNT(*) AS n FROM Car WHERE StatusCode = 'ACTIVE'", [], true)['n'] ?? 0),
        'rented' => (int) (dbq("SELECT COUNT(*) AS n FROM Car WHERE StatusCode = 'RENTED'", [], true)['n'] ?? 0),
        'out' => (int) (dbq("SELECT COUNT(*) AS n FROM Car WHERE StatusCode = 'OUT_OF_SERVICE'", [], true)['n'] ?? 0),
        'active_res' => (int) (dbq("SELECT COUNT(*) AS n FROM Reservation WHERE StatusCode = 'PICKED_UP'", [], true)['n'] ?? 0),
        'today_returns' => (int) (dbq("SELECT COUNT(*) AS n FROM Reservation WHERE StatusCode = 'PICKED_UP' AND substr(ReturnDateTime,1,10) = ?", [$today], true)['n'] ?? 0),
        'month_revenue' => (float) (dbq('SELECT COALESCE(SUM(Amount),0) AS s FROM Payment WHERE PaymentDate >= ?', [$monthStart], true)['s'] ?? 0),
        'open_res' => (int) (dbq("SELECT COUNT(*) AS n FROM Reservation WHERE StatusCode IN ('RESERVED','PICKED_UP')", [], true)['n'] ?? 0),
    ];
    $counts['utilization'] = $counts['total'] ? (int) round($counts['rented'] / $counts['total'] * 100) : 0;

    // Recent bookings for the activity list; paid and balance are computed per row.
    $recent = with_balances(array_slice(reservation_rows('', [], 'r.CreatedAt DESC, r.ReservationID DESC'), 0, 8));

    // Cars currently out of service for the workshop panel.
    $outCars = dbq(
        "SELECT c.*, m.Manufacturer, m.ModelName, o.OfficeName
         FROM Car c JOIN CarModel m ON m.ModelID = c.ModelID
         JOIN Office o ON o.OfficeID = c.HomeOfficeID
         WHERE c.StatusCode = 'OUT_OF_SERVICE' ORDER BY c.PlateID"
    ) ?: [];

    // Seven-day payments chart: one grouped query over [today-6, today];
    // PHP keys the rows by day and zero-fills dates with no payment.
    $start = date('Y-m-d', strtotime('-6 days'));
    $end = date('Y-m-d');
    $rows = dbq(
        'SELECT PaymentDate AS day, COALESCE(SUM(Amount), 0) AS total
         FROM Payment
         WHERE PaymentDate BETWEEN ? AND ?
         GROUP BY PaymentDate',
        [$start, $end]
    ) ?: [];
    $totals = array_column($rows, 'total', 'day');
    $chart = [];
    for ($offset = 6; $offset >= 0; $offset--) {
        $day = date('Y-m-d', strtotime("-{$offset} days"));
        $chart[] = ['day' => date('D', strtotime($day)), 'date' => $day, 'amount' => (float) ($totals[$day] ?? 0)];
    }
    $max = max(array_column($chart, 'amount') ?: [1]) ?: 1;
    foreach ($chart as &$c) {
        $c['height'] = max(4, (int) round($c['amount'] / $max * 100));
    }
    unset($c);

    return [$counts, $recent, $outCars, $chart];
}

function page_staff_dashboard(): void
{
    require_staff();
    [$counts, $recent, $outCars, $chart] = dashboard_data();
    render('staff/dashboard', [
        'title' => 'Staff overview — Drively',
        'bodyClass' => 'staff-body',
        'pageCrumb' => 'Overview',
        'pageTitle' => 'Overview',
        'counts' => $counts,
        'recent' => $recent,
        'outCars' => $outCars,
        'chart' => $chart,
    ], 'staff/layout');
}

function page_staff_cars(): void
{
    require_staff();
    $status = trim((string) ($_GET['status'] ?? ''));
    $officeId = (int) ($_GET['office_id'] ?? 0);
    $q = trim((string) ($_GET['q'] ?? ''));
    // Staff fleet list: all cars with model and office, then optional filters.
    $sql = "SELECT c.*, m.Manufacturer, m.ModelName, m.Category, m.DailyRate, o.OfficeName, o.City
            FROM Car c JOIN CarModel m ON m.ModelID = c.ModelID
            JOIN Office o ON o.OfficeID = c.HomeOfficeID WHERE 1=1";
    $args = [];
    // Append only the filters that were supplied; every value remains bound.
    if ($status !== '') {
        $sql .= ' AND c.StatusCode = ?';
        $args[] = $status;
    }
    if ($officeId) {
        $sql .= ' AND c.HomeOfficeID = ?';
        $args[] = $officeId;
    }
    if ($q !== '') {
        $sql .= ' AND (c.PlateID LIKE ? OR m.Manufacturer LIKE ? OR m.ModelName LIKE ?)';
        array_push($args, "%{$q}%", "%{$q}%", "%{$q}%");
    }
    $sql .= ' ORDER BY c.PlateID';
    // Execute the assembled, fully parameterized staff fleet list query.
    $cars = dbq($sql, $args) ?: [];
    render('staff/cars', [
        'title' => 'Fleet — Drively staff',
        'bodyClass' => 'staff-body',
        'pageCrumb' => 'Fleet',
        'pageTitle' => 'Fleet',
        'cars' => $cars,
        // Office filter options for the staff fleet view.
        'offices' => dbq('SELECT * FROM Office ORDER BY OfficeID') ?: [],
        'status' => $status,
        'officeId' => $officeId,
        'q' => $q,
    ], 'staff/layout');
}

function page_staff_car_new(): void
{
    require_staff();
    // Model choices for the registration form.
    $models = dbq('SELECT * FROM CarModel ORDER BY Manufacturer, ModelName') ?: [];
    // Office choices for the car's home branch.
    $offices = dbq('SELECT * FROM Office ORDER BY OfficeID') ?: [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $plate = strtoupper(trim((string) ($_POST['plate'] ?? '')));
        $modelId = (int) ($_POST['model_id'] ?? 0);
        $year = (int) ($_POST['year'] ?? 0);
        $color = trim((string) ($_POST['color'] ?? ''));
        $odometer = (int) ($_POST['odometer'] ?? 0);
        $officeId = (int) ($_POST['office_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'ACTIVE');
        $canSave = true;
        if ($plate === '' || !$modelId || !$year || $color === '' || !$officeId) {
            flash('Complete the car details.', 'danger');
            $canSave = false;
        } elseif ($year < 1950 || $year > 2100) {
            flash('Enter a valid production year.', 'danger');
            $canSave = false;
        } elseif ($odometer < 0) {
            flash('Odometer cannot be negative.', 'danger');
            $canSave = false;
        } elseif (!in_array($status, ['ACTIVE', 'OUT_OF_SERVICE'], true)) {
            flash('Choose a valid status.', 'danger');
            $canSave = false;
        }

        $imagePath = null;
        if ($canSave) {
            try {
                $imagePath = save_car_image($_FILES['image'] ?? []);
            } catch (RuntimeException $e) {
                flash($e->getMessage(), 'danger');
                $canSave = false;
            }
        }

        if ($canSave) {
            try {
                // Insert the new car and its initial audit entry atomically.
                $carId = transaction(static function (PDO $pdo) use ($plate, $modelId, $year, $color, $odometer, $officeId, $status, $imagePath): int {
                    $pdo->prepare(
                        'INSERT INTO Car (PlateID, ModelID, ProductionYear, Color, CurrentOdometer, HomeOfficeID, StatusCode, ImagePath)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([$plate, $modelId, $year, $color, $odometer, $officeId, $status, $imagePath]);
                    $carId = (int) $pdo->lastInsertId();
                    log_car_status($pdo, $carId, $status, 'Initial registration');
                    return $carId;
                });
                flash("Car {$plate} added to the fleet.", 'success');
                redirect(url('staff/cars/' . $carId));
            } catch (PDOException $e) {
                if ($imagePath !== null) {
                    @unlink(__DIR__ . '/assets/img/cars/' . $imagePath);
                }
                if ($e->getCode() === '23000') {
                    flash('That plate number already exists.', 'danger');
                } else {
                    throw $e;
                }
            }
        }
    }
    render('staff/car_form', [
        'title' => 'Register a car — Drively staff',
        'bodyClass' => 'staff-body',
        'pageCrumb' => 'Fleet / New',
        'pageTitle' => 'Register car',
        'models' => $models,
        'offices' => $offices,
    ], 'staff/layout');
}

function page_staff_car_detail(int $carId): void
{
    require_staff();
    $car = find_car($carId);
    if (!$car) {
        abort_404();
        return;
    }
    // Full status history with human-readable status names, newest first.
    $logs = dbq(
        'SELECT l.*, cs.StatusName FROM CarStatusLog l
         JOIN CarStatus cs ON cs.StatusCode = l.StatusCode
         WHERE l.CarID = ? ORDER BY l.ChangedAt DESC, l.LogID DESC',
        [$carId]
    ) ?: [];
    $reservations = reservation_rows('WHERE r.CarID = ?', [$carId]);
    // Maintenance periods for this car, with the servicing office, newest first.
    $maintenance = dbq(
        'SELECT mt.*, o.OfficeName FROM Maintenance mt
         JOIN Office o ON o.OfficeID = mt.OfficeID
         WHERE mt.CarID = ? ORDER BY mt.StartDate DESC',
        [$carId]
    ) ?: [];
    $activeRental = in_array('PICKED_UP', array_column($reservations, 'StatusCode'), true);
    render('staff/car_detail', [
        'title' => $car['PlateID'] . ' — Drively staff',
        'bodyClass' => 'staff-body',
        'pageCrumb' => 'Fleet / ' . $car['PlateID'],
        'pageTitle' => $car['PlateID'],
        'car' => $car,
        'logs' => $logs,
        'reservations' => $reservations,
        'maintenance' => $maintenance,
        'activeRental' => $activeRental,
    ], 'staff/layout');
}

function action_staff_car_photo(int $carId): void
{
    require_staff();
    $car = find_car($carId);
    if (!$car) {
        abort_404();
        return;
    }
    try {
        $path = save_car_image($_FILES['image'] ?? []);
        if ($path === null) {
            flash('Choose a JPG, PNG or WebP image to upload.', 'danger');
        } else {
            // Store the new upload path; the previous upload file is removed just below.
            $st = db()->prepare('UPDATE Car SET ImagePath = ? WHERE CarID = ?');
            $st->execute([$path, $carId]);
            $old = (string) ($car['ImagePath'] ?? '');
            if ($old !== '' && str_starts_with($old, 'uploads/')) {
                @unlink(__DIR__ . '/assets/img/cars/' . $old);
            }
            flash('Car photo updated.', 'success');
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect(url('staff/cars/' . $carId));
}

function action_staff_car_status(int $carId): void
{
    require_staff();
    $car = find_car($carId);
    if (!$car) {
        abort_404();
        return;
    }
    $status = (string) ($_POST['status'] ?? '');
    $reason = trim((string) ($_POST['reason'] ?? '')) ?: 'Status updated by staff';
    if (!in_array($status, ['ACTIVE', 'RENTED', 'OUT_OF_SERVICE'], true)) {
        flash('Choose a valid status.', 'danger');
        redirect(url('staff/cars/' . $carId));
    }
    // Detect an unreturned rental so staff cannot set the car back to active/out of service.
    $activeRental = dbq(
        "SELECT 1 FROM Reservation WHERE CarID = ? AND StatusCode = 'PICKED_UP' LIMIT 1",
        [$carId],
        true
    );
    if ($activeRental && in_array($status, ['ACTIVE', 'OUT_OF_SERVICE'], true)) {
        flash('This car has an active rental. Process the return before changing its status.', 'warning');
        redirect(url('staff/cars/' . $carId));
    }
    transaction(static function (PDO $pdo) use ($carId, $status, $reason): void {
        // Keep the car's current status and its audit log in one transaction.
        $pdo->prepare('UPDATE Car SET StatusCode = ? WHERE CarID = ?')->execute([$status, $carId]);
        log_car_status($pdo, $carId, $status, $reason);
    });
    flash($car['PlateID'] . ' is now ' . STATUS_LABELS[$status] . '.', 'success');
    redirect(url('staff/cars/' . $carId));
}

// ---------------------------------------------------------------------------
// Staff reservations
// ---------------------------------------------------------------------------
function page_staff_reservations(): void
{
    require_staff();
    $status = trim((string) ($_GET['status'] ?? ''));
    $q = trim((string) ($_GET['q'] ?? ''));
    $where = 'WHERE 1=1';
    $args = [];
    if ($status !== '') {
        $where .= ' AND r.StatusCode = ?';
        $args[] = $status;
    }
    if ($q !== '') {
        $where .= ' AND (c.FirstName LIKE ? OR c.LastName LIKE ? OR car.PlateID LIKE ? OR CAST(r.ReservationID AS CHAR) = ?)';
        array_push($args, "%{$q}%", "%{$q}%", "%{$q}%", $q);
    }
    $rows = with_balances(reservation_rows($where, $args));
    render('staff/reservations', [
        'title' => 'Reservations — Drively staff',
        'bodyClass' => 'staff-body',
        'pageCrumb' => 'Reservations',
        'pageTitle' => 'Reservations',
        'reservations' => $rows,
        'status' => $status,
        'q' => $q,
    ], 'staff/layout');
}

function page_staff_reservation_detail(int $reservationId): void
{
    require_staff();
    $r = find_reservation($reservationId);
    if (!$r) {
        abort_404();
        return;
    }
    // Payment ledger rows for this reservation, oldest first.
    $payments = payments_for($reservationId);
    $paid = array_sum(array_column($payments, 'Amount'));
    $balance = max(0.0, (float) $r['TotalAmount'] - $paid);
    render('staff/reservation_detail', [
        'title' => 'Reservation #' . sprintf('%05d', $reservationId) . ' — Drively staff',
        'bodyClass' => 'staff-body',
        'pageCrumb' => 'Reservations / #' . sprintf('%05d', $reservationId),
        'pageTitle' => 'Reservation #' . sprintf('%05d', $reservationId),
        'r' => $r,
        'payments' => $payments,
        'paid' => $paid,
        'balance' => $balance,
    ], 'staff/layout');
}

function action_staff_pickup(int $reservationId): void
{
    require_staff();
    $r = find_reservation($reservationId);
    if (!$r) {
        abort_404();
        return;
    }
    if ($r['StatusCode'] !== 'RESERVED') {
        flash('Only a reserved booking can be picked up.', 'warning');
        redirect(url('staff/reservations/' . $reservationId));
    }
    // Refuse pickup while the car is flagged out of service.
    if (dbq("SELECT 1 FROM Car WHERE CarID = ? AND StatusCode = 'OUT_OF_SERVICE'", [$r['CarID']], true)) {
        flash('This car is out of service. Resolve the maintenance first.', 'danger');
        redirect(url('staff/reservations/' . $reservationId));
    }
    $now = date('Y-m-d H:i:s');
    $carId = (int) $r['CarID'];
    transaction(static function (PDO $pdo) use ($reservationId, $carId, $now): void {
        // Pickup marks the booking PICKED_UP, the car RENTED, and logs the change.
        $pdo->prepare("UPDATE Reservation SET StatusCode = 'PICKED_UP' WHERE ReservationID = ?")->execute([$reservationId]);
        $pdo->prepare("UPDATE Car SET StatusCode = 'RENTED' WHERE CarID = ?")->execute([$carId]);
        log_car_status($pdo, $carId, 'RENTED', "Picked up — reservation #{$reservationId}", $now);
    });
    flash("Reservation #{$reservationId} picked up. {$r['PlateID']} is now rented.", 'success');
    redirect(url('staff/reservations/' . $reservationId));
}

function action_staff_return(int $reservationId): void
{
    require_staff();
    $r = find_reservation($reservationId);
    if (!$r) {
        abort_404();
        return;
    }
    if ($r['StatusCode'] !== 'PICKED_UP') {
        flash('Only a picked-up rental can be returned.', 'warning');
        redirect(url('staff/reservations/' . $reservationId));
    }

    $now = new DateTimeImmutable('now');
    $scheduled = parse_dt($r['ReturnDateTime']);
    $lateDays = 0;
    $lateFee = 0.0;
    if ($scheduled && $now > $scheduled) {
        $lateDays = max(1, (int) ceil(($now->getTimestamp() - $scheduled->getTimestamp()) / 86400));
        $lateFee = round($lateDays * (float) $r['DailyRateCharged'] * 1.25, 2);
    }
    $newTotal = round((float) $r['TotalAmount'] + $lateFee, 2);
    $paid = paid_amount($reservationId);
    $balance = max(0.0, $newTotal - $paid);
    $method = in_array($_POST['method'] ?? '', ['Cash', 'Card', 'Online'], true) ? $_POST['method'] : 'Cash';

    $carId = (int) $r['CarID'];
    transaction(static function (PDO $pdo) use ($reservationId, $carId, $newTotal, $now, $balance, $lateFee, $lateDays, $method): void {
        // Return closes the booking, restores the car to ACTIVE, and logs the return.
        $pdo->prepare("UPDATE Reservation SET StatusCode = 'RETURNED', TotalAmount = ? WHERE ReservationID = ?")
            ->execute([$newTotal, $reservationId]);
        $pdo->prepare("UPDATE Car SET StatusCode = 'ACTIVE' WHERE CarID = ?")->execute([$carId]);
        // Audit the return, using the same timestamp as the late-fee calculation.
        log_car_status($pdo, $carId, 'ACTIVE', "Returned — reservation #{$reservationId}", $now->format('Y-m-d H:i:s'));
        if ($balance > 0) {
            $note = 'Final payment';
            if ($lateFee > 0) {
                $note = 'Final payment incl. ' . $lateDays . ' late day(s) — ' . egp($lateFee, 2);
            }
            // Record any remaining balance (including late fees) as a Rental payment.
            $pdo->prepare(
                "INSERT INTO Payment (ReservationID, PaymentDate, Amount, PaymentMethod, PaymentType, Notes)
                 VALUES (?, ?, ?, ?, 'Rental', ?)"
            )->execute([$reservationId, date('Y-m-d'), round($balance, 2), $method, $note]);
        }
    });

    $msg = "Reservation #{$reservationId} returned. {$r['PlateID']} is available again.";
    if ($lateFee > 0) {
        $msg .= ' Late fee: ' . egp($lateFee, 2) . '.';
    }
    if ($balance > 0) {
        $msg .= ' Final payment recorded: ' . egp($balance, 2) . '.';
    }
    flash($msg, 'success');
    redirect(url('staff/reservations/' . $reservationId));
}

function action_staff_cancel(int $reservationId): void
{
    require_staff();
    $r = find_reservation($reservationId);
    if (!$r) {
        abort_404();
        return;
    }
    if ($r['StatusCode'] !== 'RESERVED') {
        flash('Only a reserved booking can be cancelled.', 'warning');
    } else {
        // Staff cancellation changes only the status; the deposit ledger is untouched.
        db()->prepare("UPDATE Reservation SET StatusCode = 'CANCELLED' WHERE ReservationID = ?")->execute([$reservationId]);
        flash("Reservation #{$reservationId} cancelled.", 'info');
    }
    redirect(url('staff/reservations/' . $reservationId));
}

// ---------------------------------------------------------------------------
// Staff payments and customers
// ---------------------------------------------------------------------------
function page_staff_payments(): void
{
    require_staff();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $reservationId = (int) ($_POST['reservation_id'] ?? 0);
        $amount = (float) ($_POST['amount'] ?? 0);
        $method = in_array($_POST['method'] ?? '', ['Cash', 'Card', 'Online'], true) ? $_POST['method'] : 'Cash';
        $ptype = in_array($_POST['type'] ?? '', ['Deposit', 'Rental', 'Late fee', 'Damage'], true) ? $_POST['type'] : 'Rental';
        $pdate = $_POST['date'] ?: date('Y-m-d');
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $r = $reservationId ? find_reservation($reservationId) : null;
        if (!$r) {
            flash('Choose a valid reservation.', 'danger');
        } elseif ($amount <= 0) {
            flash('Enter an amount greater than zero.', 'danger');
        } else {
            $balance = balance_for($r);
            if ($amount > $balance + 0.01) {
                flash('That amount exceeds the remaining balance (' . egp($balance) . ').', 'danger');
            } else {
                // Record the payment; the validation above keeps it within the remaining balance.
                $st = db()->prepare(
                    'INSERT INTO Payment (ReservationID, PaymentDate, Amount, PaymentMethod, PaymentType, Notes)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $st->execute([$reservationId, $pdate, round($amount, 2), $method, $ptype, $notes ?: 'Staff payment']);
                flash('Payment recorded.', 'success');
                redirect(url('staff/payments'));
            }
        }
    }

    // Recent payments with reservation, customer and car labels, newest first (last 100).
    $payments = dbq(
        'SELECT p.*, r.TotalAmount, c.FirstName, c.LastName, car.PlateID
         FROM Payment p
         JOIN Reservation r ON r.ReservationID = p.ReservationID
         JOIN Customer c ON c.CustomerID = r.CustomerID
         JOIN Car car ON car.CarID = r.CarID
         ORDER BY p.PaymentDate DESC, p.PaymentID DESC LIMIT 100'
    ) ?: [];
    $openReservations = [];
    $rows = with_balances(reservation_rows("WHERE r.StatusCode IN ('RESERVED','PICKED_UP','RETURNED')", [], 'r.PickupDateTime DESC'));
    foreach ($rows as $r) {
        if ($r['balance'] > 0.01) {
            $openReservations[] = $r;
        }
    }
    render('staff/payments', [
        'title' => 'Payments — Drively staff',
        'bodyClass' => 'staff-body',
        'pageCrumb' => 'Payments',
        'pageTitle' => 'Payments',
        'payments' => $payments,
        'openReservations' => $openReservations,
        'today' => date('Y-m-d'),
    ], 'staff/layout');
}

function page_staff_customers(): void
{
    require_staff();
    // Customer list with booking count and lifetime spend computed per customer.
    $customers = dbq(
        'SELECT c.*,
                (SELECT COUNT(*) FROM Reservation r WHERE r.CustomerID = c.CustomerID) AS reservations,
                (SELECT COALESCE(SUM(p.Amount),0) FROM Payment p
                   JOIN Reservation r ON r.ReservationID = p.ReservationID
                   WHERE r.CustomerID = c.CustomerID) AS spent
         FROM Customer c ORDER BY c.LastName, c.FirstName'
    ) ?: [];
    render('staff/customers', [
        'title' => 'Customers — Drively staff',
        'bodyClass' => 'staff-body',
        'pageCrumb' => 'Customers',
        'pageTitle' => 'Customers',
        'customers' => $customers,
    ], 'staff/layout');
}

// ---------------------------------------------------------------------------
// Reports
// ---------------------------------------------------------------------------
function report_defaults(): array
{
    return [
        'start' => date('Y-m-01'),
        'end' => date('Y-m-d'),
        'day' => date('Y-m-d'),
        'customer_id' => null,
    ];
}

function run_report(string $report, string $start, string $end, string $day, ?int $customerId): array
{
    $startDt = $start . ' 00:00:00';
    $endExcl = date('Y-m-d', strtotime($end . ' +1 day')) . ' 00:00:00';
    $nextDay = date('Y-m-d', strtotime($day . ' +1 day')) . ' 00:00:00';

    if ($report === 'r1') {
        // R1: reservations picked up in [start, end) with full customer and car details.
        $rows = dbq(
            "SELECT r.ReservationID, r.PickupDateTime, r.ReturnDateTime, r.StatusCode,
                    rs.StatusName AS ReservationStatus,
                    c.CustomerID, c.FirstName, c.LastName, c.Email, c.Phone,
                    c.AddressLine, c.City, c.Country, c.LicenseNumber,
                    car.PlateID, car.ProductionYear, car.Color, car.CurrentOdometer,
                    m.Manufacturer, m.ModelName, m.Category, m.Transmission,
                    m.FuelType, m.Seats,
                    po.OfficeName AS PickupOffice, ro.OfficeName AS ReturnOffice,
                    r.DailyRateCharged, r.TotalAmount
             FROM Reservation r
             JOIN Customer c ON c.CustomerID = r.CustomerID
             JOIN Car car ON car.CarID = r.CarID
             JOIN CarModel m ON m.ModelID = car.ModelID
             JOIN ReservationStatus rs ON rs.StatusCode = r.StatusCode
             JOIN Office po ON po.OfficeID = r.PickupOfficeID
             JOIN Office ro ON ro.OfficeID = r.ReturnOfficeID
             WHERE r.PickupDateTime >= ? AND r.PickupDateTime < ?
             ORDER BY r.PickupDateTime, r.ReservationID",
            [$startDt, $endExcl]
        ) ?: [];
        return [$rows, ['count' => count($rows), 'total' => array_sum(array_map(static fn ($r) => (float) $r['TotalAmount'], $rows))]];
    }

    if ($report === 'r2') {
        // R2: each car's latest status at or before the end of the chosen day (cars existing then).
        $rows = dbq(
            "SELECT car.PlateID, m.Manufacturer, m.ModelName, car.ProductionYear,
                    car.Color, o.OfficeName,
                    COALESCE(cs.StatusName, 'No status record') AS StatusOnDay,
                    log.ChangedAt, log.Reason
             FROM Car car
             JOIN CarModel m ON m.ModelID = car.ModelID
             JOIN Office o ON o.OfficeID = car.HomeOfficeID
             LEFT JOIN CarStatusLog log
               ON log.CarID = car.CarID
              AND log.ChangedAt = (
                  SELECT MAX(l2.ChangedAt) FROM CarStatusLog l2
                  WHERE l2.CarID = car.CarID AND l2.ChangedAt < ?
              )
             LEFT JOIN CarStatus cs ON cs.StatusCode = log.StatusCode
             WHERE EXISTS (
                 SELECT 1 FROM CarStatusLog l0
                 WHERE l0.CarID = car.CarID AND l0.ChangedAt < ?
             )
             ORDER BY car.PlateID",
            [$nextDay, $nextDay]
        ) ?: [];
        $summary = ['count' => count($rows)];
        foreach ($rows as $r) {
            $key = $r['StatusOnDay'];
            $summary[$key] = ($summary[$key] ?? 0) + 1;
        }
        return [$rows, $summary];
    }

    if ($report === 'r3') {
        // R3: all reservations for the selected customer with contact and car details.
        $rows = dbq(
            "SELECT c.CustomerID, c.FirstName, c.LastName, c.Email, c.Phone,
                    c.AddressLine, c.City, c.Country, c.LicenseNumber,
                    r.ReservationID, r.PickupDateTime, r.ReturnDateTime, r.StatusCode,
                    rs.StatusName AS ReservationStatus,
                    m.Manufacturer, m.ModelName, car.PlateID, r.TotalAmount
             FROM Customer c
             JOIN Reservation r ON r.CustomerID = c.CustomerID
             JOIN Car car ON car.CarID = r.CarID
             JOIN CarModel m ON m.ModelID = car.ModelID
             JOIN ReservationStatus rs ON rs.StatusCode = r.StatusCode
             WHERE c.CustomerID = ?
             ORDER BY r.PickupDateTime DESC",
            [$customerId]
        ) ?: [];
        return [$rows, ['count' => count($rows), 'total' => array_sum(array_map(static fn ($r) => (float) $r['TotalAmount'], $rows))]];
    }

    // R4: daily payment count and total collected in [start, end).
    $rows = dbq(
        'SELECT PaymentDate, COUNT(*) AS NumberOfPayments, SUM(Amount) AS TotalCollected
         FROM Payment
         WHERE PaymentDate >= ? AND PaymentDate < ?
         GROUP BY PaymentDate
         ORDER BY PaymentDate',
        [$start, date('Y-m-d', strtotime($end . ' +1 day'))]
    ) ?: [];
    return [$rows, [
        'count' => count($rows),
        'total' => array_sum(array_map(static fn ($r) => (float) $r['TotalCollected'], $rows)),
        'payments' => array_sum(array_map(static fn ($r) => (int) $r['NumberOfPayments'], $rows)),
    ]];
}

function report_parameters(): array
{
    $defaults = report_defaults();
    $report = (string) ($_GET['report'] ?? 'r1');
    if (!in_array($report, ['r1', 'r2', 'r3', 'r4'], true)) {
        $report = 'r1';
    }
    $start = (string) ($_GET['start'] ?? $defaults['start']);
    $end = (string) ($_GET['end'] ?? $defaults['end']);
    $day = (string) ($_GET['day'] ?? $defaults['day']);
    $customerId = (int) ($_GET['customer_id'] ?? 0) ?: null;
    // Customer selector options for report R3.
    $customers = dbq('SELECT CustomerID, FirstName, LastName, Email FROM Customer ORDER BY FirstName, LastName') ?: [];
    if (!$customerId && $customers) {
        $customerId = (int) $customers[0]['CustomerID'];
    }
    if (!parse_date($start)) {
        $start = $defaults['start'];
    }
    if (!parse_date($end)) {
        $end = $defaults['end'];
    }
    if (parse_date($end) < parse_date($start)) {
        [$start, $end] = [$end, $start];
    }
    if (!parse_date($day)) {
        $day = $defaults['day'];
    }
    return [$report, $start, $end, $day, $customerId, $customers];
}

function page_staff_reports(): void
{
    require_staff();
    [$report, $start, $end, $day, $customerId, $customers] = report_parameters();
    [$rows, $summary] = run_report($report, $start, $end, $day, $customerId);
    $customer = null;
    if ($report === 'r3' && $customerId) {
        // Customer contact details for the R3 summary header.
        $customer = dbq('SELECT * FROM Customer WHERE CustomerID = ?', [$customerId], true);
    }
    render('staff/reports', [
        'title' => 'Reports — Drively staff',
        'bodyClass' => 'staff-body',
        'pageCrumb' => 'Reports',
        'pageTitle' => 'Reports',
        'report' => $report,
        'rows' => $rows,
        'summary' => $summary,
        'start' => $start,
        'end' => $end,
        'day' => $day,
        'customerId' => $customerId,
        'customers' => $customers,
        'customer' => $customer,
    ], 'staff/layout');
}

function action_staff_reports_export(): void
{
    require_staff();
    [$report, $start, $end, $day, $customerId] = report_parameters();
    [$rows] = run_report($report, $start, $end, $day, $customerId);
    $headers = [
        'r1' => ['ReservationID', 'PickupDateTime', 'ReturnDateTime', 'ReservationStatus',
            'CustomerID', 'FirstName', 'LastName', 'Email', 'Phone', 'AddressLine',
            'City', 'Country', 'LicenseNumber', 'PlateID', 'ProductionYear', 'Color',
            'CurrentOdometer', 'Manufacturer', 'ModelName', 'Category', 'Transmission',
            'FuelType', 'Seats', 'PickupOffice', 'ReturnOffice', 'DailyRateCharged', 'TotalAmount'],
        'r2' => ['PlateID', 'Manufacturer', 'ModelName', 'ProductionYear', 'Color',
            'OfficeName', 'StatusOnDay', 'ChangedAt', 'Reason'],
        'r3' => ['CustomerID', 'FirstName', 'LastName', 'Email', 'Phone', 'AddressLine',
            'City', 'Country', 'LicenseNumber', 'ReservationID', 'PickupDateTime',
            'ReturnDateTime', 'ReservationStatus', 'Manufacturer', 'ModelName', 'PlateID', 'TotalAmount'],
        'r4' => ['PaymentDate', 'NumberOfPayments', 'TotalCollected'],
    ];
    $columns = $headers[$report] ?? [];
    $filename = 'drively_' . $report . '_' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $columns);
    foreach ($rows as $row) {
        $line = [];
        foreach ($columns as $column) {
            $line[] = $row[$column] ?? '';
        }
        fputcsv($out, $line);
    }
    fclose($out);
    exit;
}

// ---------------------------------------------------------------------------
// Errors and dispatch
// ---------------------------------------------------------------------------
function abort_404(): void
{
    http_response_code(404);
    render('error', [
        'title' => '404 — Drively',
        'code' => 404,
        'message' => 'We could not find that page.',
    ]);
    exit;
}

function abort_500(): void
{
    http_response_code(500);
    render('error', [
        'title' => '500 — Drively',
        'code' => 500,
        'message' => 'Something went wrong on our side.',
    ]);
    exit;
}

function dispatch(): void
{
    $path = request_path();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // [allowed methods, path pattern, handler]. A regex capture passes the numeric id.
    $routes = [
        ['GET', '#^/$#', 'page_home'],
        ['GET', '#^/fleet$#', 'page_fleet'],
        ['GET', '#^/cars/(\d+)$#', 'page_car_detail'],
        ['GET|POST', '#^/login$#', 'page_login'],
        ['GET|POST', '#^/register$#', 'page_register'],
        ['*', '#^/logout$#', 'page_logout'],
        ['POST', '#^/reserve/(\d+)$#', 'action_reserve'],
        ['GET', '#^/account/reservations$#', 'page_my_reservations'],
        ['GET', '#^/account/reservations/(\d+)$#', 'page_reservation_detail'],
        ['POST', '#^/account/reservations/(\d+)/pay$#', 'action_pay_reservation'],
        ['POST', '#^/account/reservations/(\d+)/cancel$#', 'action_cancel_reservation'],
        ['GET', '#^/staff$#', 'page_staff_dashboard'],
        ['GET', '#^/staff/cars$#', 'page_staff_cars'],
        ['GET|POST', '#^/staff/cars/new$#', 'page_staff_car_new'],
        ['GET', '#^/staff/cars/(\d+)$#', 'page_staff_car_detail'],
        ['POST', '#^/staff/cars/(\d+)/status$#', 'action_staff_car_status'],
        ['POST', '#^/staff/cars/(\d+)/photo$#', 'action_staff_car_photo'],
        ['GET', '#^/staff/reservations$#', 'page_staff_reservations'],
        ['GET', '#^/staff/reservations/(\d+)$#', 'page_staff_reservation_detail'],
        ['POST', '#^/staff/reservations/(\d+)/pickup$#', 'action_staff_pickup'],
        ['POST', '#^/staff/reservations/(\d+)/return$#', 'action_staff_return'],
        ['POST', '#^/staff/reservations/(\d+)/cancel$#', 'action_staff_cancel'],
        ['GET|POST', '#^/staff/payments$#', 'page_staff_payments'],
        ['GET', '#^/staff/customers$#', 'page_staff_customers'],
        ['GET', '#^/staff/reports$#', 'page_staff_reports'],
        ['GET', '#^/staff/reports/export$#', 'action_staff_reports_export'],
    ];
    foreach ($routes as [$allowed, $pattern, $handler]) {
        if ($allowed !== '*' && !in_array($method, explode('|', $allowed), true)) {
            continue;
        }
        if (!preg_match($pattern, $path, $matches)) {
            continue;
        }
        if (isset($matches[1])) {
            $handler((int) $matches[1]);
        } else {
            $handler();
        }
        return;
    }
    abort_404();
}

try {
    dispatch();
} catch (Throwable $e) {
    error_log('[Drively] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        abort_500();
    }
    echo 'Something went wrong on our side.';
}
