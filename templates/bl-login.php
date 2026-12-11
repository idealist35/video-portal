<?php $formError = takeFormError(); ?>
<div class="auth-container">
    <div class="auth-card">
        <h1 class="auth-title"><?= te('bl.login_title') ?></h1>

        <?php if (empty($blockRef)): ?>
            <form method="POST" action="/login" data-bl-login>
                <?= $csrf ?>
                <?php if (!empty($next)): ?>
                    <input type="hidden" name="next" value="<?= htmlspecialchars((string) $next) ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="phone"><?= te('bl.login_label') ?></label>
                    <input type="tel" id="phone" name="phone" required data-bl-autofocus
                           inputmode="tel" autocomplete="tel"
                           placeholder="<?= te('bl.mobile_placeholder') ?>"
                           <?php if ($formError !== null): ?>
                           value="<?= htmlspecialchars($formError['typed']['phone'] ?? '') ?>" aria-invalid="true" aria-describedby="phone-error"
                           <?php else: ?>
                           aria-describedby="phone-hint"
                           <?php endif; ?>
                           class="form-input">
                    <?php if ($formError !== null): ?>
                        <p id="phone-error" class="bl-field-error" role="alert"><?= te($formError['key'], ['prefixes' => blPrefixText()]) ?></p>
                    <?php else: ?>
                        <p id="phone-hint" class="bl-field-hint"><?= te('bl.login_hint', ['prefixes' => blPrefixText()]) ?></p>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary btn-block"><?= te('bl.continue') ?></button>
            </form>

            <?php if (PASSWORD_LOGIN): ?>
                <p class="auth-footer">
                    <a href="<?= htmlspecialchars(withNext('/login/password', $next ?? null)) ?>" class="link-accent" data-bl-switch="password"><?= te('bl.use_password') ?></a>
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($blockRef)): ?>
    <dialog class="bl-popup" open data-bl-popup="blocked" aria-labelledby="bl-blocked-title">
        <span class="bl-popup__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 8.5v5M12 16.6v.1" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><path d="M10.3 3.9 2.6 17.5A2 2 0 0 0 4.3 20.5h15.4a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></span>
        <p class="bl-popup__text" id="bl-blocked-title"><?= te('bl.blocked_body') ?></p>
        <p><a href="mailto:<?= htmlspecialchars(BL_SUPPORT_EMAIL) ?>" class="link-accent"><?= htmlspecialchars(BL_SUPPORT_EMAIL) ?></a></p>
        <p class="bl-popup__ref"><?= te('bl.blocked_ref', ['ref' => (string) $blockRef]) ?></p>
    </dialog>
<?php endif; ?>
