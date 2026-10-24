<?php
/**
 * Marvelous Travel Services — Admin Editor Login Screen
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (AdminAuth::check()) {
    header('Location: /admin-editor/dashboard');
    exit;
}

$settings = ContentRepository::getSettings();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!CSRF::validateToken($csrfToken)) {
        $error = 'Security session expired. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $loginRes = AdminAuth::login($username, $password);
        if ($loginRes['success']) {
            header('Location: /admin-editor/dashboard');
            exit;
        } else {
            $error = $loginRes['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Editor Login | <?= htmlspecialchars($settings['site_name'] ?? 'Marvelous Travel Services', ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="stylesheet" href="/assets/css/variables.css">
  <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="admin-login-body">
  <div class="admin-login-card">
    <div class="admin-login-header">
      <img src="<?= htmlspecialchars($settings['logo_header'] ?? '/assets/img/logo.svg', ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($settings['site_name'] ?? 'MTS', ENT_QUOTES, 'UTF-8') ?>" class="site-logo">
      <h1 class="page-header-title">Editor Login</h1>
      <p class="section-subtitle">Sign in to manage website content and SEO</p>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-error" style="display: block; margin-bottom: 1.25rem;">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/admin-editor">
      <?= CSRF::getField() ?>

      <div class="form-group">
        <label for="username" class="form-label">Username</label>
        <input type="text" id="username" name="username" required class="form-control" autocomplete="username" autofocus>
      </div>

      <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <input type="password" id="password" name="password" required class="form-control" autocomplete="current-password">
      </div>

      <div class="form-submit-wrap">
        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
      </div>
    </form>
    <div class="admin-login-note">
      MTS Secure Management Console &bull; Session Protected
    </div>
  </div>
</body>
</html>
