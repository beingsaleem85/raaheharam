<?php
/**
 * Marvelous Travel Services — Scripts Partial
 */
?>
  <script src="/assets/js/main.js" defer></script>
<?php if (!empty($pageScript)): ?>
  <script src="<?= htmlspecialchars($pageScript, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php endif; ?>
  <script>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(err => {
          console.warn('ServiceWorker registration error:', err);
        });
      });
    }
  </script>
</body>
</html>
