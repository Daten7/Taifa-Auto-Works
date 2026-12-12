<?php

declare(strict_types=1);

/**
 * Seed the database: always ensures the first admin exists (ADMIN_* in .env); with
 * SEED_DEMO_DATA=true also adds a demo technician, customer, cars, bookings, messages and
 * timesheet entries so every screen has something to show. Safe to run more than once.
 *
 * Usage: php bin/seed.php
 */

use CareKar\Services\Auth;

$app = require __DIR__ . '/bootstrap.php';
CareKar\Database::migrate($app->db(), $app->config->path('database'));

// Real environment variables take precedence over .env values (same rule as CareKar\Config).
$env = static fn (string $k, string $d = ''): string => (string) ((getenv($k) ?: ($_ENV[$k] ?? '')) ?: $d);
$users = $app->users();
$db = $app->db();

// 1. Admin -------------------------------------------------------------------
$adminEmail = $env('ADMIN_EMAIL', 'admin@taifaautoworks.example');
if ($users->findByEmail($adminEmail) === null) {
    $password = $env('ADMIN_PASSWORD');
    if (strlen($password) < CareKar\Controllers\AuthController::MIN_PASSWORD) {
        fwrite(STDERR, "ADMIN_PASSWORD in .env must be at least 10 characters.\n");
        exit(1);
    }
    $users->create($env('ADMIN_NAME', 'Workshop Admin'), $adminEmail, null, Auth::hash($password), 'admin');
    echo "Created admin {$adminEmail}" . PHP_EOL;
} else {
    echo "Admin {$adminEmail} already exists" . PHP_EOL;
}

if (!filter_var($env('SEED_DEMO_DATA', 'false'), FILTER_VALIDATE_BOOL)) {
    echo 'Demo data skipped (SEED_DEMO_DATA is not true).' . PHP_EOL;
    exit(0);
}
if ($app->config->get('app.env') === 'production') {
    // Warn but don't fail: a non-zero exit would stop the Docker entrypoint and crash-loop the site.
    fwrite(STDERR, "WARNING: demo data NOT added: refusing to seed demo accounts with APP_ENV=production. Set SEED_DEMO_DATA=false.\n");
    exit(0);
}

if ((int) $db->query('SELECT COUNT(*) FROM bookings')->fetchColumn() > 0) {
    echo 'Bookings already exist; demo data not added again.' . PHP_EOL;
    exit(0);
}

// 2. Demo people -----------------------------------------------------------------
$demoPassword = Auth::hash('demo-password-123');
$ensure = static function (string $name, string $email, string $phone, string $role) use ($users, $demoPassword): int {
    $user = $users->findByEmail($email);

    return $user ? (int) $user['id'] : $users->create($name, $email, $phone, $demoPassword, $role);
};
$techId = $ensure('Yaw Boateng', 'tech@taifaautoworks.example', '024 000 0001', 'staff');
$tech2Id = $ensure('Daniel Owusu', 'tech2@taifaautoworks.example', '024 000 0002', 'staff');
$customerId = $ensure('Ama Serwaa', 'customer@taifaautoworks.example', '020 000 0003', 'customer');

// 3. Cars --------------------------------------------------------------------------
$vehicles = $app->vehicles();
$corolla = $vehicles->create($customerId, ['make' => 'Toyota', 'model' => 'Corolla', 'year' => '2017', 'plate' => 'GR 4821-19', 'mileage' => '74300', 'last_service_date' => now()->modify('-7 months')->format('Y-m-d'), 'notes' => '']);
$vehicles->create($customerId, ['make' => 'Hyundai', 'model' => 'Tucson', 'year' => '2021', 'plate' => 'GW 1150-21', 'mileage' => '29600', 'last_service_date' => now()->modify('-2 months')->format('Y-m-d'), 'notes' => 'Diesel']);

// 4. Bookings on real open days -----------------------------------------------------
$service = $app->booking();
// Weekdays only, so the demo times (9:00–15:00) fit the opening hours.
$openDay = static function (int $offset) use ($service): string {
    $day = now()->setTime(0, 0)->modify(($offset >= 0 ? '+' : '') . $offset . ' days');
    $step = $offset >= 0 ? '+1 day' : '-1 day';
    while ($service->isClosed($day) || (int) $day->format('N') >= 6) {
        $day = $day->modify($step);
    }

    return $day->format('Y-m-d');
};
$today = now()->format('Y-m-d');
$todayOpen = !$service->isClosed(now()->setTime(0, 0)) && (int) now()->format('N') < 6;

$bookings = $app->bookings();
$make = static function (array $b) use ($bookings, $service): void {
    $bookings->create($b + [
        'reference' => $service->newReference(), 'user_id' => null, 'vehicle_id' => null, 'vehicle_year' => null,
        'mileage' => null, 'notes' => null, 'status' => 'pending',
    ]);
};
$guests = [
    ['Kofi Mensah', 'kofi@example.com', '024 111 2233', 'Honda', 'Civic', 2015, 'GT 2231-15', 'brakes', 'Squealing from the front when braking.'],
    ['Efua Asante', 'efua@example.com', '055 222 3344', 'Nissan', 'X-Trail', 2018, 'GE 7781-18', 'air-conditioning', 'A/C blows warm air after 10 minutes.'],
    ['Kwesi Appiah', 'kwesi@example.com', '026 333 4455', 'Kia', 'Picanto', 2019, 'GN 5512-19', 'oil-change', null],
    ['Abena Darko', 'abena@example.com', '050 444 5566', 'Mercedes-Benz', 'C200', 2014, 'GR 9090-14', 'diagnostics', 'Check-engine light on.'],
    ['Yaa Owusu', 'yaa@example.com', '027 555 6677', 'Toyota', 'RAV4', 2020, 'GC 3434-20', 'tyres', 'Pulls to the left.'],
];
$plan = [
    // [guest index, day offset, time, status, technician]
    [0, 0, '09:00', 'in_progress', $techId], [1, 0, '10:00', 'confirmed', $tech2Id], [2, 0, '13:00', 'pending', null],
    [3, 1, '09:00', 'confirmed', null], [4, 2, '11:00', 'pending', null], [2, -5, '14:00', 'completed', $techId],
    [3, -12, '10:00', 'cancelled', null],
];
foreach ($plan as [$g, $offset, $time, $status, $tech]) {
    [$name, $email, $phone, $mk, $model, $year, $plate, $svc, $notes] = $guests[$g];
    $date = $offset === 0 ? ($todayOpen ? $today : $openDay(1)) : $openDay($offset);
    $make(['name' => $name, 'email' => $email, 'phone' => $phone, 'vehicle_make' => $mk, 'vehicle_model' => $model,
        'vehicle_year' => $year, 'plate' => $plate, 'service' => $svc, 'booking_date' => $date, 'booking_time' => $time,
        'notes' => $notes, 'status' => $status, 'terms_accepted_at' => now_string()]);
    $id = (int) $db->lastInsertId();
    $bookings->update($id, ['technician_id' => $tech, 'work_notes' => $status === 'completed' ? 'Replaced oil and filter (5W-30). Topped up coolant. Front pads at 40%.' : null]);
}

// The demo customer: one completed visit (service history) and one upcoming booking.
$customer = $users->find($customerId);
foreach ([[-210, 'completed', 'full-service', 'Full service. Replaced air filter (very dusty), rotated tyres. Rear brake pads due at next visit.'], [3, 'confirmed', 'brakes', null]] as [$offset, $status, $svc, $work]) {
    $make(['user_id' => $customerId, 'vehicle_id' => $corolla, 'name' => $customer['name'], 'email' => $customer['email'],
        'phone' => $customer['phone'], 'vehicle_make' => 'Toyota', 'vehicle_model' => 'Corolla', 'vehicle_year' => 2017,
        'plate' => 'GR 4821-19', 'mileage' => $status === 'completed' ? 68100 : 74300, 'service' => $svc,
        'booking_date' => $openDay($offset), 'booking_time' => '09:00', 'status' => $status, 'terms_accepted_at' => now_string(),
        'notes' => $status === 'confirmed' ? 'Rear brakes grinding a little.' : null]);
    if ($work) {
        $bookings->update((int) $db->lastInsertId(), ['work_notes' => $work, 'technician_id' => $techId]);
    }
}

// 5. Messages, subscriber, timesheets --------------------------------------------------
$messages = $app->messages();
$messages->create('Nana Kwame', 'nana@example.com', '024 999 8877', 'Quote request', "Hello, how much would a timing belt replacement be for a 2012 Toyota Camry?\nThanks.");
$messages->create('Akosua B.', 'akosua@example.com', null, 'Feedback', 'Great service on my Hyundai last week. Very professional team!');
$messages->subscribe('newsletter@example.com', 'demo data');
$confirmed = $messages->findSubscriber('newsletter@example.com');
if ($confirmed !== null) {
    $messages->confirmSubscriber((int) $confirmed['id']);
}

$entries = $app->timeEntries();
for ($i = 3; $i >= 1; $i--) {
    $day = $openDay(-$i);
    foreach ([$techId, $tech2Id] as $uid) {
        $db->prepare('INSERT INTO time_entries (user_id, clock_in, clock_out) VALUES (?, ?, ?)')
            ->execute([$uid, "{$day} 08:5" . $i . ':00', "{$day} 17:0" . $i . ':00']);
    }
}
if ($todayOpen) {
    $db->prepare('INSERT INTO time_entries (user_id, clock_in) VALUES (?, ?)')->execute([$techId, "{$today} 08:55:00"]);
}

echo 'Demo data added. Sign in with:' . PHP_EOL
    . "  Admin:     {$adminEmail} / (ADMIN_PASSWORD from .env)" . PHP_EOL
    . '  Staff:     tech@taifaautoworks.example / demo-password-123' . PHP_EOL
    . '  Customer:  customer@taifaautoworks.example / demo-password-123' . PHP_EOL;
