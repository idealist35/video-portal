<?php if ($blPopup === 'login_success'): ?>
    <div class="bl-toast" role="status" aria-live="polite" data-bl-popup="login_success">
        <svg class="bl-toast__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 12.5 3.2 3.2L17 9" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span><?= te('bl.login_success') ?></span>
        <span class="bl-toast__progress" aria-hidden="true"></span>
    </div>
<?php elseif ($blPopup === 'not_subscribed'): ?>
    <dialog class="bl-popup bl-popup--auto" open data-bl-popup="not_subscribed" aria-labelledby="bl-popup-title">
        <span class="bl-popup__icon bl-popup__icon--info" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 11v5.2M12 7.8v.1" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></span>
        <p class="bl-popup__text" id="bl-popup-title"><?= te('bl.not_subscribed_title') ?></p>
        <p><?= te('bl.not_subscribed_body') ?></p>
        <span class="bl-popup__progress" aria-hidden="true"></span>
    </dialog>
<?php elseif ($blPopup === 'unsubscribed'): ?>
    <dialog class="bl-popup" open data-bl-popup="unsubscribed" aria-labelledby="bl-popup-title">
        <p class="bl-popup__text" id="bl-popup-title"><?= te('bl.unsubscribed') ?></p>
        <div class="bl-actions bl-actions--pair">
            <a href="/" class="btn btn-outline"><?= te('bl.back_home') ?></a>
            <form method="dialog"><button class="btn btn-primary"><?= te('bl.ok') ?></button></form>
        </div>
    </dialog>
<?php else: ?>
    <dialog class="bl-popup" open data-bl-popup="<?= htmlspecialchars($blPopup) ?>" aria-labelledby="bl-popup-title">
        <span class="bl-popup__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 8.5v5M12 16.6v.1" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><path d="M10.3 3.9 2.6 17.5A2 2 0 0 0 4.3 20.5h15.4a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></span>
        <p class="bl-popup__text" id="bl-popup-title"><?= te('bl.' . $blPopup) ?></p>
        <form method="dialog" class="bl-actions"><button class="btn btn-primary btn-block"><?= te('bl.ok') ?></button></form>
    </dialog>
<?php endif; ?>
