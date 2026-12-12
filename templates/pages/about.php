<?php
$title = 'About us';
$description = 'Taifa Auto Works has kept Accra drivers on the road since ' . $site['business']['founded'] . '. Meet the team and see how we work.';
$heading = 'Straight-talking mechanics who care about your car';
$eyebrow = 'About Taifa Auto Works';
$intro = 'Since ' . $site['business']['founded'] . ' we have been fixing cars in Taifa with one simple rule: explain the problem, agree the price, then do the job right.';
require __DIR__ . '/../partials/page-head.php';
?>
<section class="section">
    <div class="container split">
        <div class="split__media reveal">
            <img src="/assets/img/about-team.webp" alt="Two Taifa Auto Works technicians reviewing a job sheet next to a car on a lift" width="612" height="408" loading="lazy">
        </div>
        <div>
            <p class="eyebrow">Our promise</p>
            <h2>Why drivers keep coming back</h2>
            <div class="feature-list">
                <div class="feature">
                    <span class="feature__icon"><?= icon('clipboard') ?></span>
                    <div><h3>Written quotes, no surprises</h3><p>You approve the price before we pick up a spanner. Extra work found during the job? We call you first.</p></div>
                </div>
                <div class="feature">
                    <span class="feature__icon"><?= icon('award') ?></span>
                    <div><h3>Trained, certified technicians</h3><p>Our team trains every year on new models, hybrids and modern diagnostic equipment.</p></div>
                </div>
                <div class="feature">
                    <span class="feature__icon"><?= icon('shield') ?></span>
                    <div><h3>12-month warranty</h3><p>Genuine or OEM-quality parts, with 12 months’ cover on parts and labour.</p></div>
                </div>
                <div class="feature">
                    <span class="feature__icon"><?= icon('message') ?></span>
                    <div><h3>Updates on your phone</h3><p>Booking confirmations and “your car is ready” messages by email, with WhatsApp support any time.</p></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="stats-band stats-band--light" aria-label="Taifa Auto Works in numbers">
    <div class="container stats-band__grid">
        <?php foreach ($site['stats'] as $stat): ?>
            <div class="stat"><strong><?= e($stat['value']) ?></strong><span><?= e($stat['label']) ?></span></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="section" id="team">
    <div class="container">
        <div class="section-head section-head--center">
            <p class="eyebrow">The team</p>
            <h2>The people working on your car</h2>
        </div>
        <div class="grid grid--4">
            <?php foreach ($site['team'] as $member): ?>
                <article class="team-card reveal">
                    <img src="/assets/img/<?= e($member['image']) ?>.webp" alt="Portrait of <?= e($member['name']) ?>" width="327" height="408" loading="lazy">
                    <div>
                        <h3><?= e($member['name']) ?></h3>
                        <p class="team-card__role"><?= e($member['role']) ?></p>
                        <p><?= e($member['bio']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--muted">
    <div class="container split split--reverse">
        <div>
            <p class="eyebrow">The workshop</p>
            <h2>Modern equipment, spotless bays</h2>
            <p>Six vehicle lifts, computerised four-wheel alignment, dealer-level diagnostic tools for European, Japanese and Korean makes, and an A/C recovery station. We look after everything from city hatchbacks to 4x4s and light commercial vans.</p>
            <ul class="checklist">
                <li><?= icon('check') ?> Comfortable waiting area with Wi-Fi</li>
                <li><?= icon('check') ?> Secure parking for cars left overnight</li>
                <li><?= icon('check') ?> Mobile Money, card and cash accepted</li>
            </ul>
        </div>
        <div class="split__media reveal">
            <img src="/assets/img/workshop.webp" alt="The Taifa Auto Works floor with vehicle lifts" width="612" height="408" loading="lazy">
        </div>
    </div>
</section>

<?php require __DIR__ . '/../partials/cta.php'; ?>
