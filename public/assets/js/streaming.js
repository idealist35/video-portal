/**
 * Hikaya Watch interactions.
 * Watch progress remains local to the browser and only controls presentation.
 */

// Strings come from the server so this file holds no language of its own; the
// fallbacks only matter if the payload fails to render.
const I18N = window.HikayaI18n || {};
function s(key, fallback, values) {
    let text = I18N[key] || fallback;
    if (values) {
        for (const name of Object.keys(values)) {
            text = text.split(`{${name}}`).join(values[name]);
        }
    }
    return text;
}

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
    { number: 10, season: 1, episode: 10, slug: 'the-giants-footprints', title: 'The Giant\'s Footprints' },
    { number: 11, season: 2, episode: 1, slug: 'coral-bay', title: 'Coral Bay' },
    { number: 12, season: 2, episode: 2, slug: 'why-corals-must-not-be-hugged', title: 'Do Not Hug the Corals' },
    { number: 13, season: 2, episode: 3, slug: 'riddle-of-the-eight-shells', title: 'The Eight Shells' },
    { number: 14, season: 2, episode: 4, slug: 'everyone-must-get-home', title: 'Everyone Must Get Home' },
    { number: 15, season: 2, episode: 5, slug: 'when-the-sun-comes-to-visit', title: 'When the Sun Visits' },
    { number: 16, season: 2, episode: 6, slug: 'big-moving-day', title: 'The Big Moving Day' },
    { number: 17, season: 2, episode: 7, slug: 'following-the-sea', title: 'Following the Sea' },
    { number: 18, season: 2, episode: 8, slug: 'when-the-wind-hid-the-sun', title: 'The Wind Hid the Sun' },
    { number: 19, season: 2, episode: 9, slug: 'big-crab-races', title: 'The Big Crab Races' },
    { number: 20, season: 2, episode: 10, slug: 'when-i-knew-you-were-my-friend', title: 'I Knew You Were My Friend' },
];

function getStoryContext() {
    const root = document.querySelector('[data-story-world]');
    const worldSlug = root?.dataset.storyWorld || 'oasis';
    let stories = OASIS_STORIES;

    if (root?.dataset.storyManifest) {
        try {
            const parsed = JSON.parse(root.dataset.storyManifest);
            if (Array.isArray(parsed) && parsed.length) {
                stories = parsed
                    .map((story) => ({
                        number: Number(story.number),
                        season: Number(story.season),
                        episode: Number(story.episode),
                        slug: String(story.slug || ''),
                        title: String(story.title || ''),
                    }))
                    .filter((story) =>
                        Number.isInteger(story.number)
                        && Number.isInteger(story.season)
                        && Number.isInteger(story.episode)
                        && story.slug
                    );
            }
        } catch (error) {
            stories = OASIS_STORIES;
        }
    }

    return {
        worldSlug,
        stories,
        progressKey: worldSlug === 'oasis' ? STORY_PROGRESS_KEY : `hikayaStoryProgressV1:${worldSlug}`,
        worldUrl: `/world/${worldSlug}#episodes`,
    };
}

function getCompletedStories() {
    const context = getStoryContext();
    const validNumbers = new Set(context.stories.map((story) => story.number));
    try {
        const parsed = JSON.parse(localStorage.getItem(context.progressKey) || '[]');
        if (!Array.isArray(parsed)) return [];
        return Array.from(new Set(
            parsed
                .map(Number)
                .filter((value) => Number.isInteger(value) && validNumbers.has(value))
        )).sort((a, b) => a - b);
    } catch (error) {
        return [];
    }
}

function saveCompletedStory(number) {
    const context = getStoryContext();
    const completed = getCompletedStories();
    if (!completed.includes(number)) completed.push(number);
    completed.sort((a, b) => a - b);
    try {
        localStorage.setItem(context.progressKey, JSON.stringify(completed));
    } catch (error) {
        // The current page still receives the visual completion state.
    }
    return completed;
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

function refreshWatchProgress(explicitCompleted) {
    const context = getStoryContext();
    const stories = context.stories;
    const completed = explicitCompleted || getCompletedStories();
    const watchedCount = completed.length;
    const percent = stories.length ? (watchedCount / stories.length) * 100 : 0;

    document.querySelectorAll('[data-progress-label]').forEach((label) => {
        label.textContent = s('progress', '{watched} / {total} watched', { watched: watchedCount, total: stories.length });
    });

    document.querySelectorAll('[data-progress-bar]').forEach((bar) => {
        bar.style.width = `${percent}%`;
    });

    document.querySelectorAll('[data-season-progress]').forEach((label) => {
        const season = Number(label.dataset.seasonProgress);
        const seasonStories = stories.filter((story) => story.season === season);
        const seasonWatched = seasonStories.filter((story) => completed.includes(story.number)).length;
        label.textContent = s('progress', '{watched} / {total} watched', { watched: seasonWatched, total: seasonStories.length });
    });

    document.querySelectorAll('[data-episode-card]').forEach((card) => {
        const number = Number(card.dataset.episode);
        card.classList.toggle('is-watched', completed.includes(number));
    });

    document.querySelectorAll('[data-progress-dot]').forEach((dot) => {
        const number = Number(dot.dataset.progressDot);
        dot.classList.toggle('is-complete', completed.includes(number));
        dot.classList.remove('is-current');
    });

    const watchPage = document.querySelector('[data-story-episode]');
    if (watchPage) {
        const currentNumber = Number(watchPage.dataset.storyEpisode);
        const currentDot = document.querySelector(`[data-progress-dot="${currentNumber}"]`);
        if (currentDot) currentDot.classList.add('is-current');
    }

    // Locked episodes are skipped: the server would bounce a signed-out viewer
    // to /login, so pointing "continue" at one is a dead end.
    const nextStory = stories.find((story) => !story.locked && !completed.includes(story.number));
    document.querySelectorAll('[data-continue-link]').forEach((continueLink) => {
        const continueCopy = continueLink.querySelector('[data-continue-copy]');
        if (nextStory) {
            continueLink.href = `/story/${nextStory.slug}`;
            if (continueCopy) {
                continueCopy.textContent = watchedCount
                    ? s('continueWith', 'Continue with {title}', { title: nextStory.title })
                    : s('startWatching', 'Start watching');
            }
        } else {
            continueLink.href = context.worldUrl;
            if (continueCopy) continueCopy.textContent = s('replayAny', 'Replay any episode');
        }
    });

    return completed;
}

(function initNavigation() {
    const toggle = document.querySelector('[data-nav-toggle]');
    const panel = document.querySelector('[data-nav-panel]');
    const header = document.querySelector('[data-site-header]');
    if (toggle && panel) {
        const close = () => {
            panel.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
            const label = toggle.querySelector('.sr-only');
            if (label) label.textContent = s('openNavigation', 'Open navigation');
        };

        toggle.addEventListener('click', () => {
            const isOpen = !panel.classList.contains('is-open');
            panel.classList.toggle('is-open', isOpen);
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            const label = toggle.querySelector('.sr-only');
            if (label) label.textContent = isOpen ? s('closeNavigation', 'Close navigation') : s('openNavigation', 'Open navigation');
        });

        panel.querySelectorAll('a').forEach((link) => link.addEventListener('click', close));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') close();
        });
    }

    if (header) {
        const syncHeader = () => header.classList.toggle('is-scrolled', window.scrollY > 18);
        window.addEventListener('scroll', syncHeader, { passive: true });
        syncHeader();
    }
})();

(function initRandomStories() {
    const buttons = document.querySelectorAll('[data-random-story]');
    if (!buttons.length) return;
    const context = getStoryContext();
    const currentSlug = document.querySelector('[data-story-slug]')?.dataset.storySlug || '';
    const choices = context.stories.filter((story) => story.slug !== currentSlug && !story.locked);

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            // Nothing left to shuffle through without an account: send them to
            // the login that unlocks the rest of the library.
            if (!choices.length) {
                window.location.assign('/login');
                return;
            }
            const randomValues = new Uint32Array(1);
            const index = window.crypto?.getRandomValues
                ? (window.crypto.getRandomValues(randomValues), randomValues[0] % choices.length)
                : Math.floor(Math.random() * choices.length);
            window.location.assign(`/story/${choices[index].slug}`);
        });
    });
})();

(function initSeasonFilters() {
    const buttons = Array.from(document.querySelectorAll('[data-season-filter]'));
    const panels = Array.from(document.querySelectorAll('[data-season-panel]'));
    if (!buttons.length || !panels.length) return;

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const selected = button.dataset.seasonFilter || 'all';
            buttons.forEach((item) => {
                const active = item === button;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            panels.forEach((panel) => {
                panel.hidden = selected !== 'all' && panel.dataset.seasonPanel !== selected;
            });
        });
    });
})();

(function initCastProfiles() {
    document.querySelectorAll('[data-cast-card]').forEach((card) => {
        const toggle = card.querySelector('[data-cast-toggle]');
        const profile = card.querySelector('[data-cast-profile]');
        if (!toggle || !profile) return;

        toggle.addEventListener('click', () => {
            const opening = profile.hidden;
            profile.hidden = !opening;
            card.classList.toggle('is-open', opening);
            toggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
            toggle.firstChild.textContent = `${opening ? s('closeProfile', 'Close profile') : s('viewProfile', 'View profile')} `;
        });
    });
})();

/**
 * On-page player diagnostics, shown only with ?player-debug=1.
 *
 * iOS Safari cannot be inspected without a Mac attached, so when playback fails
 * on an iPhone there is otherwise no way to see which code path ran or what the
 * element reported. This prints that record onto the page itself.
 */
const PLAYER_DEBUG = new URLSearchParams(window.location.search).has('player-debug');
const debugLines = [];

function debugNote(label, value) {
    if (!PLAYER_DEBUG) return;
    debugLines.push(label + ': ' + value);
    renderDebugPanel();
}

function renderDebugPanel() {
    let panel = document.getElementById('playerDebugPanel');
    if (!panel) {
        panel = document.createElement('pre');
        panel.id = 'playerDebugPanel';
        panel.setAttribute('style', [
            'position:fixed', 'inset:auto 8px 8px 8px', 'z-index:99999',
            'max-height:45vh', 'overflow:auto', 'margin:0', 'padding:10px',
            'background:rgba(0,0,0,.92)', 'color:#7CFFB2', 'border:1px solid #7CFFB2',
            'border-radius:8px', 'font:11px/1.45 ui-monospace,Menlo,Consolas,monospace',
            'white-space:pre-wrap', 'word-break:break-word',
        ].join(';'));
        document.body.appendChild(panel);
    }
    panel.textContent = debugLines.join('\n');
}

const BANDWIDTH_KEY = 'hikayaBandwidthEstimate';
const BANDWIDTH_MIN = 300000;
const BANDWIDTH_MAX = 10000000;
// What to assume before anything has been measured. BANDWIDTH_MIN was doing
// this job as well as clamping stored values, and 300 kbps is below even the
// lowest rung of the ladder (951 kbps), so a first-ever play always opened on
// 360p and climbed from there. 2.5 Mbps sits between the 540p and 720p rungs:
// it opens at 540p and reaches 720p within a segment or two, while a genuinely
// slow connection still steps down instead of stalling on the first fetch.
const BANDWIDTH_COLD_START = 2500000;

/** Last measured throughput for this browser, clamped to a plausible range. */
function rememberedBandwidth() {
    const stored = Number(localStorage.getItem(BANDWIDTH_KEY));
    if (!Number.isFinite(stored) || stored <= 0) return BANDWIDTH_COLD_START;
    return Math.min(Math.max(stored, BANDWIDTH_MIN), BANDWIDTH_MAX);
}

function storeBandwidth(estimate) {
    if (!Number.isFinite(estimate) || estimate <= 0) return;
    try {
        localStorage.setItem(BANDWIDTH_KEY, String(Math.round(estimate)));
    } catch (error) {
        // Private mode: the next visit just estimates from scratch.
    }
}

/**
 * Attach the adaptive stream when the episode has one.
 *
 * The <video> keeps its progressive MP4 <source> as a fallback, so every exit
 * from this function -- no ladder, no HLS support, a fatal streaming error --
 * lands on a player that still works.
 */
(function initAdaptiveStream() {
    const player = document.getElementById('videoPlayer');
    const source = player?.dataset.hlsSrc;
    if (!player || !source) return;

    // Route by Media Source support, not by canPlayType: desktop Chrome answers
    // "maybe" for the HLS MIME type and then fails with SRC_NOT_SUPPORTED, so
    // trusting that answer breaks playback on the browsers that need hls.js
    // most. Only a player with no MSE at all -- iPhone Safari -- gets the
    // native path, where assigning src overrides the <source> children.
    const MediaSourceImpl = window.ManagedMediaSource || window.MediaSource;
    const codecs = 'video/mp4; codecs="avc1.64001f,mp4a.40.2"';
    const hasMse = typeof MediaSourceImpl === 'function'
        && typeof MediaSourceImpl.isTypeSupported === 'function'
        && MediaSourceImpl.isTypeSupported(codecs);

    debugNote('ua', navigator.userAgent);
    debugNote('hls src', source);
    debugNote('MediaSource', typeof window.MediaSource);
    debugNote('ManagedMediaSource', typeof window.ManagedMediaSource);
    debugNote('isTypeSupported', String(
        typeof MediaSourceImpl === 'function' && typeof MediaSourceImpl.isTypeSupported === 'function'
            ? MediaSourceImpl.isTypeSupported(codecs)
            : 'n/a'
    ));
    debugNote('canPlayType(hls)', JSON.stringify(player.canPlayType('application/vnd.apple.mpegurl')));
    debugNote('path', hasMse ? 'hls.js' : 'native or mp4');

    player.addEventListener('error', () => {
        const e = player.error;
        debugNote('video error', e ? e.code + ' ' + (e.message || '') : 'unknown');
    });
    ['loadstart', 'loadedmetadata', 'canplay', 'playing', 'stalled', 'waiting', 'suspend']
        .forEach((name) => player.addEventListener(name, () => debugNote('event', name
            + ' readyState=' + player.readyState + ' networkState=' + player.networkState)));

    if (!hasMse) {
        if (player.canPlayType('application/vnd.apple.mpegurl')) {
            // Assigning src discards the <source> fallback, so put it back by
            // hand if the stream fails. This is the one path that cannot be
            // exercised outside a real iPhone, so it gets a safety net.
            const progressive = player.querySelector('source')?.src || '';
            player.addEventListener('error', () => {
                if (progressive && player.src !== progressive) {
                    player.src = progressive;
                    player.load();
                }
            }, { once: true });
            player.src = source;
        }
        // No MSE and no native HLS: the MP4 <source> is left to play.
        return;
    }

    // Elsewhere hls.js is needed, fetched only now so Safari never pays for it.
    const script = document.createElement('script');
    script.src = '/assets/js/hls.min.js';
    script.addEventListener('error', () => debugNote('hls.js', 'FAILED to load script'));
    script.addEventListener('load', () => {
        const Hls = window.Hls;
        debugNote('hls.js', 'loaded, isSupported=' + (Hls ? Hls.isSupported() : 'no Hls global'));
        if (!Hls || !Hls.isSupported()) return;

        // hls.js assumes 500 kbps until it has measured something, so every
        // session opens on the lowest rung and takes a while to climb. Carrying
        // the last measurement over means a fast connection starts sharp and a
        // slow one still starts low, instead of both guessing from scratch.
        const hls = new Hls({
            enableWorker: true,
            abrEwmaDefaultEstimate: rememberedBandwidth(),
        });
        hls.on(Hls.Events.MANIFEST_PARSED, (event, data) =>
            debugNote('manifest', 'parsed, ' + (data.levels || []).length + ' levels'));
        hls.on(Hls.Events.ERROR, (event, data) => {
            debugNote('hls error', (data.fatal ? 'FATAL ' : '') + data.type + ' / ' + data.details
                + (data.response ? ' http=' + data.response.code : ''));
            if (!data.fatal) return;
            if (data.type === Hls.ErrorTypes.NETWORK_ERROR) {
                hls.startLoad();
            } else if (data.type === Hls.ErrorTypes.MEDIA_ERROR) {
                hls.recoverMediaError();
            } else {
                // Unrecoverable: hand the element back to the MP4 source.
                hls.destroy();
                delete player.dataset.hlsAttached;
                player.load();
            }
        });
        hls.on(Hls.Events.LEVEL_SWITCHED, () => storeBandwidth(hls.bandwidthEstimate));
        hls.loadSource(source);
        hls.attachMedia(player);
        player.dataset.hlsAttached = '1';
    });
    document.head.appendChild(script);
})();

/**
 * Turn the phone sideways during playback and go fullscreen.
 *
 * Chrome on Android does this by itself, which is why the page behaves well
 * there; iOS Safari never does, so the viewer was left with an inline player
 * being re-laid-out on every rotation. This asks for fullscreen explicitly.
 *
 * iOS only exposes fullscreen on the video element itself (webkitEnterFullscreen),
 * not on a wrapper, and it may refuse the call outright because rotating is not
 * a user gesture. A refusal is not treated as an error: the landscape stylesheet
 * still sizes the inline player to fit the screen, so that is the fallback.
 */
(function initRotateToFullscreen() {
    const player = document.getElementById('videoPlayer');
    if (!player) return;

    const landscape = window.matchMedia('(orientation: landscape)');

    const alreadyFullscreen = () => Boolean(
        document.fullscreenElement || document.webkitFullscreenElement || player.webkitDisplayingFullscreen
    );

    const goFullscreen = () => {
        // Only while something is actually being watched, so merely opening the
        // page in landscape does not hijack the screen.
        if (player.paused || player.ended || alreadyFullscreen()) return;

        try {
            if (typeof player.webkitEnterFullscreen === 'function') {
                player.webkitEnterFullscreen();
            } else if (typeof player.requestFullscreen === 'function') {
                const request = player.requestFullscreen();
                if (request && typeof request.catch === 'function') request.catch(() => {});
            }
        } catch (error) {
            // Blocked for want of a gesture; the inline layout covers it.
        }
    };

    // Rotation and the resulting relayout are not simultaneous, so give the
    // viewport a moment to settle before measuring anything.
    const onChange = (event) => {
        if (event.matches) window.setTimeout(goFullscreen, 200);
    };

    if (typeof landscape.addEventListener === 'function') {
        landscape.addEventListener('change', onChange);
    } else if (typeof landscape.addListener === 'function') {
        landscape.addListener(onChange); // Safari before 14
    }

    /**
     * Undo the zoom iOS is left holding after its fullscreen player closes.
     *
     * Coming back from the native player, Safari keeps a scale factor and the
     * page stays magnified. Nothing in the document changed, so it never
     * re-evaluates the viewport on its own; pinning maximum-scale for a moment
     * forces that re-evaluation and drops the page back to 1:1.
     *
     * The original tag is restored straight afterwards. Leaving the pin in
     * place would be the easy version of this fix and would also permanently
     * disable pinch-zoom, which people rely on.
     */
    const viewport = document.querySelector('meta[name="viewport"]');
    // Captured once, at load. Reading it inside the handler would pick up the
    // pinned value on a second exit and "restore" that, leaving pinch-zoom off
    // for good.
    const originalViewport = viewport
        ? viewport.getAttribute('content') || 'width=device-width, initial-scale=1.0'
        : '';
    let restoreTimer = null;

    const resetZoom = () => {
        if (!viewport) return;
        if (restoreTimer) window.clearTimeout(restoreTimer);

        viewport.setAttribute('content', 'width=device-width, initial-scale=1, maximum-scale=1');
        document.body.getBoundingClientRect(); // flush the change before undoing it
        restoreTimer = window.setTimeout(() => {
            viewport.setAttribute('content', originalViewport);
            restoreTimer = null;
        }, 400);
    };

    // iOS fires its own event; the standard one covers everything else.
    player.addEventListener('webkitendfullscreen', resetZoom);
    document.addEventListener('fullscreenchange', () => {
        if (!document.fullscreenElement) resetZoom();
    });
})();

(function initWatchPlayer() {
    const player = document.getElementById('videoPlayer');
    if (!player) return;
    const page = player.closest('.watch-page');
    const wrapper = player.closest('.watch-player');
    const loading = document.getElementById('playerLoading');
    if (!page || !wrapper) return;

    // iOS Safari ignores preload="metadata" and drops to preload="none" on
    // cellular or in Low Data Mode: it fires loadstart and then stops, so
    // loadedmetadata and canplay never arrive. Showing the spinner on
    // loadstart therefore left it up forever. Only show it once playback has
    // actually been asked for, and clear it on every event that means the
    // browser has stopped fetching.
    let playbackRequested = false;

    const showLoading = () => {
        if (!playbackRequested) return;
        if (loading) loading.hidden = false;
        wrapper.classList.add('is-loading');
    };
    const hideLoading = () => {
        if (loading) loading.hidden = true;
        wrapper.classList.remove('is-loading');
    };
    const syncPlayback = () => {
        wrapper.classList.toggle('is-playing', !player.paused && !player.ended);
    };

    // 'stalled' is deliberately not a trigger. On an adaptive stream hls.js does
    // the fetching itself and feeds the buffer through Media Source, so the
    // element's own network layer sits idle and fires 'stalled' while playback
    // is perfectly healthy. Binding the spinner to it put "loading" over a
    // playing video on iOS and nothing ever took it down again, because a video
    // that never stopped never fires 'playing' a second time.
    //
    // 'waiting' is the honest signal: it means the buffer actually ran dry.
    player.addEventListener('loadstart', showLoading);
    player.addEventListener('waiting', showLoading);
    ['loadedmetadata', 'loadeddata', 'canplay', 'suspend', 'abort', 'emptied', 'error']
        .forEach((name) => player.addEventListener(name, hideLoading));

    // Whatever the events claim, a moving playhead means the viewer is watching
    // something, so the overlay comes down. This is the backstop that keeps a
    // spurious event from ever leaving it stuck again.
    let lastObservedTime = 0;
    player.addEventListener('timeupdate', () => {
        if (player.currentTime > lastObservedTime) {
            lastObservedTime = player.currentTime;
            hideLoading();
        }
    });
    player.addEventListener('play', () => {
        playbackRequested = true;
    });
    player.addEventListener('playing', () => {
        hideLoading();
        syncPlayback();
    });
    player.addEventListener('pause', () => {
        hideLoading();
        syncPlayback();
    });

    // Playback is driven entirely by the element's own controls now, so there
    // is no custom play button to keep in step: the browser handles the tap,
    // the buffering and the retry, and the events above keep the overlay honest.

    const applyOrientation = () => {
        if (page.dataset.forcePortrait === '1') {
            page.classList.add('watch-page--portrait');
            return;
        }
        if (!player.videoWidth || !player.videoHeight) return;
        page.classList.toggle('watch-page--portrait', player.videoHeight > player.videoWidth);
    };
    player.addEventListener('loadedmetadata', applyOrientation);

    const episodeNumber = Number(page.dataset.storyEpisode || 0);
    player.addEventListener('ended', () => {
        syncPlayback();
        if (!episodeNumber) return;
        const completed = saveCompletedStory(episodeNumber);
        refreshWatchProgress(completed);
        const storyContext = getStoryContext();
        const story = storyContext.stories.find((item) => item.number === episodeNumber);
        const lastAvailableStory = storyContext.stories[storyContext.stories.length - 1];
        const note = document.querySelector('[data-complete-note]');
        if (note) {
            note.textContent = episodeNumber === lastAvailableStory?.number
                ? s('allReadyReplay', 'Every available episode is ready to replay.')
                : s('episodeWatched', 'Episode watched. Your next stream is ready.');
            note.classList.add('is-complete');
        }
        showToast(story
            ? s('markedWatched', '{title} marked as watched', { title: story.title })
            : s('markedGeneric', 'Episode marked as watched'));
    });

    if (player.readyState >= 1) {
        hideLoading();
        applyOrientation();
    }
    syncPlayback();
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

refreshWatchProgress();

document.addEventListener('contextmenu', (event) => {
    if (event.target.closest('.video-player')) event.preventDefault();
});
