<?php /** @var array $booking @var string $serviceName @var array $site @var string $baseUrl */ ?>
Hi <?= strtok((string) $booking['name'], ' ') ?>,

The work on your <?= trim($booking['vehicle_make'] . ' ' . $booking['vehicle_model']) ?> (<?= $booking['plate'] ?>) is taking longer than usual. We're sorry about the wait.

Reference:  <?= $booking['reference'] ?>

Service:    <?= $serviceName ?>


Reason for the delay:
<?= $booking['delay_reason'] ?>


If you don't think this is a good enough reason, you can question it: <?= $booking['user_id'] ? 'sign in and open ' . $baseUrl . '/account' : 'reply to this email' ?>, or call <?= $site['business']['phone'] ?>.
Your options are explained in our terms: <?= $baseUrl ?>/terms#delays

The <?= $site['business']['short_name'] ?> team
