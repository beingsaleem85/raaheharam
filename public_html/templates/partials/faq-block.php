<?php
/**
 * Marvelous Travel Services — FAQ Accordion Partial (Phase 2 UI)
 */
if (!empty($faqsList) && is_array($faqsList)):
?>
<section class="faq-block-section section-header-wrap">
  <h2 class="section-title">Frequently Asked Questions</h2>
  <div class="faq-accordion-list">
    <?php foreach ($faqsList as $faq): ?>
      <details class="faq-accordion-item">
        <summary class="faq-accordion-summary">
          <span><?= htmlspecialchars($faq['question'], ENT_QUOTES, 'UTF-8') ?></span>
        </summary>
        <div class="faq-accordion-content">
          <p><?= htmlspecialchars($faq['answer'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
      </details>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
