<?php /** @var array $request @var string $typeLabel @var array $site */ ?>
Hi <?= strtok((string) $request['name'], ' ') ?>,

We have received your request about your personal data:

Request:   <?= $typeLabel ?>

Received:  <?= fmt_datetime((string) $request['received_at']) ?>

We will reply by: <?= fmt_date((string) $request['due_at']) ?>


To protect your data, we may ask you to confirm your identity before we act on the request, for example by replying from this email address or showing ID at the workshop.

If you did not send this request, please tell us by replying to this email.

<?= $site['legal']['entity'] . trading_as($site) ?>

Privacy contact: <?= $site['legal']['privacy_email'] ?>

If you are not satisfied with our answer you can complain to the Data Protection Commission of Ghana (dataprotection.org.gh).
