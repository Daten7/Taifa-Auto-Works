<?php
/**
 * A late job: the reason given (if any), and the customer's right to question it.
 * @var array $b booking with 'concern' @var array $site
 */
$concern = $b['concern'];
$mine = error_for('booking') === (string) $b['id'];
?>
<div class="delay" id="delay-<?= e($b['id']) ?>">
    <p class="delay__title"><?= icon('clock') ?> <?= $b['status'] === 'completed' ? 'This job took longer than usual' : 'This job is past its usual time' ?></p>
    <p><?php if ($b['delay_reason']): ?><strong>Reason:</strong> <?= e($b['delay_reason']) ?><?php else: ?>We haven’t given you a reason yet.<?php endif; ?></p>

    <?php if ($concern === null): ?>
        <details<?= $mine ? ' open' : '' ?>>
            <summary><?= $b['delay_reason'] ? 'Not a good enough reason? Question it' : 'Ask us to explain' ?></summary>
            <form class="form" method="post" action="/account/bookings/<?= e($b['id']) ?>/concern" novalidate>
                <?= csrf_field() ?>
                <div class="field">
                    <label for="concern-<?= e($b['id']) ?>">Your question or complaint</label>
                    <textarea id="concern-<?= e($b['id']) ?>" name="concern" rows="3" minlength="10" maxlength="2000" required<?= $mine ? ' aria-invalid="true"' : '' ?>><?= e($mine ? old('concern') : '') ?></textarea>
                    <?= $mine ? '<p class="field-error">' . e(error_for('concern')) . '</p>' : '' ?>
                </div>
                <button class="btn btn--sm btn--primary" type="submit">Send</button>
            </form>
        </details>
    <?php else: ?>
        <p><strong>You asked:</strong> <span class="pre-line"><?= e($concern['message']) ?></span></p>
        <p><?php if ($concern['response']): ?><strong>Our answer:</strong> <span class="pre-line"><?= e($concern['response']) ?></span><?php else: ?><span class="muted">We are looking into it and will answer you here and by email.</span><?php endif; ?></p>
        <?php if ($concern['status'] === 'answered'): ?>
            <form class="button-row" method="post" action="/account/bookings/<?= e($b['id']) ?>/concern/outcome">
                <?= csrf_field() ?>
                <button class="btn btn--sm btn--primary" name="outcome" value="resolved" type="submit">I accept this</button>
                <button class="btn btn--sm btn--ghost" name="outcome" value="disputed" type="submit">I don’t accept this</button>
            </form>
        <?php elseif ($concern['status'] === 'resolved'): ?>
            <p class="muted">You accepted this answer.</p>
        <?php endif; ?>
    <?php endif; ?>
    <p class="hint"><?php if (($concern['status'] ?? '') === 'disputed'): ?><strong>You told us you don’t accept this answer.</strong>
        You can ask for mediation or take legal action. <a href="/account/data/export">Download your data</a> to keep a record of the booking, the reason and our answer. <?php endif; ?><a href="/terms#delays">Your rights when a job is late</a></p>
</div>
