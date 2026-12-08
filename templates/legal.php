<?php
$sections = (array) ($document['sections'] ?? []);
$documentHeading = 'UNIVEOME — ' . strtoupper((string) $document['title']);
?>

<article class="legal-page section-shell" aria-labelledby="legal-title">
    <header class="legal-page__header">
        <h1 id="legal-title"><?= htmlspecialchars($documentHeading) ?></h1>
    </header>

    <div class="legal-page__document">
        <div class="legal-page__introduction">
            <?php foreach ((array) $document['introduction'] as $paragraph): ?>
                <p><?= htmlspecialchars((string) $paragraph) ?></p>
            <?php endforeach; ?>
        </div>

        <?php foreach ($sections as $index => $section): ?>
            <section id="<?= htmlspecialchars((string) $section['id']) ?>" class="legal-section" aria-labelledby="legal-section-<?= $index + 1 ?>">
                <h2 id="legal-section-<?= $index + 1 ?>"><?= $index + 1 ?>. <?= htmlspecialchars(strtoupper((string) $section['title'])) ?></h2>

                <?php foreach ((array) ($section['paragraphs'] ?? []) as $paragraph): ?>
                    <p><?= htmlspecialchars((string) $paragraph) ?></p>
                <?php endforeach; ?>

                <?php if (!empty($section['bullets'])): ?>
                    <ul>
                        <?php foreach ((array) $section['bullets'] as $bullet): ?>
                            <li><?= htmlspecialchars((string) $bullet) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php foreach ((array) ($section['after_bullets'] ?? []) as $paragraph): ?>
                    <p><?= htmlspecialchars((string) $paragraph) ?></p>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>

        <p class="legal-page__operator"><strong><?= htmlspecialchars((string) $document['operator_label']) ?>:</strong> <?= htmlspecialchars((string) $document['operator']) ?></p>

        <p class="legal-page__copyright">© 2026 Uni Dragons Media. All rights reserved.</p>
    </div>
</article>
