<?php
/**
 * Marvelous Travel Services — Scripts Partial
 */
?>
  <script src="/assets/js/main.js" defer></script>
<?php if (!empty($pageScript)): ?>
  <script src="<?= htmlspecialchars($pageScript, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php endif; ?>
</body>
</html>
