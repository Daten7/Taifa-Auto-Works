<?php
/**
 * Notifications: shown over the page for a few seconds, then removed by app.js (they pause while
 * the pointer or keyboard focus is on them). Pages can add their own with $notices, a list of
 * ['type' => success|error|info, 'html' => already escaped HTML].
 */
$notices = array_merge(
    array_map(static fn (array $f): array => ['type' => $f['type'], 'html' => e($f['message'])], app()->session->flashes()),
    $notices ?? [],
);
?>
<?php if ($notices !== []): ?>
    <div class="toasts" role="status" aria-live="polite">
        <?php foreach ($notices as $notice): ?>
            <div class="alert alert--<?= e($notice['type']) ?>" data-toast>
                <?= icon(['error' => 'alert', 'info' => 'shield'][$notice['type']] ?? 'check-circle') ?>
                <p><?= $notice['html'] ?></p>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
