<div class="auth-container">
    <div class="auth-card">
        <?php require __DIR__ . '/partials/bl-plan.php'; ?>

        <div class="form-group">
            <label for="bl-msisdn"><?= te('bl.pay_number_label') ?></label>
            <output id="bl-msisdn" class="form-input bl-msisdn" data-bl-msisdn="<?= htmlspecialchars((string) $msisdn) ?>"><?= htmlspecialchars('0' . substr((string) $msisdn, 3)) ?></output>
        </div>

        <?php if (!empty($canPay)): ?>
            <form method="POST" action="<?= htmlspecialchars(withNext('/subscribe', $next ?? null)) ?>" data-bl-continue>
                <?= $csrf ?>
                <button type="submit" class="btn btn-primary btn-block"><?= te('bl.continue') ?></button>
            </form>
        <?php else: ?>
            <p class="auth-subtitle"><?= te('bl.payment_pending') ?></p>
        <?php endif; ?>

        <?php require __DIR__ . '/partials/bl-care.php'; ?>
    </div>
</div>
