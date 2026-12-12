<?php

declare(strict_types=1);

/*
 * Global helpers used by templates and repositories.
 */

use CareKar\App;

function app(): App
{
    return App::get();
}

/** Current time in the shop's timezone. Tests can freeze it with $GLOBALS['carekar_now']. */
function now(): DateTimeImmutable
{
    $frozen = $GLOBALS['carekar_now'] ?? null;

    return $frozen instanceof DateTimeImmutable ? $frozen : new DateTimeImmutable('now');
}

function now_string(): string
{
    return now()->format('Y-m-d H:i:s');
}

/** Escape for HTML output. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Versioned URL for a file in public/ (cache-busting via file modification time). */
function asset(string $path): string
{
    $path = '/' . ltrim($path, '/');
    $file = app()->config->path('public' . $path);
    $version = is_file($file) ? (string) filemtime($file) : '1';

    return $path . '?v=' . $version;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(app()->csrfToken()) . '">';
}

/** Hidden honeypot field for public forms (see Controller::isBot). */
function honeypot(): string
{
    return '<div class="hp" aria-hidden="true"><label>Leave this empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
}

/** Previously submitted value after a validation error, or the default. */
function old(string $key, mixed $default = ''): string
{
    $old = app()->session->oldInput();

    return (string) (array_key_exists($key, $old) ? $old[$key] : ($default ?? ''));
}

function error_for(string $key): ?string
{
    return app()->session->errors()[$key] ?? null;
}

/** aria attributes + message element for a form field with an error. */
function field_error(string $key): string
{
    $message = error_for($key);

    return $message === null ? '' : '<p class="field-error" id="' . e($key) . '-error">' . e($message) . '</p>';
}

function invalid_attr(string $key): string
{
    return error_for($key) === null ? '' : ' aria-invalid="true" aria-describedby="' . e($key) . '-error"';
}

/** Inline SVG icon from the sprite in templates/partials/icons.php. */
function icon(string $name, string $class = ''): string
{
    return '<svg class="icon ' . e($class) . '" aria-hidden="true" focusable="false"><use href="#i-' . e($name) . '"></use></svg>';
}

function fmt_date(?string $date, string $format = 'D j M Y'): string
{
    if (!$date) {
        return '';
    }

    return (new DateTimeImmutable($date))->format($format);
}

function fmt_datetime(?string $datetime): string
{
    return $datetime ? (new DateTimeImmutable($datetime))->format('j M Y, H:i') : '';
}

function fmt_minutes(int $minutes): string
{
    return sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
}

function status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Awaiting confirmation',
        'confirmed' => 'Confirmed',
        'in_progress' => 'In the workshop',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        default => ucfirst($status),
    };
}

function status_badge(string $status): string
{
    return '<span class="badge badge--' . e($status) . '">' . e(status_label($status)) . '</span>';
}

/** True when the current path is $path or below it (for nav highlighting). */
function nav_active(string $path): bool
{
    $current = app()->request->path ?? '/';

    return $path === '/' ? $current === '/' : ($current === $path || str_starts_with($current, $path . '/'));
}

function current_user(): ?array
{
    return app()->auth()->user();
}

function km(int|string|null $value): string
{
    return $value === null || $value === '' ? '-' : number_format((int) $value) . ' km';
}

/** "09:00" → "9:00" */
function fmt_hour(string $hhmm): string
{
    return ltrim(substr($hhmm, 0, 2), '0') . substr($hhmm, 2);
}

/**
 * Opening hours as one line, grouping consecutive days with the same hours:
 * "Mon–Fri 9:00–17:00 · Sat 9:00–13:00". Built from config/site.php → hours, so it never goes
 * out of date.
 *
 * @param array<int, array{0: string, 1: string}|null> $hours
 */
function hours_summary(array $hours, string $separator = ' · '): string
{
    $names = [1 => 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    $groups = [];
    foreach ($names as $day => $name) {
        $h = $hours[$day] ?? null;
        $last = $groups === [] ? null : $groups[array_key_last($groups)];
        if ($h !== null && $last !== null && $last['hours'] === $h && $last['to'] === $day - 1) {
            $groups[array_key_last($groups)]['to'] = $day;
            continue;
        }
        if ($h !== null) {
            $groups[] = ['from' => $day, 'to' => $day, 'hours' => $h];
        }
    }

    return implode($separator, array_map(
        static fn (array $g): string => $names[$g['from']] . ($g['to'] !== $g['from'] ? '–' . $names[$g['to']] : '')
            . ' ' . fmt_hour($g['hours'][0]) . '–' . fmt_hour($g['hours'][1]),
        $groups,
    ));
}

/** ", trading as …" when the registered company name differs from the name customers see. */
function trading_as(array $site): string
{
    return $site['legal']['entity'] === $site['business']['name'] ? '' : ', trading as ' . $site['business']['name'];
}
