<?php /** @var array $booking @var string $serviceName @var array $site */ ?>
Hi <?= strtok((string) $booking['name'], ' ') ?>,

Thanks for booking with <?= $site['business']['name'] ?>. We have received your request and will confirm your slot shortly.

Reference:  <?= $booking['reference'] ?>

Service:    <?= $serviceName ?>

Date:       <?= fmt_date($booking['booking_date']) ?> at <?= $booking['booking_time'] ?>

Car:        <?= trim($booking['vehicle_year'] . ' ' . $booking['vehicle_make'] . ' ' . $booking['vehicle_model']) ?> (<?= $booking['plate'] ?>)

When you arrive, our team will inspect the car and give you a written quote before any work beyond your booking is done.

Need to change something? Reply to this email, call <?= $site['business']['phone'] ?> or WhatsApp us, quoting <?= $booking['reference'] ?>.

See you soon,
The <?= $site['business']['short_name'] ?> team
<?= $site['business']['address']['street'] ?>, <?= $site['business']['address']['city'] ?>


--
We use your details only to handle this booking and keep a record of the work. Privacy notice and your rights: <?= app()->config->get('app.url') ?>/privacy
<?= $site['legal']['entity'] . trading_as($site) ?>
