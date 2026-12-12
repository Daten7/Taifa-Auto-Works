<?php
/** @var list<string> $subjects */
$title = 'Contact us';
$description = 'Call, WhatsApp, email or visit Taifa Auto Works in Taifa, Accra. Opening hours, map and contact form.';
$heading = 'Get in touch';
$eyebrow = 'Contact';
$intro = 'Questions, quotes or feedback: send us a message and we’ll reply within one working day. For anything urgent, call or WhatsApp.';
require __DIR__ . '/../partials/page-head.php';
$biz = $site['business'];
$lat = $biz['geo']['lat'];
$lng = $biz['geo']['lng'];
$bbox = sprintf('%F,%F,%F,%F', $lng - 0.012, $lat - 0.008, $lng + 0.012, $lat + 0.008);
?>
<section class="section">
    <div class="container contact-layout">
        <div class="contact-cards">
            <a class="contact-card" href="tel:<?= e($biz['phone_href']) ?>"><?= icon('phone') ?><span><strong>Call</strong><?= e($biz['phone']) ?></span></a>
            <a class="contact-card" href="https://wa.me/<?= e($biz['whatsapp']) ?>" rel="noopener" target="_blank"><?= icon('message') ?><span><strong>WhatsApp</strong>Chat with a service advisor</span></a>
            <a class="contact-card" href="mailto:<?= e($biz['email']) ?>"><?= icon('mail') ?><span><strong>Email</strong><?= e($biz['email']) ?></span></a>
            <div class="contact-card"><?= icon('map-pin') ?><span><strong>Visit</strong><?= e($biz['address']['street']) ?>, <?= e($biz['address']['city']) ?></span></div>
        </div>

        <form class="card form" id="contact-form" method="post" action="/contact" novalidate>
            <?= csrf_field() ?><?= honeypot() ?>
            <h2 class="h3">Send a message</h2>
            <div class="field-row">
                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" name="name" value="<?= e(old('name', current_user()['name'] ?? '')) ?>" autocomplete="name" maxlength="120" required<?= invalid_attr('name') ?>>
                    <?= field_error('name') ?>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="<?= e(old('email', current_user()['email'] ?? '')) ?>" autocomplete="email" maxlength="190" required<?= invalid_attr('email') ?>>
                    <?= field_error('email') ?>
                </div>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="phone">Phone <span class="optional">(optional)</span></label>
                    <input id="phone" name="phone" type="tel" value="<?= e(old('phone')) ?>" autocomplete="tel" maxlength="20"<?= invalid_attr('phone') ?>>
                    <?= field_error('phone') ?>
                </div>
                <div class="field">
                    <label for="subject">Subject</label>
                    <select id="subject" name="subject" required<?= invalid_attr('subject') ?>>
                        <?php foreach ($subjects as $s): ?>
                            <option <?= old('subject') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('subject') ?>
                </div>
            </div>
            <div class="field">
                <label for="message">Message</label>
                <textarea id="message" name="message" rows="6" minlength="10" maxlength="3000" required<?= invalid_attr('message') ?>><?= e(old('message')) ?></textarea>
                <?= field_error('message') ?>
            </div>
            <p class="hint">We use your details only to reply to you and delete messages after <?= e($site['retention']['messages_months']) ?> months. <a href="/privacy">Privacy notice</a>.
                For a request about your personal data, use the <a href="/privacy#request">privacy request form</a>.</p>
            <button class="btn btn--primary" type="submit">Send message <?= icon('arrow-right') ?></button>
        </form>
    </div>

    <div class="container map-wrap">
        <?php $mapSrc = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode($bbox) . '&layer=mapnik&marker=' . $lat . ',' . $lng; ?>
        <!-- The map is loaded from openstreetmap.org only when the visitor asks for it, so their IP
             address isn't sent to a third party just for opening this page. -->
        <div class="map-placeholder" data-map data-map-src="<?= e($mapSrc) ?>" data-map-title="Map showing <?= e($biz['name']) ?> in <?= e($biz['address']['street']) ?>, <?= e($biz['address']['city']) ?>">
            <?= icon('map-pin') ?>
            <p><strong><?= e($biz['address']['street']) ?>, <?= e($biz['address']['city']) ?></strong></p>
            <p class="hint">The map is provided by OpenStreetMap, which will receive your IP address when it loads.</p>
            <button class="btn btn--ghost" type="button" data-map-load hidden>Show map</button>
        </div>
        <a class="map-link" href="https://www.openstreetmap.org/?mlat=<?= e($lat) ?>&amp;mlon=<?= e($lng) ?>#map=16/<?= e($lat) ?>/<?= e($lng) ?>" rel="noopener" target="_blank">Open the map on openstreetmap.org</a>
    </div>
</section>
