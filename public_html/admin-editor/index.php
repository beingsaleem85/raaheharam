<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Editor Login | <?= htmlspecialchars($settings['site_name'] ?? 'Marvelous Travel Services') ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="stylesheet" href="/assets/css/variables.css">
  <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="admin-login-body">
  <div class="admin-login-card">
    <div class="admin-login-header">
      <img src="<?= htmlspecialchars($settings['logo_header'] ?? '/assets/img/logo.svg') ?>?v=<?= htmlspecialchars($settings['assets_version'] ?? ($settings['logo_version'] ?? '1.0.0')) ?>" alt="<?= htmlspecialchars($settings['site_name'] ?? 'MTS') ?>" class="site-logo">
      <h1 class="page-header-title">Editor Login</h1>
      <p class="section-subtitle">Sign in to manage website content and SEO</p>
    </div>

    <form method="POST" action="/admin-editor/login">
      <div class="form-group">
        <label for="username" class="form-label">Username</label>
        <input type="text" id="username" name="username" required class="form-control" autocomplete="username">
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
      Phase 1 &amp; 2 Shell (Authentication &amp; Supabase wired in Phase 5)
    </div>
  </div>
</body>
</html>
