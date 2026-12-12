<?php /** @var string $heading @var array $booking @var string $serviceName @var string $message @var string $url */ ?>
<?= $heading ?>: <?= $booking['reference'] ?>


Service:       <?= $serviceName ?>

Customer:      <?= $booking['name'] ?> · <?= $booking['phone'] ?> · <?= $booking['email'] ?>

Delay reason:  <?= $booking['delay_reason'] ?: '(none given)' ?>


What the customer wrote:
<?= $message ?>


Answer it: <?= $url ?>
