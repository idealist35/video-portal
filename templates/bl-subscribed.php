<div class="auth-container">
    <div class="auth-card">
        <h1 class="auth-title"><?= te('bl.subscribed') ?></h1>
        <p class="auth-subtitle"><?= htmlspecialchars(BL_PLAN_NAME) ?> · <?= te('bl.plan_label', ['price' => BL_PLAN_PRICE]) ?></p>
        <a href="<?= htmlspecialchars((string) $next) ?>" class="btn btn-primary btn-block" data-bl-play-now><?= te('bl.play_now') ?></a>
    </div>
</div>
