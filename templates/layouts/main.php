<?php
/** @var string $content */
$biz = $site['business'];
$pageTitle = isset($title) && $title ? $title . ' | ' . $biz['short_name'] : $biz['name'] . ': ' . $biz['tagline'];
$metaDescription = $description ?? 'Taifa Auto Works in Taifa, Accra: car repair, servicing, diagnostics, brakes, tyres and A/C. Book online in two minutes.';
$baseUrl = app()->config->get('app.url');
$canonical = $baseUrl . (app()->request->path ?? '/');
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en-GH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <?php if (!empty($noindex)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta name="theme-color" content="#0e1116">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e($biz['name']) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($baseUrl) ?>/assets/img/og-image.jpg">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="/assets/fonts/lato-black.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/assets/fonts/lato-regular.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
    <script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
    <script type="application/ld+json"><?= json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'AutoRepair',
        'name' => $biz['name'],
        'url' => $baseUrl,
        'image' => $baseUrl . '/assets/img/og-image.jpg',
        'telephone' => $biz['phone'],
        'email' => $biz['email'],
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $biz['address']['street'],
            'addressLocality' => $biz['address']['city'],
            'addressRegion' => $biz['address']['region'],
            'addressCountry' => $biz['address']['country_code'],
        ],
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $biz['geo']['lat'], 'longitude' => $biz['geo']['lng']],
        'openingHoursSpecification' => array_values(array_filter(array_map(
            static fn ($h, $d) => $h ? ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$d], 'opens' => $h[0], 'closes' => $h[1]] : null,
            $site['hours'], array_keys($site['hours'])
        ))),
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</head>
<body class="<?= e($bodyClass ?? '') ?>" data-user="<?= e($user['id'] ?? 'guest') ?>">
<?php require __DIR__ . '/../partials/icons.php'; ?>
<a class="skip-link" href="#main">Skip to content</a>

<div class="topbar">
    <div class="container topbar__inner">
        <span><?= icon('map-pin') ?> <?= e($biz['address']['street']) ?>, <?= e($biz['address']['city']) ?></span>
        <span class="topbar__hours"><?= icon('clock') ?> <?= e(hours_summary($site['hours'])) ?></span>
        <a href="tel:<?= e($biz['phone_href']) ?>"><?= icon('phone') ?> <?= e($biz['phone']) ?></a>
    </div>
</div>

<header class="site-header" data-header>
    <div class="container site-header__inner">
        <a class="brand" href="/" aria-label="<?= e($biz['name']) ?> home">
            <span class="brand__mark"><?= icon('wrench') ?></span>
            <span class="brand__name">Taifa <span>Auto Works</span></span>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
            <?= icon('menu', 'nav-toggle__open') ?><?= icon('x', 'nav-toggle__close') ?>
            <span class="visually-hidden">Menu</span>
        </button>

        <nav class="site-nav" id="site-nav" aria-label="Main">
            <ul class="site-nav__links">
                <?php foreach (['/' => 'Home', '/services' => 'Services', '/maintenance' => 'Maintenance planner', '/about' => 'About', '/contact' => 'Contact'] as $href => $label): ?>
                    <li><a href="<?= e($href) ?>"<?= nav_active($href) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <div class="site-nav__actions">
                <?php if ($user): ?>
                    <?php $home = ['admin' => ['/admin', 'Admin'], 'staff' => ['/staff', 'Staff portal'], 'customer' => ['/account', 'My garage']][$user['role']]; ?>
                    <a class="nav-account" href="<?= e($home[0]) ?>" title="Signed in as <?= e($user['name']) ?>"><?= icon('user') ?> <span class="nav-account__who"><span class="visually-hidden">Signed in as </span><strong><?= e($user['name']) ?></strong> <small><?= e($home[1]) ?></small></span></a>
                    <form method="post" action="/logout" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="link-button">Sign out</button>
                    </form>
                <?php else: ?>
                    <a class="nav-account" href="/login"><?= icon('user') ?> Sign in</a>
                <?php endif; ?>
                <a class="btn btn--primary" href="/book">Book a service <?= icon('arrow-right') ?></a>
            </div>
        </nav>
    </div>
</header>

<main id="main" tabindex="-1">
    <?php if (empty($portal)) { require __DIR__ . '/../partials/flash.php'; } /* portal pages show it under their nav */ ?>
    <?= $content ?>
</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
