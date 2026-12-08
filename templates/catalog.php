<?php
$firstEpisode = $episodes[0] ?? null;
$seasons = $seasons ?? getRobotSeasons();
$openingEpisodes = array_slice($episodes, 0, 4);
$totalEpisodes = count($episodes);
$totalSeasons = count($seasons);

// The continue banner reads watch progress in the browser and prints the next
// episode's name. Without a manifest here, streaming.js would fall back to the
// English titles compiled into it, so the home page ships its own.
$storyManifestJson = storyManifestAttribute($episodes, $user ?? null);
$heroEpisode = $firstEpisode;
$heroEpisodeUrl = $heroEpisode ? storyEpisodeLink($heroEpisode, $user ?? null) : '/login';

// The soundtrack this visitor actually hears: French and Arabic have their own
// dub, everyone else gets the English master. The hero and the proof strip used
// to state a fixed language and went wrong the day the dubs landed, while the
// episode cards right beneath them were already correct — so all three now read
// the field the player resolves from the dub registry.
$soundtrackLabel = (string) ($firstEpisode['language'] ?? t('common.english_audio'));
$soundtrackCode = strtoupper($firstEpisode ? storyEpisodePlaybackLocale($firstEpisode) : 'en');

// The finished series other than the one in the hero. They share a single row
// of cards: a full-bleed banner each turned four near-identical blocks into the
// longest stretch of the page.
$otherSeries = array_values(array_filter(
    $featuredWorlds ?? [],
    static fn (array $featured): bool => !empty($featured['world']) && !empty($featured['episodes'])
));

// The closing note only promises more when something is actually in production.
// It deliberately names nothing: the worlds behind this flag are working titles,
// not announcements.
$hasUpcoming = (bool) array_filter(
    $worlds ?? [],
    static fn (array $world): bool => ($world['status'] ?? '') === 'upcoming'
);

// With sign-up closed, accounts are handed out by hand, so the note has to point
// at the login it can actually deliver rather than at a form that would only
// tell the visitor to come back later.
$canSelfRegister = REGISTRATION_OPEN;
$subscribeCopyKey = ($user ?? null)
    ? 'home.subscribe_member'
    : ($canSelfRegister ? 'home.subscribe_guest' : 'home.subscribe_closed');
?>

<?php if (!empty($error)): ?>
    <div class="page-notice page-notice--error section-shell">
        <strong><?= te('common.playback_notice') ?></strong>
        <p><?= htmlspecialchars($error) ?></p>
    </div>
<?php endif; ?>

<?php if ($firstEpisode): ?>
<section class="stream-hero section-shell" aria-labelledby="hero-title">
    <img class="stream-hero__art"
         <?= posterImageAttributes('/assets/images/episodes/robot-family/episode-11-counting-everybody.jpg', '100vw') ?>
         alt=""
         width="1280"
         height="720"
         fetchpriority="high"
         decoding="async">
    <div class="stream-hero__shade" aria-hidden="true"></div>

    <div class="stream-hero__topline">
        <span class="original-label">
            <img src="/assets/images/brand/hikaya-watch-mark.svg" alt="" width="24" height="24">
            <?= te('brand.original') ?>
        </span>
        <span class="quality-label"><?= te('common.hd') ?></span>
    </div>

    <div class="stream-hero__content">
        <p class="live-kicker live-kicker--badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/><circle cx="15.5" cy="15.2" r="1.7" fill="currentColor" stroke="none"/></svg> <?= te('common.new_every_friday') ?></p>
        <h1 id="hero-title"><?= te('home.hero_title_line_1') ?><br><?= te('home.hero_title_line_2') ?></h1>
        <div class="title-meta" aria-label="<?= te('home.series_details_aria') ?>">
            <span class="match-label"><?= te('common.new') ?></span>
            <span><?= htmlspecialchars(tn('plural.seasons', $totalSeasons)) ?></span>
            <span><?= htmlspecialchars(tn('plural.episodes', $totalEpisodes)) ?></span>
            <span class="age-label"><?= te('common.age_all') ?></span>
            <span><?= htmlspecialchars($soundtrackLabel) ?></span>
        </div>
        <p class="stream-hero__description"><?= te('home.hero_description') ?></p>
        <div class="stream-hero__actions">
            <a class="button button--primary button--large" href="<?= htmlspecialchars($heroEpisodeUrl) ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 7 8 5-8 5V7Z" fill="currentColor"/></svg>
                <?= te('home.watch_episode_one') ?>
            </a>
            <a class="button button--glass button--large" href="/world/robot-family#episodes">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 7h12M6 12h12M6 17h8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <?= te('home.browse_episodes') ?>
            </a>
        </div>
    </div>

    <a class="hero-play" href="<?= htmlspecialchars($heroEpisodeUrl) ?>" aria-label="<?= htmlspecialchars(t('home.play_aria', ['title' => $firstEpisode['title']])) ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 7 8 5-8 5V7Z" fill="currentColor"/></svg>
    </a>

</section>
<?php endif; ?>

<section class="streaming-proof" aria-label="<?= te('home.proof_aria') ?>">
    <div class="section-shell streaming-proof__inner">
        <span><b class="streaming-proof__dot"></b> <?= te('common.on_demand') ?></span>
        <span><strong><?= $totalEpisodes ?></strong> <?= htmlspecialchars(tn('plural.full_episodes_label', $totalEpisodes)) ?></span>
        <span><strong><?= $totalSeasons ?></strong> <?= htmlspecialchars(tn('plural.seasons_label', $totalSeasons)) ?></span>
        <span><strong><?= te('home.proof_hd') ?></strong> <?= te('home.proof_hd_label') ?></span>
        <span><strong><?= htmlspecialchars($soundtrackCode) ?></strong> <?= htmlspecialchars($soundtrackLabel) ?></span>
    </div>
</section>

<?php if ($openingEpisodes): ?>
<section class="content-section section-shell" aria-labelledby="start-watching-title">
    <div class="section-heading">
        <div>
            <p class="section-kicker"><?= te('home.start_here') ?></p>
            <h2 id="start-watching-title"><?= te('home.watch_from_one') ?></h2>
        </div>
        <a class="section-link" href="/world/robot-family#episodes"><?= te('home.view_all_episodes', ['count' => $totalEpisodes]) ?>
            <svg class="icon-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
    </div>
    <div class="episode-grid episode-grid--four">
        <?php foreach ($openingEpisodes as $index => $episode): ?>
            <?php $episodeCardLoading = $index < 2 ? 'eager' : 'lazy'; ?>
            <?php require TEMPLATES_PATH . '/partials/stream_episode_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="continue-banner section-shell"
         aria-labelledby="continue-title"
         data-story-world="robot-family"
         data-story-manifest="<?= $storyManifestJson ?>">
    <div class="continue-banner__visual">
        <img <?= posterImageAttributes('/assets/images/episodes/robot-family/episode-01-lost-smartphone.jpg', '(max-width: 900px) 100vw, 700px') ?> alt="" width="1280" height="720" loading="lazy" decoding="async">
        <span class="continue-banner__play" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="m9 7 8 5-8 5V7Z" fill="currentColor"/></svg>
        </span>
    </div>
    <div class="continue-banner__content">
        <p class="section-kicker"><?= te('home.continue_kicker') ?></p>
        <h2 id="continue-title"><?= te('home.continue_title') ?></h2>
        <p><?= te('home.continue_copy') ?></p>
        <div class="watch-progress">
            <div><span><?= te('home.your_progress') ?></span><strong data-progress-label><?= te('common.progress', ['watched' => 0, 'total' => $totalEpisodes]) ?></strong></div>
            <span class="watch-progress__track"><i data-progress-bar style="width:0%"></i></span>
        </div>
        <a class="button button--primary" data-continue-link href="<?= htmlspecialchars($heroEpisodeUrl) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 7 8 5-8 5V7Z" fill="currentColor"/></svg>
            <span data-continue-copy><?= te('home.start_watching') ?></span>
        </a>
    </div>
</section>

<?php if ($otherSeries): ?>
<section class="content-section section-shell" aria-labelledby="more-series-title">
    <div class="section-heading">
        <div>
            <p class="section-kicker"><?= te('home.more_series_kicker') ?></p>
            <h2 id="more-series-title"><?= te('home.more_series_title') ?></h2>
        </div>
        <p class="section-heading__note"><?= te('home.more_series_note') ?></p>
    </div>
    <div class="series-tile-grid">
        <?php foreach ($otherSeries as $featured): ?>
        <?php
        $featuredWorld = $featured['world'];
        $featuredCount = count($featured['episodes']);
        ?>
        <a class="series-tile" href="/world/<?= htmlspecialchars((string) $featuredWorld['slug']) ?>">
            <div class="series-tile__screen">
                <img <?= posterImageAttributes((string) $featuredWorld['image'], '(max-width: 560px) 100vw, (max-width: 1100px) 50vw, 300px') ?> alt="" width="1280" height="720" loading="lazy" decoding="async">
                <span class="series-tile__wash" aria-hidden="true"></span>
                <span class="series-tile__badge"><?= htmlspecialchars(tn('plural.episodes', $featuredCount)) ?></span>
            </div>
            <div class="series-tile__body">
                <span class="series-tile__eyebrow"><?= te('common.new_every_friday') ?></span>
                <h3><?= htmlspecialchars((string) $featuredWorld['title']) ?></h3>
                <span class="series-tile__copy"><?= htmlspecialchars((string) $featuredWorld['description']) ?></span>
                <span class="series-tile__link"><?= te('home.explore_series') ?>
                    <svg class="icon-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="watch-cta section-shell">
    <img <?= posterImageAttributes('/assets/images/episodes/robot-family/episode-20-grandmas-day.jpg', '100vw') ?> alt="" width="1280" height="720" loading="lazy" decoding="async">
    <div class="watch-cta__shade" aria-hidden="true"></div>
    <div class="watch-cta__content">
        <span><?= te('common.new_every_friday') ?></span>
        <h2><?= te('home.cta_line_1', ['count' => $totalEpisodes]) ?><br><?= te('home.cta_line_2') ?></h2>
        <a class="button button--primary button--large" href="/world/robot-family">
            <?= te('home.open_series') ?>
            <svg class="icon-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </a>
    </div>
    <div class="watch-cta__status"><span></span> <?= te('home.ready_to_stream') ?></div>
</section>

<?php if ($hasUpcoming): ?>
<section class="coming-teaser section-shell" id="coming-soon" aria-labelledby="coming-soon-title">
    <span class="coming-teaser__mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 8.5a6 6 0 1 0-12 0c0 5-2 6.5-2 6.5h16s-2-1.5-2-6.5Z"/>
            <path d="M10.3 19a2 2 0 0 0 3.4 0"/>
        </svg>
    </span>
    <div class="coming-teaser__copy">
        <p class="section-kicker section-kicker--aqua"><?= te('world.coming_soon') ?></p>
        <h2 id="coming-soon-title"><?= te('home.coming_soon_title') ?></h2>
        <p><?= te($subscribeCopyKey) ?></p>
    </div>
    <?php if ($user ?? null): ?>
        <span class="coming-teaser__done">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <?= te('home.subscribe_member_badge') ?>
        </span>
    <?php elseif ($canSelfRegister): ?>
        <span class="coming-teaser__actions">
            <a class="button button--primary button--large" href="/register"><?= te('home.subscribe_cta') ?></a>
        </span>
    <?php else: ?>
        <span class="coming-teaser__actions">
            <a class="button button--primary button--large" href="/login"><?= te('header.log_in') ?></a>
        </span>
    <?php endif; ?>
</section>
<?php endif; ?>
