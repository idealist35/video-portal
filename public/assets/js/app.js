/**
 * Hikaya Worlds interactions.
 * Journey progress intentionally lives in localStorage for this local-first
 * prototype; it can later be synced to user accounts without changing the UI.
 */

(function initNavigation() {
    const toggle = document.querySelector('[data-nav-toggle]');
    const panel = document.querySelector('[data-nav-panel]');
    if (!toggle || !panel) return;

    const close = () => {
        panel.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        const label = toggle.querySelector('.sr-only');
        if (label) label.textContent = 'Open navigation';
    };

    toggle.addEventListener('click', () => {
        const open = !panel.classList.contains('is-open');
        panel.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        const label = toggle.querySelector('.sr-only');
        if (label) label.textContent = open ? 'Close navigation' : 'Open navigation';
    });

    panel.querySelectorAll('a').forEach((link) => link.addEventListener('click', close));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') close();
    });
})();

const STORY_PROGRESS_KEY = 'barikStoryProgressV2';
const OASIS_STORIES = [
    { number: 1, season: 1, episode: 1, slug: 'camel-who-collected-laughter', title: 'Collected Laughter' },
    { number: 2, season: 1, episode: 2, slug: 'mysterious-gift', title: 'The Mysterious Gift' },
    { number: 3, season: 1, episode: 3, slug: 'operation-tickle', title: 'Operation Tickle' },
    { number: 4, season: 1, episode: 4, slug: 'bitterest-date', title: 'The Bitterest Date' },
    { number: 5, season: 1, episode: 5, slug: 'everyone-swapped-places', title: 'Everyone Swapped Places' },
    { number: 6, season: 1, episode: 6, slug: 'cafe-for-lizards', title: 'The Cafe for Lizards' },
    { number: 7, season: 1, episode: 7, slug: 'great-wind-hunt', title: 'The Great Wind Hunt' },
    { number: 8, season: 1, episode: 8, slug: 'sea-went-for-a-walk', title: 'The Sea Went for a Walk' },
    { number: 9, season: 1, episode: 9, slug: 'night-of-a-thousand-stars', title: 'A Thousand Stars' },
    { number: 10, season: 2, episode: 1, slug: 'coral-bay', title: 'Coral Bay' },
    { number: 11, season: 2, episode: 2, slug: 'why-corals-must-not-be-hugged', title: 'Do Not Hug the Corals' },
    { number: 12, season: 2, episode: 3, slug: 'riddle-of-the-eight-shells', title: 'The Eight Shells' },
    { number: 13, season: 2, episode: 4, slug: 'everyone-must-get-home', title: 'Everyone Must Get Home' },
    { number: 14, season: 2, episode: 5, slug: 'when-the-sun-comes-to-visit', title: 'When the Sun Visits' },
    { number: 15, season: 2, episode: 6, slug: 'big-moving-day', title: 'The Big Moving Day' },
    { number: 16, season: 2, episode: 7, slug: 'following-the-sea', title: 'Following the Sea' },
    { number: 17, season: 2, episode: 8, slug: 'when-the-wind-hid-the-sun', title: 'The Wind Hid the Sun' },
    { number: 18, season: 2, episode: 9, slug: 'big-crab-races', title: 'The Big Crab Races' },
    { number: 19, season: 2, episode: 10, slug: 'when-i-knew-you-were-my-friend', title: 'I Knew You Were My Friend' },
];

(function initRandomStories() {
    const buttons = document.querySelectorAll('[data-random-story]');
    if (!buttons.length) return;

    const currentSlug = document.querySelector('[data-story-slug]')?.dataset.storySlug || '';
    const choices = OASIS_STORIES.filter((story) => story.slug !== currentSlug);

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const randomValues = new Uint32Array(1);
            let index;
            if (window.crypto?.getRandomValues) {
                window.crypto.getRandomValues(randomValues);
                index = randomValues[0] % choices.length;
            } else {
                index = Math.floor(Math.random() * choices.length);
            }
            window.location.assign(`/story/${choices[index].slug}`);
        });
    });
})();

function getCompletedStories() {
    try {
        const parsed = JSON.parse(localStorage.getItem(STORY_PROGRESS_KEY) || '[]');
        if (!Array.isArray(parsed)) return [];
        return Array.from(new Set(parsed.map(Number).filter((value) => value >= 1 && value <= OASIS_STORIES.length))).sort((a, b) => a - b);
    } catch (error) {
        return [];
    }
}

function saveCompletedStory(number) {
    const completed = getCompletedStories();
    if (!completed.includes(number)) completed.push(number);
    completed.sort((a, b) => a - b);
    try {
        localStorage.setItem(STORY_PROGRESS_KEY, JSON.stringify(completed));
    } catch (error) {
        // The visual completion state still updates for this page visit.
    }
    return completed;
}

function getCharacterUnlockEpisodes(card) {
    return (card.dataset.unlockEpisodes || '')
        .split(',')
        .map(Number)
        .filter((number) => Number.isInteger(number) && number >= 1 && number <= OASIS_STORIES.length);
}

let toastTimer = null;
function showToast(message) {
    const toast = document.querySelector('[data-toast]');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('is-visible');
    if (toastTimer) window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 2800);
}

function refreshJourneyUI(explicitCompleted) {
    const completed = explicitCompleted || getCompletedStories();
    const total = OASIS_STORIES.length;
    const exploredCount = completed.length;

    document.querySelectorAll('[data-progress-label]').forEach((label) => {
        label.textContent = `${exploredCount} of ${total} explored`;
    });

    document.querySelectorAll('[data-progress-bar]').forEach((bar) => {
        bar.style.width = `${(exploredCount / total) * 100}%`;
    });

    document.querySelectorAll('[data-season-progress]').forEach((label) => {
        const season = Number(label.dataset.seasonProgress);
        const seasonStories = OASIS_STORIES.filter((story) => story.season === season);
        const watched = seasonStories.filter((story) => completed.includes(story.number)).length;
        label.textContent = `${watched} of ${seasonStories.length} watched`;
    });

    document.querySelectorAll('[data-progress-dot]').forEach((dot) => {
        const number = Number(dot.dataset.progressDot);
        dot.classList.toggle('is-complete', completed.includes(number));
        dot.classList.remove('is-current');
    });

    const watchPage = document.querySelector('[data-story-episode]');
    if (watchPage) {
        const current = Number(watchPage.dataset.storyEpisode);
        const currentDot = document.querySelector(`[data-progress-dot="${current}"]`);
        if (currentDot && !completed.includes(current)) currentDot.classList.add('is-current');
    }

    const stops = Array.from(document.querySelectorAll('[data-episode]'));
    stops.forEach((stop) => {
        const number = Number(stop.dataset.episode);
        const isComplete = completed.includes(number);
        stop.classList.toggle('is-complete', isComplete);
        stop.classList.remove('is-locked');
        const link = stop.querySelector('.episode-card');
        if (link) link.removeAttribute('aria-disabled');
    });

    const nextStory = OASIS_STORIES.find((story) => !completed.includes(story.number));
    const continueLink = document.querySelector('[data-continue-link]');
    if (continueLink && nextStory) {
        continueLink.href = `/story/${nextStory.slug}`;
        continueLink.childNodes[0].textContent = exploredCount ? `Continue with ${nextStory.title} ` : 'Begin the story ';
    } else if (continueLink) {
        continueLink.href = '/world/oasis#seasons';
        continueLink.childNodes[0].textContent = 'Revisit any episode ';
    }

    const journeyStart = document.querySelector('[data-journey-start]');
    if (journeyStart && nextStory) {
        journeyStart.href = `/story/${nextStory.slug}`;
        journeyStart.childNodes[0].textContent = exploredCount ? 'Continue your trail ' : 'Begin at stop one ';
    }

    document.querySelectorAll('[data-character-card], .companion-card').forEach((card) => {
        const unlockEpisodes = getCharacterUnlockEpisodes(card);
        const unlocked = unlockEpisodes.some((episode) => completed.includes(episode));
        card.classList.toggle('is-locked', !unlocked);
        card.classList.toggle('is-unlocked', unlocked);

        const companionStatus = card.classList.contains('companion-card') ? card.querySelector('b') : null;
        if (companionStatus) companionStatus.textContent = unlocked ? 'Collected' : 'Meet in a story';
    });

    return completed;
}

(function initJourneyMap() {
    refreshJourneyUI();
})();

(function initBackToTop() {
    const button = document.querySelector('[data-back-to-top]');
    if (!button) return;

    const refresh = () => {
        const visible = window.scrollY > 700;
        button.classList.toggle('is-visible', visible);
        button.setAttribute('aria-hidden', visible ? 'false' : 'true');
        button.tabIndex = visible ? 0 : -1;
    };

    window.addEventListener('scroll', refresh, { passive: true });
    button.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    refresh();
})();

(function initCharacterCards() {
    document.querySelectorAll('[data-character-card]').forEach((card) => {
        const button = card.querySelector('.character-card__button');
        if (!button) return;
        button.addEventListener('click', () => {
            if (card.classList.contains('is-locked')) {
                showToast('Finish an episode where this friend appears to reveal their card.');
                return;
            }
            card.classList.toggle('is-flipped');
        });
    });
})();

(function initWatchPlayer() {
    const player = document.getElementById('videoPlayer');
    if (!player) return;

    const watchPage = player.closest('.watch-page');
    const wrapper = player.closest('.player-wrapper');
    const loading = document.getElementById('playerLoading');
    if (!watchPage || !wrapper) return;

    const showLoading = () => {
        if (loading) loading.hidden = false;
        wrapper.classList.add('is-loading');
    };
    const hideLoading = () => {
        if (loading) loading.hidden = true;
        wrapper.classList.remove('is-loading');
    };

    player.addEventListener('loadstart', showLoading);
    player.addEventListener('waiting', showLoading);
    player.addEventListener('stalled', showLoading);
    player.addEventListener('loadedmetadata', hideLoading);
    player.addEventListener('canplay', hideLoading);
    player.addEventListener('playing', () => {
        hideLoading();
        wrapper.classList.add('is-playing');
    });
    player.addEventListener('pause', () => {
        if (player.currentTime < .1) wrapper.classList.remove('is-playing');
    });

    const forcedPortrait = watchPage.dataset.forcePortrait === '1';
    const applyOrientation = () => {
        if (forcedPortrait) {
            watchPage.classList.add('watch-page--portrait');
            return;
        }
        if (!player.videoWidth || !player.videoHeight) return;
        watchPage.classList.toggle('watch-page--portrait', player.videoHeight > player.videoWidth);
    };
    player.addEventListener('loadedmetadata', applyOrientation);

    const episodeNumber = Number(watchPage.dataset.storyEpisode || 0);
    const nextLink = document.querySelector('[data-next-story]');

    player.addEventListener('ended', () => {
        wrapper.classList.remove('is-playing');
        if (!episodeNumber) return;
        const completed = saveCompletedStory(episodeNumber);
        refreshJourneyUI(completed);
        if (nextLink) {
            nextLink.classList.remove('is-locked');
            nextLink.setAttribute('aria-disabled', 'false');
        }
        const currentStory = OASIS_STORIES.find((story) => story.number === episodeNumber);
        const seasonStories = currentStory ? OASIS_STORIES.filter((story) => story.season === currentStory.season) : [];
        const seasonFinished = currentStory && currentStory.episode === seasonStories.length;
        const note = document.querySelector('[data-complete-note]');
        if (note) {
            note.textContent = episodeNumber === OASIS_STORIES.length
                ? 'Both seasons complete! Every Barik adventure is now in your collection.'
                : seasonFinished
                    ? `Season ${currentStory.season} complete! The next season is ready whenever you are.`
                    : 'Episode watched! You can continue in order or choose any other story.';
            note.classList.add('is-complete');
        }
        showToast(episodeNumber === OASIS_STORIES.length
            ? 'Both Barik seasons are complete!'
            : seasonFinished
                ? `Season ${currentStory.season} complete!`
                : `Season ${currentStory.season}, episode ${currentStory.episode} watched!`);
    });

    if (player.readyState >= 1) {
        hideLoading();
        applyOrientation();
    }
})();

document.addEventListener('contextmenu', (event) => {
    if (event.target.closest('.video-player')) event.preventDefault();
});
