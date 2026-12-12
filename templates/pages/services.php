<?php
$title = 'Car repair & maintenance services';
$description = 'Full servicing, diagnostics, oil changes, brakes, tyres, suspension, electrical and A/C repairs at Taifa Auto Works in Taifa, Accra. Typical times listed for every service.';
$heading = 'Services';
$eyebrow = 'What we do';
$intro = 'Every job starts with a free inspection and a written quote. Typical times are a guide; we’ll confirm when you drop off.';
require __DIR__ . '/../partials/page-head.php';
?>
<section class="section">
    <div class="container">
        <nav class="chips" aria-label="Jump to a service">
            <?php foreach ($site['services'] as $s): ?>
                <a class="chip" href="#<?= e($s['slug']) ?>"><?= icon($s['icon']) ?> <?= e($s['name']) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="service-list">
            <?php foreach ($site['services'] as $i => $s): ?>
                <article class="service-row reveal" id="<?= e($s['slug']) ?>">
                    <img src="/assets/img/<?= e($s['image']) ?>.webp" alt="" width="612" height="408" loading="<?= $i < 2 ? 'eager' : 'lazy' ?>">
                    <div class="service-row__body">
                        <span class="service-card__icon"><?= icon($s['icon']) ?></span>
                        <h2><?= e($s['name']) ?></h2>
                        <p><?= e($s['summary']) ?></p>
                        <ul class="checklist">
                            <?php foreach ($s['includes'] as $item): ?>
                                <li><?= icon('check') ?> <?= e($item) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="service-row__foot">
                            <span class="service-card__meta"><?= icon('clock') ?> Typical time: <?= e($s['duration']) ?></span>
                            <a class="btn btn--primary" href="/book?service=<?= e($s['slug']) ?>">Book this service <?= icon('arrow-right') ?></a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../partials/cta.php'; ?>
