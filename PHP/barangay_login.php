<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/validation.php';

// Already signed in? Go straight to the dashboard.
if (is_logged_in()) {
    redirect('dashboard.php');
}

$error      = flash('error');
$success    = flash('success');
// The cookie can be edited by anyone — only use it if it looks like a real username
$remembered = $_COOKIE['brgy_remember_user'] ?? '';
$remembered = is_string($remembered) && is_plausible_username($remembered) ? $remembered : '';
$username   = flash('old_username') ?? $remembered;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In · Barangay Profiling & Records System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('CSS/login.css')) ?>">
</head>
<body>
  <div class="login-layout">

    <!-- ============ LEFT: branding / hero ============ -->
    <section class="hero" aria-label="About the system">
      <a href="<?= e(url('PHP/welcome_barangay_page.php')) ?>" class="back-home">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
        Back to Home
      </a>
      <div class="hero__inner">

        <div class="seals">
          <div class="seal"><img src="../IMAGES/logos/barangay_seal.jpg" alt="Barangay Humilog official seal"></div>
          <div class="seal"><img src="../IMAGES/logos/sk_logo.jpg" alt="Sangguniang Kabataan – Brgy. Humilog logo"></div>
          <div class="seal seal--fit"><img src="../IMAGES/logos/bagong_pilipinas.jpg" alt="Bagong Pilipinas logo"></div>
        </div>

        <p class="hero__eyebrow">Barangay Humilog · Remedios T. Romualdez, Agusan del Norte</p>

        <h1 class="hero__title">Barangay Profiling &amp; Records System</h1>

        <p class="hero__lead">
          One secure place for every resident record — households, 4Ps beneficiaries,
          youth (KK profiling), voters, senior citizens and PWDs.
        </p>

        <ul class="features">
          <li class="feature">
            <span class="feature__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            Complete resident &amp; household profiles
          </li>
          <li class="feature">
            <span class="feature__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            </span>
            Sector tracking: 4Ps, Youth, Seniors, PWD
          </li>
          <li class="feature">
            <span class="feature__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="m9 12 2 2 4-4"/></svg>
            </span>
            Automatic voter qualification checking
          </li>
          <li class="feature">
            <span class="feature__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            </span>
            Printable certificates &amp; reports
          </li>
        </ul>
      </div>
    </section>

    <!-- ============ RIGHT: sign-in card ============ -->
    <main class="auth">
      <div class="card">
        <header class="card__header">
          <div class="card__logo">
            <img src="../IMAGES/logos/sk_logo.jpg" alt="Sangguniang Kabataan – Brgy. Humilog logo">
          </div>
          <div class="card__heading">
            <p class="card__eyebrow">Barangay Profiling &amp; Records System</p>
            <h2 class="card__title">STAFF SIGN IN</h2>
          </div>
        </header>

        <div class="card__body">
        <?php if ($error): ?>
          <div class="alert alert--error" role="alert"><?= e($error) ?></div>
        <?php elseif ($success): ?>
          <div class="alert alert--success" role="status"><?= e($success) ?></div>
        <?php endif; ?>

        <form id="loginForm" class="form" action="auth/login_process.php" method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   value="<?= e($username) ?>"
                   autocomplete="username" autocapitalize="none" spellcheck="false"
                   placeholder="e.g. Jessa.Ocampo1" maxlength="<?= USERNAME_MAX ?>" required>
            <p class="field__error" id="usernameError" aria-live="polite"></p>
          </div>

          <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   autocomplete="current-password" placeholder="Enter your password" maxlength="<?= PASSWORD_MAX ?>" required>
            <p class="field__hint" id="capsHint" hidden>Caps Lock is on</p>
            <p class="field__error" id="passwordError" aria-live="polite"></p>
          </div>

          <div class="form__row">
            <label class="checkbox">
              <input type="checkbox" name="remember" <?= $remembered !== '' ? 'checked' : '' ?>>
              <span class="checkbox__box" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>
              </span>
              Remember me
            </label>
            <a class="link" href="#">Forgot password?</a>
          </div>

          <button type="submit" class="btn btn-primary btn-block" id="signInBtn">
            <svg class="btn__icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <span class="btn__label">Sign In</span>
          </button>
        </form>

        <p class="card__notice">
          Access is limited to authorized barangay officials and staff. All actions are logged.
        </p>

        <p class="card__footer">
          New barangay staff? <a class="link" href="barangay_registration.php">Sign up</a>
        </p>
        </div><!-- /.card__body -->
      </div>

      <p class="copyright">© <?= date('Y') ?> Barangay Profiling &amp; Records System</p>
    </main>
  </div>

  <script src="<?= e(asset('JS/login.js')) ?>"></script>
</body>
</html>
