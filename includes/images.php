<?php
/**
 * Responsive poster helpers.
 *
 * Posters are authored at 1280x720 but most of the places that show them are a
 * lot smaller — an episode card is about 305 CSS px wide. scripts/
 * build_responsive_posters.php writes a "-640.webp" and "-1280.webp" beside
 * each source image; the helpers here turn those into a srcset so the browser
 * downloads the smallest file that still looks sharp on its screen.
 *
 * The original file stays in the src attribute. Any browser new enough to read
 * srcset also reads WebP, so the srcset wins in practice and the plain src is
 * only there for very old clients.
 */

declare(strict_types=1);

/**
 * Widths that build_responsive_posters.php generates. Keep in step with
 * VARIANT_WIDTHS there.
 */
const POSTER_VARIANT_WIDTHS = [640, 1280];

/**
 * Build the srcset for a poster, listing only variants that exist on disk.
 *
 * Returns an empty string when nothing has been generated yet, so a caller can
 * safely omit the attribute and fall back to the untouched original.
 */
function posterSrcset(string $poster): string
{
    $poster = trim($poster);
    if ($poster === '' || !str_starts_with($poster, '/assets/')) {
        return '';
    }

    $base = preg_replace('/\.(jpe?g|png|webp)$/i', '', $poster);
    if ($base === null || $base === $poster) {
        return '';
    }

    $entries = [];
    foreach (POSTER_VARIANT_WIDTHS as $width) {
        $relative = "{$base}-{$width}.webp";
        if (is_file(BASE_PATH . '/public' . $relative)) {
            $entries[] = "{$relative} {$width}w";
        }
    }

    return implode(', ', $entries);
}

/**
 * Render the src/srcset/sizes trio for a poster.
 *
 * $sizes describes how wide the image renders at a given viewport, which is how
 * the browser decides which srcset entry to fetch — it is picked per template,
 * because the same poster is a small card in one place and a full-bleed hero in
 * another.
 */
function posterImageAttributes(string $poster, string $sizes): string
{
    $attributes = 'src="' . htmlspecialchars($poster, ENT_QUOTES, 'UTF-8') . '"';

    $srcset = posterSrcset($poster);
    if ($srcset !== '') {
        $attributes .= ' srcset="' . htmlspecialchars($srcset, ENT_QUOTES, 'UTF-8') . '"';
        $attributes .= ' sizes="' . htmlspecialchars($sizes, ENT_QUOTES, 'UTF-8') . '"';
    }

    return $attributes;
}
