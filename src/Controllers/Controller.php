<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\App;
use CareKar\Http\Request;
use CareKar\Http\Response;

abstract class Controller
{
    public function __construct(protected App $app)
    {
    }

    /** @param array<string, mixed> $data */
    protected function view(string $template, array $data = [], int $status = 200): Response
    {
        return $this->app->render($template, $data, $status);
    }

    protected function redirect(string $to): Response
    {
        return Response::redirect($to);
    }

    /**
     * Redirect back to the form with errors and the submitted input.
     *
     * @param array<string, string> $errors
     */
    protected function backWithErrors(Request $request, array $errors, string $fallback, string $message = 'Please fix the highlighted fields.'): Response
    {
        $this->app->session->flashInput(array_map(
            static fn (mixed $v): string => is_string($v) ? $v : '',
            $request->post,
        ), $errors);
        $this->app->session->flash('error', $message);

        return $this->redirect($fallback);
    }

    protected function flash(string $type, string $message): void
    {
        $this->app->session->flash($type, $message);
    }

    /** Honeypot: bots fill the hidden "website" field. */
    protected function isBot(Request $request): bool
    {
        return $request->input('website') !== '';
    }

    /** Per-IP rate limit for public forms. */
    protected function rateLimited(Request $request, string $action, int $max = 5, int $seconds = 600): bool
    {
        $key = $action . '|' . $request->ip((bool) $this->app->config->get('app.trust_proxy'));
        $throttle = $this->app->throttle();
        if ($throttle->tooManyAttempts($key, $max, $seconds)) {
            return true;
        }
        $throttle->hit($key);

        return false;
    }

    /** Email the customer about their booking. @param array<string, mixed> $booking @param array<string, mixed> $extra */
    protected function emailCustomer(array $booking, string $subject, string $template, array $extra = []): bool
    {
        return $this->app->mailer()->send((string) $booking['email'], $subject, $template, $extra + [
            'booking' => $booking,
            'serviceName' => $this->app->booking()->serviceName((string) $booking['service']),
            'site' => $this->app->config->get('site'),
            'baseUrl' => $this->app->config->get('app.url'),
        ]);
    }

    /** Save why a job is running late and tell the customer. @param array<string, mixed> $booking */
    protected function recordDelay(array $booking, string $reason): void
    {
        $this->app->bookings()->update((int) $booking['id'], [
            'delay_reason' => $reason, 'delay_reason_at' => now_string(), 'delay_reason_by' => $this->userId(),
        ]);
        $this->app->audit('booking.delay_reason', (string) $booking['reference']);
        $this->emailCustomer(['delay_reason' => $reason] + $booking, "Your car is taking longer than usual: {$booking['reference']}", 'booking-delay');
    }

    /** @return array<string, mixed> */
    protected function user(): array
    {
        return $this->app->auth()->user() ?? [];
    }

    protected function userId(): int
    {
        return (int) ($this->app->auth()->id() ?? 0);
    }
}
