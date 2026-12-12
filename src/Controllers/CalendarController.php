<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;
use CareKar\Support\Validator;
use DateTimeImmutable;

/**
 * Admin → Calendar: public holidays (calculated) and the closures staff add. Customers can't
 * book a closed day; staff are shown bookings that already exist on a day they close.
 */
final class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $from = now()->setTime(0, 0);
        $to = $from->modify('+12 months');
        $items = [];
        foreach ($this->app->holidays()->between($from, $to) as $item) {
            $item['bookings'] = $item['closed'] ? count($this->app->bookings()->activeOnDate($item['date'])) : 0;
            $item['weekday_open'] = ($this->app->config->get('site.hours')[(int) (new DateTimeImmutable($item['date']))->format('N')] ?? null) !== null;
            $items[] = $item;
        }

        return $this->view('admin/calendar', ['items' => $items]);
    }

    public function store(Request $request): Response
    {
        $data = $request->only(['day', 'kind', 'reason']);
        $validator = Validator::make($data, [
            'day' => 'required|date',
            'kind' => 'required|in:closed,open',
            'reason' => 'required|max:160',
        ], ['day' => 'Date', 'kind' => 'Type']);
        if (!$validator->fails() && $data['day'] < now()->format('Y-m-d')) {
            $validator->addError('day', 'Choose today or a future date.');
        }
        if ($validator->fails()) {
            return $this->backWithErrors($request, $validator->errors(), '/admin/calendar#add');
        }

        $isOpen = $data['kind'] === 'open';
        $this->app->calendarOverrides()->set($data['day'], $isOpen, $data['reason'], $this->userId());
        $this->app->audit($isOpen ? 'calendar.opened' : 'calendar.closed', $data['day'], ['reason' => $data['reason']]);

        $message = ($isOpen ? 'The workshop will open on ' : 'The workshop is now closed on ') . fmt_date($data['day']) . '.';
        $affected = $isOpen ? [] : $this->app->bookings()->activeOnDate($data['day']);
        if ($affected !== []) {
            $refs = implode(', ', array_map(static fn (array $b): string => $b['reference'], $affected));
            $this->flash('error', count($affected) . " booking(s) already exist on that day: {$refs}. Cancel them with a reason so these customers can book another day.");
        }
        $this->flash('success', $message);

        return $this->redirect('/admin/calendar');
    }

    public function delete(Request $request): Response
    {
        $row = $this->app->calendarOverrides()->delete((int) $request->param('id'));
        if ($row === null) {
            return $this->app->errorResponse(404);
        }
        $this->app->audit('calendar.removed', (string) $row['day'], ['reason' => $row['reason']]);
        $this->flash('success', 'Removed: ' . fmt_date((string) $row['day']) . ' (' . $row['reason'] . ').');

        return $this->redirect('/admin/calendar');
    }
}
