<div class="auth-container">
    <div class="auth-card">
        <?php require __DIR__ . '/partials/bl-plan.php'; ?>

        <?php if (empty($blacklisted)): ?>
        <form method="POST" action="<?= htmlspecialchars(withNext('/subscribe/otp', $next ?? null)) ?>">
            <?= $csrf ?>
            <div class="form-group">
                <label for="otp"><?= te('bl.enter_otp') ?></label>
                <input type="text" id="otp" name="otp" required data-bl-autofocus inputmode="numeric" autocomplete="one-time-code"
                       maxlength="8" placeholder="<?= te('bl.enter_otp') ?>" class="form-input bl-otp-input">
                <p class="bl-timer bl-field-hint" data-bl-otp-seconds="<?= (int) $secondsLeft ?>">
                    <span data-bl-timer-text<?= $secondsLeft === 0 ? ' hidden' : '' ?>><?= te('bl.otp_timer') ?> <time data-bl-countdown><?= sprintf('%d:%02d', intdiv($secondsLeft, 60), $secondsLeft % 60) ?></time></span>
                </p>
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?= te('bl.continue') ?></button>
        </form>

        <form method="POST" action="<?= htmlspecialchars(withNext('/subscribe', $next ?? null)) ?>" class="bl-resend" data-bl-resend<?= $secondsLeft > 0 ? ' hidden' : '' ?>>
            <?= $csrf ?>
            <button type="submit" class="link-accent bl-link-button"><?= te('bl.resend') ?></button>
        </form>
        <?php endif; ?>

        <p class="auth-footer"><?= te('bl.customer_support') ?>: <a href="mailto:<?= htmlspecialchars(BL_CARE_EMAIL) ?>" class="link-accent"><?= htmlspecialchars(BL_CARE_EMAIL) ?></a></p>
    </div>
</div>
