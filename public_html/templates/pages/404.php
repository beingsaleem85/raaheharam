<?php
/**
 * Marvelous Travel Services — 404 Page Template
 */
$breadcrumbs = [
    ['title' => 'Home', 'url' => '/'],
    ['title' => '404 Not Found', 'url' => '']
];

require TEMPLATES_ROOT . '/partials/head.php';
require TEMPLATES_ROOT . '/partials/header.php';
?>
<main id="main-content">
  <div class="container">
    <?php require TEMPLATES_ROOT . '/partials/breadcrumbs.php'; ?>
  </div>

  <section class="section">
    <div class="container container-404">
      <div class="code-404">404</div>
      <h1 class="page-header-title">Page Not Found</h1>
      <p class="lead-404">
        The pilgrimage route or page you are looking for may have been moved, renamed, or is temporarily unavailable.
      </p>
      <div class="actions-center">
        <a href="/" class="btn btn-primary">Return to Homepage</a>
        <a href="/services/umrah-packages" class="btn btn-outline">View Umrah Packages</a>
      </div>
    </div>
  </section>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
