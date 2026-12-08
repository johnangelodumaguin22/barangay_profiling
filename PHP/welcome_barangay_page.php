<?php
/**
 * Welcome (landing) page — http://localhost/BARANGAY%20PROFILING/PHP/welcome_barangay_page.php
 *
 * Sections: navbar (name + logo, Sign In / Sign Up) · hero (headline, tagline, CTAs,
 * system preview) · key features · about · how to get access · footer (contact,
 * Privacy Policy, Terms of Service, copyright).
 *
 * Contact details come from PHP/config/options.php (SITE_CONTACT_*).
 */
require_once __DIR__ . '/includes/bootstrap.php';

$loggedIn = is_logged_in();
$year     = date('Y');

/** Small inline icon set (same stroke style as the rest of the system). */
function w_icon(string $name): string
{
    static $p = [
        'users'   => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'heart'   => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'search'  => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'shield'  => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'login'   => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/>',
        'userplus'=> '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
        'grid'    => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'mail'    => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'phone'   => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'pin'     => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'clock'   => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'file'    => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M9 13h6M9 17h6"/>',
        'check'   => '<path d="M20 6 9 17l-5-5"/>',
        'x'       => '<path d="M18 6 6 18M6 6l12 12"/>',
        'sparkle' => '<path d="M9.94 14.06 4 20M12 2l1.8 5.2L19 9l-5.2 1.8L12 16l-1.8-5.2L5 9l5.2-1.8z"/>',
        'info'    => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

$features = [
    ['users',  'Resident & Household Profiles',
        'Complete profiles for every resident, grouped by household and purok — no more scattered logbooks and spreadsheets.'],
    ['heart',  'Sector Tracking',
        '4Ps beneficiaries, youth (KK profiling), senior citizens, PWDs and voters are tagged automatically and always up to date.'],
    ['search', 'Fast Search & Reports',
        'Find any resident in seconds and prepare lists and summaries for barangay reports and programs.'],
    ['shield', 'Secure & Private',
        'Approved staff accounts only, role-based access and a full activity log — handled under the Data Privacy Act (RA 10173).'],
];

$users = [
    'Punong Barangay & Sangguniang Barangay members',
    'Barangay Secretary, Treasurer and records staff',
    'Barangay Health Workers, Nutrition Scholars and Day Care Workers',
    'SK Chairperson and SK Kagawads (KK profiling)',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Welcome · Barangay Humilog Profiling &amp; Records System</title>
  <meta name="description" content="Barangay Profiling & Records System of Barangay Humilog, Remedios T. Romualdez, Agusan del Norte.">
  <link rel="icon" href="<?= e(asset('IMAGES/logos/barangay_seal.jpg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('CSS/welcome.css')) ?>">
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <!-- ===================== NAVBAR ===================== -->
  <header class="nav" id="top">
    <div class="container nav__inner">
      <a href="#top" class="brand" aria-label="Barangay Humilog Profiling & Records System — home">
        <img src="<?= e(asset('IMAGES/logos/barangay_seal.jpg')) ?>" alt="" class="brand__logo">
        <span>
          <span class="brand__name">Brgy. Humilog</span>
          <span class="brand__sub">Profiling &amp; Records System</span>
        </span>
      </a>

      <nav class="nav__links" aria-label="Page sections">
        <a href="#features"><?= w_icon('sparkle') ?>Features</a>
        <a href="#about"><?= w_icon('info') ?>About</a>
        <a href="#contact"><?= w_icon('phone') ?>Contact</a>
      </nav>

      <div class="nav__actions">
        <?php if ($loggedIn): ?>
          <a href="<?= e(home_url()) ?>" class="btn btn--gold"><?= w_icon('grid') ?> Go to Dashboard</a>
        <?php else: ?>
          <a href="<?= e(url('PHP/barangay_login.php')) ?>" class="btn btn--ghost"><?= w_icon('login') ?>Sign In</a>
          <a href="<?= e(url('PHP/barangay_registration.php')) ?>" class="btn btn--gold"><?= w_icon('userplus') ?>Sign Up</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main id="main">
    <!-- ===================== HERO ===================== -->
    <section class="hero">
      <div class="container hero__inner">
        <div class="hero__text">
          <p class="eyebrow">Barangay Humilog · Remedios T. Romualdez, Agusan del Norte</p>
          <h1 class="hero__title">Every resident, every household — <span class="accent">organized in one secure system.</span></h1>
          <p class="hero__lead">
            The Barangay Profiling &amp; Records System helps our barangay officials keep accurate resident
            profiles, track 4Ps, youth, senior citizens and PWDs, and find any record in seconds.
          </p>

          <div class="hero__cta">
            <?php if ($loggedIn): ?>
              <a href="<?= e(home_url()) ?>" class="btn btn--gold btn--lg"><?= w_icon('grid') ?> Go to Dashboard</a>
            <?php else: ?>
              <a href="<?= e(url('PHP/barangay_login.php')) ?>" class="btn btn--gold btn--lg"><?= w_icon('login') ?> Staff Sign In</a>
              <a href="<?= e(url('PHP/barangay_registration.php')) ?>" class="btn btn--outline-light btn--lg"><?= w_icon('userplus') ?> Sign Up as Staff</a>
            <?php endif; ?>
          </div>
          <p class="hero__note"><?= w_icon('shield') ?> For barangay officials and staff only. New accounts are approved by the barangay administrator.</p>

          <div class="seals" aria-label="Official logos">
            <img src="<?= e(asset('IMAGES/logos/barangay_seal.jpg')) ?>" alt="Barangay Humilog official seal">
            <img src="<?= e(asset('IMAGES/logos/sk_logo.jpg')) ?>" alt="Sangguniang Kabataan – Brgy. Humilog logo">
            <img src="<?= e(asset('IMAGES/logos/bagong_pilipinas.jpg')) ?>" alt="Bagong Pilipinas logo" class="seal--fit">
          </div>
        </div>

        <!-- System preview (illustration built with HTML/CSS — sample data only) -->
        <figure class="preview" aria-label="Preview of the system dashboard (sample data)">
          <div class="mock" aria-hidden="true">
            <div class="mock__bar"><i></i><i></i><i></i><span>Brgy. Humilog · Dashboard</span></div>
            <div class="mock__body">
              <div class="mock__side">
                <span class="mock__logo"></span>
                <span class="mock__nav is-active"></span><span class="mock__nav"></span><span class="mock__nav"></span>
                <span class="mock__nav"></span><span class="mock__nav"></span>
              </div>
              <div class="mock__main">
                <div class="mock__stats">
                  <div class="mock__stat"><small>Residents</small><b>2,148</b><em class="up">+12 this month</em></div>
                  <div class="mock__stat"><small>Households</small><b>563</b><em>7 puroks</em></div>
                  <div class="mock__stat"><small>Seniors</small><b>241</b><em>11.2%</em></div>
                </div>
                <div class="mock__row">
                  <div class="mock__card">
                    <small>Residents per purok</small>
                    <div class="mock__bars">
                      <span style="--h:62%"></span><span style="--h:85%"></span><span style="--h:48%"></span><span style="--h:74%"></span>
                      <span style="--h:56%"></span><span style="--h:92%"></span><span style="--h:40%"></span>
                    </div>
                  </div>
                  <div class="mock__card">
                    <small>Sectors</small>
                    <div class="mock__donut"></div>
                    <ul class="mock__legend"><li><i class="c1"></i>4Ps</li><li><i class="c2"></i>Youth</li><li><i class="c3"></i>PWD</li></ul>
                  </div>
                </div>
                <div class="mock__card mock__table">
                  <small>Recently updated</small>
                  <p><i class="av a1"></i><span></span><em class="tag t1">Voter</em></p>
                  <p><i class="av a2"></i><span></span><em class="tag t2">Senior</em></p>
                  <p><i class="av a3"></i><span></span><em class="tag t3">4Ps</em></p>
                </div>
              </div>
            </div>
          </div>
          <figcaption>Sample preview — actual records are visible only to approved staff.</figcaption>
        </figure>
      </div>
    </section>

    <!-- ===================== FEATURES ===================== -->
    <section class="section" id="features" aria-labelledby="featuresTitle">
      <div class="container">
        <p class="section__eyebrow">Key features</p>
        <h2 class="section__title" id="featuresTitle">Everything the barangay needs to know its people</h2>
        <ul class="features">
          <?php foreach ($features as [$ico, $title, $text]): ?>
            <li class="feature">
              <span class="feature__icon"><?= w_icon($ico) ?></span>
              <h3><?= e($title) ?></h3>
              <p><?= e($text) ?></p>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <!-- ===================== ABOUT ===================== -->
    <section class="section section--alt" id="about" aria-labelledby="aboutTitle">
      <div class="container about">
        <div class="about__text">
          <p class="section__eyebrow">About the system</p>
          <h2 class="section__title" id="aboutTitle">Built for Barangay Humilog</h2>
          <p>
            The Barangay Profiling &amp; Records System replaces paper forms and scattered files with one
            organized, secure record of every resident and household in Barangay Humilog,
            Remedios T. Romualdez, Agusan del Norte.
          </p>
          <p>
            Its goal is simple: accurate and up-to-date information, so the barangay can plan programs,
            deliver services and prepare reports faster — while keeping every resident's personal data protected.
          </p>

          <h3 class="about__sub">Who uses it</h3>
          <ul class="checklist">
            <?php foreach ($users as $u): ?>
              <li><?= w_icon('check') ?><?= e($u) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="steps-card">
          <h3>How to get access</h3>
          <ol class="steps">
            <li>
              <span class="steps__num">1</span>
              <div><strong>Sign up</strong><p>Fill in your details and upload your Barangay ID or appointment paper.</p></div>
            </li>
            <li>
              <span class="steps__num">2</span>
              <div><strong>Wait for approval</strong><p>The barangay administrator verifies your document and sets your access.</p></div>
            </li>
            <li>
              <span class="steps__num">3</span>
              <div><strong>Sign in</strong><p>Use your username and password once your account is approved.</p></div>
            </li>
          </ol>
          <?php if (!$loggedIn): ?>
            <a href="<?= e(url('PHP/barangay_registration.php')) ?>" class="btn btn--navy btn--block"><?= w_icon('userplus') ?> Sign up as staff</a>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </main>

  <!-- ===================== FOOTER ===================== -->
  <footer class="footer" id="contact">
    <div class="container footer__grid">
      <div class="footer__brand">
        <div class="brand">
          <img src="<?= e(asset('IMAGES/logos/barangay_seal.jpg')) ?>" alt="" class="brand__logo">
          <span>
            <span class="brand__name">Brgy. Humilog</span>
            <span class="brand__sub">Profiling &amp; Records System</span>
          </span>
        </div>
        <p>Official resident profiling and records system of Barangay Humilog, Remedios T. Romualdez, Agusan del Norte.</p>
      </div>

      <div>
        <h2 class="footer__title">Contact &amp; Support</h2>
        <ul class="footer__list">
          <li><?= w_icon('mail') ?><a href="mailto:<?= e(SITE_CONTACT_EMAIL) ?>"><?= e(SITE_CONTACT_EMAIL) ?></a></li>
          <li><?= w_icon('phone') ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', SITE_CONTACT_PHONE)) ?>"><?= e(SITE_CONTACT_PHONE) ?></a></li>
          <li><?= w_icon('pin') ?><span><?= e(SITE_CONTACT_ADDRESS) ?></span></li>
          <li><?= w_icon('clock') ?><span><?= e(SITE_OFFICE_HOURS) ?></span></li>
        </ul>
      </div>

      <div>
        <h2 class="footer__title">Quick links</h2>
        <ul class="footer__list footer__list--plain">
          <li><a href="<?= e(url('PHP/barangay_login.php')) ?>">Staff Sign In</a></li>
          <li><a href="<?= e(url('PHP/barangay_registration.php')) ?>">Sign Up as Staff</a></li>
          <li><a href="#privacy" data-dialog="privacyDialog">Privacy Policy</a></li>
          <li><a href="#terms" data-dialog="termsDialog">Terms of Service</a></li>
        </ul>
      </div>
    </div>

    <div class="container footer__bottom">
      <p>&copy; <?= $year ?> Barangay Humilog, Remedios T. Romualdez, Agusan del Norte. All rights reserved.</p>
      <p>
        <a href="#privacy" data-dialog="privacyDialog">Privacy Policy</a> ·
        <a href="#terms" data-dialog="termsDialog">Terms of Service</a>
      </p>
    </div>
  </footer>

  <!-- ===================== PRIVACY POLICY ===================== -->
  <dialog class="modal" id="privacyDialog" aria-labelledby="privacyTitle">
    <div class="modal__head">
      <h2 id="privacyTitle">Privacy Policy</h2>
      <button type="button" class="modal__close" data-close aria-label="Close"><?= w_icon('x') ?></button>
    </div>
    <div class="modal__body">
      <p>Barangay Humilog respects your privacy and processes personal data in accordance with the
         <strong>Data Privacy Act of 2012 (Republic Act No. 10173)</strong>.</p>
      <h3>What we collect</h3>
      <p>Resident profile information needed for barangay services and reports (name, birth date, address,
         household, sector membership), and, for staff accounts, name, contact details, position and an ID document.</p>
      <h3>Why we collect it</h3>
      <p>To keep accurate barangay records, plan programs, deliver services and prepare reports required by law.</p>
      <h3>Who can see it</h3>
      <p>Only approved barangay officials and staff, according to their assigned access. Every sign-in and
         important action is recorded in an activity log.</p>
      <h3>How it is protected</h3>
      <p>Passwords are stored in a scrambled (hashed) form that cannot be read back, accounts lock after repeated failed sign-ins, and uploaded documents cannot be opened directly from the internet.</p>
      <h3>Your rights</h3>
      <p>You may ask to see, correct or update your information. Contact the barangay office at
         <a href="mailto:<?= e(SITE_CONTACT_EMAIL) ?>"><?= e(SITE_CONTACT_EMAIL) ?></a>.</p>
    </div>
  </dialog>

  <!-- ===================== TERMS OF SERVICE ===================== -->
  <dialog class="modal" id="termsDialog" aria-labelledby="termsTitle">
    <div class="modal__head">
      <h2 id="termsTitle">Terms of Service</h2>
      <button type="button" class="modal__close" data-close aria-label="Close"><?= w_icon('x') ?></button>
    </div>
    <div class="modal__body">
      <p>This system is for the official use of Barangay Humilog officials and staff. By using it, you agree to the following:</p>
      <ol>
        <li>Use your own account only. Never share your username or password.</li>
        <li>Access and change records only as part of your official duties.</li>
        <li>Do not copy, print, share or publish resident information without proper authority.</li>
        <li>Report lost passwords, suspicious activity or wrong records to the barangay administrator right away.</li>
        <li>All activity is logged. Misuse may lead to account suspension and action under RA 10173 and other applicable laws.</li>
      </ol>
    </div>
  </dialog>

  <script src="<?= e(asset('JS/welcome.js')) ?>"></script>
</body>
</html>
