<dialog class="bl-popup" open data-bl-popup="confirm_logout" aria-labelledby="bl-logout-title">
    <p class="bl-popup__text" id="bl-logout-title"><?= te('bl.confirm_logout') ?></p>
    <div class="bl-actions bl-actions--pair">
        <a href="<?= htmlspecialchars(blUrlWithConfirm(null)) ?>" class="btn btn-outline"><?= te('bl.no') ?></a>
        <form method="POST" action="/logout">
            <?= csrfField() ?>
            <button type="submit" class="btn btn-primary"><?= te('bl.yes') ?></button>
        </form>
    </div>
</dialog>
