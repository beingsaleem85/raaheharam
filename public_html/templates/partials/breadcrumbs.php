<?php
/**
 * Marvelous Travel Services — Breadcrumbs Partial (Phase 2 UI)
 */
if (!empty($breadcrumbs) && is_array($breadcrumbs)):
?>
<nav aria-label="Breadcrumb" class="breadcrumb-nav">
  <ol class="breadcrumb-list">
    <?php foreach ($breadcrumbs as $index => $crumb): 
      $isLast = ($index === count($breadcrumbs) - 1);
    ?>
      <li class="breadcrumb-item">
        <?php if (!$isLast && !empty($crumb['url'])): ?>
          <a href="<?= htmlspecialchars($crumb['url'], ENT_QUOTES, 'UTF-8') ?>" class="breadcrumb-link">
            <?= htmlspecialchars($crumb['title'], ENT_QUOTES, 'UTF-8') ?>
          </a>
          <span aria-hidden="true" class="breadcrumb-separator">&rsaquo;</span>
        <?php else: ?>
          <span aria-current="page" class="breadcrumb-current">
            <?= htmlspecialchars($crumb['title'], ENT_QUOTES, 'UTF-8') ?>
          </span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
</nav>
<?php endif; ?>
