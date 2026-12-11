<?php
$active = blHasLiveSubscription($subscriber);
$status = $active ? 'active' : 'inactive';
?>
<div class="auth-container">
    <div class="auth-card" data-bl-status="<?= $status ?>">
        <h1 class="auth-title"><?= te('bl.profile_title') ?></h1>
        <?php if ($active): ?>
            <p class="auth-subtitle"><?= te('bl.profile_intro') ?></p>
        <?php endif; ?>

        <dl class="bl-facts">
            <dt><?= te('bl.status') ?></dt>
            <dd><span class="bl-status bl-status--<?= $status ?>"><?= te('bl.status_' . $status) ?></span></dd>
            <dt><?= te('bl.msisdn') ?></dt>
            <dd><?= htmlspecialchars((string) $subscriber['phone']) ?></dd>
            <dt><?= te('bl.plan') ?></dt>
            <dd><?= htmlspecialchars((string) ($subscriber['subscription_plan'] ?? BL_PLAN_NAME)) ?><br><?= te('bl.plan_label', ['price' => BL_PLAN_PRICE]) ?></dd>
            <dt><?= te('bl.activation_date') ?></dt>
            <dd><?= htmlspecialchars(blBdTime($subscriber['subscription_started_at'] ?? null)) ?></dd>
            <dt><?= te($active ? 'bl.next_renewal' : 'bl.expiration') ?></dt>
            <dd><?= htmlspecialchars(blBdTime($subscriber['subscription_until'] ?? null)) ?></dd>
        </dl>

        <div class="bl-actions">
            <?php if ($active): ?>
                <a href="/account/unsubscribe" class="btn btn-block bl-btn-danger"><?= te('bl.unsubscribe') ?></a>
            <?php else: ?>
                <a href="/subscribe" class="btn btn-primary btn-block"><?= te('bl.subscribe_title') ?></a>
            <?php endif; ?>
            <a href="<?= htmlspecialchars(blUrlWithConfirm('logout')) ?>" class="btn btn-outline btn-block"><?= te('bl.logout') ?></a>
        </div>

        <?php require __DIR__ . '/partials/bl-care.php'; ?>
    </div>
</div>

<?php if (!empty($confirmUnsubscribe)): ?>
    <dialog class="bl-popup" open data-bl-popup="confirm_unsubscribe" aria-labelledby="bl-confirm-title">
        <p class="bl-popup__text" id="bl-confirm-title"><?= te('bl.confirm_unsubscribe') ?></p>
        <div class="bl-actions bl-actions--pair">
            <form method="POST" action="/account/unsubscribe">
                <?= $csrf ?>
                <button type="submit" class="btn btn-outline"><?= te('bl.yes_cancel') ?></button>
            </form>
            <a href="/account" class="btn btn-primary"><?= te('bl.no') ?></a>
        </div>
    </dialog>
<?php endif; ?>
