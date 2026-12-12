<?php

declare(strict_types=1);

namespace CareKar\Controllers;

use CareKar\Http\Request;
use CareKar\Http\Response;

final class BookingController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $this->app->auth()->user();
        $vehicles = ($user && $user['role'] === 'customer') ? $this->app->vehicles()->forUser((int) $user['id']) : [];
        $service = $this->app->booking();

        return $this->view('pages/book', [
            'services' => $service->services(),
            'selectedService' => $request->query('service'),
            'selectedVehicle' => $request->query('vehicle'),
            'vehicles' => $vehicles,
            'user' => $user,
            'minDate' => $service->earliestDate()->format('Y-m-d'),
            'maxDate' => $service->latestDate()->format('Y-m-d'),
            'times' => $service->allSlotTimes(),
            'closures' => $service->upcomingClosures(),
        ]);
    }

    public function store(Request $request): Response
    {
        if ($this->isBot($request)) {
            return $this->redirect('/'); // silently drop spam
        }
        // Refused attempts count too, so leave room to correct the form a few times.
        if ($this->rateLimited($request, 'booking', 15, 3600)) {
            $this->flash('error', 'Too many bookings from your connection. Please call us instead.');

            return $this->redirect('/book');
        }

        $user = $this->app->auth()->user();
        $userId = ($user && $user['role'] === 'customer') ? (int) $user['id'] : null;
        $input = $request->only([
            'name', 'email', 'phone', 'vehicle_id', 'vehicle_make', 'vehicle_model', 'vehicle_year', 'plate',
            'mileage', 'service', 'booking_date', 'booking_time', 'notes', 'accept_terms',
        ]);

        $result = $this->app->booking()->validate($input, $userId);
        if ($result['errors'] !== []) {
            return $this->backWithErrors($request, $result['errors'], '/book#booking-form');
        }

        $booking = $this->app->booking()->create($result['data']);
        $this->app->logger()->info('Booking created', ['reference' => $booking['reference']]);

        $serviceName = $this->app->booking()->serviceName((string) $booking['service']);
        $this->app->mailer()->send((string) $booking['email'], "Booking received: {$booking['reference']}", 'booking-received', [
            'booking' => $booking, 'serviceName' => $serviceName, 'site' => $this->app->config->get('site'),
        ]);
        $this->app->mailer()->send((string) $this->app->config->get('mail.notify'), "New booking {$booking['reference']}: {$serviceName}", 'booking-admin', [
            'booking' => $booking, 'serviceName' => $serviceName, 'url' => $this->app->config->get('app.url') . '/admin/bookings/' . $booking['id'],
        ]);

        $this->app->session->set('last_booking', $booking['reference']);

        return $this->redirect('/book/confirmed');
    }

    /** Confirmation page. Only shows the booking just made in this browser session. */
    public function confirmed(Request $request): Response
    {
        $reference = $this->app->session->get('last_booking');
        $booking = is_string($reference) ? $this->app->bookings()->findByReference($reference) : null;
        if ($booking === null) {
            return $this->redirect('/book');
        }

        return $this->view('pages/book-confirmed', [
            'booking' => $booking,
            'serviceName' => $this->app->booking()->serviceName((string) $booking['service']),
        ]);
    }

    /** JSON check while the form is being filled in: does the description fit the chosen service? */
    public function serviceCheck(Request $request): Response
    {
        $mismatch = $this->app->serviceMatcher()->mismatch($request->input('service'), mb_substr($request->input('notes'), 0, 1000));

        return Response::json(['ok' => $mismatch === null, 'suggestion' => $mismatch]);
    }

    /** JSON availability for the date picker: /api/slots?date=YYYY-MM-DD */
    public function slots(Request $request): Response
    {
        return Response::json($this->app->booking()->availability($request->query('date')));
    }
}
