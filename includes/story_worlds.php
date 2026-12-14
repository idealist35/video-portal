<?php
require_once __DIR__ . '/story_media.php';

/**
 * Curated story-world data for the child-facing portal.
 *
 * Content lives outside the web root while it is being generated. Only the
 * explicitly listed, finished episodes can be streamed by the local portal.
 *
 * The arrays below are the English source of truth. Every getter hands its
 * result through the localize* helpers as the last step, so translations land
 * only on presentation fields and never on the slugs, posters, file names or R2
 * keys that the getters derive from the English titles further up.
 */

/**
 * Translation table for the current locale, empty on the source language.
 *
 * @return array<string, mixed>
 */
function storyContentTranslations(): array
{
    static $translations = null;
    if ($translations !== null) {
        return $translations;
    }

    $locale = function_exists('currentLocale') ? currentLocale() : DEFAULT_LOCALE;
    if ($locale === DEFAULT_LOCALE) {
        return $translations = [];
    }

    $file = BASE_PATH . '/includes/lang/content_' . $locale . '.php';

    return $translations = is_file($file) ? (array) require $file : [];
}

/**
 * Overlay translated fields onto records keyed by slug.
 *
 * Untranslated records keep their English text rather than disappearing, so a
 * newly added episode is readable the moment it ships, translated or not.
 *
 * @param array<int, array<string, mixed>> $records
 * @param array<string, array<string, string>> $overrides
 * @return array<int, array<string, mixed>>
 */
function applyTranslationsBySlug(array $records, array $overrides): array
{
    if (empty($overrides)) {
        return $records;
    }

    foreach ($records as &$record) {
        foreach ($overrides[(string) ($record['slug'] ?? '')] ?? [] as $field => $value) {
            $record[$field] = $value;
        }
    }
    unset($record);

    return $records;
}

/**
 * @param array<int, array<string, mixed>> $episodes
 * @return array<int, array<string, mixed>>
 */
function localizeEpisodes(array $episodes, string $worldSlug): array
{
    $translations = storyContentTranslations();
    if (empty($translations)) {
        return $episodes;
    }

    $episodes = applyTranslationsBySlug($episodes, (array) ($translations['episodes'] ?? []));

    $category = $translations['categories'][$worldSlug] ?? null;
    $language = $translations['language_label'] ?? null;
    $localizedLanguage = $translations['localized_language_label'] ?? null;
    $locale = requestedStoryMediaLocale();
    if ($category === null && $language === null && $localizedLanguage === null) {
        return $episodes;
    }

    foreach ($episodes as &$episode) {
        if ($category !== null) {
            $episode['category'] = $category;
        }
        if ($localizedLanguage !== null && storyEpisodeHasLocalizedMedia($episode, $locale)) {
            $episode['language'] = $localizedLanguage;
        } elseif ($language !== null) {
            $episode['language'] = $language;
        }
    }
    unset($episode);

    return $episodes;
}

/**
 * @param array<string, array<string, mixed>> $worlds
 * @return array<string, array<string, mixed>>
 */
function localizeWorlds(array $worlds): array
{
    $overrides = (array) (storyContentTranslations()['worlds'] ?? []);
    if (empty($overrides)) {
        return $worlds;
    }

    foreach ($worlds as $slug => &$world) {
        foreach ($overrides[$slug] ?? [] as $field => $value) {
            $world[$field] = $value;
        }
    }
    unset($world);

    return $worlds;
}

/**
 * @param array<int, array<string, mixed>> $seasons
 * @return array<int, array<string, mixed>>
 */
function localizeSeasons(array $seasons, string $worldSlug): array
{
    $overrides = (array) (storyContentTranslations()['seasons'][$worldSlug] ?? []);
    if (empty($overrides)) {
        return $seasons;
    }

    foreach ($seasons as $number => &$season) {
        foreach ($overrides[$number] ?? [] as $field => $value) {
            $season[$field] = $value;
        }
    }
    unset($season);

    return $seasons;
}

/**
 * @param array<int, array<string, mixed>> $characters
 * @return array<int, array<string, mixed>>
 */
function localizeCharacters(array $characters): array
{
    return applyTranslationsBySlug($characters, (array) (storyContentTranslations()['characters'] ?? []));
}

/**
 * @return array<string, array<string, mixed>>
 */
function getStoryWorlds(): array
{
    static $worlds = null;
    if ($worlds !== null) {
        return $worlds;
    }

    $worlds = [
        'robot-family' => [
            'slug' => 'robot-family',
            'eyebrow' => 'New episode every Friday',
            'icon' => 'robot',
            'title' => 'The Robot Family',
            'short_title' => 'Robot Family',
            'description' => 'Robik, Mama, Papa, the grandparents, baby Knopik and robot dog Bolt turn one small household puzzle into a very big family investigation.',
            'ritual' => 'Bright family mysteries',
            'status' => 'available',
            'image' => '/assets/images/episodes/robot-family/episode-01-lost-smartphone.jpg',
            'hero_image' => '/assets/images/episodes/robot-family/episode-20-grandmas-day.jpg',
            'theme' => 'lavender',
            'stops' => ['The Living Room', 'The Service Bench', 'The Hallway', 'The Window Corner'],
            'planned_episodes' => 20,
            'audio_label' => 'English audio',
            'audio_code' => 'EN',
            'availability_copy' => 'Streaming now',
        ],
        'oasis' => [
            'slug' => 'oasis',
            'eyebrow' => 'Two seasons ready',
            'icon' => 'palm',
            'title' => 'Barik\'s Big Adventures',
            'short_title' => 'Barik',
            'description' => 'Run from the Golden Oasis to Coral Bay with Barik and a growing crew of wonderfully curious friends.',
            'ritual' => 'Two storybook seasons',
            'status' => 'available',
            'image' => '/assets/images/episodes/camel-laughter-scene-03-2.webp',
            'theme' => 'sun',
            'stops' => ['Oasis Gate', 'Date Garden', 'Lizard Cafe', 'Star Dunes'],
        ],
        'star-workshop' => [
            'slug' => 'star-workshop',
            'eyebrow' => 'New episode every Friday',
            'icon' => 'star',
            'title' => 'Mira and the Star Workshop',
            'short_title' => 'Mira',
            'description' => 'Mira and her curious robot helper Bip race from their flying workshop to fix wonderfully strange problems across the stars.',
            'ritual' => 'Starry repair missions',
            'status' => 'available',
            'image' => '/assets/images/episodes/mira-star-workshop/episode-01-the-planet-that-sneezes.jpg',
            'hero_image' => '/assets/images/episodes/mira-star-workshop/episode-01-the-planet-that-sneezes.jpg',
            'theme' => 'sky',
            'stops' => ['Sneezing Planet', 'Pushinka', 'Bubbleia', 'Prilipala', 'Kachelia', 'Vervinka', 'Arkadia'],
            'planned_episodes' => 20,
            'audio_label' => 'English audio',
            'audio_code' => 'EN',
            'availability_copy' => 'Streaming now',
        ],
        'push-questions' => [
            'slug' => 'push-questions',
            'eyebrow' => 'New episode every Friday',
            'icon' => 'cat',
            'title' => 'Push and the Big Questions',
            'short_title' => 'Push',
            'description' => 'A grey kitten meets the ordinary world for the first time, invents a perfectly logical theory for all of it, and a five-year-old boy named Tim gently shows him how it really works.',
            'ritual' => 'Everyday mysteries',
            'status' => 'available',
            'image' => '/assets/images/episodes/push-big-questions/episode-05-where-does-the-sun-go.jpg',
            'hero_image' => '/assets/images/episodes/push-big-questions/episode-05-where-does-the-sun-go.jpg',
            'theme' => 'meadow',
            'stops' => ['The White Door', 'The Cold Cave', 'The Backyard', 'The Sunset Fence'],
            'planned_episodes' => 20,
            'audio_label' => 'English audio',
            'audio_code' => 'EN',
            'availability_copy' => 'Streaming now',
        ],
        'city-on-wheels' => [
            'slug' => 'city-on-wheels',
            'eyebrow' => 'New episode every Friday',
            'icon' => 'truck',
            'title' => 'City on Wheels',
            'short_title' => 'Wheels',
            'description' => 'In a sunny seaside town every neighbour is a vehicle, and each day brings a delivery, a rescue or a puzzle that takes the whole crew to solve.',
            'ritual' => 'Seaside call-outs',
            'status' => 'available',
            'image' => '/assets/images/episodes/city-on-wheels/episode-12-the-ship-full-of-rubber-ducks.jpg',
            'hero_image' => '/assets/images/episodes/city-on-wheels/episode-12-the-ship-full-of-rubber-ducks.jpg',
            'theme' => 'ocean',
            'stops' => ['Bakery Corner', 'Market Street', 'The Old Tunnel', 'The Harbour'],
            'planned_episodes' => 20,
            'audio_label' => 'English audio',
            'audio_code' => 'EN',
            'availability_copy' => 'Streaming now',
        ],
        'farm' => [
            'slug' => 'farm',
            'eyebrow' => 'Growing soon',
            'icon' => 'tractor',
            'title' => 'Tumbleleaf Farm',
            'short_title' => 'Farm',
            'description' => 'Peek down on patchwork fields where every seed seems to grow a surprise.',
            'ritual' => 'A bird\'s-eye farm',
            'status' => 'upcoming',
            'theme' => 'meadow',
            'stops' => ['The Red Barn', 'Carrot Patch', 'Windmill Hill', 'Berry Lane'],
        ],
        'railway' => [
            'slug' => 'railway',
            'eyebrow' => 'All aboard soon',
            'icon' => 'train',
            'title' => 'Whistlewood Railway',
            'short_title' => 'Railway',
            'description' => 'Choose a station, ring the bell, and ride through a world connected by stories.',
            'ritual' => 'A route of story stations',
            'status' => 'upcoming',
            'theme' => 'berry',
            'stops' => ['Acorn Station', 'Cloud Bridge', 'Moon Tunnel', 'Picnic End'],
        ],
        'city' => [
            'slug' => 'city',
            'eyebrow' => 'Opening soon',
            'icon' => 'city',
            'title' => 'Brightbell City',
            'short_title' => 'City',
            'description' => 'Turn down colorful streets and discover a different little tale behind every door.',
            'ritual' => 'Streets and story buildings',
            'status' => 'upcoming',
            'theme' => 'sky',
            'stops' => ['Market Square', 'Music Street', 'Rooftop Garden', 'Lantern Lane'],
        ],
        'castle' => [
            'slug' => 'castle',
            'eyebrow' => 'Unlocking soon',
            'icon' => 'castle',
            'title' => 'Cloudberry Castle',
            'short_title' => 'Castle',
            'description' => 'Open grand doors, secret cupboards, and rooms where the portraits like to gossip.',
            'ritual' => 'Rooms inside the castle',
            'status' => 'upcoming',
            'theme' => 'lavender',
            'stops' => ['Great Hall', 'Royal Kitchen', 'Whispering Library', 'Highest Tower'],
        ],
        'sea' => [
            'slug' => 'sea',
            'eyebrow' => 'Coming soon',
            'icon' => 'boat',
            'title' => 'Whisperwave Islands',
            'short_title' => 'Sea Adventures',
            'description' => 'Hop across turquoise islands with Inky, Hani, and a pocketful of sea riddles.',
            'ritual' => 'An archipelago of islands',
            'status' => 'upcoming',
            'image' => '/assets/images/worlds/sea.webp',
            'theme' => 'ocean',
            'stops' => ['Coral Bay', 'Blue Cave', 'Eight Shells', 'Sunset Island'],
        ],
        'dinosaurs' => [
            'slug' => 'dinosaurs',
            'eyebrow' => 'Hatching soon',
            'icon' => 'dino',
            'title' => 'Roarsome Valley',
            'short_title' => 'Dinosaurs',
            'description' => 'Trek through leafy, rocky, and volcanic biomes with some surprisingly gentle giants.',
            'ritual' => 'A valley of changing biomes',
            'status' => 'upcoming',
            'theme' => 'fern',
            'stops' => ['Fern Forest', 'Amber Cliffs', 'Warm Springs', 'Volcano Lookout'],
        ],
    ];

    return $worlds = localizeWorlds($worlds);
}

/**
 * Group a flat run of episodes into seasons of a fixed length.
 *
 * An episode's position in the whole series stays in 'number', and every stable
 * identifier (R2 object key, poster filename) is built from that. 'season' and
 * 'season_episode' are presentation only. Keeping the two apart means a series
 * can be re-grouped into seasons without moving a single stored object.
 *
 * @param array<int, array<string, mixed>> $episodes
 */
function applySeasonSplit(array &$episodes, int $perSeason = 10): void
{
    $counts = [];
    foreach ($episodes as $episode) {
        $season = (int) ceil((int) $episode['number'] / $perSeason);
        $counts[$season] = ($counts[$season] ?? 0) + 1;
    }

    foreach ($episodes as &$episode) {
        $number = (int) $episode['number'];
        $season = (int) ceil($number / $perSeason);
        $episode['season'] = $season;
        $episode['season_episode'] = $number - ($season - 1) * $perSeason;
        $episode['season_total'] = $counts[$season];
    }
    unset($episode);
}

/**
 * Build the two-season list for a series that runs in blocks of ten.
 *
 * @param array<int, array<string, mixed>> $episodes
 * @param array<int, array<string, mixed>> $meta season number => presentation fields
 * @return array<int, array<string, mixed>>
 */
function buildSeasonsFromEpisodes(array $episodes, array $meta, string $worldSlug): array
{
    $seasons = [];
    foreach ($meta as $number => $fields) {
        $seasonEpisodes = array_values(array_filter(
            $episodes,
            static fn (array $episode): bool => (int) $episode['season'] === (int) $number
        ));

        $seasons[$number] = $fields + [
            'number' => (int) $number,
            'episodes' => $seasonEpisodes,
            'episode_count' => count($seasonEpisodes),
            'start_url' => $seasonEpisodes[0]['watch_url'] ?? '/world/' . $worldSlug,
        ];
    }

    return $seasons;
}

/**
 * @return array<int, array<string, mixed>>
 */
function getOasisEpisodes(): array
{
    static $episodes = null;
    if ($episodes !== null) {
        return $episodes;
    }

    $episodes = [
        [
            'number' => 1,
            'season' => 1,
            'season_episode' => 1,
            'slug' => 'camel-who-collected-laughter',
            'title' => 'The Camel Who Collected Laughter',
            'short_title' => 'Collected Laughter',
            'description' => 'Barik tries to save every giggle he hears and discovers that laughter is happiest when it is shared.',
            'place' => 'Laughing Lagoon',
            'poster' => '/assets/images/episodes/camel-laughter-scene-03-2.webp',
            'file' => 'Season 1/Episode 1 - The Camel Who Collected Laughter.mp4',
            'character' => 'Barik & Noura',
            'duration' => 273,
        ],
        [
            'number' => 2,
            'season' => 1,
            'season_episode' => 2,
            'slug' => 'mysterious-gift',
            'title' => 'Barik and the Mysterious Gift',
            'short_title' => 'The Mysterious Gift',
            'description' => 'A curious parcel sends Barik racing across the oasis in search of its owner.',
            'place' => 'Oasis Gate',
            'poster' => '/assets/images/episodes/delivery/s1-e02-mysterious-gift.jpg',
            'file' => 'Season 1/Episode 2 - Barik and the Mysterious Gift.mp4',
            'character' => 'Barik',
            'duration' => 335,
        ],
        [
            'number' => 3,
            'season' => 1,
            'season_episode' => 3,
            'slug' => 'operation-tickle',
            'title' => 'Operation Tickle',
            'short_title' => 'Operation Tickle',
            'description' => 'The oasis needs a smile, and Barik launches a wonderfully wobbly rescue plan.',
            'place' => 'Falcon Lookout',
            'poster' => '/assets/images/episodes/delivery/s1-e03-operation-tickle.jpg',
            'file' => 'Season 1/Episode 3 - Operation Tickle.mp4',
            'character' => 'Barik & Faris',
            'duration' => 352,
        ],
        [
            'number' => 4,
            'season' => 1,
            'season_episode' => 4,
            'slug' => 'bitterest-date',
            'title' => 'The Bitterest Date',
            'short_title' => 'The Bitterest Date',
            'description' => 'One terrible-tasting date becomes the beginning of a surprisingly sweet mystery.',
            'place' => 'Date Garden',
            'poster' => '/assets/images/episodes/delivery/s1-e04-bitterest-date.jpg',
            'file' => 'Season 1/Episode 4 - The Bitterest Date.mp4',
            'character' => 'Barik & Noura',
            'duration' => 311,
        ],
        [
            'number' => 5,
            'season' => 1,
            'season_episode' => 5,
            'slug' => 'everyone-swapped-places',
            'title' => 'The Day Everyone Swapped Places',
            'short_title' => 'Everyone Swapped Places',
            'description' => 'A topsy-turvy day proves that another friend\'s job is never as easy as it looks.',
            'place' => 'Topsy-Turvy Trail',
            'poster' => '/assets/images/episodes/delivery/s1-e05-swapped-places.jpg',
            'file' => 'Season 1/Episode 5 - The Day Everyone Swapped Places.mp4',
            'character' => 'The whole oasis crew',
            'duration' => 393,
        ],
        [
            'number' => 6,
            'season' => 1,
            'season_episode' => 6,
            'slug' => 'cafe-for-lizards',
            'title' => 'The Cafe for Lizards',
            'short_title' => 'The Cafe for Lizards',
            'description' => 'Barik helps a tiny chef find the one thing every good cafe truly needs.',
            'place' => 'Lizard Cafe',
            'poster' => '/assets/images/episodes/delivery/s1-e06-cafe-for-lizards.jpg',
            'file' => 'Season 1/Episode 6 - The Cafe for Lizards.mp4',
            'character' => 'Barik & Giko',
            'duration' => 370,
        ],
        [
            'number' => 7,
            'season' => 1,
            'season_episode' => 7,
            'slug' => 'great-wind-hunt',
            'title' => 'The Great Wind Hunt',
            'short_title' => 'The Great Wind Hunt',
            'description' => 'Barik sets out to catch the wind and discovers it has been helping everyone all along.',
            'place' => 'Whispering Palms',
            'poster' => '/assets/images/episodes/delivery/s1-e07-great-wind-hunt.jpg',
            'file' => 'Season 1/Episode 7 - The Great Wind Hunt.mp4',
            'character' => 'Barik & Faris',
            'duration' => 346,
        ],
        [
            'number' => 8,
            'season' => 1,
            'season_episode' => 8,
            'slug' => 'sea-went-for-a-walk',
            'title' => 'The Day the Sea Went for a Walk',
            'short_title' => 'The Sea Went for a Walk',
            'description' => 'When the water wanders away, the friends follow its shimmering footprints.',
            'place' => 'Silver Shore',
            'poster' => '/assets/images/episodes/delivery/s1-e08-sea-went-for-a-walk.jpg',
            'file' => 'Season 1/Episode 8 - The Day the Sea Went for a Walk.mp4',
            'character' => 'Barik & friends',
            'duration' => 335,
        ],
        [
            'number' => 9,
            'season' => 1,
            'season_episode' => 9,
            'slug' => 'night-of-a-thousand-stars',
            'title' => 'The Night of a Thousand Stars',
            'short_title' => 'A Thousand Stars',
            'description' => 'The friends climb beyond the palms to find the best seat beneath the whole night sky.',
            'place' => 'Star Dunes',
            'poster' => '/assets/images/episodes/delivery/s1-e09-thousand-stars.jpg',
            'file' => 'Season 1/Episode 9 - The Night of a Thousand Stars.mp4',
            'character' => 'The whole oasis crew',
            'duration' => 430,
        ],
        [
            'number' => 10,
            'season' => 1,
            'season_episode' => 10,
            'slug' => 'the-giants-footprints',
            'title' => 'The Giant\'s Footprints',
            'short_title' => 'The Giant\'s Footprints',
            'description' => 'Enormous footprints appear across the smooth morning dunes, and the friends prepare to meet a giant who turns out to be a neighbour.',
            'place' => 'The Oasis Lake',
            'poster' => '/assets/images/episodes/delivery/s1-e10-giants-footprints.webp',
            'file' => 'Season 1/Episode 10 - The Giant\'s Footprints.mp4',
            'character' => 'Barik & Tuta',
            'duration' => 161,
        ],
        [
            'number' => 11,
            'season' => 2,
            'season_episode' => 1,
            'slug' => 'coral-bay',
            'title' => 'Coral Bay',
            'short_title' => 'Coral Bay',
            'description' => 'A new trail carries Barik to turquoise water, friendly fins, and a bay full of surprises.',
            'place' => 'Coral Bay',
            'poster' => '/assets/images/episodes/coral-bay-dolphin-leap.jpg',
            'file' => 'Season 2/Episode 1 - Coral Bay.mp4',
            'character' => 'Barik & the bay crew',
            'duration' => 263,
        ],
        [
            'number' => 12,
            'season' => 2,
            'season_episode' => 2,
            'slug' => 'why-corals-must-not-be-hugged',
            'title' => 'Why Corals Must Not Be Hugged',
            'short_title' => 'Do Not Hug the Corals',
            'description' => 'Barik learns that caring for a beautiful place sometimes means giving it plenty of space.',
            'place' => 'Coral Garden',
            'poster' => '/assets/images/episodes/delivery/s2-e02-corals-not-hugged.jpg',
            'file' => 'Season 2/Episode 2 - Why Corals Must Not Be Hugged.mp4',
            'character' => 'Barik & Inky',
            'duration' => 263,
        ],
        [
            'number' => 13,
            'season' => 2,
            'season_episode' => 3,
            'slug' => 'riddle-of-the-eight-shells',
            'title' => 'The Riddle of the Eight Shells',
            'short_title' => 'The Eight Shells',
            'description' => 'Eight curious shells lead the friends through a bright seaside puzzle.',
            'place' => 'Shell Beach',
            'poster' => '/assets/images/episodes/delivery/s2-e03-eight-shells.jpg',
            'file' => 'Season 2/Episode 3 - The Riddle of the Eight Shells.mp4',
            'character' => 'Barik & Inky',
            'duration' => 263,
        ],
        [
            'number' => 14,
            'season' => 2,
            'season_episode' => 4,
            'slug' => 'everyone-must-get-home',
            'title' => 'Everyone Must Get Home',
            'short_title' => 'Everyone Must Get Home',
            'description' => 'The bay crew turns a difficult journey home into a lesson in helping one another.',
            'place' => 'Island Crossing',
            'poster' => '/assets/images/episodes/delivery/s2-e04-everyone-home.jpg',
            'file' => 'Season 2/Episode 4 - Everyone Must Get Home.mp4',
            'character' => 'Barik & Hani',
            'duration' => 263,
        ],
        [
            'number' => 15,
            'season' => 2,
            'season_episode' => 5,
            'slug' => 'when-the-sun-comes-to-visit',
            'title' => 'When the Sun Comes to Visit',
            'short_title' => 'When the Sun Visits',
            'description' => 'A very bright visitor turns an ordinary day at the bay into one last glowing adventure.',
            'place' => 'Sunlit Cove',
            'poster' => '/assets/images/episodes/delivery/s2-e05-sun-comes-to-visit.jpg',
            'file' => 'Season 2/Episode 5 - When the Sun Comes to Visit.mp4',
            'character' => 'Barik & the bay crew',
            'duration' => 263,
        ],
        [
            'number' => 16,
            'season' => 2,
            'season_episode' => 6,
            'slug' => 'big-moving-day',
            'title' => 'The Big Moving Day',
            'short_title' => 'The Big Moving Day',
            'description' => 'When the bay\'s smallest neighbors need new homes, Barik turns moving day into a team adventure.',
            'place' => 'Shell Village',
            'poster' => '/assets/images/episodes/delivery/s2-e06-big-moving-day-v2.webp',
            'file' => 'Season 2/Episode 6 - The Big Moving Day.mp4',
            'character' => 'Barik & Hani',
            'duration' => 312,
        ],
        [
            'number' => 17,
            'season' => 2,
            'season_episode' => 7,
            'slug' => 'following-the-sea',
            'title' => 'Following the Sea',
            'short_title' => 'Following the Sea',
            'description' => 'A trail left by the tide leads Barik and his friends across Coral Bay—and back to one another.',
            'place' => 'Tide Trail',
            'poster' => '/assets/images/episodes/delivery/s2-e07-following-the-sea.webp',
            'file' => 'Season 2/Episode 7 - Following the Sea.mp4',
            'character' => 'Barik & the bay crew',
            'duration' => 324,
        ],
        [
            'number' => 18,
            'season' => 2,
            'season_episode' => 8,
            'slug' => 'when-the-wind-hid-the-sun',
            'title' => 'When the Wind Hid the Sun',
            'short_title' => 'The Wind Hid the Sun',
            'description' => 'A roaring sea wind covers the bright bay, and the friends work together to bring the sunshine back.',
            'place' => 'Windy Cove',
            'poster' => '/assets/images/episodes/delivery/s2-e08-wind-hid-the-sun.webp',
            'file' => 'Season 2/Episode 8 - When the Wind Hid the Sun.mp4',
            'character' => 'Barik & Tuta',
            'duration' => 339,
        ],
        [
            'number' => 19,
            'season' => 2,
            'season_episode' => 9,
            'slug' => 'big-crab-races',
            'title' => 'The Big Crab Races',
            'short_title' => 'The Big Crab Races',
            'description' => 'The crabs line up for Coral Bay\'s biggest race, where helping a friend matters more than finishing first.',
            'place' => 'Crab Race Beach',
            'poster' => '/assets/images/episodes/delivery/s2-e09-big-crab-races.webp',
            'file' => 'Season 2/Episode 9 - The Big Crab Races.mp4',
            'character' => 'Barik & Krabu',
            'duration' => 316,
        ],
        [
            'number' => 20,
            'season' => 2,
            'season_episode' => 10,
            'slug' => 'when-i-knew-you-were-my-friend',
            'title' => 'When I Knew You Were My Friend',
            'short_title' => 'I Knew You Were My Friend',
            'description' => 'As the sun sets on Coral Bay, the whole crew discovers the small moment that turns a companion into a true friend.',
            'place' => 'Friendship Cove',
            'poster' => '/assets/images/episodes/delivery/s2-e10-knew-you-were-my-friend.webp',
            'file' => 'Season 2/Episode 10 - When I Knew You Were My Friend.mp4',
            'character' => 'The whole bay crew',
            'duration' => 357,
        ],
        [
            'number' => 21,
            'season' => 3,
            'season_episode' => 1,
            'slug' => 'the-sandstorm-shelter',
            'title' => 'The Sandstorm Shelter',
            'short_title' => 'Oasis Shelter',
            'description' => 'A sandstorm closes in on the oasis; Faris leads the friends to the Big Rock and Barik lies down to protect the little ones with his warm side.',
            'place' => 'Big Rock',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-21-the-sandstorm-shelter.jpg',
            'file' => 'Season 3/Episode 1 - The Sandstorm Shelter.mp4',
            'character' => 'Barik, Faris & Friends',
            'duration' => 250,
        ],
        [
            'number' => 22,
            'season' => 3,
            'season_episode' => 2,
            'slug' => 'the-starlit-market',
            'title' => 'The Starlit Market',
            'short_title' => 'Starlit Market',
            'description' => 'At the lantern market Barik has only a feather; he spends the night helping everyone and discovers his help was the finest gift he could give.',
            'place' => 'Lantern Market',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-22-the-starlit-market.jpg',
            'file' => 'Season 3/Episode 2 - The Starlit Market.mp4',
            'character' => 'Barik & Friends',
            'duration' => 277,
        ],
        [
            'number' => 23,
            'season' => 3,
            'season_episode' => 3,
            'slug' => 'the-oasis-talent-show',
            'title' => 'The Oasis Talent Show',
            'short_title' => 'Talent Show',
            'description' => 'Barik copies his friends\' talents and fails comically, until the crown prize lands on a soft dune and his broad, sand-walking feet bring it back.',
            'place' => 'Oasis Dunes',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-23-the-oasis-talent-show.jpg',
            'file' => 'Season 3/Episode 3 - The Oasis Talent Show.mp4',
            'character' => 'Barik & Friends',
            'duration' => 231,
        ],
        [
            'number' => 24,
            'season' => 3,
            'season_episode' => 4,
            'slug' => 'the-secret-spring',
            'title' => 'The Secret Spring',
            'short_title' => 'Secret Spring',
            'description' => 'When the lagoon shrinks in the hottest days the friends follow a green trail to a small spring blocked by palm fronds and clean it leaf by leaf.',
            'place' => 'Distant Rocks',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-24-the-secret-spring.jpg',
            'file' => 'Season 3/Episode 4 - The Secret Spring.mp4',
            'character' => 'Barik, Jeeko & Faris',
            'duration' => 232,
        ],
        [
            'number' => 25,
            'season' => 3,
            'season_episode' => 5,
            'slug' => 'nouras-big-promise',
            'title' => 'Noura\'s Big Promise',
            'short_title' => 'Noura\'s Promise',
            'description' => 'Noura promises to help everyone before the Moon Festival but gets nothing done until Barik helps her tell the truth, and the friends share the tasks.',
            'place' => 'Moon Festival',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-25-nouras-big-promise.jpg',
            'file' => 'Season 3/Episode 5 - Noura\'s Big Promise.mp4',
            'character' => 'Noura & Barik',
            'duration' => 230,
        ],
        [
            'number' => 26,
            'season' => 3,
            'season_episode' => 6,
            'slug' => 'the-camel-caravan',
            'title' => 'The Camel Caravan',
            'short_title' => 'The Caravan',
            'description' => 'Barik wants to prove his strength to a real caravan and learns from his friends that a caravan means walking together, each carrying what they can.',
            'place' => 'Golden Oasis',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-26-the-camel-caravan.jpg',
            'file' => 'Season 3/Episode 6 - The Camel Caravan.mp4',
            'character' => 'Barik & Grandpa Sahel',
            'duration' => 251,
        ],
        [
            'number' => 27,
            'season' => 3,
            'season_episode' => 7,
            'slug' => 'the-map-with-no-names',
            'title' => 'The Map With No Names',
            'short_title' => 'The Map',
            'description' => 'The friends follow Faris\'s grandfather\'s old map and name its places together, discovering that the treasure is the whole oasis glowing beneath the first star.',
            'place' => 'Map Trail',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-27-the-map-with-no-names.jpg',
            'file' => 'Season 3/Episode 7 - The Map With No Names.mp4',
            'character' => 'Faris & Friends',
            'duration' => 234,
        ],
        [
            'number' => 28,
            'season' => 3,
            'season_episode' => 8,
            'slug' => 'the-moon-over-the-dunes',
            'title' => 'The Moon Over the Dunes',
            'short_title' => 'Dune Moon',
            'description' => 'Jeeko is afraid of the dark on the way to the dune peak until the big moon rises and shows him the night is silver, not dark.',
            'place' => 'Dune Peak',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-28-the-moon-over-the-dunes.jpg',
            'file' => 'Season 3/Episode 8 - The Moon Over the Dunes.mp4',
            'character' => 'Jeeko & Barik',
            'duration' => 225,
        ],
        [
            'number' => 29,
            'season' => 3,
            'season_episode' => 9,
            'slug' => 'the-hottest-day-of-the-year',
            'title' => 'The Hottest Day of the Year',
            'short_title' => 'Hottest Day',
            'description' => 'Krabo insists on a midday race on the hottest day, then learns that everyone in the desert rests in the shade and the race is held on the cool evening.',
            'place' => 'Palm Shade',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-29-the-hottest-day-of-the-year.jpg',
            'file' => 'Season 3/Episode 9 - The Hottest Day of the Year.mp4',
            'character' => 'Krabo & Barik',
            'duration' => 216,
        ],
        [
            'number' => 30,
            'season' => 3,
            'season_episode' => 10,
            'slug' => 'the-desert-flower',
            'title' => 'The Desert Flower',
            'short_title' => 'Desert Flower',
            'description' => 'Noura finds a red bud after the rain and waits instead of picking it; the next year the whole dune is filled with red flowers.',
            'place' => 'Green Dunes',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-30-the-desert-flower.jpg',
            'file' => 'Season 3/Episode 10 - The Desert Flower.mp4',
            'character' => 'Noura & Barik',
            'duration' => 224,
        ],
        [
            'number' => 31,
            'season' => 4,
            'season_episode' => 1,
            'slug' => 'the-lighthouse-keeper',
            'title' => 'The Lighthouse Keeper',
            'short_title' => 'Lighthouse Keeper',
            'description' => 'Grandpa Bahr is injured in his wing before the storm, so the friends become his wings—they climb the stairs and light the lighthouse so Faris returns safe.',
            'place' => 'Old Lighthouse',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-31-the-lighthouse-keeper.jpg',
            'file' => 'Season 4/Episode 1 - The Lighthouse Keeper.mp4',
            'character' => 'Grandpa Bahr & Friends',
            'duration' => 266,
        ],
        [
            'number' => 32,
            'season' => 4,
            'season_episode' => 2,
            'slug' => 'the-snoring-mountain',
            'title' => 'The Snoring Mountain',
            'short_title' => 'Snoring Mountain',
            'description' => 'A snoring sound comes from the old mountain each night; the friends discover it\'s the wind singing in a crack, like a bottle on a rock.',
            'place' => 'Old Mountain',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-32-the-snoring-mountain.jpg',
            'file' => 'Season 4/Episode 2 - The Snoring Mountain.mp4',
            'character' => 'Jeeko, Krabo & Noura',
            'duration' => 239,
        ],
        [
            'number' => 33,
            'season' => 4,
            'season_episode' => 3,
            'slug' => 'the-lost-song',
            'title' => 'The Lost Song',
            'short_title' => 'Lost Song',
            'description' => 'The little songbird Lulu forgets her song; the friends listen to the oasis and find the tune in a drop of water, the palms\' rustle and their laughter together.',
            'place' => 'Top of the Palm',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-33-the-lost-song.jpg',
            'file' => 'Season 4/Episode 3 - The Lost Song.mp4',
            'character' => 'Lulu & Friends',
            'duration' => 229,
        ],
        [
            'number' => 34,
            'season' => 4,
            'season_episode' => 4,
            'slug' => 'the-turtles-long-journey',
            'title' => 'The Turtle\'s Long Journey',
            'short_title' => 'Turtle Journey',
            'description' => 'Three baby turtles hatch under the moon; the smallest heads toward the lanterns and the friends cover it with palm fronds so the moonlit sea becomes the brightest path.',
            'place' => 'Moon Beach',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-34-the-turtles-long-journey.jpg',
            'file' => 'Season 4/Episode 4 - The Turtle\'s Long Journey.mp4',
            'character' => 'Krabo, Faris & Friends',
            'duration' => 233,
        ],
        [
            'number' => 35,
            'season' => 4,
            'season_episode' => 5,
            'slug' => 'the-day-without-words',
            'title' => 'The Day Without Words',
            'short_title' => 'Day Without Words',
            'description' => 'Noura loses her voice for a whole day, so Barik decides no one will speak, and the friends discover they understand each other through gestures and drawings.',
            'place' => 'Golden Oasis',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-35-the-day-without-words.jpg',
            'file' => 'Season 4/Episode 5 - The Day Without Words.mp4',
            'character' => 'Noura & Barik',
            'duration' => 233,
        ],
        [
            'number' => 36,
            'season' => 4,
            'season_episode' => 6,
            'slug' => 'the-seashell-orchestra',
            'title' => 'The Seashell Orchestra',
            'short_title' => 'Seashell Orchestra',
            'description' => 'Every friend has a part in the Seashell Orchestra except Barik, until he finds a hollow palm trunk that thunders like a big drum and they learn to play together in turns.',
            'place' => 'Lagoon Beach',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-36-the-seashell-orchestra.jpg',
            'file' => 'Season 4/Episode 6 - The Seashell Orchestra.mp4',
            'character' => 'Barik & Krabo',
            'duration' => 219,
        ],
        [
            'number' => 37,
            'season' => 4,
            'season_episode' => 7,
            'slug' => 'barik-says-sorry',
            'title' => 'Barik Says Sorry',
            'short_title' => 'Barik Says Sorry',
            'description' => 'Barik knocks down Jeeko\'s sand castle and says he fell on it alone; he feels a heavy stone in his heart until he returns and bravely apologizes.',
            'place' => 'Sand Castle',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-37-barik-says-sorry.jpg',
            'file' => 'Season 4/Episode 7 - Barik Says Sorry.mp4',
            'character' => 'Barik & Jeeko',
            'duration' => 202,
        ],
        [
            'number' => 38,
            'season' => 4,
            'season_episode' => 8,
            'slug' => 'the-big-swim-across-the-lagoon',
            'title' => 'The Big Swim Across the Lagoon',
            'short_title' => 'Big Swim',
            'description' => 'Barik is afraid to swim to the island but learns in the shallow water, step by step, that the water will carry him and he can swim with his friends.',
            'place' => 'Lagoon Island',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-38-the-big-swim-across-the-lagoon.jpg',
            'file' => 'Season 4/Episode 8 - The Big Swim Across the Lagoon.mp4',
            'character' => 'Barik, Noura & Krabo',
            'duration' => 206,
        ],
        [
            'number' => 39,
            'season' => 4,
            'season_episode' => 9,
            'slug' => 'the-coral-garden-party',
            'title' => 'The Coral Garden Party',
            'short_title' => 'The Coral Garden',
            'description' => 'At Krabo\'s coral party Jeeko wants to snap off a coral branch, and learns that coral is alive and a home for little fish, so he draws it in the sand instead.',
            'place' => 'Coral Reef',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-39-the-coral-garden-party.jpg',
            'file' => 'Season 4/Episode 9 - The Coral Garden Party.mp4',
            'character' => 'Krabo & Jeeko',
            'duration' => 203,
        ],
        [
            'number' => 40,
            'season' => 4,
            'season_episode' => 10,
            'slug' => 'home-under-the-palm-tree',
            'title' => 'Home Under the Palm Tree',
            'short_title' => 'Home Under the Palm',
            'description' => 'The friends\' old palm leans after a stormy night; instead of looking for a new home they help it together until it stands tall again.',
            'place' => 'Old Palm',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-40-home-under-the-palm-tree.jpg',
            'file' => 'Season 4/Episode 10 - Home Under the Palm Tree.mp4',
            'character' => 'Barik & Friends',
            'duration' => 220,
        ],
    ];

    // Episodes with 'locales' exist only in those languages (Barik seasons 3-4 are Arabic only).
    $viewerLocale = requestedStoryMediaLocale();
    $episodes = array_values(array_filter(
        $episodes,
        static fn(array $episode): bool => empty($episode['locales'])
            || in_array($viewerLocale, (array) $episode['locales'], true)
    ));

    $seasonTotals = array_count_values(array_map(
        static fn(array $episode): int => (int) $episode['season'],
        $episodes
    ));

    foreach ($episodes as &$episode) {
        $episode['watch_url'] = '/story/' . $episode['slug'];
        $episode['media_url'] = '/media/story/' . $episode['slug'];
        $episode['world_slug'] = 'oasis';
        $episode['r2_key'] = sprintf(
            'stories/oasis/season-%d/episode-%02d-%s.mp4',
            (int) $episode['season'],
            (int) $episode['season_episode'],
            (string) $episode['slug']
        );
        $episode['language'] = empty($episode['locales']) ? 'English audio' : 'Arabic audio';
        $episode['category'] = 'Barik\'s Big Adventures';
        $episode['season_total'] = $seasonTotals[(int) $episode['season']] ?? 0;
        $episode['is_free'] = isDemoEpisode($episode) ? 1 : 0;
        $episode['aspect_ratio'] = '16:9';
        $episode['duration'] = (int) ($episode['duration'] ?? 0);
    }
    unset($episode);

    return $episodes = localizeEpisodes($episodes, 'oasis');
}

/**
 * @return array<int, array<string, mixed>>
 */
function getMiraEpisodes(): array
{
    static $episodes = null;
    if ($episodes !== null) {
        return $episodes;
    }

    $episodes = [
        [
            'number' => 1,
            'season' => 1,
            'season_episode' => 1,
            'slug' => 'the-planet-that-sneezes',
            'title' => 'The Planet That Sneezes',
            'short_title' => 'The Planet That Sneezes',
            'description' => 'A planet-wide sneeze sends Mira and Bip searching through giant flowers for the tiny problem behind the tremors.',
            'place' => 'The Sneezing Planet',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-01-the-planet-that-sneezes.jpg',
            'file' => 'Mira and the Star Workshop/Episode 1 - The Planet That Sneezes.mp4',
            'character' => 'Mira, Bip & Moh',
            'duration' => 201,
        ],
        [
            'number' => 2,
            'season' => 1,
            'season_episode' => 2,
            'slug' => 'the-clouds-went-home',
            'title' => 'The Clouds Went Home',
            'short_title' => 'The Clouds Went Home',
            'description' => 'When cloud houses drift away from home, Mira and Bip follow the wind to discover what the clouds have been missing.',
            'place' => 'Pushinka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-02-the-clouds-went-home.jpg',
            'file' => 'Mira and the Star Workshop/Episode 2 - The Clouds Went Home.mp4',
            'character' => 'Mira, Bip & Pukh',
            'duration' => 211,
        ],
        [
            'number' => 3,
            'season' => 1,
            'season_episode' => 3,
            'slug' => 'a-city-inside-a-bubble',
            'title' => 'A City Inside a Bubble',
            'short_title' => 'A City Inside a Bubble',
            'description' => 'A crack threatens a city sealed inside a giant bubble, and Mira must build a repair that can bend without breaking.',
            'place' => 'Bubbleia',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-03-a-city-inside-a-bubble.jpg',
            'file' => 'Mira and the Star Workshop/Episode 3 - A City Inside a Bubble.mp4',
            'character' => 'Mira, Bip & Plyukh',
            'duration' => 211,
        ],
        [
            'number' => 4,
            'season' => 1,
            'season_episode' => 4,
            'slug' => 'when-reflections-stopped-obeying',
            'title' => 'When Reflections Stopped Obeying',
            'short_title' => 'Reflections Stopped Obeying',
            'description' => 'On a world of mirrors, runaway reflections stop copying their owners and lead Mira to a machine that has fallen out of sync.',
            'place' => 'Planet of Reflections',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-04-when-reflections-stopped-obeying.jpg',
            'file' => 'Mira and the Star Workshop/Episode 4 - When Reflections Stopped Obeying.mp4',
            'character' => 'Mira, Bip & Blik',
            'duration' => 211,
        ],
        [
            'number' => 5,
            'season' => 1,
            'season_episode' => 5,
            'slug' => 'the-music-machine-played-everything-at-once',
            'title' => 'The Music Machine Played Everything at Once',
            'short_title' => 'Everything at Once',
            'description' => 'A music machine plays every tune at once, so Mira quiets an entire city to hear the small fault hidden beneath the noise.',
            'place' => 'Zvon',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-05-the-music-machine-played-everything-at-once.jpg',
            'file' => 'Mira and the Star Workshop/Episode 5 - The Music Machine Played Everything at Once.mp4',
            'character' => 'Mira, Bip & Nota',
            'duration' => 211,
        ],
        [
            'number' => 6,
            'season' => 1,
            'season_episode' => 6,
            'slug' => 'bip-and-the-enormous-magnet',
            'title' => 'Bip and the Enormous Magnet',
            'short_title' => 'The Enormous Magnet',
            'description' => 'A magnetic tower has pulled an entire square into one great metal tangle, and Mira must find what a magnet cannot hold in order to take it apart.',
            'place' => 'Prilipala',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-06-bip-and-the-enormous-magnet.jpg',
            'file' => 'Mira and the Star Workshop/Episode 6 - Bip and the Enormous Magnet.mp4',
            'character' => 'Mira, Bip & Sherstinka',
            'duration' => 211,
        ],
        [
            'number' => 7,
            'season' => 1,
            'season_episode' => 7,
            'slug' => 'bip-and-the-lost-sunbeam',
            'title' => 'Bip and the Lost Sunbeam',
            'short_title' => 'The Lost Sunbeam',
            'description' => 'Half of Zerkalia has fallen into shadow, and Mira discovers that the missing sunlight is not gone at all: it only needs a chain of mirrors to guide it home.',
            'place' => 'Zerkalia',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-07-bip-and-the-lost-sunbeam.jpg',
            'file' => 'Mira and the Star Workshop/Episode 7 - Bip and the Lost Sunbeam.mp4',
            'character' => 'Mira, Bip & Blik',
            'duration' => 211,
        ],
        [
            'number' => 8,
            'season' => 1,
            'season_episode' => 8,
            'slug' => 'bip-and-the-too-smooth-planet',
            'title' => 'Bip and the Too-Smooth Planet',
            'short_title' => 'The Too-Smooth Planet',
            'description' => 'Everything slides away on a planet polished far too smooth, so Mira goes hunting for the roughness that lets carts and feet hold on again.',
            'place' => 'Skolzyanka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-08-bip-and-the-too-smooth-planet.jpg',
            'file' => 'Mira and the Star Workshop/Episode 8 - Bip and the Too-Smooth Planet.mp4',
            'character' => 'Mira, Bip & Tsepka',
            'duration' => 211,
        ],
        [
            'number' => 9,
            'season' => 1,
            'season_episode' => 9,
            'slug' => 'bip-and-the-city-on-a-balance',
            'title' => 'Bip and the City on a Balance',
            'short_title' => 'The City on a Balance',
            'description' => 'A market city balanced on a single pivot keeps tipping, and Mira discovers that where a weight sits matters far more than how heavy it is.',
            'place' => 'Kachelia',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-09-bip-and-the-city-on-a-balance.jpg',
            'file' => 'Mira and the Star Workshop/Episode 9 - Bip and the City on a Balance.mp4',
            'character' => 'Mira, Bip & Rovnya',
            'duration' => 211,
        ],
        [
            'number' => 10,
            'season' => 1,
            'season_episode' => 10,
            'slug' => 'bip-and-the-heat-that-kept-escaping',
            'title' => 'Bip and the Heat That Kept Escaping',
            'short_title' => 'The Escaping Heat',
            'description' => 'The greenhouses stay cold however much fuel goes on the fire, so Mira stops feeding the flames and starts stopping the warmth from slipping away.',
            'place' => 'Merzlyanka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-10-bip-and-the-heat-that-kept-escaping.jpg',
            'file' => 'Mira and the Star Workshop/Episode 10 - Bip and the Heat That Kept Escaping.mp4',
            'character' => 'Mira, Bip & Tyopa',
            'duration' => 211,
        ],
        [
            'number' => 11,
            'season' => 1,
            'season_episode' => 11,
            'slug' => 'bip-and-the-emptiness-that-holds',
            'title' => 'Bip and the Emptiness That Holds',
            'short_title' => 'The Emptiness That Holds',
            'description' => 'A floating market platform is slowly sinking, and Mira shows that what keeps it up is not weight at all but the emptiness sealed inside.',
            'place' => 'Plavunya',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-11-bip-and-the-emptiness-that-holds.jpg',
            'file' => 'Mira and the Star Workshop/Episode 11 - Bip and the Emptiness That Holds.mp4',
            'character' => 'Mira, Bip & Probka',
            'duration' => 211,
        ],
        [
            'number' => 12,
            'season' => 1,
            'season_episode' => 12,
            'slug' => 'bip-and-the-sail-that-caught-no-wind',
            'title' => 'Bip and the Sail That Caught No Wind',
            'short_title' => 'The Sail and the Wind',
            'description' => 'The windmills stand still on the windiest planet of all, until Mira works out that a slack sail catches nothing and a taut one catches everything.',
            'place' => 'Vetryana',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-12-bip-and-the-sail-that-caught-no-wind.jpg',
            'file' => 'Mira and the Star Workshop/Episode 12 - Bip and the Sail That Caught No Wind.mp4',
            'character' => 'Mira, Bip & Veyka',
            'duration' => 211,
        ],
        [
            'number' => 13,
            'season' => 1,
            'season_episode' => 13,
            'slug' => 'bip-and-the-spring-that-could-not-uncoil',
            'title' => 'Bip and the Spring That Could Not Uncoil',
            'short_title' => 'The Trapped Spring',
            'description' => 'A whole bouncing path has stopped bouncing, and Mira finds the heavy stone blocks that have been quietly pinning every single spring flat.',
            'place' => 'Pruzhinka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-13-bip-and-the-spring-that-could-not-uncoil.jpg',
            'file' => 'Mira and the Star Workshop/Episode 13 - Bip and the Spring That Could Not Uncoil.mp4',
            'character' => 'Mira, Bip & Skoka',
            'duration' => 211,
        ],
        [
            'number' => 14,
            'season' => 1,
            'season_episode' => 14,
            'slug' => 'bip-and-the-water-that-held-on',
            'title' => 'Bip and the Water That Held On',
            'short_title' => 'The Water That Held On',
            'description' => 'Water refuses to climb the ridge pipe to the dry fields, so Mira mends the broken chain of water that has to hold on to itself all the way up.',
            'place' => 'Perevalka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-14-bip-and-the-water-that-held-on.jpg',
            'file' => 'Mira and the Star Workshop/Episode 14 - Bip and the Water That Held On.mp4',
            'character' => 'Mira, Bip & Kapa',
            'duration' => 211,
        ],
        [
            'number' => 15,
            'season' => 1,
            'season_episode' => 15,
            'slug' => 'bip-and-the-seeds-that-needed-time',
            'title' => 'Bip and the Seeds That Needed Time',
            'short_title' => 'The Seeds That Needed Time',
            'description' => 'Seeds on a farming planet never sprout because they are dug up and checked every single day, and Mira teaches the hardest repair of all: leaving them be.',
            'place' => 'Rostyana',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-15-bip-and-the-seeds-that-needed-time.jpg',
            'file' => 'Mira and the Star Workshop/Episode 15 - Bip and the Seeds That Needed Time.mp4',
            'character' => 'Mira, Bip & Seva',
            'duration' => 211,
        ],
        [
            'number' => 16,
            'season' => 1,
            'season_episode' => 16,
            'slug' => 'bip-and-the-thread-that-broke-alone',
            'title' => 'Bip and the Thread That Broke Alone',
            'short_title' => 'The Thread That Broke',
            'description' => 'A rope bridge keeps snapping thread by thread, and Mira shows that fibres too weak alone can carry a whole canyon crossing once they are twisted together.',
            'place' => 'Vervinka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-16-bip-and-the-thread-that-broke-alone.jpg',
            'file' => 'Mira and the Star Workshop/Episode 16 - Bip and the Thread That Broke Alone.mp4',
            'character' => 'Mira, Bip & Pryadka',
            'duration' => 211,
        ],
        [
            'number' => 17,
            'season' => 1,
            'season_episode' => 17,
            'slug' => 'bip-and-the-long-road-upward',
            'title' => 'Bip and the Long Road Upward',
            'short_title' => 'The Long Road Upward',
            'description' => 'A heavy press cannot be shoved straight up onto the terrace, so Mira trades the short steep way for a long gentle ramp that anyone can climb.',
            'place' => 'Podyomka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-17-bip-and-the-long-road-upward.jpg',
            'file' => 'Mira and the Star Workshop/Episode 17 - Bip and the Long Road Upward.mp4',
            'character' => 'Mira, Bip & Katok',
            'duration' => 211,
        ],
        [
            'number' => 18,
            'season' => 1,
            'season_episode' => 18,
            'slug' => 'bip-and-the-sieve-that-chose-for-itself',
            'title' => 'Bip and the Sieve That Chose for Itself',
            'short_title' => 'The Sieve That Chose',
            'description' => 'A yard of mixed grain needs sorting by hand, so Mira builds a sieve with exactly the right holes and lets it do all the choosing on its own.',
            'place' => 'Seyanka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-18-bip-and-the-sieve-that-chose-for-itself.jpg',
            'file' => 'Mira and the Star Workshop/Episode 18 - Bip and the Sieve That Chose for Itself.mp4',
            'character' => 'Mira, Bip & Krupka',
            'duration' => 211,
        ],
        [
            'number' => 19,
            'season' => 1,
            'season_episode' => 19,
            'slug' => 'bip-and-the-shadow-they-agreed-on',
            'title' => 'Bip and the Shadow They Agreed On',
            'short_title' => 'The Agreed Shadow',
            'description' => 'A festival cannot begin because nobody agrees when noon has arrived, so Mira raises a single post and lets its shadow settle the argument.',
            'place' => 'Chasovnya',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-19-bip-and-the-shadow-they-agreed-on.jpg',
            'file' => 'Mira and the Star Workshop/Episode 19 - Bip and the Shadow They Agreed On.mp4',
            'character' => 'Mira, Bip & Polden',
            'duration' => 211,
        ],
        [
            'number' => 20,
            'season' => 1,
            'season_episode' => 20,
            'slug' => 'bip-and-the-stones-that-held-each-other',
            'title' => 'Bip and the Stones That Held Each Other',
            'short_title' => 'Stones That Held Each Other',
            'description' => 'A flat bridge keeps collapsing under the weight of its own stones, so Mira builds an arch in which every stone holds its neighbour up.',
            'place' => 'Arkadia',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-20-bip-and-the-stones-that-held-each-other.jpg',
            'file' => 'Mira and the Star Workshop/Episode 20 - Bip and the Stones That Held Each Other.mp4',
            'character' => 'Mira, Bip & Klinok',
            'duration' => 211,
        ],
        [
            'number' => 21,
            'season' => 3,
            'season_episode' => 1,
            'slug' => 'the-bog-that-swallowed-feet',
            'title' => 'The Bog That Swallowed Feet',
            'short_title' => 'The Swallowing Bog',
            'description' => 'Iskorka sinks into the moss the moment she lands on Topkaya, and Lapa\'s wide feet show Mira how spreading the same weight wider keeps you on top.',
            'place' => 'Topkaya',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-21-the-bog-that-swallowed-feet.jpg',
            'file' => 'Mira and the Star Workshop/Episode 21 - The Bog That Swallowed Feet.mp4',
            'character' => 'Mira, Bip & Lapa',
            'duration' => 216,
        ],
        [
            'number' => 22,
            'season' => 3,
            'season_episode' => 2,
            'slug' => 'the-echo-bridge',
            'title' => 'The Echo Bridge',
            'short_title' => 'The Echo Bridge',
            'description' => 'Mist hides the far side of Otzvonia\'s canyon and nobody knows how long to cut the rope, until Gulko\'s echo and Mira\'s counting measure the gap.',
            'place' => 'Otzvonia',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-22-the-echo-bridge.jpg',
            'file' => 'Mira and the Star Workshop/Episode 22 - The Echo Bridge.mp4',
            'character' => 'Mira, Bip & Gulko',
            'duration' => 217,
        ],
        [
            'number' => 23,
            'season' => 3,
            'season_episode' => 3,
            'slug' => 'the-lake-with-an-ice-lid',
            'title' => 'The Lake With an Ice Lid',
            'short_title' => 'The Ice Lid',
            'description' => 'Ledok fears his lake will freeze to the bottom with the fish inside, until one piece of ice floating in a bowl shows why lakes freeze from the top down.',
            'place' => 'Studenia',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-23-the-lake-with-an-ice-lid.jpg',
            'file' => 'Mira and the Star Workshop/Episode 23 - The Lake With an Ice Lid.mp4',
            'character' => 'Mira, Bip & Ledok',
            'duration' => 215,
        ],
        [
            'number' => 24,
            'season' => 3,
            'season_episode' => 4,
            'slug' => 'the-washing-that-never-dried',
            'title' => 'The Washing That Never Dried',
            'short_title' => 'The Wet Washing',
            'description' => 'On rainy Dozhdinka the washing is kept in heaps to stay safe, which is exactly why it never dries, until two little cloths show what sun and wind need.',
            'place' => 'Dozhdinka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-24-the-washing-that-never-dried.jpg',
            'file' => 'Mira and the Star Workshop/Episode 24 - The Washing That Never Dried.mp4',
            'character' => 'Mira, Bip & Rosa',
            'duration' => 216,
        ],
        [
            'number' => 25,
            'season' => 3,
            'season_episode' => 5,
            'slug' => 'the-sun-that-never-ran-away',
            'title' => 'The Sun That Never Ran Away',
            'short_title' => 'The Runaway Sun',
            'description' => 'Zorik\'s village leaves berries out every evening to coax the sun back, until a lamp and a fruit on a stick show that it is the planet that turns.',
            'place' => 'Vertushka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-25-the-sun-that-never-ran-away.jpg',
            'file' => 'Mira and the Star Workshop/Episode 25 - The Sun That Never Ran Away.mp4',
            'character' => 'Mira, Bip & Zorik',
            'duration' => 217,
        ],
        [
            'number' => 26,
            'season' => 3,
            'season_episode' => 6,
            'slug' => 'the-moon-that-changed-its-shape',
            'title' => 'The Moon That Changed Its Shape',
            'short_title' => 'The Changing Moon',
            'description' => 'Tilya thinks someone is nibbling the moon, until a lamp and a white ball on a stick show her a full, a half and a thin moon without anyone taking a bite.',
            'place' => 'Nochka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-26-the-moon-that-changed-its-shape.jpg',
            'file' => 'Mira and the Star Workshop/Episode 26 - The Moon That Changed Its Shape.mp4',
            'character' => 'Mira, Bip & Tilya',
            'duration' => 216,
        ],
        [
            'number' => 27,
            'season' => 3,
            'season_episode' => 7,
            'slug' => 'the-warm-dark-stones',
            'title' => 'The Warm Dark Stones',
            'short_title' => 'The Warm Dark Stones',
            'description' => 'Tosha only steps on white pebbles because he thinks the black ones hide little fires, until two ice cubes show how dark things soak up the sunshine.',
            'place' => 'Kamenka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-27-the-warm-dark-stones.jpg',
            'file' => 'Mira and the Star Workshop/Episode 27 - The Warm Dark Stones.mp4',
            'character' => 'Mira, Bip & Tosha',
            'duration' => 216,
        ],
        [
            'number' => 28,
            'season' => 3,
            'season_episode' => 8,
            'slug' => 'the-cup-that-stayed-dry',
            'title' => 'The Cup That Stayed Dry',
            'short_title' => 'The Dry Flower',
            'description' => 'Lilka\'s flower always comes out of the water soaking wet, until Mira pushes it under in an upside-down cup and shows that an empty cup is really full of air.',
            'place' => 'Kapelka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-28-the-cup-that-stayed-dry.jpg',
            'file' => 'Mira and the Star Workshop/Episode 28 - The Cup That Stayed Dry.mp4',
            'character' => 'Mira, Bip & Lilka',
            'duration' => 216,
        ],
        [
            'number' => 29,
            'season' => 3,
            'season_episode' => 9,
            'slug' => 'the-lanterns-that-rose-by-themselves',
            'title' => 'The Lanterns That Rose by Themselves',
            'short_title' => 'The Rising Lanterns',
            'description' => 'Motya thinks the village lanterns want to fly away to the stars, until a paper spiral and a warm pebble show that warm air rises and lifts light things with it.',
            'place' => 'Teplynka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-29-the-lanterns-that-rose-by-themselves.jpg',
            'file' => 'Mira and the Star Workshop/Episode 29 - The Lanterns That Rose by Themselves.mp4',
            'character' => 'Mira, Bip & Motya',
            'duration' => 216,
        ],
        [
            'number' => 30,
            'season' => 3,
            'season_episode' => 10,
            'slug' => 'the-drop-that-made-things-bigger',
            'title' => 'The Drop That Made Things Bigger',
            'short_title' => 'The Magic Drop',
            'description' => 'Pipa hopes one drop of water will make her tiny seed grow huge, but a star drawn on paper shows that a round drop only makes things look bigger.',
            'place' => 'Rosinka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-30-the-drop-that-made-things-bigger.jpg',
            'file' => 'Mira and the Star Workshop/Episode 30 - The Drop That Made Things Bigger.mp4',
            'character' => 'Mira, Bip & Pipa',
            'duration' => 217,
        ],
        [
            'number' => 31,
            'season' => 4,
            'season_episode' => 1,
            'slug' => 'the-sea-that-left-salt-behind',
            'title' => 'The Sea That Left Salt Behind',
            'short_title' => 'The Salty Sea',
            'description' => 'Moru thinks the sea makes snow on the rocks every evening, until two saucers in the sun show that water flies away into the air and the salt it carried stays behind.',
            'place' => 'Lagunka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-31-the-sea-that-left-salt-behind.jpg',
            'file' => 'Mira and the Star Workshop/Episode 31 - The Sea That Left Salt Behind.mp4',
            'character' => 'Mira, Bip & Moru',
            'duration' => 217,
        ],
        [
            'number' => 32,
            'season' => 4,
            'season_episode' => 2,
            'slug' => 'the-flowers-that-waited-for-visitors',
            'title' => 'The Flowers That Waited for Visitors',
            'short_title' => 'Waiting Flowers',
            'description' => 'Fia\'s flowers open wide every morning but never make seeds, until Bip comes out yellow with pollen and Fia opens her glass greenhouse to let the bumblebees visit.',
            'place' => 'Tsvetanka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-32-the-flowers-that-waited-for-visitors.jpg',
            'file' => 'Mira and the Star Workshop/Episode 32 - The Flowers That Waited for Visitors.mp4',
            'character' => 'Mira, Bip & Fia',
            'duration' => 217,
        ],
        [
            'number' => 33,
            'season' => 4,
            'season_episode' => 3,
            'slug' => 'the-creatures-nobody-could-see',
            'title' => 'The Creatures Nobody Could See',
            'short_title' => 'Tiny Creatures',
            'description' => 'Tuti\'s pond turns greener by itself and her fish nibble at nothing, until Mira\'s little microscope shows a whole world of tiny living things in a single drop.',
            'place' => 'Prudinka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-33-the-creatures-nobody-could-see.jpg',
            'file' => 'Mira and the Star Workshop/Episode 33 - The Creatures Nobody Could See.mp4',
            'character' => 'Mira, Bip & Tuti',
            'duration' => 217,
        ],
        [
            'number' => 34,
            'season' => 4,
            'season_episode' => 4,
            'slug' => 'the-square-wheels',
            'title' => 'The Square Wheels',
            'short_title' => 'Square Wheels',
            'description' => 'Kubi sweeps his road smooth but his apple cart still bumps, until a pencil on a string and four round slices of log show why only round wheels roll without a bump.',
            'place' => 'Kubinka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-34-the-square-wheels.jpg',
            'file' => 'Mira and the Star Workshop/Episode 34 - The Square Wheels.mp4',
            'character' => 'Mira, Bip & Kubi',
            'duration' => 214,
        ],
        [
            'number' => 35,
            'season' => 4,
            'season_episode' => 5,
            'slug' => 'the-paper-bridge',
            'title' => 'The Paper Bridge',
            'short_title' => 'The Paper Bridge',
            'description' => 'Tobik thinks paper is too weak to carry his toy car over the stream, until a zigzag fold and a tight paper tube show that strength is in the shape.',
            'place' => 'Listik',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-35-the-paper-bridge.jpg',
            'file' => 'Mira and the Star Workshop/Episode 35 - The Paper Bridge.mp4',
            'character' => 'Mira, Bip & Tobik',
            'duration' => 216,
        ],
        [
            'number' => 36,
            'season' => 4,
            'season_episode' => 6,
            'slug' => 'the-fog-catchers',
            'title' => 'The Fog Catchers',
            'short_title' => 'Fog Catchers',
            'description' => 'It never rains on Tumanka and Ula\'s well is dry, until Bip\'s dew-covered dome shows that fog is tiny drops and a net cloth over a bucket can catch them.',
            'place' => 'Tumanka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-36-the-fog-catchers.jpg',
            'file' => 'Mira and the Star Workshop/Episode 36 - The Fog Catchers.mp4',
            'character' => 'Mira, Bip & Ula',
            'duration' => 216,
        ],
        [
            'number' => 37,
            'season' => 4,
            'season_episode' => 7,
            'slug' => 'the-stars-that-showed-the-way',
            'title' => 'The Stars That Showed the Way',
            'short_title' => 'The Steady Star',
            'description' => 'Nomi gets lost in the tall golden grass every night, until Mira shows her that stars make pictures you can learn and one steady star always points the way home.',
            'place' => 'Travinka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-37-the-stars-that-showed-the-way.jpg',
            'file' => 'Mira and the Star Workshop/Episode 37 - The Stars That Showed the Way.mp4',
            'character' => 'Mira, Bip & Nomi',
            'duration' => 216,
        ],
        [
            'number' => 38,
            'season' => 4,
            'season_episode' => 8,
            'slug' => 'the-seeds-that-flew-away',
            'title' => 'The Seeds That Flew Away',
            'short_title' => 'Flying Seeds',
            'description' => 'Dimi thinks her seeds keep flying away because they don\'t like their home, until she learns that seeds go exploring on parachutes, spinners and fur to find their own space and sun.',
            'place' => 'Pushinka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-38-the-seeds-that-flew-away.jpg',
            'file' => 'Mira and the Star Workshop/Episode 38 - The Seeds That Flew Away.mp4',
            'character' => 'Mira, Bip & Dimi',
            'duration' => 216,
        ],
        [
            'number' => 39,
            'season' => 4,
            'season_episode' => 9,
            'slug' => 'the-sand-clock',
            'title' => 'The Sand Clock',
            'short_title' => 'The Sand Clock',
            'description' => 'Sami\'s flatbread burns one day and stays raw the next, until Mira joins two little jars into a sand clock and shows that time runs evenly when you have something steady to watch.',
            'place' => 'Peschanka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-39-the-sand-clock.jpg',
            'file' => 'Mira and the Star Workshop/Episode 39 - The Sand Clock.mp4',
            'character' => 'Mira, Bip & Sami',
            'duration' => 216,
        ],
        [
            'number' => 40,
            'season' => 4,
            'season_episode' => 10,
            'slug' => 'the-cave-full-of-little-lights',
            'title' => 'The Cave Full of Little Lights',
            'short_title' => 'The Glowing Cave',
            'description' => 'Tisha believes fallen stars live in her cave, until Bip\'s bright eyes make the lights fade and Mira explains they are tiny glowing creatures that shine to catch their supper.',
            'place' => 'Grotinka',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-40-the-cave-full-of-little-lights.jpg',
            'file' => 'Mira and the Star Workshop/Episode 40 - The Cave Full of Little Lights.mp4',
            'character' => 'Mira, Bip & Tisha',
            'duration' => 216,
        ],
    ];

    applySeasonSplit($episodes);

    foreach ($episodes as &$episode) {
        $episode['watch_url'] = '/story/' . $episode['slug'];
        $episode['media_url'] = '/media/story/' . $episode['slug'];
        $episode['world_slug'] = 'star-workshop';
        // Built from the series-wide number, never the per-season one, so the
        // stored objects stay put when the series is re-grouped into seasons.
        $episode['r2_key'] = sprintf(
            'stories/mira-star-workshop/season-1/episode-%02d-%s.mp4',
            (int) $episode['number'],
            (string) $episode['slug']
        );
        $episode['language'] = 'English audio';
        $episode['category'] = 'Mira and the Star Workshop';
        $episode['is_free'] = isDemoEpisode($episode) ? 1 : 0;
        $episode['aspect_ratio'] = '16:9';
        // Season 3 (21 on) carries its measured length; 1-20 keep the series-wide figure.
        $episode['duration'] = (int) $episode['number'] > 20 ? (int) $episode['duration'] : 211;
    }
    unset($episode);

    return $episodes = localizeEpisodes($episodes, 'star-workshop');
}

/**
 * @return array<int, array<string, mixed>>
 */
function getPushEpisodes(): array
{
    static $episodes = null;
    if ($episodes !== null) {
        return $episodes;
    }

    $episodes = [
        [
            'number' => 1,
            'season' => 1,
            'season_episode' => 1,
            'slug' => 'where-do-people-go-in-the-morning',
            'title' => 'Where Do People Go in the Morning?',
            'short_title' => 'Where People Go',
            'description' => 'Tim disappears behind the white door every morning, so Push works out that a rainstorm must live in there and packs a rescue kit for his friend.',
            'place' => 'The Bathroom Door',
            'poster' => '/assets/images/episodes/push-big-questions/episode-01-where-do-people-go-in-the-morning.jpg',
            'file' => 'Push and the Big Questions/Episode 1 - Where Do People Go in the Morning.mp4',
            'character' => 'Push & Tim',
            'duration' => 219,
        ],
        [
            'number' => 2,
            'season' => 1,
            'season_episode' => 2,
            'slug' => 'why-people-hide-food-in-a-cold-cave',
            'title' => 'Why Do People Hide Food in a Cold Cave?',
            'short_title' => 'The Cold Cave',
            'description' => 'Push finds the cold cave where the family keeps its food and decides one very large piece of cheese has been imprisoned long enough.',
            'place' => 'The Kitchen',
            'poster' => '/assets/images/episodes/push-big-questions/episode-02-why-people-hide-food-in-a-cold-cave.jpg',
            'file' => 'Push and the Big Questions/Episode 2 - Why Do People Hide Food in a Cold Cave.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 3,
            'season' => 1,
            'season_episode' => 3,
            'slug' => 'who-steals-my-toys-every-night',
            'title' => 'Who Steals My Toys Every Night?',
            'short_title' => 'Who Steals My Toys',
            'description' => 'Toys keep vanishing overnight, so Push stakes out the living room in the dark to catch the round grey thief red-handed.',
            'place' => 'The Living Room',
            'poster' => '/assets/images/episodes/push-big-questions/episode-03-who-steals-my-toys-every-night.jpg',
            'file' => 'Push and the Big Questions/Episode 3 - Who Steals My Toys Every Night.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 4,
            'season' => 1,
            'season_episode' => 4,
            'slug' => 'why-do-windows-start-to-cry',
            'title' => 'Why Do Windows Start to Cry?',
            'short_title' => 'When Windows Cry',
            'description' => 'Rain runs down the glass and Push is certain the house has become sad, so he sets out to comfort a window that only needs the weather to pass.',
            'place' => 'The Window Seat',
            'poster' => '/assets/images/episodes/push-big-questions/episode-04-why-do-windows-start-to-cry.jpg',
            'file' => 'Push and the Big Questions/Episode 4 - Why Do Windows Start to Cry.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 5,
            'season' => 1,
            'season_episode' => 5,
            'slug' => 'where-does-the-sun-go',
            'title' => 'Where Does the Sun Go?',
            'short_title' => 'Where the Sun Goes',
            'description' => 'Push\'s favourite warm patch keeps shrinking, so he follows the last of the sunlight across the yard to find out where it goes at night.',
            'place' => 'The Sunset Yard',
            'poster' => '/assets/images/episodes/push-big-questions/episode-05-where-does-the-sun-go.jpg',
            'file' => 'Push and the Big Questions/Episode 5 - Where Does the Sun Go.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 6,
            'season' => 1,
            'season_episode' => 6,
            'slug' => 'why-does-the-tree-wave-its-paws',
            'title' => 'Why Does the Tree Wave Its Paws?',
            'short_title' => 'The Waving Tree',
            'description' => 'The old oak keeps waving its branches and Push wants to know who it is calling, until Tim introduces him to something you can feel but never see.',
            'place' => 'The Backyard Oak',
            'poster' => '/assets/images/episodes/push-big-questions/episode-06-why-does-the-tree-wave-its-paws.jpg',
            'file' => 'Push and the Big Questions/Episode 6 - Why Does the Tree Wave Its Paws.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 7,
            'season' => 1,
            'season_episode' => 7,
            'slug' => 'why-do-people-close-their-eyes-at-night',
            'title' => 'Why Do People Close Their Eyes at Night?',
            'short_title' => 'Closed Eyes',
            'description' => 'Tim shuts his eyes and stops answering, so Push keeps watch on the pillow all night to work out where his friend has quietly gone.',
            'place' => 'The Bedroom',
            'poster' => '/assets/images/episodes/push-big-questions/episode-07-why-do-people-close-their-eyes-at-night.jpg',
            'file' => 'Push and the Big Questions/Episode 7 - Why Do People Close Their Eyes at Night.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 8,
            'season' => 1,
            'season_episode' => 8,
            'slug' => 'why-tim-wears-different-fur-every-day',
            'title' => 'Why Does Tim Wear Different Fur Every Day?',
            'short_title' => 'A Different Fur',
            'description' => 'Tim turns up in a new coat every single morning, and Push goes looking for the place a boy must keep all his spare fur.',
            'place' => 'The Wardrobe',
            'poster' => '/assets/images/episodes/push-big-questions/episode-08-why-tim-wears-different-fur-every-day.jpg',
            'file' => 'Push and the Big Questions/Episode 8 - Why Does Tim Wear Different Fur Every Day.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 9,
            'season' => 1,
            'season_episode' => 9,
            'slug' => 'why-big-boxes-come-by-themselves',
            'title' => 'Why Do Big Boxes Come by Themselves?',
            'short_title' => 'The Walking Boxes',
            'description' => 'Large boxes keep arriving at the front door on their own, so Push investigates how they walk and what they might be hiding inside.',
            'place' => 'The Front Hall',
            'poster' => '/assets/images/episodes/push-big-questions/episode-09-why-big-boxes-come-by-themselves.jpg',
            'file' => 'Push and the Big Questions/Episode 9 - Why Do Big Boxes Come by Themselves.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 10,
            'season' => 1,
            'season_episode' => 10,
            'slug' => 'why-does-the-door-talk-by-itself',
            'title' => 'Why Does the Door Talk by Itself?',
            'short_title' => 'The Talking Door',
            'description' => 'A voice comes out of the wall beside the door, and Push answers it very politely before Tim shows him who is really on the other end.',
            'place' => 'The Front Door',
            'poster' => '/assets/images/episodes/push-big-questions/episode-10-why-does-the-door-talk-by-itself.jpg',
            'file' => 'Push and the Big Questions/Episode 10 - Why Does the Door Talk by Itself.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 11,
            'season' => 1,
            'season_episode' => 11,
            'slug' => 'why-the-box-gives-back-the-wrong-bread',
            'title' => 'Why Does the Box Give Back the Wrong Bread?',
            'short_title' => 'The Wrong Bread',
            'description' => 'Bread goes into the box soft and pale and comes back dark and hard, so Push mounts a rescue operation to save the loaf from whatever is swapping it.',
            'place' => 'The Kitchen Counter',
            'poster' => '/assets/images/episodes/push-big-questions/episode-11-why-the-box-gives-back-the-wrong-bread.jpg',
            'file' => 'Push and the Big Questions/Episode 11 - Why Does the Box Give Back the Wrong Bread.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 12,
            'season' => 1,
            'season_episode' => 12,
            'slug' => 'why-clothes-spin-in-a-round-window',
            'title' => 'Why Do Clothes Spin in a Round Window?',
            'short_title' => 'The Round Window',
            'description' => 'A shirt is trapped behind a round window going round and round, so Push sets out to free it and hides the rest of the laundry somewhere safe.',
            'place' => 'The Round Window',
            'poster' => '/assets/images/episodes/push-big-questions/episode-12-why-clothes-spin-in-a-round-window.jpg',
            'file' => 'Push and the Big Questions/Episode 12 - Why Do Clothes Spin in a Round Window.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 13,
            'season' => 1,
            'season_episode' => 13,
            'slug' => 'where-tim-hides-the-little-sun',
            'title' => 'Where Does Tim Hide the Little Sun?',
            'short_title' => 'The Little Sun',
            'description' => 'A small sun lives in the wall and shines only when Tim allows it, so Push leaves out a bowl for it and investigates who keeps sending it away.',
            'place' => 'The Living Room Lamp',
            'poster' => '/assets/images/episodes/push-big-questions/episode-13-where-tim-hides-the-little-sun.jpg',
            'file' => 'Push and the Big Questions/Episode 13 - Where Does Tim Hide the Little Sun.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 14,
            'season' => 1,
            'season_episode' => 14,
            'slug' => 'why-the-flower-drinks-but-never-eats',
            'title' => 'Why Does the Flower Drink but Never Eat?',
            'short_title' => 'The Flower That Drinks',
            'description' => 'The flower on the windowsill is given water but never a single crumb, so Push brings it dinner and a blanket before Tim explains what plants live on.',
            'place' => 'The Windowsill',
            'poster' => '/assets/images/episodes/push-big-questions/episode-14-why-the-flower-drinks-but-never-eats.jpg',
            'file' => 'Push and the Big Questions/Episode 14 - Why Does the Flower Drink but Never Eat.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 15,
            'season' => 1,
            'season_episode' => 15,
            'slug' => 'why-only-the-ball-bounces',
            'title' => 'Why Does the Ball Bounce When Nothing Else Does?',
            'short_title' => 'Only the Ball Bounces',
            'description' => 'Everything in the park lies still except the ball, so Push decides it must be alive and tries to teach it manners before finding out what is inside.',
            'place' => 'The Park',
            'poster' => '/assets/images/episodes/push-big-questions/episode-15-why-only-the-ball-bounces.jpg',
            'file' => 'Push and the Big Questions/Episode 15 - Why Does the Ball Bounce When Nothing Else Does.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 16,
            'season' => 1,
            'season_episode' => 16,
            'slug' => 'why-people-change-their-paws-at-the-door',
            'title' => 'Why Do People Change Their Paws at the Door?',
            'short_title' => 'Changing Paws',
            'description' => 'Tim swaps his paws every time he crosses the doorway, so Push tries on a pair himself and works out why his own never come off.',
            'place' => 'The Front Door',
            'poster' => '/assets/images/episodes/push-big-questions/episode-16-why-people-change-their-paws-at-the-door.jpg',
            'file' => 'Push and the Big Questions/Episode 16 - Why Do People Change Their Paws at the Door.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 17,
            'season' => 1,
            'season_episode' => 17,
            'slug' => 'why-does-the-kettle-breathe',
            'title' => 'Why Does the Kettle Breathe?',
            'short_title' => 'The Kettle Breathes',
            'description' => 'The kettle breathes white clouds out of its spout, so Push tries to catch one and to stop the breathing, then discovers where the water went.',
            'place' => 'The Kitchen Stove',
            'poster' => '/assets/images/episodes/push-big-questions/episode-17-why-does-the-kettle-breathe.jpg',
            'file' => 'Push and the Big Questions/Episode 17 - Why Does the Kettle Breathe.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 18,
            'season' => 1,
            'season_episode' => 18,
            'slug' => 'why-a-black-cat-always-follows-me',
            'title' => 'Why Does a Black Cat Always Follow Me?',
            'short_title' => 'The Black Cat',
            'description' => 'A silent black cat copies Push everywhere and never says hello, so Push tries everything to make friends before Tim shows him what a shadow is.',
            'place' => 'The Garden Path',
            'poster' => '/assets/images/episodes/push-big-questions/episode-18-why-a-black-cat-always-follows-me.jpg',
            'file' => 'Push and the Big Questions/Episode 18 - Why Does a Black Cat Always Follow Me.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 19,
            'season' => 1,
            'season_episode' => 19,
            'slug' => 'why-does-the-box-make-wind',
            'title' => 'Why Does the Box Make Wind?',
            'short_title' => 'The Box That Makes Wind',
            'description' => 'A box in the hot living room blows wind in only one direction, so Push decides to show it the rest of the room and turns the place upside down.',
            'place' => 'The Hot Living Room',
            'poster' => '/assets/images/episodes/push-big-questions/episode-19-why-does-the-box-make-wind.jpg',
            'file' => 'Push and the Big Questions/Episode 19 - Why Does the Box Make Wind.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 20,
            'season' => 1,
            'season_episode' => 20,
            'slug' => 'why-bury-food-nobody-eats',
            'title' => 'Why Bury Food Nobody Eats?',
            'short_title' => 'Food That Grows',
            'description' => 'Tim buries perfectly good seeds in the garden, so Push digs them up to rescue them, then waits many days to learn what burying was for.',
            'place' => 'The Garden Bed',
            'poster' => '/assets/images/episodes/push-big-questions/episode-20-why-bury-food-nobody-eats.jpg',
            'file' => 'Push and the Big Questions/Episode 20 - Why Bury Food Nobody Eats.mp4',
            'character' => 'Push & Tim',
            'duration' => 220,
        ],
        [
            'number' => 21,
            'season' => 3,
            'season_episode' => 1,
            'slug' => 'a-blanket-for-the-old-oak',
            'title' => 'A Blanket for the Old Oak',
            'short_title' => 'A Blanket for the Oak',
            'description' => 'The old oak is dropping all its leaves, so Push decides it is moulting and will freeze and tucks it in with a blanket of leaves, until Tim shows him the buds waiting for spring.',
            'place' => 'The Backyard Oak',
            'poster' => '/assets/images/episodes/push-big-questions/episode-21-a-blanket-for-the-old-oak.jpg',
            'file' => 'Push and the Big Questions/Episode 21 - A Blanket for the Old Oak.mp4',
            'character' => 'Push & Tim',
            'duration' => 210,
        ],
        [
            'number' => 22,
            'season' => 3,
            'season_episode' => 2,
            'slug' => 'the-pencil-that-made-tim-tall',
            'title' => 'The Pencil That Made Tim Tall',
            'short_title' => 'The Growing Pencil',
            'description' => 'Every new pencil mark on the door frame is higher, so Push hides the pencil before it pulls Tim up to the ceiling, then learns that children simply grow.',
            'place' => 'The Kitchen Door Frame',
            'poster' => '/assets/images/episodes/push-big-questions/episode-22-the-pencil-that-made-tim-tall.jpg',
            'file' => 'Push and the Big Questions/Episode 22 - The Pencil That Made Tim Tall.mp4',
            'character' => 'Push & Tim',
            'duration' => 209,
        ],
        [
            'number' => 23,
            'season' => 3,
            'season_episode' => 3,
            'slug' => 'the-balloon-who-missed-the-sky',
            'title' => 'The Balloon Who Missed the Sky',
            'short_title' => 'The Balloon and the Sky',
            'description' => 'Push decides the red balloon is homesick for the sky and lets it go, until Tim catches the string just in time and explains the light air inside.',
            'place' => 'The Backyard',
            'poster' => '/assets/images/episodes/push-big-questions/episode-23-the-balloon-who-missed-the-sky.jpg',
            'file' => 'Push and the Big Questions/Episode 23 - The Balloon Who Missed the Sky.mp4',
            'character' => 'Push & Tim',
            'duration' => 214,
        ],
        [
            'number' => 24,
            'season' => 3,
            'season_episode' => 4,
            'slug' => 'dinner-for-the-moon',
            'title' => 'Dinner for the Moon',
            'short_title' => 'Dinner for the Moon',
            'description' => 'The moon follows them home every evening, so Push brings it his dinner bowl, and Tim shows why something very far away seems to walk along with you.',
            'place' => 'The Night Garden',
            'poster' => '/assets/images/episodes/push-big-questions/episode-24-dinner-for-the-moon.jpg',
            'file' => 'Push and the Big Questions/Episode 24 - Dinner for the Moon.mp4',
            'character' => 'Push & Tim',
            'duration' => 206,
        ],
        [
            'number' => 25,
            'season' => 3,
            'season_episode' => 5,
            'slug' => 'the-shy-wall',
            'title' => 'The Shy Wall',
            'short_title' => 'The Shy Wall',
            'description' => 'Tim keeps talking to the wall with his eyes shut, so Push tries to cheer up the shy wall with his ball, until he learns the rules of hide-and-seek.',
            'place' => 'The Hallway Wall',
            'poster' => '/assets/images/episodes/push-big-questions/episode-25-the-shy-wall.jpg',
            'file' => 'Push and the Big Questions/Episode 25 - The Shy Wall.mp4',
            'character' => 'Push & Tim',
            'duration' => 214,
        ],
        [
            'number' => 26,
            'season' => 3,
            'season_episode' => 6,
            'slug' => 'the-puddle-in-the-sky',
            'title' => 'The Puddle in the Sky',
            'short_title' => 'The Puddle in the Sky',
            'description' => 'After the rain Push finds the sky lying in a puddle and guards it, until Tim shows him that the water is only a mirror and the sky is still up above.',
            'place' => 'The Garden Path',
            'poster' => '/assets/images/episodes/push-big-questions/episode-26-the-puddle-in-the-sky.jpg',
            'file' => 'Push and the Big Questions/Episode 26 - The Puddle in the Sky.mp4',
            'character' => 'Push & Tim',
            'duration' => 213,
        ],
        [
            'number' => 27,
            'season' => 3,
            'season_episode' => 7,
            'slug' => 'pictures-on-the-frosty-window',
            'title' => 'Pictures on the Frosty Window',
            'short_title' => 'The Frosty Window',
            'description' => 'New silver pictures cover the window every winter morning, so Push waits all night for the secret artist, until Tim explains how cold glass makes frost.',
            'place' => 'The Bedroom Window',
            'poster' => '/assets/images/episodes/push-big-questions/episode-27-pictures-on-the-frosty-window.jpg',
            'file' => 'Push and the Big Questions/Episode 27 - Pictures on the Frosty Window.mp4',
            'character' => 'Push & Tim',
            'duration' => 206,
        ],
        [
            'number' => 28,
            'season' => 3,
            'season_episode' => 8,
            'slug' => 'the-sound-in-the-seashell',
            'title' => 'The Sound in the Seashell',
            'short_title' => 'The Seashell Sea',
            'description' => 'Push is sure a tiny sea lives inside the seashell and brings it a bowl of water, until an empty cup turns out to whisper just the same.',
            'place' => 'The Living Room Rug',
            'poster' => '/assets/images/episodes/push-big-questions/episode-28-the-sound-in-the-seashell.jpg',
            'file' => 'Push and the Big Questions/Episode 28 - The Sound in the Seashell.mp4',
            'character' => 'Push & Tim',
            'duration' => 213,
        ],
        [
            'number' => 29,
            'season' => 3,
            'season_episode' => 9,
            'slug' => 'the-apple-that-turned-brown',
            'title' => 'The Apple That Turned Brown',
            'short_title' => 'The Brown Apple',
            'description' => 'The apple slices go brown while they wait, so Push decides they are sunburnt and covers them with a napkin, until a whole apple shows what the skin is for.',
            'place' => 'The Kitchen Table',
            'poster' => '/assets/images/episodes/push-big-questions/episode-29-the-apple-that-turned-brown.jpg',
            'file' => 'Push and the Big Questions/Episode 29 - The Apple That Turned Brown.mp4',
            'character' => 'Push & Tim',
            'duration' => 206,
        ],
        [
            'number' => 30,
            'season' => 3,
            'season_episode' => 10,
            'slug' => 'the-cloud-that-looked-like-push',
            'title' => 'The Cloud That Looked Like Push',
            'short_title' => 'The Cat in the Sky',
            'description' => 'Push spots a cloud cat in the sky and invites his sky brother to play, until the wind turns it into a fish and Tim explains what clouds are made of.',
            'place' => 'The Garden Lawn',
            'poster' => '/assets/images/episodes/push-big-questions/episode-30-the-cloud-that-looked-like-push.jpg',
            'file' => 'Push and the Big Questions/Episode 30 - The Cloud That Looked Like Push.mp4',
            'character' => 'Push & Tim',
            'duration' => 211,
        ],
        [
            'number' => 31,
            'season' => 4,
            'season_episode' => 1,
            'slug' => 'the-leaves-that-changed-color',
            'title' => 'The Leaves That Changed Color',
            'short_title' => 'The Golden Leaves',
            'description' => 'Push decides someone painted the tree gold overnight and tries to wash a leaf green again, until Tim explains where the yellow was hiding all summer.',
            'place' => 'The Autumn Garden',
            'poster' => '/assets/images/episodes/push-big-questions/episode-31-the-leaves-that-changed-color.jpg',
            'file' => 'Push and the Big Questions/Episode 31 - The Leaves That Changed Color.mp4',
            'character' => 'Push & Tim',
            'duration' => 212,
        ],
        [
            'number' => 32,
            'season' => 4,
            'season_episode' => 2,
            'slug' => 'the-thunder-drum',
            'title' => 'The Thunder Drum',
            'short_title' => 'The Thunder Drum',
            'description' => 'Push hides from a giant banging a sky drum and asks him to play more quietly, until Tim shows him what thunder is and how to count how far away the storm is.',
            'place' => 'Tim\'s Bedroom',
            'poster' => '/assets/images/episodes/push-big-questions/episode-32-the-thunder-drum.jpg',
            'file' => 'Push and the Big Questions/Episode 32 - The Thunder Drum.mp4',
            'character' => 'Push & Tim',
            'duration' => 207,
        ],
        [
            'number' => 33,
            'season' => 4,
            'season_episode' => 3,
            'slug' => 'the-yawn-that-went-around',
            'title' => 'The Yawn That Went Around',
            'short_title' => 'The Yawn Bug',
            'description' => 'Push is sure a yawn is an invisible bug jumping from Tim to him and sets out to catch it in a box, then learns why friends catch each other\'s yawns.',
            'place' => 'The Living Room',
            'poster' => '/assets/images/episodes/push-big-questions/episode-33-the-yawn-that-went-around.jpg',
            'file' => 'Push and the Big Questions/Episode 33 - The Yawn That Went Around.mp4',
            'character' => 'Push & Tim',
            'duration' => 210,
        ],
        [
            'number' => 34,
            'season' => 4,
            'season_episode' => 4,
            'slug' => 'the-spoon-mirror',
            'title' => 'The Spoon Mirror',
            'short_title' => 'The Spoon Kitten',
            'description' => 'Push finds an upside-down kitten living in a spoon, flips the spoon to rescue him and meets one with a giant nose, until Tim explains curved mirrors.',
            'place' => 'The Kitchen',
            'poster' => '/assets/images/episodes/push-big-questions/episode-34-the-spoon-mirror.jpg',
            'file' => 'Push and the Big Questions/Episode 34 - The Spoon Mirror.mp4',
            'character' => 'Push & Tim',
            'duration' => 210,
        ],
        [
            'number' => 35,
            'season' => 4,
            'season_episode' => 5,
            'slug' => 'the-rainbow-on-the-floor',
            'title' => 'The Rainbow on the Floor',
            'short_title' => 'The Floor Rainbow',
            'description' => 'A small rainbow lands on the floor and Push tries to catch it with his paws and a box, until Tim\'s glass of water shows how sunlight holds every colour.',
            'place' => 'The Sunny Window',
            'poster' => '/assets/images/episodes/push-big-questions/episode-35-the-rainbow-on-the-floor.jpg',
            'file' => 'Push and the Big Questions/Episode 35 - The Rainbow on the Floor.mp4',
            'character' => 'Push & Tim',
            'duration' => 207,
        ],
        [
            'number' => 36,
            'season' => 4,
            'season_episode' => 6,
            'slug' => 'the-morning-dew',
            'title' => 'The Morning Dew',
            'short_title' => 'Morning Dew',
            'description' => 'Push guards the lawn all night to catch the stars he thinks splash the grass, until a cold glass from the fridge shows that dew is invisible water in the air turning into drops on cold grass.',
            'place' => 'The Garden at Dawn',
            'poster' => '/assets/images/episodes/push-big-questions/episode-36-the-morning-dew.jpg',
            'file' => 'Push and the Big Questions/Episode 36 - The Morning Dew.mp4',
            'character' => 'Push & Tim',
            'duration' => 216,
        ],
        [
            'number' => 37,
            'season' => 4,
            'season_episode' => 7,
            'slug' => 'tims-hiccups',
            'title' => 'Tim\'s Hiccups',
            'short_title' => 'Hiccups',
            'description' => 'Push tries to scare away the frog he thinks is jumping in Tim\'s tummy, until Tim learns that hiccups come from a breathing muscle that jumps when you drink too fast, and slow breaths calm it.',
            'place' => 'The Kitchen',
            'poster' => '/assets/images/episodes/push-big-questions/episode-37-tims-hiccups.jpg',
            'file' => 'Push and the Big Questions/Episode 37 - Tim\'s Hiccups.mp4',
            'character' => 'Push & Tim',
            'duration' => 209,
        ],
        [
            'number' => 38,
            'season' => 4,
            'season_episode' => 8,
            'slug' => 'the-purring-puzzle',
            'title' => 'The Purring Puzzle',
            'short_title' => 'The Purr',
            'description' => 'Push hunts for the button on the little motor he thinks hums inside him, until Tim hums and they both feel how tiny muscles in the throat tremble when a cat feels cosy.',
            'place' => 'The Living Room',
            'poster' => '/assets/images/episodes/push-big-questions/episode-38-the-purring-puzzle.jpg',
            'file' => 'Push and the Big Questions/Episode 38 - The Purring Puzzle.mp4',
            'character' => 'Push & Tim',
            'duration' => 213,
        ],
        [
            'number' => 39,
            'season' => 4,
            'season_episode' => 9,
            'slug' => 'the-jelly-that-set',
            'title' => 'The Jelly That Set',
            'short_title' => 'The Jelly',
            'description' => 'Push puts his milk in the fridge hoping the cold will turn it into jelly, and learns that jelly powder has tiny threads that link into a net in the cold and hold the juice.',
            'place' => 'The Kitchen',
            'poster' => '/assets/images/episodes/push-big-questions/episode-39-the-jelly-that-set.jpg',
            'file' => 'Push and the Big Questions/Episode 39 - The Jelly That Set.mp4',
            'character' => 'Push & Tim',
            'duration' => 209,
        ],
        [
            'number' => 40,
            'season' => 4,
            'season_episode' => 10,
            'slug' => 'the-first-snowflake',
            'title' => 'The First Snowflake',
            'short_title' => 'The First Snowflake',
            'description' => 'Push catches a feather he thinks fell from a pillow fight in the clouds, but it melts into a drop indoors, and dark paper in the cold shows that every snowflake is a tiny six-pointed piece of ice.',
            'place' => 'The Snowy Garden',
            'poster' => '/assets/images/episodes/push-big-questions/episode-40-the-first-snowflake.jpg',
            'file' => 'Push and the Big Questions/Episode 40 - The First Snowflake.mp4',
            'character' => 'Push & Tim',
            'duration' => 218,
        ],
    ];

    applySeasonSplit($episodes);

    foreach ($episodes as &$episode) {
        $episode['watch_url'] = '/story/' . $episode['slug'];
        $episode['media_url'] = '/media/story/' . $episode['slug'];
        $episode['world_slug'] = 'push-questions';
        // Built from the series-wide number, never the per-season one, so the
        // stored objects stay put when the series is re-grouped into seasons.
        $episode['r2_key'] = sprintf(
            'stories/push-big-questions/season-1/episode-%02d-%s.mp4',
            (int) $episode['number'],
            (string) $episode['slug']
        );
        $episode['language'] = 'English audio';
        $episode['category'] = 'Push and the Big Questions';
        $episode['is_free'] = isDemoEpisode($episode) ? 1 : 0;
        $episode['aspect_ratio'] = '16:9';
        // Season 3 (21 on) carries its measured length; 1-20 keep the series-wide figure.
        $episode['duration'] = (int) $episode['number'] > 20 ? (int) $episode['duration'] : 220;
    }
    unset($episode);

    return $episodes = localizeEpisodes($episodes, 'push-questions');
}

/**
 * @return array<int, array<string, mixed>>
 */
function getCityEpisodes(): array
{
    static $episodes = null;
    if ($episodes !== null) {
        return $episodes;
    }

    $crew = 'Bobo, Zizi, Tiko, Pixi, Max & Ruby';

    $episodes = [
        [
            'number' => 1,
            'season_episode' => 1,
            'slug' => 'the-cake-that-would-not-ride-straight',
            'title' => 'The Cake That Would Not Ride Straight',
            'short_title' => 'The Tilting Cake',
            'description' => 'Bobo must carry a three-tier cake to the lighthouse party, but every roundabout tips it, until Pixi notices how a keyring hangs level in Zizi\'s taxi.',
            'place' => 'The Lighthouse Party',
            'duration' => 211,
            'character' => 'Bobo, Zizi, Tiko & Pixi',
        ],
        [
            'number' => 2,
            'season_episode' => 2,
            'slug' => 'the-day-without-a-siren',
            'title' => 'The Day Without a Siren',
            'short_title' => 'A Day Without a Siren',
            'description' => 'Ruby promises to spend one whole day without her siren, and has to find quieter ways to clear a road, rescue a cart and warn her friends.',
            'place' => 'Market Street',
            'duration' => 217,
            'character' => 'Ruby, Pixi, Bobo & Max',
        ],
        [
            'number' => 3,
            'season_episode' => 3,
            'slug' => 'the-biggest-bubble-in-town',
            'title' => 'The Biggest Bubble in Town',
            'short_title' => 'The Biggest Bubble',
            'description' => 'A giant soap bubble drifts out of the fountain with Tiko inside it, and the crew must bring it down gently without popping it.',
            'place' => 'The Fountain Square',
            'duration' => 217,
            'character' => 'Pixi, Tiko & Max',
        ],
        [
            'number' => 4,
            'season_episode' => 4,
            'slug' => 'where-did-the-road-markings-go',
            'title' => 'Where Did the Road Markings Go?',
            'short_title' => 'The Missing Markings',
            'description' => 'An over-eager wash has scrubbed every line off the streets, so the crew invent temporary markings until proper ones can be laid.',
            'place' => 'The Unmarked Streets',
            'duration' => 215,
            'character' => 'Zizi, Pixi, Bobo & Max',
        ],
        [
            'number' => 5,
            'season_episode' => 5,
            'slug' => 'pixi-and-the-too-narrow-tunnel',
            'title' => 'Pixi and the Too-Narrow Tunnel',
            'short_title' => 'The Narrow Tunnel',
            'description' => 'Bobo cannot fit through the old tunnel, so tiny Pixi slips inside to find out what has quietly been making it narrower.',
            'place' => 'The Old Tunnel',
            'duration' => 217,
            'character' => 'Bobo, Pixi & Tiko',
        ],
        [
            'number' => 6,
            'season_episode' => 6,
            'slug' => 'the-digger-who-feared-a-butterfly',
            'title' => 'The Digger Who Was Afraid of a Butterfly',
            'short_title' => 'Afraid of a Butterfly',
            'description' => 'Max freezes solid whenever a butterfly lands on him, so the crew build the butterflies a flowerbed of their own and the work can finally go on.',
            'place' => 'The Building Site',
            'duration' => 217,
            'character' => 'Max, Tiko, Ruby & Pixi',
        ],
        [
            'number' => 7,
            'season_episode' => 7,
            'slug' => 'a-hundred-cushions-for-one-sofa',
            'title' => 'A Hundred Cushions for One Sofa',
            'short_title' => 'A Hundred Cushions',
            'description' => 'A tower of a hundred cushions keeps blowing across the square, so the crew turn the whole delivery into a sofa that rings the fountain.',
            'place' => 'The Fountain Ring',
            'duration' => 217,
            'character' => $crew,
        ],
        [
            'number' => 8,
            'season_episode' => 8,
            'slug' => 'the-night-car-wash',
            'title' => 'The Night Car Wash',
            'short_title' => 'The Night Wash',
            'description' => 'The car wash keeps running long after closing time, so Pixi and Ruby stay up to find the sensor that has been looking the wrong way.',
            'place' => 'The Night Wash',
            'duration' => 215,
            'character' => 'Pixi, Ruby & Tiko',
        ],
        [
            'number' => 9,
            'season_episode' => 9,
            'slug' => 'the-party-everyone-came-to-early',
            'title' => 'The Party Everyone Came to Too Early',
            'short_title' => 'Far Too Early',
            'description' => 'The whole town arrives at an empty square hours ahead of time, so the crew rehearse the entire celebration until the real one can begin.',
            'place' => 'The Evening Square',
            'duration' => 215,
            'character' => 'Zizi, Ruby, Pixi, Max & Bobo',
        ],
        [
            'number' => 10,
            'season_episode' => 10,
            'slug' => 'cinema-on-the-garage-wall',
            'title' => 'Cinema on the Garage Wall',
            'short_title' => 'Cinema on the Wall',
            'description' => 'An outdoor film needs a screen, and the crew work their way through wind, too much light and too little distance before the picture finally sits still.',
            'place' => 'The Garage Yard',
            'duration' => 217,
            'character' => $crew,
        ],
        [
            'number' => 11,
            'season_episode' => 11,
            'slug' => 'a-watermelon-across-the-road',
            'title' => 'A Watermelon Across the Road',
            'short_title' => 'The Giant Watermelon',
            'description' => 'The biggest watermelon of the harvest blocks the road and is far too heavy to lift, so the crew build it a path of rollers instead.',
            'place' => 'The Melon Field',
            'duration' => 216,
            'character' => $crew,
        ],
        [
            'number' => 12,
            'season_episode' => 12,
            'slug' => 'the-ship-full-of-rubber-ducks',
            'title' => 'The Ship Full of Rubber Ducks',
            'short_title' => 'The Rubber Ducks',
            'description' => 'Twenty-eight rubber ducks escape towards the beach, and counting them proves hopeless until the crew guide the whole yellow fleet into the dry dock.',
            'place' => 'The Dry Dock',
            'duration' => 216,
            'character' => $crew,
        ],
        [
            'number' => 13,
            'season_episode' => 13,
            'slug' => 'the-bridge-that-creaked-a-tune',
            'title' => 'The Bridge That Creaked a Tune',
            'short_title' => 'The Creaking Bridge',
            'description' => 'A bridge squeaks out a little song whenever anyone crosses it, and the crew discover that a tin of oil is not the answer at all.',
            'place' => 'The Creaky Bridge',
            'duration' => 216,
            'character' => $crew,
        ],
        [
            'number' => 14,
            'season_episode' => 14,
            'slug' => 'the-market-rolled-to-the-sea',
            'title' => 'The Market Rolled Down to the Sea',
            'short_title' => 'The Rolling Market',
            'description' => 'Market stalls begin rolling downhill on their own, and the crew learn that one brake between all of them is never going to be enough.',
            'place' => 'The Rolling Market',
            'duration' => 216,
            'character' => $crew,
        ],
        [
            'number' => 15,
            'season_episode' => 15,
            'slug' => 'the-box-that-sneezed-by-itself',
            'title' => 'The Box That Sneezed by Itself',
            'short_title' => 'The Sneezing Box',
            'description' => 'A delivery box sneezes at every bump in the road, and the crew follow the sound all the way to the folding bellows hidden inside it.',
            'place' => 'The Greenhouse',
            'duration' => 216,
            'character' => 'Tiko, Bobo, Pixi & Ruby',
        ],
        [
            'number' => 16,
            'season_episode' => 16,
            'slug' => 'the-longest-ice-cream-queue',
            'title' => 'The Longest Ice Cream Queue',
            'short_title' => 'The Longest Queue',
            'description' => 'On the hottest day of the year a single ice cream van cannot cope, so the crew mend three carts and turn one long queue into three short ones.',
            'place' => 'The Hottest Square',
            'duration' => 216,
            'character' => $crew,
        ],
        [
            'number' => 17,
            'season_episode' => 17,
            'slug' => 'a-sandcastle-with-a-real-car-park',
            'title' => 'A Sandcastle with a Real Car Park',
            'short_title' => 'The Sandcastle',
            'description' => 'Building a sandcastle on the beach teaches the crew the difference between wet sand and dry, one wobbly test tower at a time.',
            'place' => 'The Beach',
            'duration' => 216,
            'character' => $crew,
        ],
        [
            'number' => 18,
            'season_episode' => 18,
            'slug' => 'the-fountain-that-started-dancing',
            'title' => 'The Fountain That Started Dancing',
            'short_title' => 'The Dancing Fountain',
            'description' => 'The fountain answers every engine with a jet of water, and the crew teach it to take turns until it is ready for an evening performance.',
            'place' => 'The Dancing Fountain',
            'duration' => 216,
            'character' => $crew,
        ],
        [
            'number' => 19,
            'season_episode' => 19,
            'slug' => 'the-secret-of-the-station-bell',
            'title' => 'The Secret of the Old Station Bell',
            'short_title' => 'The Station Bell',
            'description' => 'The old station bell rings three times every morning with nobody in sight, so the crew follow its rope to find out who has been pulling it.',
            'place' => 'The Old Station',
            'duration' => 216,
            'character' => $crew,
        ],
        [
            'number' => 20,
            'season_episode' => 20,
            'slug' => 'the-boat-that-drove-through-town',
            'title' => 'The Boat That Drove Through Town',
            'short_title' => 'The Boat in Town',
            'description' => 'A boat far too wide for the streets has to reach the water, and every single corner between the yard and the harbour is a tight one.',
            'place' => 'The Harbour Slipway',
            'duration' => 216,
            'character' => $crew,
        ],
        [
            'number' => 21,
            'season_episode' => 1,
            'slug' => 'tikos-runaway-hat',
            'title' => 'Tiko\'s Runaway Hat',
            'short_title' => 'The Runaway Hat',
            'description' => 'The wind snatches Tiko\'s straw hat and the crew chase it all over town, until Pixi sees which way the flags point and they wait for it where the wind is going.',
            'place' => 'The Windy Square',
            'duration' => 202,
            'character' => 'Tiko, Pixi, Zizi & Max',
        ],
        [
            'number' => 22,
            'season_episode' => 2,
            'slug' => 'four-parcels-four-colours',
            'title' => 'Four Parcels, Four Colours',
            'short_title' => 'Four Parcels',
            'description' => 'Bobo has four parcels and no idea where they go, until Pixi spots that each ribbon matches a front door, and the yellow one turns out to be for Zizi.',
            'place' => 'Bakery Corner',
            'duration' => 193,
            'character' => 'Bobo, Pixi, Zizi & Ruby',
        ],
        [
            'number' => 23,
            'season_episode' => 3,
            'slug' => 'the-mystery-tracks-on-the-beach',
            'title' => 'The Mystery Tracks on the Beach',
            'short_title' => 'The Mystery Tracks',
            'description' => 'Loops of tracks cover the whole beach one morning, and Detective Zizi checks every friend\'s wheels before the trail leads back to her own night-time shortcut.',
            'place' => 'The Beach',
            'duration' => 193,
            'character' => 'Zizi, Pixi, Bobo & Max',
        ],
        [
            'number' => 24,
            'season_episode' => 4,
            'slug' => 'max-and-the-tiniest-job',
            'title' => 'Max and the Tiniest Job',
            'short_title' => 'The Tiniest Job',
            'description' => 'Max wants the biggest job on planting day but gets the smallest, one seed, which keeps slipping through his bucket until he uses one careful tooth.',
            'place' => 'The Spring Park',
            'duration' => 199,
            'character' => 'Max, Pixi, Tiko & Bobo',
        ],
        [
            'number' => 25,
            'season_episode' => 5,
            'slug' => 'a-day-off-for-bobo',
            'title' => 'A Day Off for Bobo',
            'short_title' => 'A Day Off for Bobo',
            'description' => 'When Bobo gets a flat tyre his friends share out his deliveries, and find that a job that looks easy is heavy work when you do it every day.',
            'place' => 'The Market',
            'duration' => 195,
            'character' => 'Bobo, Max, Tiko, Zizi & Pixi',
        ],
        [
            'number' => 26,
            'season_episode' => 6,
            'slug' => 'the-kite-festival',
            'title' => 'The Kite Festival',
            'short_title' => 'The Kite Festival',
            'description' => 'Bobo\'s huge canvas kite will not leave the ground at the kite festival, so his friends help him make a light paper one and turn it to face the sea wind.',
            'place' => 'Kite Hill',
            'duration' => 205,
            'character' => 'Bobo, Pixi, Max & Tiko',
        ],
        [
            'number' => 27,
            'season_episode' => 7,
            'slug' => 'rubys-practice-day',
            'title' => 'Ruby\'s Practice Day',
            'short_title' => 'Ruby\'s Practice Day',
            'description' => 'Ruby rushes her fire drill and tangles her hose, until Max shows her that real fire engines never hurry and do everything one step at a time.',
            'place' => 'The Fire Station Yard',
            'duration' => 202,
            'character' => 'Ruby, Max, Pixi & Bobo',
        ],
        [
            'number' => 28,
            'season_episode' => 8,
            'slug' => 'the-foggy-morning',
            'title' => 'The Foggy Morning',
            'short_title' => 'The Foggy Morning',
            'description' => 'Thick fog hides the road to the lighthouse post office, so Bobo\'s friends line the street like little lights and guide him from one glow to the next.',
            'place' => 'The Lighthouse Road',
            'duration' => 203,
            'character' => 'Bobo, Ruby, Pixi, Zizi & Tiko',
        ],
        [
            'number' => 29,
            'season_episode' => 9,
            'slug' => 'zizis-wrong-turn',
            'title' => 'Zizi\'s Wrong Turn',
            'short_title' => 'Zizi\'s Wrong Turn',
            'description' => 'Zizi takes a shortcut with Tiko\'s birthday cake and ends up at a river with no bridge, until she remembers Pixi\'s little yellow flags along the right road.',
            'place' => 'Tiko\'s Garden',
            'duration' => 201,
            'character' => 'Zizi, Pixi, Tiko & Bobo',
        ],
        [
            'number' => 30,
            'season_episode' => 10,
            'slug' => 'the-rainy-delivery-day',
            'title' => 'The Rainy Delivery Day',
            'short_title' => 'The Rainy Delivery Day',
            'description' => 'Rain is soaking Bobo\'s three parcels, so Ruby lends her cover and Max holds his bucket over the cargo bed like a roof all the way across town.',
            'place' => 'Market Street',
            'duration' => 195,
            'character' => 'Bobo, Max, Ruby & Pixi',
        ],
        [
            'number' => 31,
            'season_episode' => 1,
            'slug' => 'the-big-parade',
            'title' => 'The Big Parade',
            'short_title' => 'The Big Parade',
            'description' => 'The Big Parade falls apart at rehearsal with Pixi far ahead and Max far behind, until Ruby\'s bell gives everyone the same beat and Pixi gets to lead.',
            'place' => 'Parade Street',
            'duration' => 204,
            'character' => 'Pixi, Ruby, Max & Zizi',
        ],
        [
            'number' => 32,
            'season_episode' => 2,
            'slug' => 'pixi-learns-to-wait',
            'title' => 'Pixi Learns to Wait',
            'short_title' => 'Waiting for Noon',
            'description' => 'Bobo promises Pixi a surprise at noon and the morning feels endless, until counting clouds, helping friends and slow breaths make the waiting easy.',
            'place' => 'The Town Square',
            'duration' => 210,
            'character' => 'Pixi, Bobo, Max & Ruby',
        ],
        [
            'number' => 33,
            'season_episode' => 3,
            'slug' => 'the-puddle-road',
            'title' => 'The Puddle Road',
            'short_title' => 'The Puddle Road',
            'description' => 'A huge puddle blocks the road to the farm and Zizi\'s shortcut ends in a splash, so Max lays a board for Pixi and Ruby explains where puddles go.',
            'place' => 'The Country Lane',
            'duration' => 204,
            'character' => 'Pixi, Zizi, Max & Ruby',
        ],
        [
            'number' => 34,
            'season_episode' => 4,
            'slug' => 'bobos-birthday-surprise',
            'title' => 'Bobo\'s Birthday Surprise',
            'short_title' => 'The Birthday Surprise',
            'description' => 'Bobo thinks everyone has forgotten his birthday as his friends rush past him, until Zizi\'s shortcut leads to a dark, quiet square and every lantern flares up at once.',
            'place' => 'The Festival Square',
            'duration' => 204,
            'character' => 'Bobo, Pixi, Zizi & Ruby',
        ],
        [
            'number' => 35,
            'season_episode' => 5,
            'slug' => 'the-ice-cream-rescue',
            'title' => 'The Ice Cream Rescue',
            'short_title' => 'The Ice Cream Rescue',
            'description' => 'On the hottest day of summer the cooler\'s latch breaks and the ice cream starts to melt, until a heavy stone, a wet canvas and Zizi\'s shady shortcut save the party.',
            'place' => 'The Seaside Park',
            'duration' => 199,
            'character' => 'Bobo, Zizi, Max & Ruby',
        ],
        [
            'number' => 36,
            'season_episode' => 6,
            'slug' => 'tikos-pumpkin-harvest',
            'title' => 'Tiko\'s Pumpkin Harvest',
            'short_title' => 'The Big Pumpkin',
            'description' => 'Tiko\'s biggest pumpkin is too heavy to move, until Max lays one wide board up to Bobo\'s truck bed and they roll it gently all the way to the Autumn Fair.',
            'place' => 'Tiko\'s Farm',
            'duration' => 210,
            'character' => 'Tiko, Bobo, Max & Pixi',
        ],
        [
            'number' => 37,
            'season_episode' => 7,
            'slug' => 'max-builds-a-playground',
            'title' => 'Max Builds a Playground',
            'short_title' => 'The Playground',
            'description' => 'Max digs a giant pit for a playground nobody can use, until Ruby tells him to ask his friends what they want, and he builds a little hill, a track, a sandpit and a tunnel for everyone.',
            'place' => 'The Park',
            'duration' => 210,
            'character' => 'Max & the Crew',
        ],
        [
            'number' => 38,
            'season_episode' => 8,
            'slug' => 'the-roundabout-muddle',
            'title' => 'The Roundabout Muddle',
            'short_title' => 'The Roundabout',
            'description' => 'Everyone drives onto the roundabout their own way and gets stuck nose to nose, until Ruby\'s simple rule, one direction and whoever is already on goes first, gets the whole town moving.',
            'place' => 'The Town Roundabout',
            'duration' => 201,
            'character' => 'Bobo, Tiko, Pixi & Zizi',
        ],
        [
            'number' => 39,
            'season_episode' => 9,
            'slug' => 'the-festival-of-lights',
            'title' => 'The Festival of Lights',
            'short_title' => 'Festival of Lights',
            'description' => 'Pixi thinks her one tiny headlight is too small to matter at the Festival of Lights, until the ring of lights round the fountain has a dark gap that only she can fill.',
            'place' => 'The Town Square',
            'duration' => 208,
            'character' => 'Pixi & the Crew',
        ],
        [
            'number' => 40,
            'season_episode' => 10,
            'slug' => 'the-snow-day-in-town',
            'title' => 'The Snow Day in Town',
            'short_title' => 'Snow Day',
            'description' => 'Snow covers the whole town, Pixi\'s tiny wheels spin and Zizi\'s shortcut ends in a drift, until Max and Tiko clear the road and pile the snow into one big soft hill for everyone.',
            'place' => 'The Snowy Town',
            'duration' => 207,
            'character' => 'Max, Tiko, Pixi & Zizi',
        ],
    ];

    applySeasonSplit($episodes);

    foreach ($episodes as &$episode) {
        $episode['watch_url'] = '/story/' . $episode['slug'];
        $episode['media_url'] = '/media/story/' . $episode['slug'];
        $episode['world_slug'] = 'city-on-wheels';
        // All three built from the series-wide number, never the per-season one,
        // so stored objects and image files stay put when seasons are re-grouped.
        $episode['poster'] = sprintf(
            '/assets/images/episodes/city-on-wheels/episode-%02d-%s.jpg',
            (int) $episode['number'],
            (string) $episode['slug']
        );
        $episode['file'] = sprintf(
            'City on Wheels/Episode %d - %s.mp4',
            (int) $episode['number'],
            str_replace(['?', ':'], '', (string) $episode['title'])
        );
        $episode['r2_key'] = sprintf(
            'stories/city-on-wheels/season-1/episode-%02d-%s.mp4',
            (int) $episode['number'],
            (string) $episode['slug']
        );
        $episode['language'] = 'English audio';
        $episode['category'] = 'City on Wheels';
        $episode['is_free'] = isDemoEpisode($episode) ? 1 : 0;
        $episode['aspect_ratio'] = '16:9';
    }
    unset($episode);

    return $episodes = localizeEpisodes($episodes, 'city-on-wheels');
}

/**
 * @return array<int, array<string, mixed>>
 */
function getCitySeasons(): array
{
    return localizeSeasons(buildSeasonsFromEpisodes(getCityEpisodes(), [
        1 => [
            'title' => 'The Seaside Town',
            'eyebrow' => 'Every neighbour has wheels',
            'description' => 'Ten call-outs around one sunny harbour town, from a cake that will not ride straight to a film shown on a garage wall.',
            'poster' => '/assets/images/episodes/city-on-wheels/episode-09-the-party-everyone-came-to-early.jpg',
            'theme' => 'ocean',
        ],
        2 => [
            'title' => 'Harbour Summer',
            'eyebrow' => 'The busiest ten days yet',
            'description' => 'Ten more call-outs as summer arrives: runaway rubber ducks, a rolling market, a dancing fountain and a boat that has to drive through town.',
            'poster' => '/assets/images/episodes/city-on-wheels/episode-12-the-ship-full-of-rubber-ducks.jpg',
            'theme' => 'ocean',
        ],
        3 => [
            'title' => 'Better Together',
            'eyebrow' => 'The crew works as one',
            'description' => 'Ten more call-outs the crew solves together: a runaway hat, mystery tracks on the beach, a foggy morning and a rainy delivery day.',
            'poster' => '/assets/images/episodes/city-on-wheels/episode-26-the-kite-festival.jpg',
            'theme' => 'ocean',
        ],
        4 => [
            'title' => 'The Town Comes Together',
            'eyebrow' => 'The crew goes further',
            'description' => 'New days out with the crew, from the Big Parade to a road made of puddles.',
            'poster' => '/assets/images/episodes/city-on-wheels/episode-31-the-big-parade.jpg',
            'theme' => 'ocean',
        ],
    ], 'city-on-wheels'), 'city-on-wheels');
}

/**
 * @return array<int, array<string, mixed>>
 */
function getRobotEpisodes(): array
{
    static $episodes = null;
    if ($episodes !== null) {
        return $episodes;
    }

    $episodes = [
        ['number' => 1, 'slug' => 'lost-smartphone', 'title' => 'The Lost Smartphone', 'short_title' => 'The Lost Smartphone', 'description' => 'Grandpa\'s missing smartphone sends the whole family searching the house, until Grandma notices it has been in his hand all along.', 'place' => 'The Living Room', 'character' => 'Grandpa, Robik, Papa, Mama & Knopik'],
        ['number' => 2, 'slug' => 'swapped-memory-sticks', 'title' => 'The Swapped Memory Sticks', 'short_title' => 'Swapped Memory Sticks', 'description' => 'A service-day mix-up swaps Papa and Robik\'s memory sticks, and only Knopik notices why they have been behaving like each other all day.', 'place' => 'The Service Bench', 'character' => 'Robik, Papa, Mama & Knopik'],
        ['number' => 3, 'slug' => 'robik-is-tired', 'title' => 'Robik Is Tired', 'short_title' => 'Robik Is Tired', 'description' => 'Robik can barely move, and while Grandpa diagnoses a cold and Papa plans a firmware reset, Mama follows the charger cable to one simple answer.', 'place' => 'The Charging Corner', 'character' => 'Robik, Mama, Papa & Knopik'],
        ['number' => 4, 'slug' => 'cleanup-before-the-neighbors-arrive', 'title' => 'Cleanup Before the Neighbors Arrive', 'short_title' => 'Cleanup Before the Neighbors', 'description' => 'Four automated cleaners spread the mess faster than the family can gather it, until Grandma remembers the one button built for the job.', 'place' => 'The Living Room', 'character' => 'Mama, Papa, Robik & Grandma'],
        ['number' => 5, 'slug' => 'bolt-chooses-a-bed', 'title' => 'Bolt Chooses a Bed', 'short_title' => 'Bolt Chooses a Bed', 'description' => 'Everyone designs a better bed for Bolt, but the robot dog keeps returning to one familiar cushion by the quiet window.', 'place' => 'The Quiet Window', 'character' => 'Bolt, Robik, Mama & Papa'],
        ['number' => 6, 'slug' => 'the-fastest-helper', 'title' => 'The Fastest Helper', 'short_title' => 'The Fastest Helper', 'description' => 'Robik races through three tidying jobs and loses Papa\'s wrench, then learns that a good helper checks the work before announcing victory.', 'place' => 'The Tidy Living Room', 'character' => 'Robik, Mama, Papa & Knopik'],
        ['number' => 7, 'slug' => 'the-spot-on-the-floor', 'title' => 'The Spot on the Floor', 'short_title' => 'The Spot on the Floor', 'description' => 'A warm yellow spot will not scrub away and even moves across the floor, because it was sunshine from the window all along.', 'place' => 'The Sunny Floor', 'character' => 'Robik, Mama, Papa & Knopik'],
        ['number' => 8, 'slug' => 'the-box-nobody-ordered', 'title' => 'The Box Nobody Ordered', 'short_title' => 'The Mystery Box', 'description' => 'A huge soft parcel appears without an owner, and its lilac ribbon finally reveals the rug Grandma quietly ordered weeks ago.', 'place' => 'The Front Door', 'character' => 'Robik, Grandma, Mama & Papa'],
        ['number' => 9, 'slug' => 'the-highest-shelf', 'title' => 'The Highest Shelf', 'short_title' => 'The Highest Shelf', 'description' => 'Robik tries jumping, cushions and a pulley rig to recover his favourite drawing before Knopik points out that Papa is already tall enough.', 'place' => 'The Highest Shelf', 'character' => 'Robik, Papa, Mama & Knopik'],
        ['number' => 10, 'slug' => 'bolts-new-trick', 'title' => 'Bolt\'s New Trick', 'short_title' => 'Bolt\'s New Trick', 'description' => 'Bolt fetches everything except the ball until the family discovers that he follows Knopik\'s bright beep instead of spoken commands.', 'place' => 'The Training Rug', 'character' => 'Bolt, Robik, Knopik & Papa'],
        ['number' => 11, 'slug' => 'counting-everybody', 'title' => 'Counting Everybody', 'short_title' => 'Counting Everybody', 'description' => 'Every count finds only five family members because each counter forgets to include themselves, while Knopik keeps beeping the correct answer: six.', 'place' => 'The Family Line', 'character' => 'The Whole Robot Family'],
        ['number' => 12, 'slug' => 'the-robot-in-the-mirror', 'title' => 'The Robot in the Mirror', 'short_title' => 'The Mirror Robot', 'description' => 'Robik greets the orange robot who copies every move, and Grandma helps him see that he has been waving to his own reflection.', 'place' => 'The Hallway Mirror', 'character' => 'Robik, Grandma, Mama & Papa'],
        ['number' => 13, 'slug' => 'there-is-no-green', 'title' => 'There Is No Green', 'short_title' => 'There Is No Green', 'description' => 'Robik cannot paint grass without green until Knopik mixes blue and yellow on his hands and makes the missing colour himself.', 'place' => 'The Painting Table', 'character' => 'Robik, Knopik, Mama & Papa'],
        ['number' => 14, 'slug' => 'the-window-is-crying', 'title' => 'The Window Is Crying', 'short_title' => 'The Crying Window', 'description' => 'Robik tries to comfort a crying window, while one falling drop shows him that the rain comes from the clouds, not the glass.', 'place' => 'The Rainy Window', 'character' => 'Robik, Mama, Papa & Knopik'],
        ['number' => 15, 'slug' => 'everybody-is-looking-for-something', 'title' => 'Everybody Is Looking for Something', 'short_title' => 'Looking for Something', 'description' => 'Four family members search everywhere for missing belongings while unknowingly carrying and returning one another\'s things.', 'place' => 'Every Cupboard', 'character' => 'Robik, Mama, Papa & Grandpa'],
        ['number' => 16, 'slug' => 'the-knot', 'title' => 'The Knot', 'short_title' => 'The Knot', 'description' => 'Every pull makes the knot in Bolt\'s lead tighter, until Knopik pushes the slack inward and shows the family the opposite approach.', 'place' => 'The Hallway Mat', 'character' => 'Bolt, Robik, Knopik & Papa'],
        ['number' => 17, 'slug' => 'the-door-that-will-not-open', 'title' => 'The Door That Will Not Open', 'short_title' => 'The Stuck Door', 'description' => 'A rope, a pulley and the whole family cannot haul the wardrobe open, until Knopik leans on it sideways and the door simply slides.', 'place' => 'The Hallway Wardrobe', 'character' => 'Robik, Knopik, Mama & Papa'],
        ['number' => 18, 'slug' => 'the-tallest-tower', 'title' => 'The Tallest Tower', 'short_title' => 'The Tallest Tower', 'description' => 'Robik\'s thin towers keep falling until Knopik\'s flat pile reveals the rule: a tall tower needs a wide base.', 'place' => 'The Building Rug', 'character' => 'Robik, Knopik, Mama & Papa'],
        ['number' => 19, 'slug' => 'the-heavy-chest', 'title' => 'The Heavy Chest', 'short_title' => 'The Heavy Chest', 'description' => 'Levers and pulleys cannot move Robik\'s toy chest, but Knopik makes it lighter by carrying the toys out one at a time.', 'place' => 'The Window Corner', 'character' => 'Robik, Knopik, Mama & Papa'],
        ['number' => 20, 'slug' => 'grandmas-day', 'title' => 'Grandma\'s Day', 'short_title' => 'Grandma\'s Day', 'description' => 'Everyone spends the day making elaborate gifts for Grandma, while Knopik gives her what she wanted most by simply sitting beside her.', 'place' => 'Grandma\'s Chair', 'character' => 'The Whole Robot Family'],
        ['number' => 21, 'slug' => 'the-giant-on-the-wall', 'title' => 'The Giant on the Wall', 'short_title' => 'The Giant on the Wall', 'description' => 'A giant dinosaur appears on the living-room wall every bedtime, until Knopik picks up Robik\'s little toy by the lamp and the giant vanishes with it.', 'place' => 'The Lamp Table', 'character' => 'Robik, Knopik, Papa & Grandma'],
        ['number' => 22, 'slug' => 'the-sock-thief', 'title' => 'The Sock Thief', 'short_title' => 'The Sock Thief', 'description' => 'One sock from every pair keeps vanishing, so Robik sets a trap, and the family follows the culprit to a very soft bed in the hallway.', 'place' => 'The Laundry Basket', 'character' => 'Bolt, Robik, Mama & Papa'],
        ['number' => 23, 'slug' => 'the-plane-that-wouldnt-fly', 'title' => 'The Plane That Wouldn\'t Fly', 'short_title' => 'The Plane That Won\'t Fly', 'description' => 'Bigger planes and harder throws all end nose-down on the rug, until Knopik clips one small paperclip to the nose and the plane glides down the hallway.', 'place' => 'The Long Hallway', 'character' => 'Robik, Knopik, Papa & Grandpa'],
        ['number' => 24, 'slug' => 'the-plant-that-looked-out-of-the-window', 'title' => 'The Plant That Looked Out of the Window', 'short_title' => 'The Leaning Plant', 'description' => 'Mama\'s plant leans further toward the window every day, and however the family props it up or turns it round, Grandma knows it is growing toward the light.', 'place' => 'The Sunny Window', 'character' => 'Robik, Knopik, Mama & Grandma'],
        ['number' => 25, 'slug' => 'the-lid-that-wouldnt-turn', 'title' => 'The Lid That Wouldn\'t Turn', 'short_title' => 'The Stuck Lid', 'description' => 'Everyone twists the lid of Grandma\'s button jar harder and harder and it only gets tighter, until Knopik turns it the other way.', 'place' => 'Grandma\'s Button Jar', 'character' => 'Robik, Knopik, Papa & Grandpa'],
        ['number' => 26, 'slug' => 'the-melting-snowman', 'title' => 'The Melting Snowman', 'short_title' => 'The Melting Snowman', 'description' => 'Robik carries his little snowman indoors so it will not be cold, and a puddle with a carrot in it shows him where a snowman really belongs.', 'place' => 'The Snowy Garden', 'character' => 'Robik, Grandpa, Mama & Knopik'],
        ['number' => 27, 'slug' => 'papa-forgot-to-charge', 'title' => 'Papa Forgot to Charge', 'short_title' => 'Papa Forgot to Charge', 'description' => 'Papa is too busy to charge, so his eyes dim, his words slow down and the socks end up in the fridge, until the family leads him to his charging mat.', 'place' => 'The Charging Mat', 'character' => 'Papa, Robik, Mama & Knopik'],
        ['number' => 28, 'slug' => 'knopiks-first-word', 'title' => 'Knopik\'s First Word', 'short_title' => 'Knopik\'s First Word', 'description' => 'Everyone waits for Knopik\'s first word, until Robik notices that his beeps are different for each of them: he has been saying their names all along.', 'place' => 'The Family Sofa', 'character' => 'Knopik, Robik, Mama & Papa'],
        ['number' => 29, 'slug' => 'the-table-that-wobbled', 'title' => 'The Wobbly Table', 'short_title' => 'The Wobbly Table', 'description' => 'Paper wedges and books only make the table rock the other way, until Robik asks what changed since yesterday and finds a toy block under one leg.', 'place' => 'The Drawing Table', 'character' => 'Robik, Knopik, Papa & Mama'],
        ['number' => 30, 'slug' => 'a-picnic-in-the-living-room', 'title' => 'A Picnic in the Living Room', 'short_title' => 'The Living-Room Picnic', 'description' => 'Rain cancels the family picnic, so the red blanket goes down on the living-room floor, Papa holds up a paper sun and Grandpa does the birdsong.', 'place' => 'The Living Room', 'character' => 'The Whole Robot Family'],
        ['number' => 31, 'slug' => 'bolts-lost-bone', 'title' => 'Bolt\'s Lost Bone', 'short_title' => 'The Lost Bone', 'description' => 'Bolt\'s favourite bone is gone and the family turns the room upside down, until Grandpa says to search like a detective, step by step from the start.', 'place' => 'The Living Room', 'character' => 'Robik, Bolt & the Family'],
        ['number' => 32, 'slug' => 'papas-upside-down-day', 'title' => 'Papa\'s Upside-Down Day', 'short_title' => 'The Big Swap', 'description' => 'Robik and Papa each think the other has it easy, so they swap places for a day, with homework for Papa and a whole house to run for Robik.', 'place' => 'The Living Room', 'character' => 'Robik, Papa & the Family'],
        ['number' => 33, 'slug' => 'who-ate-the-cookies', 'title' => 'Who Ate the Cookies?', 'short_title' => 'The Cookie Mystery', 'description' => 'Three cookies vanish and Detective Robik blames Bolt, until a trail of crumbs leads to a surprising culprit and a lesson about clues before blame.', 'place' => 'The Living Room', 'character' => 'Robik, Grandpa & Bolt'],
        ['number' => 34, 'slug' => 'the-night-light', 'title' => 'The Night Light', 'short_title' => 'The Night Light', 'description' => 'Robik\'s moon night light goes out and the jacket on his chair turns into a monster, until Papa\'s torch and Grandpa\'s secret show him what the dark is full of.', 'place' => 'Robik\'s Bedroom', 'character' => 'Robik, Papa & Grandpa'],
        ['number' => 35, 'slug' => 'grandpas-old-toy', 'title' => 'Grandpa\'s Old Toy', 'short_title' => 'The Old Toy', 'description' => 'Grandpa finds his childhood tin car in an old box, and Robik learns that a toy with no buttons and no battery just needs a little care to run again.', 'place' => 'The Hallway', 'character' => 'Robik & Grandpa'],
        ['number' => 36, 'slug' => 'the-too-loud-music', 'title' => 'The Too-Loud Music', 'short_title' => 'Too Loud', 'description' => 'Robik turns his new music speaker all the way up during Knopik\'s nap, until Papa\'s simple test, if you have to shout to talk it is too loud, finds a volume the whole family can dance to.', 'place' => 'The Living Room', 'character' => 'Robik, Knopik & Bolt'],
        ['number' => 37, 'slug' => 'the-paper-boat-regatta', 'title' => 'The Paper Boat Regatta', 'short_title' => 'The Regatta', 'description' => 'Robik\'s super boat with two sails, a flag and three passengers tips over and sinks in the garden stream, while Knopik\'s plain little boat sails on, because light and simple floats best.', 'place' => 'The Garden Stream', 'character' => 'Robik, Knopik & Papa'],
        ['number' => 38, 'slug' => 'robik-learns-to-whistle', 'title' => 'Robik Learns to Whistle', 'short_title' => 'Learning to Whistle', 'description' => 'Robik wants to whistle like Grandpa right now and gets only puffs and squeaks, then learns that every big skill starts with one small soft note, just in time to call Bolt home from the garden.', 'place' => 'The Garden', 'character' => 'Robik, Grandpa & Bolt'],
        ['number' => 39, 'slug' => 'the-family-photo', 'title' => 'The Family Photo', 'short_title' => 'The Family Photo', 'description' => 'Every try at a perfect family photo goes wrong, a blink, a wandering dog, a nap, until the family laughs at the pictures and takes one last happy photo with no rules at all.', 'place' => 'The Sofa', 'character' => 'The Whole Robot Family'],
        ['number' => 40, 'slug' => 'the-balloon-that-stuck-to-the-wall', 'title' => 'The Balloon That Stuck to the Wall', 'short_title' => 'The Sticky Balloon', 'description' => 'With no tape left for Grandma\'s birthday, a balloon rubbed on her woolly blanket sticks to the wall by itself, and Papa explains static electricity as the family decorates the whole room.', 'place' => 'Grandma\'s Party', 'character' => 'Robik, Papa & Grandma'],
    ];

    applySeasonSplit($episodes);
    $robotDurations = [
        1 => 240,
        2 => 285,
        3 => 316,
        4 => 318,
        5 => 296,
        6 => 291,
        7 => 226,
        8 => 230,
        9 => 214,
        10 => 218,
        11 => 234,
        12 => 200,
        13 => 214,
        14 => 216,
        15 => 219,
        16 => 226,
        17 => 200,
        18 => 187,
        19 => 213,
        20 => 219,
        21 => 165,
        22 => 164,
        23 => 162,
        24 => 167,
        25 => 162,
        26 => 165,
        27 => 165,
        28 => 154,
        29 => 158,
        30 => 160,
        31 => 159,
        32 => 175,
        33 => 174,
        34 => 163,
        35 => 171,
        36 => 171,
        37 => 167,
        38 => 168,
        39 => 166,
        40 => 162,
    ];
    foreach ($episodes as &$episode) {
        $episode['watch_url'] = '/story/' . $episode['slug'];
        $episode['media_url'] = '/media/story/' . $episode['slug'];
        $episode['world_slug'] = 'robot-family';
        $episode['poster'] = sprintf(
            '/assets/images/episodes/robot-family/episode-%02d-%s.jpg',
            (int) $episode['number'],
            (string) $episode['slug']
        );
        $episode['r2_key'] = sprintf(
            'stories/robot-family/season-1/episode-%02d-%s.mp4',
            (int) $episode['number'],
            (string) $episode['slug']
        );
        $episode['language'] = 'English audio';
        $episode['category'] = 'The Robot Family';
        $episode['is_free'] = isDemoEpisode($episode) ? 1 : 0;
        $episode['aspect_ratio'] = '16:9';
        $episode['duration'] = $robotDurations[(int) $episode['number']];
    }
    unset($episode);

    return $episodes = localizeEpisodes($episodes, 'robot-family');
}

/**
 * @return array<int, array<string, mixed>>
 */
function getRobotSeasons(): array
{
    return localizeSeasons(buildSeasonsFromEpisodes(getRobotEpisodes(), [
        1 => [
            'title' => 'Little Mysteries at Home',
            'eyebrow' => 'Episodes 1–10',
            'description' => 'Ten family puzzles, from Grandpa\'s lost smartphone to the beep that finally teaches Bolt a new trick.',
            'poster' => '/assets/images/episodes/robot-family/episode-01-lost-smartphone.jpg',
            'theme' => 'lavender',
        ],
        2 => [
            'title' => 'The Family Thinks Again',
            'eyebrow' => 'Episodes 11–20',
            'description' => 'Ten more warm household mysteries where careful looking beats complicated machinery every time.',
            'poster' => '/assets/images/episodes/robot-family/episode-20-grandmas-day.jpg',
            'theme' => 'lavender',
        ],
        3 => [
            'title' => 'Small Wonders at Home',
            'eyebrow' => 'Episodes 21–30',
            'description' => 'Ten more home puzzles, from a giant on the wall and a sock thief to a picnic held indoors when the rain comes.',
            'poster' => '/assets/images/episodes/robot-family/episode-26-the-melting-snowman.jpg',
            'theme' => 'lavender',
        ],
        4 => [
            'title' => 'The Family Detectives',
            'eyebrow' => 'Episodes 31–40',
            'description' => 'New home puzzles, from a lost bone and a swapped day to a cookie mystery and a night light that went out.',
            'poster' => '/assets/images/episodes/robot-family/episode-33-who-ate-the-cookies.jpg',
            'theme' => 'lavender',
        ],
    ], 'robot-family'), 'robot-family');
}

/**
 * @return array<int, array<string, mixed>>
 */
function getOasisSeasons(): array
{
    $seasons = [
        1 => [
            'number' => 1,
            'title' => 'The Golden Oasis',
            'eyebrow' => 'The adventure begins',
            'description' => 'Nine warm, funny stories across palm gardens, sandy trails, and one very lively oasis.',
            'poster' => '/assets/images/episodes/delivery/s1-e09-thousand-stars.jpg',
            'theme' => 'sun',
            'episodes' => [],
        ],
        2 => [
            'number' => 2,
            'title' => 'Coral Bay',
            'eyebrow' => 'A splashy new chapter',
            'description' => 'Ten seaside stories with turquoise coves, coral puzzles, and new friends beneath the sun.',
            'poster' => '/assets/images/episodes/season-2-full-cast.webp',
            'theme' => 'ocean',
            'episodes' => [],
        ],
        3 => [
            'number' => 3,
            'title' => 'مغامرات الواحة الذهبية',
            'eyebrow' => 'الموسم الثالث',
            'description' => 'عشر قصص جديدة في الواحة الذهبية: عاصفة رملية وسوق تحت النجوم ونبع سري وقافلة حقيقية.',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-22-the-starlit-market.jpg',
            'theme' => 'sun',
            'episodes' => [],
        ],
        4 => [
            'number' => 4,
            'title' => 'أصدقاء البحر والنخيل',
            'eyebrow' => 'الموسم الرابع',
            'description' => 'عشر قصص على الشاطئ وتحت النخيل: منارة قديمة وأغنية ضائعة وسلاحف صغيرة وبيت تحت النخلة.',
            'poster' => '/assets/images/episodes/barik-big-adventures/episode-31-the-lighthouse-keeper.jpg',
            'theme' => 'ocean',
            'episodes' => [],
        ],
    ];

    foreach (getOasisEpisodes() as $episode) {
        $seasons[(int) $episode['season']]['episodes'][] = $episode;
    }

    // Seasons whose episodes are all in other languages are not shown at all.
    $seasons = array_filter($seasons, static fn(array $season): bool => !empty($season['episodes']));

    foreach ($seasons as &$season) {
        $season['episode_count'] = count($season['episodes']);
        $season['start_url'] = $season['episodes'][0]['watch_url'] ?? '/world/oasis';
    }
    unset($season);

    return localizeSeasons($seasons, 'oasis');
}

/**
 * @return array<int, array<string, mixed>>
 */
function getMiraSeasons(): array
{
    return localizeSeasons(buildSeasonsFromEpisodes(getMiraEpisodes(), [
        1 => [
            'title' => 'First Flights',
            'eyebrow' => 'The workshop is open',
            'description' => 'Ten repair missions, from a planet that will not stop sneezing to greenhouses that keep losing their warmth.',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-01-the-planet-that-sneezes.jpg',
            'theme' => 'sky',
        ],
        2 => [
            'title' => 'Further Orbits',
            'eyebrow' => 'Ten harder repairs',
            'description' => 'Ten more missions where the fix is never the obvious one, ending with a bridge of stones that hold each other up.',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-20-bip-and-the-stones-that-held-each-other.jpg',
            'theme' => 'sky',
        ],
        3 => [
            'title' => 'Nature\'s Puzzles',
            'eyebrow' => 'New planets, new questions',
            'description' => 'New planets where nature itself is the puzzle: a bog that swallows feet, an echo that measures a canyon, a sun that never ran away and a moon that changes shape.',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-21-the-bog-that-swallowed-feet.jpg',
            'theme' => 'sky',
        ],
        4 => [
            'title' => 'Small Wonders',
            'eyebrow' => 'Season four',
            'description' => 'Ten more planets with a little mystery each, from a sea that leaves salt behind to a cave full of tiny living lights.',
            'poster' => '/assets/images/episodes/mira-star-workshop/episode-31-the-sea-that-left-salt-behind.jpg',
            'theme' => 'sky',
        ],
    ], 'star-workshop'), 'star-workshop');
}

/**
 * @return array<int, array<string, mixed>>
 */
function getPushSeasons(): array
{
    return localizeSeasons(buildSeasonsFromEpisodes(getPushEpisodes(), [
        1 => [
            'title' => 'Everyday Mysteries',
            'eyebrow' => 'One question per episode',
            'description' => 'Ten stories in which the flat, the yard and the front door all turn out to be worth asking about.',
            'poster' => '/assets/images/episodes/push-big-questions/episode-05-where-does-the-sun-go.jpg',
            'theme' => 'meadow',
        ],
        2 => [
            'title' => 'More Big Questions',
            'eyebrow' => 'Ten new theories',
            'description' => 'Ten more questions and ten more perfectly logical wrong answers, from a box that swaps bread to seeds buried on purpose.',
            'poster' => '/assets/images/episodes/push-big-questions/episode-20-why-bury-food-nobody-eats.jpg',
            'theme' => 'meadow',
        ],
        3 => [
            'title' => 'Questions Through the Year',
            'eyebrow' => 'Ten more theories',
            'description' => 'Ten new questions from autumn to winter and back, from a blanket for the old oak to a cloud that looks just like Push.',
            'poster' => '/assets/images/episodes/push-big-questions/episode-23-the-balloon-who-missed-the-sky.jpg',
            'theme' => 'meadow',
        ],
        4 => [
            'title' => 'Questions From Every Day',
            'eyebrow' => 'New theories every week',
            'description' => 'More questions and more perfectly logical wrong answers, from leaves that changed colour to a rainbow on the floor.',
            'poster' => '/assets/images/episodes/push-big-questions/episode-35-the-rainbow-on-the-floor.jpg',
            'theme' => 'meadow',
        ],
    ], 'push-questions'), 'push-questions');
}

/**
 * @return array<string, mixed>|null
 */
function findOasisEpisode(string $slug): ?array
{
    foreach (getOasisEpisodes() as $episode) {
        if ($episode['slug'] === $slug) {
            return $episode;
        }
    }

    return null;
}

/**
 * @return array<int, array<string, mixed>>
 */
function getStoryWorldEpisodes(string $worldSlug): array
{
    return match ($worldSlug) {
        'oasis' => getOasisEpisodes(),
        'star-workshop' => getMiraEpisodes(),
        'push-questions' => getPushEpisodes(),
        'city-on-wheels' => getCityEpisodes(),
        'robot-family' => getRobotEpisodes(),
        default => [],
    };
}

/**
 * @return array<int, array<string, mixed>>
 */
function getStoryWorldSeasons(string $worldSlug): array
{
    return match ($worldSlug) {
        'oasis' => getOasisSeasons(),
        'star-workshop' => getMiraSeasons(),
        'push-questions' => getPushSeasons(),
        'city-on-wheels' => getCitySeasons(),
        'robot-family' => getRobotSeasons(),
        default => [],
    };
}

// ── Access ───────────────────────────────────────────────────
//
// The library is public to browse and private to watch: one demo episode plays
// for anyone, everything else needs an account. Cards and buttons stay visible
// either way — a locked one points at /login instead of the player.

/**
 * The explicit free-preview list from configuration, or null when none is set
 * and the default rule applies. An empty array means nothing is free.
 *
 * @return array<int, string>|null
 */
function demoEpisodeSlugs(): ?array
{
    $configured = defined('DEMO_EPISODE_SLUGS') ? trim((string) DEMO_EPISODE_SLUGS) : '';
    if ($configured === '') {
        return null;
    }
    if (strcasecmp($configured, 'none') === 0) {
        return [];
    }

    return array_values(array_filter(array_map('trim', explode(',', $configured)), static fn(string $slug): bool => $slug !== ''));
}

/**
 * Is this a free preview episode?
 *
 * The default rule is one preview per series — episode 1, the natural place to
 * start — so adding a series or renaming an episode cannot silently leave the
 * whole back catalogue open.
 *
 * @param array<string, mixed> $episode
 */
function isDemoEpisode(array $episode): bool
{
    $configured = demoEpisodeSlugs();
    if ($configured !== null) {
        return in_array((string) ($episode['slug'] ?? ''), $configured, true);
    }

    return (int) ($episode['number'] ?? 0) === 1;
}

/**
 * Can this viewer play the episode? Demo episodes are open to everyone; the
 * rest need an account, and a paid subscription once ENFORCE_SUBSCRIPTION is on.
 *
 * This is the only gate in front of the media endpoints, so it decides who can
 * obtain a playable URL — not just what the page offers to show.
 *
 * @param array<string, mixed> $episode
 * @param array<string, mixed>|null $viewer
 */
function canWatchStoryEpisode(array $episode, ?array $viewer): bool
{
    if (!empty($episode['is_free'])) {
        return true;
    }
    if ($viewer === null) {
        return false;
    }
    if (function_exists('isBlSubscriber') && isBlSubscriber($viewer)) {
        return hasActiveSubscription($viewer);
    }
    if (!defined('ENFORCE_SUBSCRIPTION') || !ENFORCE_SUBSCRIPTION) {
        return true;
    }

    // Guarded like the locale lookup above: these getters also run from CLI
    // tooling that never loads auth.php.
    return !function_exists('hasActiveSubscription') || hasActiveSubscription($viewer);
}

/**
 * Where an episode's card, button or thumbnail should point for this viewer:
 * the player when they can watch it, the login page when they cannot.
 *
 * @param array<string, mixed> $episode
 * @param array<string, mixed>|null $viewer
 */
function storyEpisodeLink(array $episode, ?array $viewer): string
{
    $watchUrl = (string) ($episode['watch_url'] ?? '/');
    if (canWatchStoryEpisode($episode, $viewer)) {
        return $watchUrl;
    }

    return '/login?next=' . rawurlencode($watchUrl);
}

/**
 * Episode list for the browser: progress tracking, "continue watching" and the
 * shuffle button all read this. 'locked' keeps the scripts from sending a
 * signed-out viewer to an episode the server will bounce.
 *
 * @param array<int, array<string, mixed>> $episodes
 * @param array<string, mixed>|null $viewer
 * @return array<int, array<string, mixed>>
 */
function buildStoryManifest(array $episodes, ?array $viewer): array
{
    return array_map(
        static fn(array $episode): array => [
            'number' => (int) $episode['number'],
            'season' => (int) $episode['season'],
            'episode' => (int) $episode['season_episode'],
            'slug' => (string) $episode['slug'],
            'title' => (string) $episode['short_title'],
            'locked' => !canWatchStoryEpisode($episode, $viewer),
        ],
        $episodes
    );
}

/**
 * The same list, escaped for a data- attribute.
 *
 * @param array<int, array<string, mixed>> $episodes
 * @param array<string, mixed>|null $viewer
 */
function storyManifestAttribute(array $episodes, ?array $viewer): string
{
    return htmlspecialchars(
        json_encode(buildStoryManifest($episodes, $viewer), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ENT_QUOTES,
        'UTF-8'
    );
}

/**
 * Episodes that have been republished under a different slug.
 *
 * Episode 17 of the robot family was remade rather than patched. "The Wobbly
 * Table" turned on a table rocking by a millimetre because of a shallow dip in
 * a rug: true, testable at home, and completely invisible at the resolution the
 * series is generated and delivered at, so the audience watched four robots
 * fuss over a table that looked perfectly fine. It was replaced by "The Door
 * That Will Not Open", which carries the same kind of idea on an action a
 * camera can actually show.
 *
 * The old address stays alive because it has been shared and indexed; a 404
 * would punish the viewer for a production decision.
 *
 * @return array<string, string>
 */
function getLegacyStorySlugs(): array
{
    return [
        'the-wobbly-table' => 'the-door-that-will-not-open',
    ];
}

/**
 * @return array<string, mixed>|null
 */
function findStoryEpisode(string $slug): ?array
{
    foreach (['oasis', 'star-workshop', 'push-questions', 'city-on-wheels', 'robot-family'] as $worldSlug) {
        foreach (getStoryWorldEpisodes($worldSlug) as $episode) {
            if ($episode['slug'] === $slug) {
                return $episode;
            }
        }
    }

    return null;
}

/**
 * @return array<int, array<string, mixed>>
 */
function getCharacterCollection(): array
{
    return localizeCharacters([
        [
            'slug' => 'barik',
            'name' => 'Barik',
            'series' => "Barik's Big Adventures",
            'species' => 'Oasis camel',
            'image' => '/assets/images/characters/barik.webp',
            'unlock_episodes' => range(1, 19),
            'likes' => 'Treasure hunts',
            'fears' => 'Missing a good joke',
            'food' => 'Date biscuits',
            'fact' => 'Camels can close their nostrils when sand starts to blow.',
        ],
        [
            'slug' => 'lulu',
            'name' => 'Lulu',
            'series' => "Barik's Big Adventures",
            'species' => 'Oasis flamingo',
            'image' => '/assets/images/characters/lulu.webp',
            'unlock_episodes' => range(1, 19),
            'likes' => 'Dancing in perfect rhythm',
            'fears' => 'A song ending too soon',
            'food' => 'Watermelon slices',
            'fact' => 'Flamingos can stand on one leg for long periods.',
        ],
        [
            'slug' => 'krabu',
            'name' => 'Krabu',
            'series' => "Barik's Big Adventures",
            'species' => 'Oasis crab',
            'image' => '/assets/images/characters/krabu.webp',
            'unlock_episodes' => range(1, 19),
            'likes' => 'Collecting meaningful gifts',
            'fears' => 'Walking in a perfectly straight line',
            'food' => 'Crunchy seaweed',
            'fact' => 'Crabs usually move sideways because of how their legs bend.',
        ],
        [
            'slug' => 'faris',
            'name' => 'Faris',
            'series' => "Barik's Big Adventures",
            'species' => 'Desert falcon',
            'image' => '/assets/images/characters/faris.webp',
            'unlock_episodes' => range(1, 19),
            'likes' => 'Maps and high places',
            'fears' => 'Arriving too late',
            'food' => 'Sun-warmed figs',
            'fact' => 'Falcons can spot small movement from very far away.',
        ],
        [
            'slug' => 'giko',
            'name' => 'Giko',
            'series' => "Barik's Big Adventures",
            'species' => 'Cafe gecko',
            'image' => '/assets/images/characters/giko.webp',
            'unlock_episodes' => range(2, 19),
            'likes' => 'Inventing tiny recipes',
            'fears' => 'An empty cafe',
            'food' => 'Crunchy beetle bites',
            'fact' => 'Geckos can climb smooth walls using millions of tiny hairs on their toes.',
        ],
        [
            'slug' => 'tuta',
            'name' => 'Tuta',
            'series' => "Barik's Big Adventures",
            'species' => 'Wise sea turtle',
            'image' => '/assets/images/characters/tuta.webp',
            'unlock_episodes' => [2, 3, 4, 5, 6, 7, 8, 9, 10, 14, 17, 19],
            'likes' => 'Reading tides and maps',
            'fears' => 'Friends ignoring the current',
            'food' => 'Sea grass',
            'fact' => 'Sea turtles use Earth\'s magnetic field to navigate long journeys.',
        ],
        [
            'slug' => 'nuri',
            'name' => 'Nuri',
            'series' => "Barik's Big Adventures",
            'species' => 'Coral Bay dolphin',
            'image' => '/assets/images/characters/nuri.webp',
            'unlock_episodes' => [10, 11, 12, 13, 14, 16, 19],
            'likes' => 'Leaping through sparkling waves',
            'fears' => 'Being stranded in the shallows',
            'food' => 'Silver fish',
            'fact' => 'Dolphins use clicks and echoes to understand what is around them.',
        ],
        [
            'slug' => 'inky',
            'name' => 'Inky',
            'series' => "Barik's Big Adventures",
            'species' => 'Puzzle octopus',
            'image' => '/assets/images/characters/inky.webp',
            'unlock_episodes' => [11, 12, 13, 14, 16, 19],
            'likes' => 'Riddles',
            'fears' => 'Tangling his own tentacles',
            'food' => 'Shrimp',
            'fact' => 'Octopuses are excellent problem solvers.',
        ],
        [
            'slug' => 'hani',
            'name' => 'Hani',
            'series' => "Barik's Big Adventures",
            'species' => 'Hermit crab',
            'image' => '/assets/images/characters/hani.webp',
            'unlock_episodes' => [13, 14, 15, 19],
            'likes' => 'Shiny shells',
            'fears' => 'Outgrowing a cozy home',
            'food' => 'Seaweed salad',
            'fact' => 'Hermit crabs sometimes form a queue to swap shells.',
        ],

        // ── City on Wheels ────────────────────────────────────────────
        [
            'slug' => 'bobo',
            'name' => 'Bobo',
            'series' => 'City on Wheels',
            'species' => 'Delivery truck',
            'image' => '/assets/images/characters/bobo.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'A load roped down properly',
            'fears' => 'Tipping a cake on a roundabout',
            'food' => 'A long drink at the pump',
            'fact' => 'A wide, low load is far harder to tip over than a tall one.',
        ],
        [
            'slug' => 'zizi',
            'name' => 'Zizi',
            'series' => 'City on Wheels',
            'species' => 'Town taxi',
            'image' => '/assets/images/characters/zizi.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Knowing every shortcut',
            'fears' => 'A road closed with no sign',
            'food' => 'Fresh air through an open window',
            'fact' => 'The shortest route and the quickest route are often not the same one.',
        ],
        [
            'slug' => 'tiko',
            'name' => 'Tiko',
            'series' => 'City on Wheels',
            'species' => 'Little tractor',
            'image' => '/assets/images/characters/tiko.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Stacking things square and neat',
            'fears' => 'A wobbly foundation',
            'food' => 'Sunflower seeds from the field',
            'fact' => 'Tractor tyres have deep treads so they grip soft ground.',
        ],
        [
            'slug' => 'pixi',
            'name' => 'Pixi',
            'series' => 'City on Wheels',
            'species' => 'Scooter',
            'image' => '/assets/images/characters/pixi.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Gaps nobody else fits through',
            'fears' => 'Being told to wait outside',
            'food' => 'One scoop of ice cream',
            'fact' => 'Being small is an advantage exactly when the space is tight.',
        ],

        // ── Mira and the Star Workshop ────────────────────────────────
        [
            'slug' => 'mira',
            'name' => 'Mira',
            'series' => 'Mira and the Star Workshop',
            'species' => 'Planet mechanic',
            'image' => '/assets/images/characters/mira.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Looking closely before touching anything',
            'fears' => 'Fixing the wrong thing',
            'food' => 'Toast eaten over the workbench',
            'fact' => 'Most repairs begin with working out what is actually broken.',
        ],
        [
            'slug' => 'bip',
            'name' => 'Bip',
            'series' => 'Mira and the Star Workshop',
            'species' => 'Workshop robot',
            'image' => '/assets/images/characters/bip.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Holding the lamp steady',
            'fears' => 'Dropping the small screw',
            'food' => 'A short charge, often',
            'fact' => 'Two beeps from Bip means yes; one means he is thinking.',
        ],
        [
            'slug' => 'iskorka',
            'name' => 'Iskorka',
            'series' => 'Mira and the Star Workshop',
            'species' => 'Workshop rocket',
            'image' => '/assets/images/characters/iskorka.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'A tidy landing on all four legs',
            'fears' => 'Loose tools rolling about in flight',
            'food' => 'A full tank before a long hop',
            'fact' => 'The whole workshop travels inside her, so nothing is ever left behind.',
        ],

        // ── Push and the Big Questions ────────────────────────────────
        [
            'slug' => 'push',
            'name' => 'Push',
            'series' => 'Push and the Big Questions',
            'species' => 'Grey kitten',
            'image' => '/assets/images/characters/push.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Asking why, then asking again',
            'fears' => 'A question nobody will answer',
            'food' => 'Whatever Tim is having',
            'fact' => 'A cat tilts its head to move its ears, not its eyes.',
        ],
        [
            'slug' => 'tim',
            'name' => 'Tim',
            'series' => 'Push and the Big Questions',
            'species' => 'Push\'s boy',
            'image' => '/assets/images/characters/tim.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Explaining things patiently',
            'fears' => 'Running late in the morning',
            'food' => 'Toast with honey',
            'fact' => 'The lamp Tim switches on is the little sun Push keeps looking for.',
        ],

        // ── The Robot Family ──────────────────────────────────────────
        [
            'slug' => 'robik',
            'name' => 'Robik',
            'series' => 'The Robot Family',
            'species' => 'Robot child',
            'image' => '/assets/images/characters/robik.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Trying it himself first',
            'fears' => 'A tower that will not stay up',
            'food' => 'A biscuit, held in one hand while working',
            'fact' => 'A tall tower needs a wide bottom, which Robik learned the hard way.',
        ],
        [
            'slug' => 'papa',
            'name' => 'Papa',
            'series' => 'The Robot Family',
            'species' => 'Robot father',
            'image' => '/assets/images/characters/papa.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Measuring to a tenth of a millimetre',
            'fears' => 'An answer he cannot calculate',
            'food' => 'Something efficient',
            'fact' => 'Papa builds a device for everything, including problems that need no device.',
        ],
        [
            'slug' => 'mama',
            'name' => 'Mama',
            'series' => 'The Robot Family',
            'species' => 'Robot mother',
            'image' => '/assets/images/characters/mama.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'The practical solution',
            'fears' => 'Nothing much, honestly',
            'food' => 'Whatever is already made',
            'fact' => 'Mama is usually right first, and says so only once.',
        ],
        [
            'slug' => 'grandpa',
            'name' => 'Grandpa',
            'series' => 'The Robot Family',
            'species' => 'Robot grandfather',
            'image' => '/assets/images/characters/grandpa.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Remembering how it was done before',
            'fears' => 'Being asked which house that was',
            'food' => 'Something from the old recipe',
            'fact' => 'Grandpa\'s stories are always true and almost never useful.',
        ],
        [
            'slug' => 'grandma',
            'name' => 'Grandma',
            'series' => 'The Robot Family',
            'species' => 'Robot grandmother',
            'image' => '/assets/images/characters/grandma.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Sitting quietly until she is needed',
            'fears' => 'A house where everyone is busy elsewhere',
            'food' => 'Tea, unhurried',
            'fact' => 'Grandma says one word at the end of an episode, and it is always the right one.',
        ],
        [
            'slug' => 'knopik',
            'name' => 'Knopik',
            'series' => 'The Robot Family',
            'species' => 'Baby robot',
            'image' => '/assets/images/characters/knopik.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Poking one finger into things',
            'fears' => 'Being carried away from the interesting bit',
            'food' => 'A very small charge',
            'fact' => 'Knopik cannot talk yet and solves the problem anyway, usually first.',
        ],
        [
            'slug' => 'bolt',
            'name' => 'Bolt',
            'series' => 'The Robot Family',
            'species' => 'Robot dog',
            'image' => '/assets/images/characters/bolt.webp',
            'unlock_episodes' => range(1, 20),
            'likes' => 'Waiting by the door with the lead',
            'fears' => 'A walk that keeps being postponed',
            'food' => 'A bolt-shaped treat',
            'fact' => 'Bolt fetches whatever he thinks you meant, which is rarely the ball.',
        ],
    ]);
}


/**
 * Resolve an episode file without allowing arbitrary paths from the request.
 */
function getOasisEpisodeFile(array $episode): string
{
    $relativePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $episode['file']);

    return rtrim(CARTOON_LIBRARY_PATH, '/\\') . DIRECTORY_SEPARATOR . $relativePath;
}

/**
 * Resolve the stable R2 object key used by the production story player.
 */
function getOasisEpisodeR2Key(array $episode): string
{
    return (string) ($episode['r2_key'] ?? '');
}

/**
 * Resolve a curated episode file without allowing arbitrary request paths.
 */
function getStoryEpisodeFile(array $episode): string
{
    // Local source files are English. A translated request must continue to R2
    // instead of accidentally short-circuiting to the local English master.
    if (storyEpisodeHasLocalizedMedia($episode, requestedStoryMediaLocale())) {
        return '';
    }

    return getOasisEpisodeFile($episode);
}

/**
 * Resolve the stable R2 object key used by any curated story player.
 */
function getStoryEpisodeR2Key(array $episode): string
{
    return storyEpisodeR2KeyForLocale($episode, requestedStoryMediaLocale());
}
