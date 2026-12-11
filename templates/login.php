<?php
$formError = takeFormError();
$errorAttrs = $formError === null ? '' : ' aria-invalid="true" aria-describedby="form-error"';
?>
<div class="auth-container">
    <div class="auth-card">
        <h1 class="auth-title"><?= te('auth.login_title') ?></h1>
        <p class="auth-subtitle"><?= te('auth.login_subtitle') ?></p>

        <form method="POST" action="<?= passwordLoginPath() ?>">
            <?= $csrf ?>
            <?php if (!empty($next)): ?>
                <input type="hidden" name="next" value="<?= htmlspecialchars((string) $next) ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="phone"><?= te('auth.mobile_number') ?></label>
                <input type="tel" id="phone" name="phone" required autofocus
                       inputmode="tel" autocomplete="tel"
                       placeholder="<?= te('auth.mobile_placeholder') ?>" class="form-input"<?= $errorAttrs ?>
                       value="<?= htmlspecialchars($formError['typed']['phone'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="password"><?= te('auth.password') ?></label>
                <input type="password" id="password" name="password" required
                       placeholder="<?= te('auth.password_holder') ?>" class="form-input"<?= $errorAttrs ?>>
                <?php require __DIR__ . '/partials/form-error.php'; ?>
            </div>

            <div class="form-row">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember" value="1">
                    <span><?= te('auth.remember') ?></span>
                </label>
                <a href="/forgot-password" class="link-muted"><?= te('auth.forgot_link') ?></a>
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?= te('auth.sign_in') ?></button>
        </form>

        <?php if (BL_LOGIN): ?>
            <p class="auth-footer">
                <a href="<?= htmlspecialchars(withNext('/login', $next ?? null)) ?>"
                   class="link-accent" data-bl-switch="mobile"><?= te('bl.use_mobile') ?></a>
            </p>
        <?php endif; ?>

        <p class="auth-footer">
            <?php if (REGISTRATION_OPEN): ?>
                <?= te('auth.no_account') ?> <a href="/register" class="link-accent"><?= te('auth.sign_up') ?></a>
            <?php else: ?>
                <?= te('auth.access_by_invite') ?>
            <?php endif; ?>
        </p>
    </div>
</div>
