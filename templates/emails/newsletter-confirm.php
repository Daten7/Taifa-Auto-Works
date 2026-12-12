<?php /** @var string $confirmUrl @var string $unsubscribeUrl @var array $site */ ?>
Hello,

Someone (we hope you) asked to receive car-care tips and offers from <?= $site['business']['name'] ?> at this email address.

To confirm, open this link:
<?= $confirmUrl ?>


If you did not ask for this, ignore this email: you will not be added to the list, and the request is deleted after <?= (int) ($site['retention']['unconfirmed_subscribers_days'] ?? 30) ?> days.

You can unsubscribe at any time, using the link in every email or here:
<?= $unsubscribeUrl ?>


<?= $site['legal']['entity'] . trading_as($site) ?>

<?= $site['business']['address']['street'] ?>, <?= $site['business']['address']['city'] ?>, <?= $site['business']['address']['country'] ?>

Privacy notice: <?= app()->config->get('app.url') ?>/privacy
