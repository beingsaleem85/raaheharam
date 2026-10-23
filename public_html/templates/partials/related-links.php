<?php
/**
 * Marvelous Travel Services — Related Links Partial (Phase 2 UI)
 */
if (!empty($relatedLinks) && is_array($relatedLinks)):
?>
<section class="related-links-section">
  <h3 class="related-links-title">
    <?= htmlspecialchars($relatedHeading ?? 'Related Packages & Guidance', ENT_QUOTES, 'UTF-8') ?>
  </h3>
  <div class="related-links-grid">
    <?php foreach ($relatedLinks as $item): ?>
      <a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>" class="related-link-card">
        <span><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
        <span class="related-link-arrow">&rarr;</span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
