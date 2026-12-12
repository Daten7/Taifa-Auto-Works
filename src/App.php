<?php

declare(strict_types=1);

namespace CareKar;

use CareKar\Http\Request;
use CareKar\Http\Response;
use CareKar\Http\Router;
use CareKar\Http\Session;
use CareKar\Repositories\AuditLogRepository;
use CareKar\Repositories\BookingRepository;
use CareKar\Repositories\CalendarRepository;
use CareKar\Repositories\ConcernRepository;
use CareKar\Repositories\MessageRepository;
use CareKar\Repositories\PrivacyRequestRepository;
use CareKar\Repositories\TimeEntryRepository;
use CareKar\Repositories\UserRepository;
use CareKar\Repositories\VehicleRepository;
use CareKar\Services\Auth;
use CareKar\Services\BookingService;
use CareKar\Services\ComplianceChecker;
use CareKar\Services\HolidayCalendar;
use CareKar\Services\MaintenancePlanner;
use CareKar\Services\PrivacyService;
use CareKar\Services\RetentionService;
use CareKar\Services\ServiceMatcher;
use CareKar\Support\Logger;
use CareKar\Support\Mailer;
use CareKar\Support\Throttle;
use CareKar\Support\View;
use Dotenv\Dotenv;
use PDO;
use Throwable;

/**
 * Application kernel: wires services together, runs middleware and dispatches routes.
 * Services are created lazily on first use.
 */
final class App
{
    private static ?self $instance = null;

    public readonly Session $session;
    public readonly Router $router;
    public ?Request $request = null;

    /** @var array<string, object> */
    private array $services = [];

    /** Old .html URLs from the previous site, kept so existing links and bookmarks still work. */
    private const LEGACY_REDIRECTS = [
        '/main.html' => '/', '/index.html' => '/', '/CareKarProject.html' => '/',
        '/about.html' => '/about', '/team.html' => '/about#team', '/service.html' => '/services',
        '/booking.html' => '/book', '/contact.html' => '/contact', '/testimonial.html' => '/#reviews',
        '/login.html' => '/login', '/workerLogin.html' => '/login', '/signUp.html' => '/register',
        '/dailyActivities.html' => '/staff', '/404.html' => '/not-found',
    ];

    public function __construct(public readonly Config $config, ?PDO $db = null)
    {
        date_default_timezone_set((string) $config->get('app.timezone', 'UTC'));
        $this->session = new Session();
        $this->router = new Router();
        if ($db !== null) {
            $this->services[PDO::class] = $db;
        }
        self::$instance = $this;
        Routes::register($this->router, $this);
    }

    /** Boot from the project root, loading .env if present. */
    public static function boot(string $root): self
    {
        if (is_file($root . '/.env')) {
            Dotenv::createImmutable($root)->safeLoad();
        }

        return new self(Config::fromEnvironment($root));
    }

    public static function get(): self
    {
        if (self::$instance === null) {
            throw new \LogicException('App has not been booted.');
        }

        return self::$instance;
    }

    // ---------------------------------------------------------------- services

    /**
     * @template T of object
     * @param class-string<T> $id
     * @param callable(): T $factory
     * @return T
     */
    private function shared(string $id, callable $factory): object
    {
        /** @var T */
        return $this->services[$id] ??= $factory();
    }

    public function db(): PDO
    {
        return $this->shared(PDO::class, fn () => Database::connect($this->config));
    }

    public function logger(): Logger
    {
        return $this->shared(Logger::class, fn () => new Logger(
            (string) $this->config->get('log.channel'),
            $this->config->path('storage/logs/app.log'),
            (string) $this->config->get('log.level'),
        ));
    }

    public function view(): View
    {
        return $this->shared(View::class, fn () => new View($this->config->path('templates'), [
            'site' => $this->config->get('site'),
            'appName' => $this->config->get('app.name'),
        ]));
    }

    public function mailer(): Mailer
    {
        return $this->shared(Mailer::class, fn () => new Mailer(
            (string) $this->config->get('mail.dsn'),
            (string) $this->config->get('mail.from'),
            (string) $this->config->get('mail.from_name'),
            $this->config->path('templates/emails'),
            $this->config->path('storage/logs/mail.log'),
            $this->logger(),
        ));
    }

    public function throttle(): Throttle
    {
        return $this->shared(Throttle::class, fn () => new Throttle($this->db()));
    }

    public function auth(): Auth
    {
        return $this->shared(Auth::class, fn () => new Auth($this->users(), $this->session, $this->throttle()));
    }

    public function users(): UserRepository
    {
        return $this->shared(UserRepository::class, fn () => new UserRepository($this->db()));
    }

    public function vehicles(): VehicleRepository
    {
        return $this->shared(VehicleRepository::class, fn () => new VehicleRepository($this->db()));
    }

    public function bookings(): BookingRepository
    {
        return $this->shared(BookingRepository::class, fn () => new BookingRepository($this->db()));
    }

    public function concerns(): ConcernRepository
    {
        return $this->shared(ConcernRepository::class, fn () => new ConcernRepository($this->db()));
    }

    public function serviceMatcher(): ServiceMatcher
    {
        return $this->shared(ServiceMatcher::class, fn () => new ServiceMatcher((array) $this->config->get('site.services')));
    }

    public function messages(): MessageRepository
    {
        return $this->shared(MessageRepository::class, fn () => new MessageRepository($this->db()));
    }

    public function timeEntries(): TimeEntryRepository
    {
        return $this->shared(TimeEntryRepository::class, fn () => new TimeEntryRepository($this->db()));
    }

    public function booking(): BookingService
    {
        return $this->shared(BookingService::class, fn () => new BookingService(
            $this->bookings(),
            $this->vehicles(),
            (array) $this->config->get('site'),
            (int) $this->config->get('booking.capacity'),
            (int) $this->config->get('booking.days_ahead'),
            $this->holidays(),
            $this->serviceMatcher(),
        ));
    }

    public function holidays(): HolidayCalendar
    {
        return $this->shared(HolidayCalendar::class, fn () => new HolidayCalendar(
            (array) $this->config->get('site.holidays', []),
            $this->calendarOverrides(),
        ));
    }

    public function calendarOverrides(): CalendarRepository
    {
        return $this->shared(CalendarRepository::class, fn () => new CalendarRepository($this->db()));
    }

    public function auditLog(): AuditLogRepository
    {
        return $this->shared(AuditLogRepository::class, fn () => new AuditLogRepository($this->db()));
    }

    public function privacyRequests(): PrivacyRequestRepository
    {
        return $this->shared(PrivacyRequestRepository::class, fn () => new PrivacyRequestRepository($this->db()));
    }

    public function privacy(): PrivacyService
    {
        return $this->shared(PrivacyService::class, fn () => new PrivacyService(
            $this->db(), $this->users(), $this->vehicles(), $this->bookings(), $this->messages(),
            $this->timeEntries(), $this->privacyRequests(), $this->concerns(), (array) $this->config->get('site'),
        ));
    }

    public function retention(): RetentionService
    {
        return $this->shared(RetentionService::class, fn () => new RetentionService(
            $this->db(),
            (array) $this->config->get('site.retention', []),
            $this->bookings(), $this->messages(), $this->users(), $this->timeEntries(),
            $this->auditLog(), $this->privacyRequests(), $this->privacy(),
            $this->config->path('storage/logs'),
            $this->config->path('storage/retention.json'),
        ));
    }

    public function compliance(): ComplianceChecker
    {
        return $this->shared(ComplianceChecker::class, fn () => new ComplianceChecker($this->config, $this->privacyRequests(), $this->retention()));
    }

    /**
     * Record a security- or privacy-relevant action in the audit log, with the signed-in user
     * and (truncated) IP address of the current request.
     *
     * @param array<string, mixed> $details
     */
    public function audit(string $action, ?string $subject = null, array $details = [], ?int $userId = null): void
    {
        try {
            $this->auditLog()->record(
                $action,
                $userId ?? $this->auth()->id(),
                $subject,
                $details,
                $this->request?->ip((bool) $this->config->get('app.trust_proxy')),
            );
        } catch (Throwable $e) {
            $this->logger()->error('Audit log write failed', ['action' => $action, 'error' => $e->getMessage()]);
        }
    }

    public function planner(): MaintenancePlanner
    {
        return $this->shared(MaintenancePlanner::class, fn () => new MaintenancePlanner((array) $this->config->get('site.maintenance')));
    }

    // ---------------------------------------------------------------- request handling

    public function handle(Request $request): Response
    {
        $this->request = $request;

        try {
            $response = $this->dispatch($request);
        } catch (Throwable $e) {
            $this->logger()->error($e->getMessage(), [
                'exception' => $e::class,
                'file' => $e->getFile() . ':' . $e->getLine(),
                'path' => $request->path,
            ]);
            $response = $this->errorResponse(500, $this->config->get('app.debug') ? $e : null);
        }

        return $this->withSecurityHeaders($response, $request);
    }

    private function dispatch(Request $request): Response
    {
        if (isset(self::LEGACY_REDIRECTS[$request->path])) {
            return Response::redirect(self::LEGACY_REDIRECTS[$request->path], 301);
        }

        $match = $this->router->match($request->method, $request->path);
        if ($match['status'] === 'not_found') {
            $this->startSession($request);

            // Show a signed-in visitor as signed in here too. Missing images and scripts don't ask
            // for HTML, so they never touch the session (or use up its one-time messages).
            if (str_contains((string) ($request->server['HTTP_ACCEPT'] ?? ''), 'text/html')) {
                $this->startSession($request);
                $this->auth()->enforceIdleTimeout((int) $this->config->get('session.lifetime'));
            }

            return $this->errorResponse(404);
        }
        if ($match['status'] === 'method_not_allowed') {
            return $this->errorResponse(405)->withHeader('Allow', implode(', ', $match['allowed']));
        }

        $request->params = $match['params'];
        if (!in_array('stateless', $match['middleware'], true)) {
            $this->startSession($request);
            $this->runDailyRetention();
        }

        $blocked = $this->runMiddleware($request, $match['middleware']);
        if ($blocked !== null) {
            return $blocked;
        }

        $response = ($match['handler'])($request);
        if ($request->method === 'HEAD') {
            $response->body = '';
        }

        return $response;
    }

    /** Personal-data clean-up, at most once a day, so it works without cron (shared hosting). */
    private function runDailyRetention(): void
    {
        if (PHP_SAPI === 'cli' || !$this->config->get('privacy.auto_retention', true)) {
            return;
        }
        try {
            $counts = $this->retention()->runIfDue();
            if ($counts !== null) {
                $this->logger()->info('Retention clean-up ran', array_filter($counts));
            }
        } catch (Throwable $e) {
            $this->logger()->error('Retention clean-up failed', ['error' => $e->getMessage()]);
        }
    }

    private function startSession(Request $request): void
    {
        if (PHP_SAPI === 'cli') {
            return; // unit/feature tests drive the Session object directly
        }
        $setting = (string) $this->config->get('session.secure');
        $secure = $setting === 'auto' ? $request->isSecure((bool) $this->config->get('app.trust_proxy')) : filter_var($setting, FILTER_VALIDATE_BOOL);
        $this->session->start($this->config->path('storage/sessions'), $secure);
    }

    /** @param list<string> $middleware */
    private function runMiddleware(Request $request, array $middleware): ?Response
    {
        if ($request->isPost() && !in_array('stateless', $middleware, true) && !$this->validCsrf($request)) {
            $this->session->flash('error', 'Your session expired. Please try again.');

            return Response::redirect($this->safeBack($request));
        }

        $auth = $this->auth();
        if ($auth->enforceIdleTimeout((int) $this->config->get('session.lifetime'))) {
            $this->session->flash('info', 'You were signed out after a period of inactivity.');
        }

        foreach ($middleware as $name) {
            [$name, $arg] = array_pad(explode(':', $name, 2), 2, '');
            if ($name === 'guest' && $auth->check()) {
                return Response::redirect($auth->homePath());
            }
            if (($name === 'auth' || $name === 'role') && !$auth->check()) {
                $this->session->set('intended', $request->path);
                $this->session->flash('info', 'Please sign in to continue.');

                return Response::redirect('/login');
            }
            if ($name === 'role' && !$auth->hasRole(...explode(',', $arg))) {
                return $this->errorResponse(403);
            }
        }

        return null;
    }

    public function csrfToken(): string
    {
        $token = $this->session->get('_csrf');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('_csrf', $token);
        }

        return $token;
    }

    private function validCsrf(Request $request): bool
    {
        $sent = $request->post['_token'] ?? ($request->server['HTTP_X_CSRF_TOKEN'] ?? '');
        $token = $this->session->get('_csrf');

        return is_string($sent) && is_string($token) && $token !== '' && hash_equals($token, $sent);
    }

    /** Redirect target for "go back": same-site Referer path only, else home. */
    public function safeBack(Request $request, string $fallback = '/'): string
    {
        $referer = (string) ($request->server['HTTP_REFERER'] ?? '');
        $path = parse_url($referer, PHP_URL_PATH);
        $host = parse_url($referer, PHP_URL_HOST);
        $ownHost = parse_url((string) ($request->server['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?: ($request->server['HTTP_HOST'] ?? null);

        if (is_string($path) && str_starts_with($path, '/') && !str_starts_with($path, '//') && ($host === null || $host === $ownHost)) {
            return $path;
        }

        return $fallback;
    }

    // ---------------------------------------------------------------- responses

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], int $status = 200): Response
    {
        return new Response($this->view()->render($template, $data), $status);
    }

    public function errorResponse(int $status, ?Throwable $debug = null): Response
    {
        $titles = [403 => 'Access denied', 404 => 'Page not found', 405 => 'Method not allowed', 500 => 'Something went wrong'];

        if ($this->request?->wantsJson()) {
            return Response::json(['error' => $titles[$status] ?? 'Error'], $status);
        }

        try {
            return $this->render('errors/error', ['status' => $status, 'heading' => $titles[$status] ?? 'Error', 'debug' => $debug], $status);
        } catch (Throwable) {
            return Response::text(($titles[$status] ?? 'Error') . "\n", 'text/plain', $status);
        }
    }

    private function withSecurityHeaders(Response $response, Request $request): Response
    {
        $csp = implode('; ', [
            "default-src 'self'",
            "img-src 'self' data:",
            "style-src 'self'",
            "script-src 'self'",
            "font-src 'self'",
            "connect-src 'self'",
            'frame-src https://www.openstreetmap.org',
            "form-action 'self'",
            "base-uri 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
        ]);
        $response->headers += [
            'Content-Security-Policy' => $csp,
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'X-Frame-Options' => 'DENY',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];
        if ($request->isSecure((bool) $this->config->get('app.trust_proxy'))) {
            $response->headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $response->headers['Cache-Control'] ??= 'no-store, private';
        }

        return $response;
    }
}
