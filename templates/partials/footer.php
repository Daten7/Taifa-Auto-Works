<?php $biz = $site['business']; $days = [1 => 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']; ?>
<footer class="site-footer">
    <div class="container site-footer__grid">
        <div class="site-footer__brand">
            <a class="brand brand--light" href="/">
                <span class="brand__mark"><?= icon('wrench') ?></span>
                <span class="brand__name">Taifa <span>Auto Works</span></span>
            </a>
            <p><?= e($biz['tagline']) ?>. Trusted by Accra drivers since <?= e($biz['founded']) ?>.</p>
            <ul class="socials">
                <?php foreach ($biz['socials'] as $name => $url): ?>
                    <li><a href="<?= e($url) ?>" rel="noopener" target="_blank"><?= e($name) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div>
            <h2 class="site-footer__title">Visit us</h2>
            <address>
                <?= e($biz['address']['street']) ?><br>
                <?= e($biz['address']['city']) ?>, <?= e($biz['address']['country']) ?><br>
                <a href="tel:<?= e($biz['phone_href']) ?>"><?= e($biz['phone']) ?></a><br>
                <a href="mailto:<?= e($biz['email']) ?>"><?= e($biz['email']) ?></a>
            </address>
        </div>

        <div>
            <h2 class="site-footer__title">Opening hours</h2>
            <dl class="hours">
                <?php foreach ($site['hours'] as $day => $h): ?>
                    <div><dt><?= e($days[$day]) ?></dt><dd><?= $h ? e($h[0] . '–' . $h[1]) : 'Closed' ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </div>

        <div id="newsletter">
            <h2 class="site-footer__title">Car-care tips</h2>
            <p>Seasonal maintenance reminders and offers by email, only after you confirm the link we send you. Unsubscribe any time. <a href="/privacy#newsletter">How we use your email</a>.</p>
            <form method="post" action="/newsletter" class="newsletter">
                <?= csrf_field() ?><?= honeypot() ?>
                <label class="visually-hidden" for="newsletter_email">Email address</label>
                <input id="newsletter_email" name="newsletter_email" type="email" placeholder="you@example.com" autocomplete="email" required maxlength="190">
                <button class="btn btn--primary" type="submit">Subscribe</button>
            </form>
        </div>
    </div>
    <?php $legal = $site['legal']; ?>
    <div class="container site-footer__bottom">
        <p>&copy; <?= e(now()->format('Y')) ?> <?= e($legal['entity']) ?><?= e(trading_as($site)) ?>.
            <?php if ($legal['registration_number'] !== ''): ?>Reg. No. <?= e($legal['registration_number']) ?>.<?php endif; ?>
            <?php if ($legal['dpc_registration'] !== ''): ?>Registered with the Data Protection Commission (<?= e($legal['dpc_registration']) ?>).<?php endif; ?></p>
        <p><a href="/privacy">Privacy</a> · <a href="/privacy#rights">Your data rights</a> · <a href="/terms">Terms</a> · <a href="/login">Staff sign-in</a></p>
    </div>
</footer>
