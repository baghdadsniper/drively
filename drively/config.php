<?php
/**
 * Drively — Car Rental System
 * Shared configuration, database layer and helpers (PHP 8 / MySQL).
 */

declare(strict_types=1);

const STATUS_LABELS = [
    'ACTIVE' => 'Active',
    'RENTED' => 'Rented',
    'OUT_OF_SERVICE' => 'Out of Service',
    'RESERVED' => 'Reserved',
    'PICKED_UP' => 'Picked Up',
    'RETURNED' => 'Returned',
    'CANCELLED' => 'Cancelled',
    'NO_SHOW' => 'No Show',
];

const CAR_IMAGES = [
    'toyota camry' => 'toyota-camry.webp',
    'hyundai verna' => 'hyundai-verna.webp',
    'nissan pulsar' => 'nissan-pulsar.webp',
    'kia sportage' => 'kia-sportage.webp',
    'mercedes v class' => 'mercedes-v-class.webp',
    'mercedes b class' => 'mercedes-b-class.webp',
    'bmw 3 series' => 'bmw-3-series.webp',
    'nissan qashqai' => 'nissan-qashqai.webp',
    'fiat tipo' => 'fiat-tipo.webp',
    'renault megane' => 'renault-megane.webp',
    'tesla model 3' => 'luxury.svg',
    'bmw x5' => 'suv.svg',
    'mercedes e class' => 'luxury.svg',
    'toyota corolla' => 'sedan.svg',
    'peugeot 3008' => 'suv.svg',
    'hyundai h1' => 'van.svg',
];

const CATEGORY_IMAGES = [
    'SUV' => 'kia-sportage.webp',
    'Van' => 'mercedes-v-class.webp',
    'Luxury' => 'mercedes-b-class.webp',
    'Economy' => 'fiat-tipo.webp',
    'Sedan' => 'toyota-camry.webp',
];

// ---------------------------------------------------------------------------
// Session
// ---------------------------------------------------------------------------
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------------------------------------------------------------------------
// Database
// ---------------------------------------------------------------------------
/**
 * Return a shared PDO connection (environment variables can override XAMPP defaults).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $host = getenv('DRIVELY_DB_HOST') ?: '127.0.0.1';
    $name = getenv('DRIVELY_DB_NAME') ?: 'car_rental';
    $user = getenv('DRIVELY_DB_USER') ?: 'root';
    $pass = getenv('DRIVELY_DB_PASS');
    if ($pass === false) {
        $pass = '';
    }
    $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

/**
 * Run a parameterized query. Pass $one = true to fetch only the first row.
 *
 * The SQL text is sent to MySQL as a native prepared statement
 * (PDO::ATTR_EMULATE_PREPARES => false in db()) and every value in $args is
 * bound by execute() — never interpolated into the SQL string.
 */
function dbq(string $sql, array $args = [], bool $one = false): array|false|null
{
    $st = db()->prepare($sql);
    $st->execute($args);
    $rows = $st->fetchAll();
    if ($one) {
        return $rows[0] ?? null;
    }
    return $rows;
}

/**
 * Run a callback inside one database transaction, rolling back on any error.
 */
function transaction(callable $work): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $work($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// ---------------------------------------------------------------------------
// URLs, escaping and formatting
// ---------------------------------------------------------------------------
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/drively/index.php');
        $dir = rtrim(dirname($script), '/');
        $base = ($dir === '/' || $dir === '.') ? '' : $dir;
    }
    return $base;
}

function url(string $path = '', array $params = []): string
{
    $path = ltrim($path, '/');
    $u = base_url() . ($path === '' ? '/' : '/' . $path);
    if ($params) {
        $u .= '?' . http_build_query($params);
    }
    return $u;
}

function asset(string $path): string
{
    return base_url() . '/assets/' . ltrim($path, '/');
}

function h(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function egp(mixed $value, int $decimals = 0): string
{
    return 'EGP ' . number_format((float) ($value ?? 0), $decimals);
}

function parse_dt(?string $value): ?DateTimeImmutable
{
    if (!$value) {
        return null;
    }
    $value = trim(str_replace('T', ' ', $value));
    if (strlen($value) === 16) {
        $value .= ':00';
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', substr($value, 0, 19));
    return $dt ?: null;
}

function parse_date(?string $value): ?DateTimeImmutable
{
    if (!$value) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', substr($value, 0, 10));
    return $date ?: null;
}

function fmt_dt(mixed $value): string
{
    $dt = $value instanceof DateTimeInterface ? $value : parse_dt((string) $value);
    return $dt ? $dt->format('d M Y · H:i') : '—';
}

function fmt_date(mixed $value): string
{
    $d = $value instanceof DateTimeInterface ? $value : parse_date((string) $value);
    return $d ? $d->format('d M Y') : '—';
}

function short_dt(mixed $value): string
{
    $dt = $value instanceof DateTimeInterface ? $value : parse_dt((string) $value);
    return $dt ? $dt->format('d M, H:i') : '—';
}

function local_value(mixed $value): string
{
    if (!$value) {
        return '';
    }
    $dt = $value instanceof DateTimeInterface ? $value : parse_dt((string) $value);
    return $dt ? $dt->format('Y-m-d\TH:i') : '';
}

function days_between(DateTimeInterface $start, DateTimeInterface $end): int
{
    return max(1, (int) ceil(($end->getTimestamp() - $start->getTimestamp()) / 86400));
}

function default_dates(): array
{
    $now = new DateTimeImmutable('now');
    $now = $now->setTime((int) $now->format('H'), 0, 0);
    $pickup = $now->modify('+2 hours');
    if ((int) $pickup->format('H') < 8) {
        $pickup = $pickup->setTime(10, 0, 0);
    }
    return [$pickup, $pickup->modify('+3 days')];
}

function status_class(mixed $code): string
{
    return 'status-' . str_replace('_', '-', strtolower((string) ($code ?? '')));
}

function initials(mixed $name): string
{
    $parts = preg_split('/\s+/', trim(str_replace('-', ' ', (string) ($name ?? '')))) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $out .= strtoupper(mb_substr($part, 0, 1));
        }
    }
    return $out !== '' ? $out : '?';
}

function car_img(mixed $manufacturer, mixed $model = null): string
{
    $key = $model === null ? (string) $manufacturer : $manufacturer . ' ' . $model;
    $key = strtolower(preg_replace('/\s+/', ' ', str_replace('-', ' ', (string) $key)));
    foreach (CAR_IMAGES as $name => $file) {
        if (str_contains($key, $name)) {
            return $file;
        }
    }
    foreach (CATEGORY_IMAGES as $category => $file) {
        if (strtolower($category) === $key) {
            return $file;
        }
    }
    return 'sedan.svg';
}

function car_photo(array $car): string
{
    $stored = trim((string) ($car['ImagePath'] ?? $car['CarImagePath'] ?? ''));
    if ($stored !== ''
        && preg_match('#^[A-Za-z0-9][A-Za-z0-9._/-]*$#', $stored)
        && !str_contains($stored, '..')
        && is_file(__DIR__ . '/assets/img/cars/' . $stored)
    ) {
        return asset('img/cars/' . $stored);
    }
    return asset('img/cars/' . car_img($car['Manufacturer'] ?? '', $car['ModelName'] ?? null));
}

function save_car_image(array $file): ?string
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image upload did not complete. Please try again.');
    }
    if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('The image is larger than 5 MB.');
    }
    $info = @getimagesize((string) $file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        throw new RuntimeException('Choose a JPG or PNG image.');
    }
    $data = @file_get_contents((string) $file['tmp_name']);
    $src = $data !== false ? @imagecreatefromstring($data) : false;
    if (!$src) {
        throw new RuntimeException('The image could not be read.');
    }

    $width = imagesx($src);
    $height = imagesy($src);
    $scale = min(1.0, 1400 / max(1, $width), 1000 / max(1, $height));
    $newWidth = max(1, (int) round($width * $scale));
    $newHeight = max(1, (int) round($height * $scale));

    $dst = imagecreatetruecolor($newWidth, $newHeight);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefilledrectangle($dst, 0, 0, $newWidth, $newHeight, $transparent);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    imagedestroy($src);

    $dir = __DIR__ . '/assets/img/cars/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        imagedestroy($dst);
        throw new RuntimeException('The image folder is not writable.');
    }
    $name = 'car-' . bin2hex(random_bytes(8)) . '.png';
    $ok = imagepng($dst, $dir . '/' . $name, 6);
    imagedestroy($dst);
    if (!$ok) {
        throw new RuntimeException('The image could not be saved.');
    }
    return 'uploads/' . $name;
}

// ---------------------------------------------------------------------------
// Flash messages and rendering
// ---------------------------------------------------------------------------
function flash(string $message, string $category = 'info'): void
{
    $_SESSION['flash'][] = ['category' => $category, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function redirect(string $target): never
{
    header('Location: ' . $target, true, 303);
    exit;
}

function safe_next(?string $target): ?string
{
    if (!$target) {
        return null;
    }
    if (str_starts_with($target, base_url() . '/') || ($target[0] === '/' && !str_starts_with($target, '//'))) {
        return $target;
    }
    return null;
}

function render(string $view, array $data = [], string $layout = 'layout'): void
{
    $user = current_user();
    $data = array_merge([
        'title' => 'Drively — Car Rental',
        'description' => 'Rent a car from four offices across Egypt. Transparent daily rates, instant booking, and a fleet that is ready when you are.',
        'bodyClass' => '',
        'user' => $user,
        'userType' => user_type(),
        'navCount' => nav_count(),
        'year' => (int) date('Y'),
        'statusLabels' => STATUS_LABELS,
        'flashes' => take_flashes(),
        'currentPath' => request_path(),
    ], $data);
    extract($data, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/views/' . $view . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/views/' . $layout . '.php';
}

function request_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = base_url();
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    $uri = '/' . ltrim($uri, '/');
    if ($uri === '/index.php') {
        $uri = '/';
    }
    return rtrim($uri, '/') ?: '/';
}

function require_login(): void
{
    if (!current_user()) {
        flash('Please sign in to continue.', 'warning');
        redirect(url('login', ['next' => request_path()]));
    }
}

function require_customer(): void
{
    if (user_type() !== 'customer') {
        flash('Please sign in with a customer account.', 'warning');
        redirect(url('login', ['next' => request_path()]));
    }
}

function require_staff(): void
{
    if (user_type() !== 'staff') {
        flash('Staff access is required for this page.', 'warning');
        redirect(url('login', ['next' => request_path()]));
    }
}

// ---------------------------------------------------------------------------
// Authentication state
// ---------------------------------------------------------------------------
function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $type = $_SESSION['user_type'] ?? null;
    $id = $_SESSION['user_id'] ?? null;
    if (!$type || !$id) {
        return null;
    }
    if ($type === 'customer') {
        // Load the signed-in customer's profile; the session stores only the ID.
        $row = dbq('SELECT * FROM Customer WHERE CustomerID = ?', [$id], true);
    } elseif ($type === 'staff') {
        // Load the staff profile plus the office name used by the staff console.
        $row = dbq(
            'SELECT s.*, o.OfficeName FROM Staff s JOIN Office o ON o.OfficeID = s.OfficeID WHERE s.StaffID = ?',
            [$id],
            true
        );
    } else {
        $row = false;
    }
    if (!$row) {
        unset($_SESSION['user_type'], $_SESSION['user_id']);
        return null;
    }
    $user = $row;
    return $user;
}

function user_type(): ?string
{
    if (!current_user()) {
        return null;
    }
    return $_SESSION['user_type'] ?? null;
}

function nav_count(): int
{
    if (user_type() !== 'customer') {
        return 0;
    }
    // Count only bookings that still need attention (reserved or on rent).
    $row = dbq(
        "SELECT COUNT(*) AS n FROM Reservation WHERE CustomerID = ? AND StatusCode IN ('RESERVED', 'PICKED_UP')",
        [current_user()['CustomerID']],
        true
    );
    return (int) ($row['n'] ?? 0);
}

// ---------------------------------------------------------------------------
// Domain helpers
// ---------------------------------------------------------------------------
function paid_amount(int $reservationId): float
{
    // Derive the paid total from the payment ledger; no "paid" flag can go stale.
    $row = dbq('SELECT COALESCE(SUM(Amount), 0) AS total FROM Payment WHERE ReservationID = ?', [$reservationId], true);
    return (float) ($row['total'] ?? 0);
}

function balance_for(array $reservation): float
{
    return max(0.0, (float) $reservation['TotalAmount'] - paid_amount((int) $reservation['ReservationID']));
}

/** Attach paid and balance fields to each reservation row. */
function with_balances(array $rows): array
{
    foreach ($rows as &$row) {
        $row['paid'] = paid_amount((int) $row['ReservationID']);
        $row['balance'] = max(0.0, (float) $row['TotalAmount'] - $row['paid']);
    }
    unset($row);
    return $rows;
}

/** Payment ledger rows for one reservation, oldest first. */
function payments_for(int $reservationId): array
{
    return dbq('SELECT * FROM Payment WHERE ReservationID = ? ORDER BY PaymentDate, PaymentID', [$reservationId]) ?: [];
}

/** Append a car-status audit row inside the caller's transaction. */
function log_car_status(PDO $pdo, int $carId, string $status, string $reason, ?string $changedAt = null): void
{
    $pdo->prepare(
        'INSERT INTO CarStatusLog (CarID, StatusCode, ChangedAt, ChangedBy, Reason) VALUES (?, ?, ?, ?, ?)'
    )->execute([$carId, $status, $changedAt ?? date('Y-m-d H:i:s'), current_user()['FullName'], $reason]);
}

function is_available(int $carId, DateTimeInterface $start, DateTimeInterface $end, ?int $exclude = null): bool
{
    // Half-open intervals overlap when existing.Pickup < requested end
    // and existing.Return > requested start. Pass $exclude to ignore the
    // reservation currently being edited.
    $sql = "SELECT 1 FROM Reservation
            WHERE CarID = ? AND StatusCode IN ('RESERVED', 'PICKED_UP')
              AND PickupDateTime < ? AND ReturnDateTime > ?";
    $args = [$carId, $end->format('Y-m-d H:i:s'), $start->format('Y-m-d H:i:s')];
    if ($exclude) {
        $sql .= ' AND ReservationID <> ?';
        $args[] = $exclude;
    }
    if (dbq($sql . ' LIMIT 1', $args, true)) {
        return false;
    }
    // A workshop period also blocks the car; NULL EndDate means still open.
    $maintenance = dbq(
        'SELECT 1 FROM Maintenance WHERE CarID = ? AND StartDate < ? AND (EndDate IS NULL OR EndDate >= ?) LIMIT 1',
        [$carId, $end->format('Y-m-d'), $start->format('Y-m-d')],
        true
    );
    return $maintenance === null;
}

function car_rows(string $where = '', array $args = [], string $order = 'm.DailyRate'): array
{
    // Shared fleet projection: one car with its model and home office.
    // $where and $order are internal hard-coded fragments supplied by callers
    // in index.php — never user input. Every user value goes through $args.
    return dbq(
        "SELECT c.*, m.Manufacturer, m.ModelName, m.Category, m.Transmission,
                m.FuelType, m.Seats, m.DailyRate, o.OfficeName, o.City
         FROM Car c
         JOIN CarModel m ON m.ModelID = c.ModelID
         JOIN Office o ON o.OfficeID = c.HomeOfficeID
         {$where}
         ORDER BY {$order}",
        $args
    ) ?: [];
}

/** Load one car through the shared fleet projection, or null if unknown. */
function find_car(int $carId): ?array
{
    return car_rows('WHERE c.CarID = ?', [$carId])[0] ?? null;
}

function reservation_rows(string $where = '', array $args = [], string $order = 'r.PickupDateTime DESC'): array
{
    // Shared reservation projection: status, customer, car, model and both offices.
    // $where and $order are internal hard-coded fragments supplied by callers
    // in index.php — never user input. Every user value goes through $args.
    return dbq(
        "SELECT r.*, rs.StatusName AS StatusName,
                c.FirstName, c.LastName, c.Email, c.Phone, c.LicenseNumber,
                car.PlateID, car.ProductionYear, car.Color, car.ImagePath AS CarImagePath,
                m.Manufacturer, m.ModelName, m.Category, m.Transmission, m.FuelType, m.Seats,
                po.OfficeName AS PickupOffice, ro.OfficeName AS ReturnOffice
         FROM Reservation r
         JOIN ReservationStatus rs ON rs.StatusCode = r.StatusCode
         JOIN Customer c ON c.CustomerID = r.CustomerID
         JOIN Car car ON car.CarID = r.CarID
         JOIN CarModel m ON m.ModelID = car.ModelID
         JOIN Office po ON po.OfficeID = r.PickupOfficeID
         JOIN Office ro ON ro.OfficeID = r.ReturnOfficeID
         {$where}
         ORDER BY {$order}",
        $args
    ) ?: [];
}

function find_reservation(int $reservationId): ?array
{
    $rows = reservation_rows('WHERE r.ReservationID = ?', [$reservationId]);
    return $rows[0] ?? null;
}
