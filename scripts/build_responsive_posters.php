<?php
/**
 * Generate responsive WebP variants for episode posters.
 *
 * Every poster in the library is authored at 1280x720, but the episode cards
 * that show them are ~305 CSS px wide. Serving the full-size file for those
 * meant sending roughly seventeen times the pixels a card can display, which
 * dominated the weight of the home page.
 *
 * This writes a "-640.webp" and a "-1280.webp" next to each source image;
 * posterSrcset() in includes/images.php turns them into a srcset so the browser
 * picks the smallest file that still looks sharp. Re-running is cheap: a
 * variant is only rebuilt when its source is newer.
 *
 * Usage: php scripts/build_responsive_posters.php [--force]
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';

const VARIANT_WIDTHS = [640, 1280];
const WEBP_QUALITY = 82;

$force = in_array('--force', $argv, true);

$root = BASE_PATH . '/public/assets/images';
if (!is_dir($root)) {
    fwrite(STDERR, "Image root not found: {$root}\n");
    exit(1);
}

/**
 * Source images only — never a variant this script produced, or we would
 * generate variants of variants on the next run.
 */
function isSourceImage(string $path): bool
{
    if (!preg_match('/\.(jpe?g|png|webp)$/i', $path)) {
        return false;
    }

    return !preg_match('/-(\d+)\.webp$/i', $path);
}

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

$made = 0;
$skipped = 0;
$failed = 0;
$bytesBefore = 0;
$bytesAfter = 0;

foreach ($iterator as $file) {
    /** @var SplFileInfo $file */
    if (!$file->isFile()) {
        continue;
    }

    $source = $file->getPathname();
    if (!isSourceImage($source)) {
        continue;
    }

    $size = @getimagesize($source);
    if ($size === false) {
        fwrite(STDERR, "  ! unreadable: {$source}\n");
        $failed++;
        continue;
    }

    [$sourceWidth] = $size;
    $base = preg_replace('/\.(jpe?g|png|webp)$/i', '', $source);

    foreach (VARIANT_WIDTHS as $width) {
        // Never upscale: a 640px source gains nothing from a 1280px variant.
        if ($sourceWidth < $width) {
            continue;
        }

        $target = "{$base}-{$width}.webp";

        if (!$force && is_file($target) && filemtime($target) >= filemtime($source)) {
            $skipped++;
            continue;
        }

        $cmd = sprintf(
            'magick %s -resize %dx -strip -quality %d %s 2>&1',
            escapeshellarg($source),
            $width,
            WEBP_QUALITY,
            escapeshellarg($target)
        );

        exec($cmd, $output, $status);
        if ($status !== 0 || !is_file($target)) {
            fwrite(STDERR, "  ! failed: {$target}\n");
            $failed++;
            continue;
        }

        $made++;
        if ($width === 640) {
            $bytesBefore += filesize($source);
            $bytesAfter += filesize($target);
        }
    }
}

printf("Generated %d variant(s), skipped %d up-to-date, %d failed.\n", $made, $skipped, $failed);
if ($bytesBefore > 0) {
    printf(
        "Card-size (640w) payload: %.1f MB -> %.1f MB (%.0f%% smaller).\n",
        $bytesBefore / 1048576,
        $bytesAfter / 1048576,
        (1 - $bytesAfter / $bytesBefore) * 100
    );
}
