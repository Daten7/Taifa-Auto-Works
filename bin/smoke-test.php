<?php

declare(strict_types=1);

/**
 * End-to-end smoke test. Starts the app on PHP's built-in server with a throw-away SQLite
 * database and walks through the key user flows over real HTTP:
 * public pages, booking, validation, CSRF, registration, garage, cancellation, admin, staff,
 * contact, newsletter (double opt-in), privacy requests, data export and account deletion,
 * holidays, exports, access control and security headers.
 *
 * Usage: php bin/smoke-test.php          (exit code 0 = all checks passed)
 * MariaDB/MySQL: DB_CONNECTION=mysql DB_HOST=… DB_DATABASE=<empty db> … php bin/smoke-test.php
 * Optional: SMOKE_BASE_URL=http://localhost:8080 php bin/smoke-test.php   to test an already
 * running server instead (e.g. the Docker container). Account steps then need a fresh DB.
 */

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$external = getenv('SMOKE_BASE_URL') ?: '';
$tmp = sys_get_temp_dir() . '/carekar-smoke-' . bin2hex(random_bytes(4));
@mkdir($tmp, 0777, true);
$adminEmail = 'smoke-admin@example.com';
$adminPassword = 'smoke-admin-password-1';

// SQLite by default. With DB_CONNECTION=mysql the DB_* variables from the environment are used;
// that database must be EMPTY (e.g. a CI service container), never a real one.
$useMysql = getenv('DB_CONNECTION') === 'mysql';
$env = array_merge(getenv(), $useMysql ? [] : [
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => $tmp . '/smoke.sqlite',
], [
    'APP_ENV' => 'testing',
    'APP_DEBUG' => 'true',
    'MAILER_DSN' => 'null://null', // Symfony's null transport: render + send, deliver nowhere
    'LOG_CHANNEL' => 'null',
    'SEED_DEMO_DATA' => 'false',
    'ADMIN_NAME' => 'Smoke Admin',
    'ADMIN_EMAIL' => $adminEmail,
    'ADMIN_PASSWORD' => $adminPassword,
    'BOOKING_SLOT_CAPACITY' => '3',
]);

$server = null;
if ($external === '') {
    // Prepare the database.
    $seed = proc_open([PHP_BINARY, $root . '/bin/seed.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env);
    $seedOut = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    if (proc_close($seed) !== 0) {
        fwrite(STDERR, "Seeding failed:\n{$seedOut}");
        exit(1);
    }
    $port = random_int(18000, 18999);
    $base = "http://127.0.0.1:{$port}";
    $server = proc_open(
        [PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', $root . '/public', $root . '/public/index.php'],
        [1 => ['file', $tmp . '/server.log', 'a'], 2 => ['file', $tmp . '/server.log', 'a']],
        $pipes,
        $root,
        $env,
    );
    register_shutdown_function(static function () use ($server, $tmp): void {
        proc_terminate($server);
        array_map('unlink', glob($tmp . '/*') ?: []);
        @rmdir($tmp);
    });
    for ($i = 0; $i < 50; $i++) {
        if (@file_get_contents($base . '/health') !== false) {
            break;
        }
        usleep(100_000);
    }
} else {
    $base = rtrim($external, '/');
}

// ---------------------------------------------------------------- tiny HTTP client

final class Client
{
    private string $jar;

    public function __construct(private string $base, string $dir)
    {
        $this->jar = $dir . '/cookies-' . bin2hex(random_bytes(3)) . '.txt';
    }

    /** @return array{status: int, body: string, headers: array<string, string>, location: string} */
    public function request(string $method, string $path, array $form = []): array
    {
        $ch = curl_init($this->base . $path);
        $headers = [];
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Accept: text/html,*/*'], // like a browser opening a page
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$headers): int {
                if (str_contains($line, ':')) {
                    [$k, $v] = explode(':', $line, 2);
                    $headers[strtolower(trim($k))] = trim($v);
                }

                return strlen($line);
            },
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
        }
        $body = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        return ['status' => $status, 'body' => $body, 'headers' => $headers, 'location' => $headers['location'] ?? ''];
    }

    public function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    /** POST with the CSRF token scraped from $formPage. */
    public function post(string $path, array $form, string $formPage): array
    {
        $page = $this->get($formPage)['body'];
        preg_match('/name="_token" value="([a-f0-9]+)"/', $page, $m);

        return $this->request('POST', $path, $form + ['_token' => $m[1] ?? '']);
    }
}

$passed = 0;
$failures = [];
function check(string $label, bool $ok, string $detail = ''): void
{
    global $passed, $failures;
    if ($ok) {
        $passed++;
        echo "  \033[32m✔\033[0m {$label}\n";
    } else {
        $failures[] = $label;
        echo "  \033[31m✘ {$label}\033[0m" . ($detail !== '' ? "\n      " . substr($detail, 0, 300) : '') . "\n";
    }
}

/**
 * Next weekday (Mon–Fri) at least two days ahead that the app itself says is open, so public
 * holidays and closures set in Admin → Calendar are avoided.
 */
function nextOpenDate(Client $client, int $minDays = 2): string
{
    $d = new DateTimeImmutable("+{$minDays} days", new DateTimeZone(getenv('APP_TIMEZONE') ?: 'Africa/Accra'));
    for ($i = 0; $i < 30; $i++, $d = $d->modify('+1 day')) {
        if ((int) $d->format('N') > 5) {
            continue;
        }
        $slots = json_decode($client->get('/api/slots?date=' . $d->format('Y-m-d'))['body'], true);
        if (($slots['closed'] ?? true) === false && in_array('09:00', array_column($slots['slots'] ?? [], 'time'), true)) {
            return $d->format('Y-m-d');
        }
    }

    return $d->format('Y-m-d');
}

/** Read a newsletter confirmation token straight from the database (the email isn't delivered). */
function subscriberToken(string $root, array $env, string $email): string
{
    $code = 'require "vendor/autoload.php"; $app = require "bin/bootstrap.php"; echo $app->messages()->findSubscriber($argv[1])["token"] ?? "";';
    $proc = proc_open([PHP_BINARY, '-r', $code, '--', $email], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env);
    $out = trim((string) stream_get_contents($pipes[1]));
    stream_get_contents($pipes[2]);
    proc_close($proc);

    return $out;
}

echo "Smoke testing {$base} (" . ($external !== '' ? 'external server' : ($useMysql ? 'mysql' : 'sqlite')) . ")\n";

// ---------------------------------------------------------------- public pages
echo "\nPublic pages\n";
$guest = new Client($base, $tmp);
foreach (['/' => 'Keep your car running', '/services' => 'Brake Repair', '/about' => 'The people working on your car',
    '/maintenance?km=48500' => 'Your plan at 48,500 km', '/contact' => 'Send a message', '/book' => 'Confirm booking',
    '/privacy' => 'Privacy notice', '/terms' => 'Terms of service', '/login' => 'Sign in', '/register' => 'Create account'] as $path => $needle) {
    $r = $guest->get($path);
    check("GET {$path} → 200", $r['status'] === 200 && str_contains($r['body'], $needle), "status {$r['status']}");
}
$r = $guest->get('/does-not-exist');
check('Unknown page → 404', $r['status'] === 404 && str_contains($r['body'], 'Page not found'));
$r = $guest->get('/booking.html');
check('Legacy /booking.html → 301 /book', $r['status'] === 301 && $r['location'] === '/book');
$r = $guest->get('/health');
check('/health → 200 ok', $r['status'] === 200 && json_decode($r['body'], true)['status'] === 'ok');
check('robots.txt + sitemap.xml', $guest->get('/robots.txt')['status'] === 200 && str_contains($guest->get('/sitemap.xml')['body'], '<urlset'));
$r = $guest->get('/.well-known/security.txt');
check('security.txt (RFC 9116)', $r['status'] === 200 && str_contains($r['body'], 'Contact: mailto:') && str_contains($r['body'], 'Expires: '));
$home = $guest->get('/')['body'];
check('Opening hours 9:00–17:00 shown', str_contains($home, '9:00–17:00'));
check('Map loads only after a click (no third-party request)', !str_contains($guest->get('/contact')['body'], '<iframe'));
$r = (new Client($base, $tmp))->get('/'); // fresh client, so the session cookie is issued
check('Security headers (CSP, nosniff, frame)', str_contains($r['headers']['content-security-policy'] ?? '', "default-src 'self'")
    && ($r['headers']['x-content-type-options'] ?? '') === 'nosniff' && ($r['headers']['x-frame-options'] ?? '') === 'DENY');
check('Session cookie is HttpOnly + SameSite', (bool) preg_match('/httponly/i', $r['headers']['set-cookie'] ?? '') && (bool) preg_match('/samesite=lax/i', $r['headers']['set-cookie'] ?? ''));

// ---------------------------------------------------------------- booking
echo "\nBooking\n";
$date = nextOpenDate($guest);
$slots = json_decode($guest->get("/api/slots?date={$date}")['body'], true);
$times = array_column($slots['slots'] ?? [], 'time');
check("Slots API lists 09:00–15:00 for {$date}", ($slots['closed'] ?? true) === false && ($times[0] ?? '') === '09:00' && end($times) === '15:00', implode(',', $times));
$sunday = (new DateTimeImmutable('next sunday'))->format('Y-m-d');
check('Slots API reports Sunday closed', json_decode($guest->get("/api/slots?date={$sunday}")['body'], true)['closed'] === true);
$xmas = (new DateTimeImmutable('first day of this month'))->format('Y') . '-12-25';
$xmas = $xmas < date('Y-m-d') ? ((int) date('Y') + 1) . '-12-25' : $xmas;
check('Slots API reports Christmas Day closed', json_decode($guest->get("/api/slots?date={$xmas}")['body'], true)['closed'] === true);

$booking = [
    'service' => 'brakes', 'booking_date' => $date, 'booking_time' => '09:00', 'vehicle_make' => 'Toyota',
    'vehicle_model' => 'Corolla', 'vehicle_year' => '2016', 'plate' => 'gr 1234-16', 'mileage' => '81000',
    'name' => 'Kojo Smoke', 'email' => 'kojo.smoke@example.com', 'phone' => '024 123 4567', 'notes' => 'Squeal <b>test</b>',
    'accept_terms' => '1',
];
$r = $guest->request('POST', '/book', $booking);
check('POST without CSRF token is rejected', $r['status'] === 303 && !str_contains($r['location'], 'confirmed'));
$r = $guest->post('/book', ['service' => 'brakes'], '/book');
check('Invalid booking redirects back', $r['status'] === 303 && str_contains($r['location'], '/book'));
check('…and shows field errors', str_contains($guest->get('/book')['body'], 'Number plate is required.'));
$r = $guest->post('/book', array_merge($booking, ['booking_date' => $sunday]), '/book');
$page = $guest->get('/book')['body'];
check('Booking on a closed day is refused', str_contains($page, 'closed on Sundays'));
$r = $guest->post('/book', array_diff_key($booking, ['accept_terms' => 1]), '/book');
check('Booking without accepting the terms is refused', !str_ends_with($r['location'], '/book/confirmed') && str_contains($guest->get('/book')['body'], 'privacy notice and agree'));
$r = $guest->post('/book', array_merge($booking, ['service' => 'oil-change', 'notes' => 'The brakes squeal when I stop']), '/book');
check('Problem that does not match the service is refused', !str_ends_with($r['location'], '/book/confirmed') && str_contains($guest->get('/book')['body'], 'sounds like “Brake Repair”'));
$r = json_decode($guest->request('POST', '/api/service-check', ['service' => 'oil-change', 'notes' => 'My battery is dead'])['body'], true);
check('Live check suggests the right service', ($r['ok'] ?? true) === false && ($r['suggestion']['slug'] ?? '') === 'electrical');
check('Terms list the customer\'s responsibilities and rights', str_contains($guest->get('/terms')['body'], 'id="responsibilities"') && str_contains($guest->get('/terms')['body'], 'id="delays"'));
$r = $guest->post('/book', $booking, '/book');
check('Valid booking → confirmation', $r['status'] === 303 && str_ends_with($r['location'], '/book/confirmed'), $r['location']);
$page = $guest->get('/book/confirmed')['body'];
check('Confirmation shows reference', (bool) preg_match('/TA-[A-Z0-9]{6}/', $page, $refMatch));
$reference = $refMatch[0] ?? '';
check('User input is HTML-escaped', !str_contains($page, '<b>test</b>'));
check('Honeypot drops bot submissions', $guest->post('/book', array_merge($booking, ['website' => 'spam']), '/book')['location'] === '/');
$after = json_decode($guest->get("/api/slots?date={$date}")['body'], true);
$nine = array_values(array_filter($after['slots'], static fn ($s) => $s['time'] === '09:00'))[0] ?? [];
check('Slot capacity decreased', ($nine['remaining'] ?? 0) === 2);

// ---------------------------------------------------------------- customer account
echo "\nCustomer account\n";
$customer = new Client($base, $tmp);
$email = 'cust-' . bin2hex(random_bytes(3)) . '@example.com';
$r = $customer->post('/register', ['name' => 'Akua Test', 'email' => $email, 'phone' => '020 555 1234', 'password' => 'short', 'password_confirmation' => 'short'], '/register');
check('Weak password rejected', str_contains($customer->get('/register')['body'], 'at least 10 characters'));
$r = $customer->post('/register', ['name' => 'Akua Test', 'email' => $email, 'phone' => '020 555 1234', 'password' => 'correct horse battery', 'password_confirmation' => 'correct horse battery'], '/register');
check('Registration needs the terms accepted', $r['location'] !== '/account');
$r = $customer->post('/register', ['name' => 'Akua Test', 'email' => $email, 'phone' => '020 555 1234', 'password' => 'correct horse battery', 'password_confirmation' => 'correct horse battery', 'accept_terms' => '1'], '/register');
check('Register → /account', $r['status'] === 303 && $r['location'] === '/account');
check('Dashboard greets customer', str_contains($customer->get('/account')['body'], 'Hello, Akua'));
$r = $customer->post('/account/vehicles', ['make' => 'Kia', 'model' => 'Rio', 'year' => '2019', 'plate' => 'gw 777-19', 'mileage' => '44800', 'last_service_date' => '', 'notes' => ''], '/account/vehicles/new');
$dash = $customer->get('/account')['body'];
check('Vehicle added with maintenance plan', str_contains($dash, 'GW 777-19') && str_contains($dash, 'plan__item'));
preg_match('#/account/vehicles/(\d+)/edit#', $dash, $vm);
$vehicleId = $vm[1] ?? '0';
$r = $customer->post('/book', ['vehicle_id' => $vehicleId, 'service' => 'oil-change', 'booking_date' => $date, 'booking_time' => '10:00', 'name' => 'Akua Test', 'email' => $email, 'phone' => '020 555 1234', 'mileage' => '', 'notes' => '', 'accept_terms' => '1'], '/book');
check('Booking with saved vehicle', str_ends_with($r['location'], '/book/confirmed'), $r['location']);
$dash = $customer->get('/account')['body'];
check('Upcoming booking listed in garage', str_contains($dash, 'Oil &amp; Filter Change') && str_contains($dash, 'Kia Rio'));
preg_match('#/account/bookings/(\d+)/cancel#', $dash, $bm);
$r = $customer->post('/account/bookings/' . ($bm[1] ?? 0) . '/cancel', [], '/account');
check('Customer can cancel own booking', str_contains($customer->get('/account')['body'], 'has been cancelled'));
check('Customer cannot open admin (403)', $customer->get('/admin')['status'] === 403);
check('Customer cannot open staff portal (403)', $customer->get('/staff')['status'] === 403);
$r = $customer->post('/account/vehicles/999999/delete', [], '/account');
check('Cannot delete someone else\'s vehicle (404)', $r['status'] === 404);
$export = $customer->get('/account/data/export');
$exported = json_decode($export['body'], true);
check('Download my data (JSON)', str_contains($export['headers']['content-type'] ?? '', 'application/json')
    && ($exported['account']['email'] ?? '') === $email && count($exported['vehicles'] ?? []) === 1 && !str_contains($export['body'], 'password'));
$r = $customer->post('/logout', [], '/account');
check('Logout', $r['status'] === 303 && $customer->get('/account')['location'] === '/login');

// ---------------------------------------------------------------- admin
echo "\nAdmin\n";
$admin = new Client($base, $tmp);
$r = $admin->post('/login', ['email' => $adminEmail, 'password' => 'wrong-password'], '/login');
check('Wrong password rejected', str_contains($admin->get('/login')['body'], 'not correct'));
$r = $admin->post('/login', ['email' => $adminEmail, 'password' => $adminPassword], '/login');
check('Admin login → /admin', $r['status'] === 303 && $r['location'] === '/admin');
check('Admin overview loads', str_contains($admin->get('/admin')['body'], 'Workshop overview'));
$list = $admin->get('/admin/bookings?q=' . urlencode($reference))['body'];
check('Search bookings by reference', str_contains($list, $reference));
preg_match('#/admin/bookings/(\d+)#', $list, $am);
$bookingId = $am[1] ?? '0';
$r = $admin->post("/admin/bookings/{$bookingId}", ['status' => 'confirmed', 'technician_id' => '', 'booking_date' => '2030-01-02', 'booking_time' => '11:00', 'work_notes' => '', 'notify' => '1'], "/admin/bookings/{$bookingId}");
$page = $admin->get("/admin/bookings/{$bookingId}")['body'];
check('Confirm booking + notify', str_contains($page, 'Customer notified by email'));
check('Admin cannot change the date or time', !str_contains($page, 'name="booking_date"') && str_contains($page, (new DateTimeImmutable($date))->format('l j F Y')) && !str_contains($page, '2 January 2030'));
$admin->post("/admin/bookings/{$bookingId}", ['status' => 'completed', 'technician_id' => '', 'work_notes' => ''], "/admin/bookings/{$bookingId}");
check('Admin cannot complete a job', str_contains($admin->get("/admin/bookings/{$bookingId}")['body'], 'Only the assigned technician can start or complete'));
$admin->post("/staff/jobs/{$bookingId}", ['action' => 'start'], '/staff');
check('Admin cannot start a job from the job board', str_contains($admin->get('/staff')['body'], 'Only a technician can start this job'));
$guest->post('/book', array_merge($booking, ['booking_time' => '11:00', 'name' => 'Efua Cancel', 'email' => 'efua.cancel@example.com']), '/book');
preg_match('#/admin/bookings/(\d+)#', $admin->get('/admin/bookings?q=efua.cancel')['body'], $cm);
$cancelId = $cm[1] ?? '0';
$admin->post("/admin/bookings/{$cancelId}", ['status' => 'cancelled', 'cancellation_reason' => ''], "/admin/bookings/{$cancelId}");
check('Cancelling needs a reason', str_contains($admin->get("/admin/bookings/{$cancelId}")['body'], 'Reason for cancellation is required.'));
$admin->post("/admin/bookings/{$cancelId}", ['status' => 'cancelled', 'cancellation_reason' => 'The workshop has no water today.'], "/admin/bookings/{$cancelId}");
check('Cancelled with a reason, customer notified', str_contains($page = $admin->get("/admin/bookings/{$cancelId}")['body'], 'Customer notified by email') && str_contains($page, 'no water today'));
check('Closed bookings are still found by search', str_contains($admin->get('/admin/bookings?q=efua.cancel')['body'], 'Efua Cancel'));
$csv = $admin->get('/admin/bookings/export');
check('CSV export', str_contains($csv['headers']['content-type'] ?? '', 'text/csv') && str_contains($csv['body'], 'Reference,Status'));
check('Customers list', str_contains($admin->get('/admin/customers')['body'], $email));
$r = $admin->post('/admin/staff', ['name' => 'Tech Smoke', 'email' => 'tech-smoke@example.com', 'phone' => '', 'role' => 'staff', 'password' => 'temporary-pass-123'], '/admin/staff');
check('Create staff account', str_contains($admin->get('/admin/staff')['body'], 'tech-smoke@example.com'));
check('Holidays & closures page lists Christmas', str_contains($admin->get('/admin/calendar')['body'], 'Christmas Day'));
$closeDay = (new DateTimeImmutable($date))->modify('+1 day');
while ((int) $closeDay->format('N') > 5) {
    $closeDay = $closeDay->modify('+1 day');
}
$closeDay = $closeDay->format('Y-m-d');
$admin->post('/admin/calendar', ['day' => $closeDay, 'kind' => 'closed', 'reason' => 'Smoke test closure'], '/admin/calendar');
check('Staff closure blocks booking that day', json_decode($guest->get("/api/slots?date={$closeDay}")['body'], true)['closed'] === true);
check('Privacy page loads with compliance checklist', str_contains($admin->get('/admin/privacy')['body'], 'Data Protection Commission'));

// ---------------------------------------------------------------- staff
echo "\nStaff portal\n";
$staff = new Client($base, $tmp);
$r = $staff->post('/login', ['email' => 'tech-smoke@example.com', 'password' => 'temporary-pass-123'], '/login');
check('Staff login → /staff', $r['location'] === '/staff');
$whoAmI = static fn (Client $c, string $path): string => preg_match('/Signed in as <\/span><strong>([^<]+)/', $c->get($path)['body'], $m) ? $m[1] : 'nobody';
check('Every page names the signed-in user', array_map(static fn (string $p): string => $whoAmI($staff, $p), ['/', '/staff', '/no-such-page']) === array_fill(0, 3, 'Tech Smoke')
    && !in_array($whoAmI($admin, '/staff'), ['nobody', 'Tech Smoke'], true) && $whoAmI($guest, '/') === 'nobody');
$r = $staff->post('/staff/clock', [], '/staff');
check('Clock in', str_contains($staff->get('/staff')['body'], 'Clocked in since'));
$staff->post("/staff/jobs/{$bookingId}", ['action' => 'complete'], '/staff');
check('A job must be started before it is completed', str_contains($staff->get('/staff')['body'], 'Start the job before'));
$staff->post("/staff/jobs/{$bookingId}", ['action' => 'start'], '/staff');
check('Technician starts (and takes) the job', str_contains($staff->get('/staff')['body'], 'Started job') && str_contains($admin->get("/admin/bookings/{$bookingId}")['body'], 'badge--in_progress'));
$r = $staff->post("/staff/jobs/{$bookingId}", ['action' => 'complete', 'work_notes' => 'Replaced front pads.', 'mileage' => '81050'], '/staff');
check('Complete job', str_contains($staff->get('/staff')['body'], 'marked complete'));
check('Status is completed in admin', str_contains($admin->get("/admin/bookings/{$bookingId}")['body'], 'badge--completed'));
$r = $staff->post('/staff/clock', [], '/staff');
check('Clock out', str_contains($staff->get('/staff')['body'], 'Not clocked in'));
check('Timesheet shows entry', str_contains($admin->get('/admin/timesheets')['body'], 'Tech Smoke'));
check('Staff cannot open admin (403)', $staff->get('/admin')['status'] === 403);

// ---------------------------------------------------------------- contact & newsletter
echo "\nContact & newsletter\n";
$r = $guest->post('/contact', ['name' => 'Esi', 'email' => 'esi@example.com', 'phone' => '', 'subject' => 'Quote request', 'message' => 'How much for new brake pads on a Corolla?'], '/contact');
check('Contact message sent', str_contains($guest->get('/contact')['body'], 'Your message has been sent'));
check('Message appears in admin inbox', str_contains($admin->get('/admin/messages')['body'], 'new brake pads'));
$r = $guest->post('/newsletter', ['newsletter_email' => 'news@example.com'], '/');
check('Newsletter sign-up asks for confirmation', str_contains($guest->get('/')['body'], 'Click it to confirm'));
check('Unconfirmed address is not on the list', !str_contains($admin->get('/admin/subscribers/export')['body'], 'news@example.com'));
if ($server !== null) {
    $token = subscriberToken($root, $env, 'news@example.com');
    $r = $guest->get('/newsletter/confirm?token=' . $token);
    check('Confirmation link subscribes', $r['location'] === '/' && str_contains($guest->get('/')['body'], 'Subscription confirmed'));
    check('Subscriber CSV has the confirmed address', str_contains($admin->get('/admin/subscribers/export')['body'], 'news@example.com'));
    check('Unsubscribe page', str_contains($guest->get('/newsletter/unsubscribe?token=' . $token)['body'], 'news@example.com'));
    $guest->post('/newsletter/unsubscribe', ['token' => $token], '/newsletter/unsubscribe?token=' . $token);
    check('Unsubscribe removes the address', !str_contains($admin->get('/admin/subscribers/export')['body'], 'news@example.com'));
}
check('Bad confirmation link is refused', str_contains((function () use ($guest): string { $guest->get('/newsletter/confirm?token=nope'); return $guest->get('/')['body']; })(), 'not valid'));

// ---------------------------------------------------------------- data protection
echo "\nData protection\n";
$r = $guest->post('/privacy/request', ['name' => 'Yaw Request', 'email' => 'yaw@example.com', 'type' => 'access', 'details' => 'Please send my data.'], '/privacy');
check('Privacy request form → acknowledgement with deadline', str_contains($guest->get('/privacy')['body'], 'We will reply by'));
$privacyAdmin = $admin->get('/admin/privacy')['body'];
check('Request listed for admin with its deadline', str_contains($privacyAdmin, 'yaw@example.com'));
$r = $admin->post('/admin/privacy/export', ['email' => $email], '/admin/privacy');
check('Admin can export a person\'s data', ($exported = json_decode($r['body'], true)) !== null && ($exported['account']['email'] ?? '') === $email);
$r = $admin->post('/admin/privacy/erase', ['email' => 'tech-smoke@example.com', 'confirm' => '1'], '/admin/privacy');
check('Staff accounts cannot be erased', str_contains($admin->get('/admin/privacy?email=tech-smoke%40example.com')['body'], 'cannot be erased'));
$admin->post('/admin/privacy/erase', ['email' => $email, 'confirm' => '1'], '/admin/privacy');
check('Active customer accounts cannot be erased by an admin', str_contains($admin->get('/admin/customers')['body'], $email));
$r = $customer->post('/login', ['email' => $email, 'password' => 'correct horse battery'], '/login');
$r = $customer->post('/account/delete', ['password' => 'wrong password here'], '/account/settings');
check('Account deletion needs the password', $customer->get('/account')['status'] === 200);
$r = $customer->post('/account/delete', ['password' => 'correct horse battery'], '/account/settings');
check('Customer can delete their account', $r['location'] === '/' && str_contains($customer->get('/')['body'], 'have been deleted'));
check('…and it is gone', !str_contains($admin->get('/admin/customers')['body'], $email)
    && ($customer->post('/login', ['email' => $email, 'password' => 'correct horse battery'], '/login')['location'] ?? '') !== '/account');
$r = $admin->post('/admin/privacy/retention', [], '/admin/privacy');
check('Retention clean-up runs', str_contains($admin->get('/admin/privacy')['body'], 'Clean-up finished'));
$audit = $admin->get('/admin/audit')['body'];
check('Audit log records logins and erasure', str_contains($audit, 'auth.login') && str_contains($audit, 'privacy.erase'));
check('Guests are sent to sign in for privacy admin', $guest->get('/admin/privacy')['location'] === '/login');

// ---------------------------------------------------------------- server log
if ($server !== null) {
    $log = (string) @file_get_contents($tmp . '/server.log');
    preg_match_all('/PHP (Warning|Notice|Deprecated|Fatal error|Parse error):.*$/m', $log, $problems);
    check('No PHP warnings, notices or deprecations', $problems[0] === [], implode("\n", array_unique($problems[0])));
}

// ---------------------------------------------------------------- summary
$total = $passed + count($failures);
echo "\n" . ($failures === [] ? "\033[32mAll {$total} checks passed.\033[0m" : "\033[31m" . count($failures) . " of {$total} checks failed.\033[0m") . "\n";
if ($failures !== [] && $server !== null) {
    echo "Server log: {$tmp}/server.log\n" . @file_get_contents($tmp . '/server.log');
}
exit($failures === [] ? 0 : 1);
