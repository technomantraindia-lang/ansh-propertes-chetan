<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Auth.php';

use App\Auth;

Auth::sendNoCacheHeaders();

if (Auth::check()) {
    header('Location: index.php');
    exit;
}

$error = '';
$info = '';
if (isset($_GET['logged_out'])) {
    $info = 'You have been securely logged out. Please sign in again to continue.';
} elseif (isset($_GET['auth'])) {
    $info = 'Authentication required. Please sign in to access the Admin Panel.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = (string) ($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $token = (string) ($_POST['csrf_token'] ?? '');

    if (!Auth::verifyCsrf($token)) {
        $error = 'Security token mismatch. Please refresh and try again.';
    } else {
        $result = Auth::attempt($email, $password);
        if ($result['ok']) {
            header('Location: index.php');
            exit;
        }
        $error = $result['error'] ?? 'Invalid email or password.';
    }
}
$csrf = Auth::csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login – Ansh Properties</title>
  <link rel="stylesheet" href="../../assets/wp-content/plugins/elementor/assets/lib/font-awesome/css/all.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="login-shell">
    <div class="login-frame">
      <!-- Left Architectural Showcase -->
      <section class="login-showcase">
        <div class="showcase-brand">
          <img src="../../assets/wp-content/uploads/2025/03/ansh-properties-logo-hd.png" alt="Ansh Properties">
          <span>Lead to Prosperity</span>
        </div>

        <div class="showcase-copy">
          <div class="showcase-gold-bar"></div>
          <h1>Curate Luxury Spaces Effortlessly</h1>
          <p>Manage listings across Residential, Commercial, Weekend Villas, Plots &amp; GIFT City with instant website sync.</p>
          <div class="showcase-points">
            <div class="showcase-point">
              <span class="sp-ico"><i class="fas fa-database"></i></span>
              <span>MySQL Real-Time Inventory</span>
            </div>
            <div class="showcase-point">
              <span class="sp-ico"><i class="fas fa-shield-alt"></i></span>
              <span>Protected Admin Studio</span>
            </div>
          </div>
        </div>
      </section>

      <!-- Right Elevated Login Form -->
      <section class="login-panel">
        <div class="login-card">
          <img class="login-logo" src="../../assets/wp-content/uploads/2025/03/ansh-properties-logo-hd.png" alt="Ansh Properties">
          <div class="login-eyebrow">Admin Studio</div>
          <h2 class="login-heading">Welcome Back</h2>
          <p class="login-sub">Sign in with your administrator credentials to continue.</p>

          <?php if ($info !== '' && $error === ''): ?>
            <div class="alert alert-success" style="font-size:13px;"><i class="fas fa-shield-alt"></i> <?= htmlspecialchars($info, ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>

          <?php if ($error !== ''): ?>
            <div class="alert alert-error" style="font-size:13px;"><i class="fas fa-lock"></i> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>

          <form method="post" action="login.php" autocomplete="off" class="form-grid" style="grid-template-columns:1fr;gap:16px;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
              <label for="email">Admin Email</label>
              <div class="input-icon-wrap">
                <i class="fas fa-envelope field-ico"></i>
                <input type="email" id="email" name="email" required autocomplete="off" placeholder="Enter admin email">
              </div>
            </div>

            <div class="form-group">
              <label for="password">Password</label>
              <div class="input-icon-wrap">
                <i class="fas fa-lock field-ico"></i>
                <input type="password" id="password" name="password" required autocomplete="new-password" placeholder="Enter password">
                <button type="button" class="toggle-pass-btn" id="togglePassBtn" aria-label="Show or hide password">
                  <i class="fas fa-eye"></i>
                </button>
              </div>
            </div>

            <button type="submit" class="btn btn-gold login-submit-btn">
              <span>Sign In to Dashboard</span> <i class="fas fa-arrow-right"></i>
            </button>
          </form>

          <div class="login-foot-row">
            <a href="../../index.html" class="login-back-link">
              <i class="fas fa-arrow-left"></i> Back to Website
            </a>
            <span class="login-copy-note">&copy; 2026 Ansh Properties</span>
          </div>
        </div>
      </section>
    </div>
  </div>

  <script>
    (function () {
      const btn = document.getElementById('togglePassBtn');
      const pass = document.getElementById('password');
      if (btn && pass) {
        btn.addEventListener('click', function () {
          const isPwd = pass.type === 'password';
          pass.type = isPwd ? 'text' : 'password';
          btn.innerHTML = isPwd ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
        });
      }
    })();
  </script>
</body>
</html>
