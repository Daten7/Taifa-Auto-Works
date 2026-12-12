<?php /** @var array $booking @var string $serviceName @var array $site @var string $baseUrl @var string $response */ ?>
Hi <?= strtok((string) $booking['name'], ' ') ?>,

You asked about the delay to your booking <?= $booking['reference'] ?> (<?= $serviceName ?>). Our answer:

<?= $response ?>


Please sign in at <?= $baseUrl ?>/account to tell us whether you accept this answer.
If you don't, your options, including mediation and the courts, are explained at <?= $baseUrl ?>/terms#delays

The <?= $site['business']['short_name'] ?> team
