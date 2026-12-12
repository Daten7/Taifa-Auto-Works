<?php
$bodyClass = 'page-home';
$biz = $site['business'];
$featured = array_values(array_filter($site['services'], static fn ($s) => $s['featured']));
?>
<section class="hero">
    <img class="hero__bg" src="/assets/img/hero.webp" alt="" width="1920" height="1280" fetchpriority="high">
    <div class="container hero__inner">
        <div class="hero__content">
            <p class="eyebrow eyebrow--light">Car repair &amp; maintenance · <?= e($biz['address']['city']) ?></p>
            <h1>Keep your car running like the day you bought it.</h1>
            <p class="lead">Certified technicians, honest written quotes and a 12-month warranty on every job. Book online in two minutes. We’ll handle the rest.</p>
            <div class="button-row">
                <a class="btn btn--primary btn--lg" href="/book">Book a service <?= icon('arrow-right') ?></a>
                <a class="btn btn--light btn--lg" href="tel:<?= e($biz['phone_href']) ?>"><?= icon('phone') ?> <?= e($biz['phone']) ?></a>
            </div>
            <ul class="hero__trust">
                <li><?= icon('shield') ?> 12-month warranty</li>
                <li><?= icon('clipboard') ?> Approval before any extra work</li>
                <li><?= icon('clock') ?> Most jobs same-day</li>
            </ul>
        </div>

        <form class="quick-book" method="get" action="/book" aria-labelledby="quick-book-title">
            <h2 id="quick-book-title">Quick booking</h2>
            <p>Tell us what you need. You’ll choose a time next.</p>
            <label for="qb-service">Service</label>
            <select id="qb-service" name="service">
                <?php foreach ($site['services'] as $s): ?>
                    <option value="<?= e($s['slug']) ?>"><?= e($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn--primary btn--block" type="submit">Choose a time <?= icon('arrow-right') ?></button>
            <p class="quick-book__note"><?= icon('check') ?> Free inspection &amp; quote with every booking</p>
        </form>
    </div>
</section>

<section class="stats-band" aria-label="Taifa Auto Works in numbers">
    <div class="container stats-band__grid">
        <?php foreach ($site['stats'] as $stat): ?>
            <div class="stat"><strong><?= e($stat['value']) ?></strong><span><?= e($stat['label']) ?></span></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">What we do</p>
                <h2>Repairs and servicing for every make</h2>
            </div>
            <a class="btn btn--ghost" href="/services">All services <?= icon('arrow-right') ?></a>
        </div>
        <div class="grid grid--3">
            <?php foreach ($featured as $s): ?>
                <article class="service-card reveal">
                    <img src="/assets/img/<?= e($s['image']) ?>.webp" alt="" width="612" height="408" loading="lazy">
                    <div class="service-card__body">
                        <span class="service-card__icon"><?= icon($s['icon']) ?></span>
                        <h3><?= e($s['name']) ?></h3>
                        <p><?= e($s['summary']) ?></p>
                        <p class="service-card__meta"><?= icon('clock') ?> <?= e($s['duration']) ?></p>
                        <a class="service-card__link" href="/book?service=<?= e($s['slug']) ?>">Book <?= e(strtolower($s['name'])) ?> <?= icon('arrow-right') ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--dark">
    <div class="container split">
        <div class="split__media reveal">
            <img src="/assets/img/advisor.webp" alt="A Taifa Auto Works service advisor talking a customer through the work on her car" width="612" height="408" loading="lazy">
        </div>
        <div>
            <p class="eyebrow eyebrow--light">How it works</p>
            <h2>A garage visit without the guesswork</h2>
            <ol class="steps">
                <li>
                    <span class="steps__num">01</span>
                    <div><h3>Book online</h3><p>Choose a service and a time slot. You get a booking reference straight away.</p></div>
                </li>
                <li>
                    <span class="steps__num">02</span>
                    <div><h3>Inspect &amp; quote</h3><p>We inspect your car and send a clear written quote. Nothing extra is done without your OK.</p></div>
                </li>
                <li>
                    <span class="steps__num">03</span>
                    <div><h3>Drive away</h3><p>We email you when it’s ready, with notes on what we did and what’s due next.</p></div>
                </li>
            </ol>
            <a class="btn btn--primary" href="/book">Start your booking <?= icon('arrow-right') ?></a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container split split--reverse">
        <div>
            <p class="eyebrow">Maintenance planner</p>
            <h2>What does your car need next?</h2>
            <p class="lead">Enter your odometer reading and we’ll show which maintenance items are due, based on intervals for Ghana’s heat and dust.</p>
            <form class="planner-mini" method="get" action="/maintenance">
                <label for="home-km">Current mileage (km)</label>
                <div class="input-group">
                    <input id="home-km" name="km" type="number" inputmode="numeric" min="0" max="2000000" step="1" placeholder="e.g. 48500" required>
                    <button class="btn btn--primary" type="submit"><?= icon('gauge') ?> Check</button>
                </div>
            </form>
            <p class="muted">Create a free account to save your cars and get reminders tailored to your service history.</p>
        </div>
        <div class="split__media reveal">
            <img src="/assets/img/service-inspection.webp" alt="Technician checking an engine against an inspection checklist" width="612" height="408" loading="lazy">
        </div>
    </div>
</section>

<section class="section section--muted" id="reviews">
    <div class="container">
        <div class="section-head section-head--center">
            <p class="eyebrow">Reviews</p>
            <h2>Drivers who trust us with their cars</h2>
        </div>
        <div class="grid grid--2">
            <?php foreach ($site['reviews'] as $r): ?>
                <figure class="review reveal">
                    <div class="review__stars" aria-label="<?= e($r['rating']) ?> out of 5 stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?><?= icon('star', $i <= $r['rating'] ? 'is-on' : '') ?><?php endfor; ?>
                    </div>
                    <blockquote><p><?= e($r['text']) ?></p></blockquote>
                    <figcaption>
                        <img src="/assets/img/<?= e($r['image']) ?>.webp" alt="" width="48" height="48" loading="lazy">
                        <span><strong><?= e($r['name']) ?></strong><?= e($r['car']) ?></span>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container narrow">
        <div class="section-head section-head--center">
            <p class="eyebrow">FAQ</p>
            <h2>Good to know</h2>
        </div>
        <div class="faq">
            <?php foreach ($site['faqs'] as $faq): ?>
                <details>
                    <summary><?= e($faq['q']) ?><?= icon('chevron-down') ?></summary>
                    <p><?= e($faq['a']) ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../partials/cta.php'; ?>
