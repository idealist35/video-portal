<?php
$formError = takeFormError();
$errorAttrs = $formError === null ? '' : ' aria-invalid="true" aria-describedby="form-error"';
?>
<div class="auth-container">
    <div class="auth-card">
    <?php if (!REGISTRATION_OPEN): ?>
        <h1 class="auth-title"><?= te('auth.registration_closed_title') ?></h1>
        <p class="auth-subtitle"><?= te('auth.registration_closed_body') ?></p>

        <a href="<?= passwordLoginPath() ?>" class="btn btn-primary btn-block"><?= te('auth.sign_in') ?></a>

        <p class="auth-footer">
            <a href="/" class="link-muted"><?= te('auth.back_to_home') ?></a>
        </p>
    <?php else: ?>
        <h1 class="auth-title"><?= te('auth.register_title') ?></h1>
        <p class="auth-subtitle"><?= te('auth.register_subtitle') ?></p>

        <form method="POST" action="/register">
            <?= $csrf ?>

            <div class="form-group">
                <label for="email"><?= te('auth.email') ?></label>
                <input type="email" id="email" name="email" required autofocus
                       placeholder="<?= te('auth.email_placeholder') ?>" class="form-input"<?= $errorAttrs ?>>
            </div>

            <div class="form-group">
                <label for="password"><?= te('auth.password') ?></label>
                <input type="password" id="password" name="password" required
                       minlength="6" placeholder="<?= te('auth.min_chars') ?>" class="form-input"<?= $errorAttrs ?>>
            </div>

            <div class="form-group">
                <label for="password_confirm"><?= te('auth.confirm_password') ?></label>
                <input type="password" id="password_confirm" name="password_confirm" required
                       minlength="6" placeholder="<?= te('auth.repeat_password') ?>" class="form-input"<?= $errorAttrs ?>>
                <?php require __DIR__ . '/partials/form-error.php'; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?= te('auth.create_account') ?></button>
        </form>

        <p class="auth-footer">
            <?= te('auth.have_account') ?> <a href="<?= passwordLoginPath() ?>" class="link-accent"><?= te('auth.sign_in') ?></a>
        </p>
    <?php endif; ?>
    </div>
</div>
