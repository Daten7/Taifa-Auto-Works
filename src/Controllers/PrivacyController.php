<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;
use CareKar\Repositories\PrivacyRequestRepository;
use CareKar\Support\Logger;
use CareKar\Support\Validator;
use DomainException;

/**
 * Admin → Privacy: data-subject requests and their deadlines, finding / exporting / erasing a
 * person's data, the compliance checklist, the retention clean-up and the audit log.
 */
final class PrivacyController extends Controller
{
    public function index(Request $request): Response
    {
        $email = trim(mb_substr($request->query('email'), 0, 190));
        $lookup = null;
        if ($email !== '') {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $lookup = $this->app->privacy()->summary($email);
                $this->app->audit('privacy.lookup', Logger::maskEmail($email));
            } else {
                $this->flash('error', 'Enter a full email address to look someone up.');
            }
        }

        return $this->view('admin/privacy', [
            'requests' => $this->app->privacyRequests()->all(),
            'counts' => $this->app->privacyRequests()->counts(),
            'types' => PrivacyRequestRepository::TYPES,
            'checks' => $this->app->compliance()->checks(),
            'lastRun' => $this->app->retention()->lastRun(),
            'email' => $email,
            'lookup' => $lookup,
            'eraseFrom' => $lookup !== null ? $this->app->privacy()->adminEraseAllowedFrom($email) : null,
            'eraseYears' => (int) $this->app->config->get('site.admin.erase_after_inactive_years', 2),
        ]);
    }

    /** Log a request received by phone, email or in person. */
    public function storeRequest(Request $request): Response
    {
        $data = $request->only(['name', 'email', 'type', 'details']);
        $validator = Validator::make($data, [
            'name' => 'required|max:120',
            'email' => 'required|email|max:190',
            'type' => 'required|in:' . implode(',', array_keys(PrivacyRequestRepository::TYPES)),
            'details' => 'max:2000',
        ], ['type' => 'request type']);
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), '/admin/privacy#log-request');
        }
        $id = $this->app->privacyRequests()->create($data['name'], $data['email'], $data['type'], $data['details'] !== '' ? $data['details'] : null, null, $this->userId());
        $this->app->audit('privacy.request_logged', "request #{$id}", ['type' => $data['type']]);
        $due = $this->app->privacyRequests()->find($id)['due_at'] ?? '';
        $this->flash('success', 'Request logged. Reply by ' . fmt_date((string) $due) . '.');

        return $this->redirect('/admin/privacy');
    }

    public function closeRequest(Request $request): Response
    {
        $id = (int) $request->param('id');
        if ($this->app->privacyRequests()->find($id) === null) {
            return $this->app->errorResponse(404);
        }
        $data = $request->only(['status', 'outcome']);
        $validator = Validator::make($data, ['status' => 'required|in:completed,refused', 'outcome' => 'required|max:2000'], ['outcome' => 'What was done']);
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), "/admin/privacy#request-{$id}");
        }
        $this->app->privacyRequests()->close($id, $data['status'], $data['outcome']);
        $this->app->audit('privacy.request_closed', "request #{$id}", ['status' => $data['status']]);
        $this->flash('success', 'Request closed. Remember to reply to the person in writing.');

        return $this->redirect('/admin/privacy');
    }

    /** Download everything held about an email address (to answer an access request). */
    public function export(Request $request): Response
    {
        $email = trim($request->input('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->flash('error', 'Enter a valid email address.');

            return $this->redirect('/admin/privacy');
        }
        $data = $this->app->privacy()->export($email);
        $this->app->audit('privacy.export', Logger::maskEmail($email));

        return new Response(
            (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            200,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="personal-data-' . now()->format('Y-m-d') . '.json"',
                'Cache-Control' => 'no-store',
            ],
        );
    }

    /** Erase a person's data. A customer account must have been inactive for years first. */
    public function erase(Request $request): Response
    {
        $email = trim($request->input('email'));
        $back = '/admin/privacy?email=' . rawurlencode($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $request->input('confirm') !== '1') {
            $this->flash('error', 'Tick the box to confirm you have checked the person’s identity and want to erase their data.');

            return $this->redirect($back);
        }
        $from = $this->app->privacy()->adminEraseAllowedFrom($email);
        if ($from !== null && $from > now()) {
            $this->flash('error', 'This customer is still active. Their account can be erased from ' . $from->format('j M Y') . '. They can delete it themselves at any time in Account settings.');

            return $this->redirect($back);
        }
        try {
            $result = $this->app->privacy()->erase($email);
        } catch (DomainException $e) {
            $this->flash('error', $e->getMessage());

            return $this->redirect($back);
        }
        $this->app->audit('privacy.erase', Logger::maskEmail($email), [
            'account' => $result['account'], 'bookings_anonymised' => $result['bookings'], 'cancelled' => count($result['cancelled']),
            'messages' => $result['messages'], 'newsletter' => $result['newsletter'],
        ]);

        $summary = sprintf('Erased: %s, %d car(s), %d booking(s) de-identified, %d message(s), %s.',
            $result['account'] ? 'account' : 'no account', $result['vehicles'], $result['bookings'], $result['messages'],
            $result['newsletter'] ? 'newsletter sign-up' : 'no newsletter sign-up');
        if ($result['cancelled'] !== []) {
            $summary .= ' Cancelled upcoming bookings: ' . implode(', ', array_map(static fn (array $b): string => $b['reference'], $result['cancelled'])) . '.';
        }
        $this->flash('success', $summary);

        return $this->redirect('/admin/privacy');
    }

    public function runRetention(Request $request): Response
    {
        $counts = $this->app->retention()->run();
        $done = array_filter($counts);
        $this->flash('success', $done === []
            ? 'Clean-up finished: nothing had reached the end of its retention period.'
            : 'Clean-up finished: ' . implode(', ', array_map(static fn (string $k, int $v): string => str_replace('_', ' ', $k) . ": {$v}", array_keys($done), $done)) . '.');

        return $this->redirect('/admin/privacy#retention');
    }

    public function audit(Request $request): Response
    {
        $action = mb_substr($request->query('action'), 0, 60);

        return $this->view('admin/audit', [
            'entries' => $this->app->auditLog()->recent($action),
            'actions' => $this->app->auditLog()->actions(),
            'action' => $action,
        ]);
    }
}
