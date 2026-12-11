<?php
/**
 * Streaming-style episode tile.
 *
 * Expected variables:
 * - $episode: curated episode metadata.
 * - $episodeCardLoading: optional image loading strategy ("lazy" by default).
 */
$episodeCardLoading = $episodeCardLoading ?? 'lazy';
$episodeNumber = (int) ($episode['number'] ?? 0);
$seasonNumber = (int) ($episode['season'] ?? 0);
$seasonEpisode = (int) ($episode['season_episode'] ?? 0);
$episodeUnlocked = canWatchStoryEpisode($episode, $user ?? null);
$watchUrl = storyEpisodeLink($episode, $user ?? null);
$poster = (string) ($episode['poster'] ?? '');
$durationLabel = !empty($episode['duration'])
    ? gmdate(((int) $episode['duration']) >= 3600 ? 'H:i:s' : 'i:s', (int) $episode['duration'])
    : t('common.hd');
?>
<article class="stream-card<?= $episodeUnlocked ? '' : ' stream-card--locked' ?>"
         data-episode-card
         data-episode="<?= $episodeNumber ?>"
         data-season="<?= $seasonNumber ?>">
    <a class="stream-card__screen"
       href="<?= htmlspecialchars($watchUrl) ?>"
       aria-label="<?= htmlspecialchars(t($episodeUnlocked ? 'card.watch_aria' : blLockedKey('card.locked_aria', $user ?? null), [
           'season' => $seasonNumber,
           'episode' => $seasonEpisode,
           'title' => (string) $episode['title'],
       ])) ?>">
        <?php if ($poster !== ''): ?>
            <img <?= posterImageAttributes($poster, '(max-width: 640px) 92vw, (max-width: 1100px) 45vw, 320px') ?>
                 alt=""
                 width="1280"
                 height="720"
                 loading="<?= htmlspecialchars($episodeCardLoading) ?>"
                 decoding="async">
        <?php else: ?>
            <span class="stream-card__fallback" aria-hidden="true"></span>
        <?php endif; ?>
        <span class="stream-card__wash" aria-hidden="true"></span>
        <span class="stream-card__flag">S<?= $seasonNumber ?> · E<?= $seasonEpisode ?></span>
        <span class="stream-card__quality"><?= htmlspecialchars($durationLabel) ?></span>
        <?php if ($episodeUnlocked): ?>
            <span class="stream-card__play" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="m9 7 8 5-8 5V7Z" fill="currentColor"/></svg>
            </span>
        <?php else: ?>
            <span class="stream-card__play stream-card__play--locked" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M8 10V7.5a4 4 0 0 1 8 0V10m-9 0h10a1 1 0 0 1 1 1v6.5a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 6 17.5V11a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span class="stream-card__lock"><?= te(blLockedKey('card.locked', $user ?? null)) ?></span>
        <?php endif; ?>
        <span class="stream-card__watched" data-watched-indicator>
            <svg viewBox="0 0 24 24"><path d="m6 12.5 3.4 3.4L18 7.8" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <?= te('card.watched') ?>
        </span>
    </a>
    <div class="stream-card__body">
        <p class="stream-card__kicker"><?= htmlspecialchars(t('card.kicker', [
            'episode' => $seasonEpisode,
            'place' => (string) ($episode['place'] ?? t('card.now_streaming')),
        ])) ?></p>
        <h3><a href="<?= htmlspecialchars($watchUrl) ?>"><?= htmlspecialchars($episode['short_title'] ?? $episode['title']) ?></a></h3>
        <?php if (!$episodeUnlocked): ?>
            <p class="stream-card__gate"><?= te(blLockedKey('card.locked_note', $user ?? null)) ?></p>
        <?php endif; ?>
        <?php if (!empty($episode['description'])): ?>
            <p class="stream-card__description"><?= htmlspecialchars($episode['description']) ?></p>
        <?php endif; ?>
        <div class="stream-card__meta">
            <span><?= htmlspecialchars((string) ($episode['language'] ?? t('common.original_audio'))) ?></span>
            <span><?= htmlspecialchars($episode['character'] ?? t('common.all_ages')) ?></span>
        </div>
    </div>
</article>
