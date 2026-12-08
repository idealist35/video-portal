<?php
/**
 * Language-specific media availability for curated story episodes.
 *
 * English remains at the original `stories/...` keys. Localized editions use
 * `stories/<locale>/...`, which keeps every language additive and makes an
 * unavailable translation fall back to the established English object.
 */

/**
 * Episodes that have a finished localized video in R2.
 *
 * @return array<string, array<string, array<int, int>>>
 */
function localizedStoryMediaRegistry(): array
{
    static $registry = null;
    if ($registry !== null) {
        return $registry;
    }

    return $registry = [
        'fr' => [
            'city-on-wheels' => range(1, 40),
            'star-workshop' => range(1, 40),
            'push-questions' => range(1, 40),
            'robot-family' => range(1, 40),
            'oasis' => range(1, 40),
        ],
        'ar' => [
            'city-on-wheels' => range(1, 40),
            'star-workshop' => range(1, 40),
            'push-questions' => range(1, 40),
            'robot-family' => range(1, 40),
            'oasis' => range(1, 40),
        ],
    ];
}

/**
 * Locale requested by the current page, or English in non-web tooling.
 */
function requestedStoryMediaLocale(): string
{
    if (function_exists('currentLocale')) {
        return currentLocale();
    }

    return defined('DEFAULT_LOCALE') ? (string) DEFAULT_LOCALE : 'en';
}

/**
 * @param array<string, mixed> $episode
 */
function storyEpisodeHasLocalizedMedia(array $episode, string $locale): bool
{
    $world = (string) ($episode['world_slug'] ?? '');
    $number = (int) ($episode['number'] ?? 0);
    $available = localizedStoryMediaRegistry()[$locale][$world] ?? [];

    return $locale !== 'en' && in_array($number, $available, true);
}

/**
 * Resolve the object key for a requested locale, falling back to English.
 *
 * @param array<string, mixed> $episode
 */
function storyEpisodeR2KeyForLocale(array $episode, string $locale): string
{
    $englishKey = (string) ($episode['r2_key'] ?? '');
    if ($englishKey === '' || !storyEpisodeHasLocalizedMedia($episode, $locale)) {
        return $englishKey;
    }

    if (!str_starts_with($englishKey, 'stories/')) {
        return $englishKey;
    }

    return 'stories/' . $locale . '/' . substr($englishKey, strlen('stories/'));
}

/**
 * The soundtrack locale the visitor will actually receive.
 *
 * @param array<string, mixed> $episode
 */
function storyEpisodePlaybackLocale(array $episode, ?string $requestedLocale = null): string
{
    $requestedLocale ??= requestedStoryMediaLocale();

    return storyEpisodeHasLocalizedMedia($episode, $requestedLocale)
        ? $requestedLocale
        : 'en';
}
