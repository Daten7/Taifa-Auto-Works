<?php

declare(strict_types=1);

namespace CareKar;

use CareKar\Controllers\AccountController;
use CareKar\Controllers\AdminController;
use CareKar\Controllers\AuthController;
use CareKar\Controllers\BookingController;
use CareKar\Controllers\CalendarController;
use CareKar\Controllers\ContactController;
use CareKar\Controllers\PageController;
use CareKar\Controllers\PrivacyController;
use CareKar\Controllers\StaffController;
use CareKar\Http\Router;

/** Every URL the site answers. Middleware: stateless | guest | auth | role:a,b */
final class Routes
{
    public static function register(Router $r, App $app): void
    {
        $pages = new PageController($app);
        $booking = new BookingController($app);
        $contact = new ContactController($app);
        $auth = new AuthController($app);
        $account = new AccountController($app);
        $staff = new StaffController($app);
        $admin = new AdminController($app);
        $calendar = new CalendarController($app);
        $privacy = new PrivacyController($app);

        // Public site
        $r->get('/', $pages->home(...));
        $r->get('/services', $pages->services(...));
        $r->get('/about', $pages->about(...));
        $r->get('/maintenance', $pages->maintenance(...));
        $r->get('/privacy', $pages->privacy(...));
        $r->post('/privacy/request', $contact->privacyRequest(...));
        $r->get('/terms', $pages->terms(...));
        $r->get('/contact', $contact->show(...));
        $r->post('/contact', $contact->store(...));
        $r->post('/newsletter', $contact->subscribe(...));
        $r->get('/newsletter/confirm', $contact->confirmSubscription(...));
        $r->get('/newsletter/unsubscribe', $contact->showUnsubscribe(...));
        $r->post('/newsletter/unsubscribe', $contact->unsubscribe(...));

        // Booking
        $r->get('/book', $booking->show(...));
        $r->post('/book', $booking->store(...));
        $r->get('/book/confirmed', $booking->confirmed(...));
        $r->get('/api/slots', $booking->slots(...), ['stateless']);
        $r->post('/api/service-check', $booking->serviceCheck(...), ['stateless']);

        // Authentication
        $r->get('/login', $auth->showLogin(...), ['guest']);
        $r->post('/login', $auth->login(...), ['guest']);
        $r->get('/register', $auth->showRegister(...), ['guest']);
        $r->post('/register', $auth->register(...), ['guest']);
        $r->post('/logout', $auth->logout(...));

        // Customer account ("My garage")
        $r->get('/account', $account->dashboard(...), ['role:customer']);
        $r->get('/account/vehicles/new', $account->newVehicle(...), ['role:customer']);
        $r->post('/account/vehicles', $account->storeVehicle(...), ['role:customer']);
        $r->get('/account/vehicles/{id}/edit', $account->editVehicle(...), ['role:customer']);
        $r->post('/account/vehicles/{id}', $account->updateVehicle(...), ['role:customer']);
        $r->post('/account/vehicles/{id}/delete', $account->deleteVehicle(...), ['role:customer']);
        $r->post('/account/bookings/{id}/cancel', $account->cancelBooking(...), ['role:customer']);
        $r->post('/account/bookings/{id}/concern', $account->raiseConcern(...), ['role:customer']);
        $r->post('/account/bookings/{id}/concern/outcome', $account->closeConcern(...), ['role:customer']);
        $r->get('/account/settings', $account->settings(...), ['auth']);
        $r->post('/account/settings/profile', $account->updateProfile(...), ['auth']);
        $r->post('/account/settings/password', $account->updatePassword(...), ['auth']);
        $r->get('/account/data/export', $account->exportData(...), ['auth']);
        $r->post('/account/delete', $account->deleteAccount(...), ['role:customer']);

        // Staff portal
        $r->get('/staff', $staff->dashboard(...), ['role:staff,admin']);
        $r->post('/staff/clock', $staff->clock(...), ['role:staff,admin']);
        $r->post('/staff/jobs/{id}', $staff->updateJob(...), ['role:staff,admin']);

        // Admin
        $r->get('/admin', $admin->dashboard(...), ['role:admin']);
        $r->get('/admin/bookings', $admin->bookings(...), ['role:admin']);
        $r->get('/admin/bookings/export', $admin->exportBookings(...), ['role:admin']);
        $r->get('/admin/bookings/{id}', $admin->booking(...), ['role:admin']);
        $r->post('/admin/bookings/{id}', $admin->updateBooking(...), ['role:admin']);
        $r->post('/admin/bookings/{id}/delay', $admin->explainDelay(...), ['role:admin']);
        $r->post('/admin/bookings/{id}/concern', $admin->answerConcern(...), ['role:admin']);
        $r->get('/admin/messages', $admin->messages(...), ['role:admin']);
        $r->post('/admin/messages/{id}/read', $admin->markMessage(...), ['role:admin']);
        $r->post('/admin/messages/{id}/delete', $admin->deleteMessage(...), ['role:admin']);
        $r->get('/admin/customers', $admin->customers(...), ['role:admin']);
        $r->get('/admin/staff', $admin->staff(...), ['role:admin']);
        $r->post('/admin/staff', $admin->createStaff(...), ['role:admin']);
        $r->post('/admin/staff/{id}/toggle', $admin->toggleStaff(...), ['role:admin']);
        $r->get('/admin/timesheets', $admin->timesheets(...), ['role:admin']);
        $r->get('/admin/subscribers/export', $admin->exportSubscribers(...), ['role:admin']);
        $r->get('/admin/calendar', $calendar->index(...), ['role:admin']);
        $r->post('/admin/calendar', $calendar->store(...), ['role:admin']);
        $r->post('/admin/calendar/{id}/delete', $calendar->delete(...), ['role:admin']);
        $r->get('/admin/privacy', $privacy->index(...), ['role:admin']);
        $r->post('/admin/privacy/requests', $privacy->storeRequest(...), ['role:admin']);
        $r->post('/admin/privacy/requests/{id}', $privacy->closeRequest(...), ['role:admin']);
        $r->post('/admin/privacy/export', $privacy->export(...), ['role:admin']);
        $r->post('/admin/privacy/erase', $privacy->erase(...), ['role:admin']);
        $r->post('/admin/privacy/retention', $privacy->runRetention(...), ['role:admin']);
        $r->get('/admin/audit', $privacy->audit(...), ['role:admin']);

        // Machine-readable endpoints
        $r->get('/health', $pages->health(...), ['stateless']);
        $r->get('/robots.txt', $pages->robots(...), ['stateless']);
        $r->get('/sitemap.xml', $pages->sitemap(...), ['stateless']);
        $r->get('/.well-known/security.txt', $pages->securityTxt(...), ['stateless']);
    }
}
