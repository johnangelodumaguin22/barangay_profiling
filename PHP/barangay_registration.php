<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/staff_id.php';

// Signed-in users don't need to register.
if (is_logged_in()) {
    redirect('dashboard.php');
}

// Anti-bot timer: the server rejects forms submitted too fast or too late
$_SESSION['register_form_at'] = time();

$error  = flash('error');
$state  = form_state_pull('register');
$old    = $state['old'];
$errors = $state['errors'];

// If they come back with a position already chosen, show its ID right away
$staffIdPreview = '';
if (!empty($old['position']) && array_key_exists($old['position'], STAFF_POSITIONS)) {
    try { $staffIdPreview = preview_staff_id($old['position']); } catch (Throwable $ex) { /* JS will retry */ }
}

/** Value the user typed before (escaped). */
function old(string $key): string
{
    global $old;
    return e($old[$key] ?? '');
}

/** aria attributes that mark a field as invalid. */
function invalid(string $key): string
{
    global $errors;
    return isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="' . $key . 'Error"' : '';
}

/** Error line under a field (empty <p> still rendered so JS can fill it). */
function error_for(string $key): string
{
    global $errors;
    return '<p class="field__error" id="' . $key . 'Error" aria-live="polite">' . e($errors[$key] ?? '') . '</p>';
}

/** <option> list. Plain lists use the label as value; CODE => label lists use the code. */
function options(array $items, string $key): string
{
    global $old;
    $isList = array_is_list($items);
    $html   = '';
    foreach ($items as $value => $label) {
        $value = $isList ? $label : $value;
        $sel   = (($old[$key] ?? '') === (string)$value) ? ' selected' : '';
        $html .= '<option value="' . e((string)$value) . '"' . $sel . '>' . e($label) . '</option>';
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff Sign Up · Barangay Profiling & Records System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('CSS/login.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('CSS/register.css')) ?>">
</head>
<body>
  <div class="login-layout login-layout--register">

    <!-- ============ LEFT: branding / how it works ============ -->
    <section class="hero" aria-label="About staff sign up">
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
          Request a staff account to manage resident and household records.
          Accounts are activated only after approval by the barangay administrator.
        </p>

        <ol class="steps">
          <li class="step">
            <span class="step__num">1</span>
            <div>
              <p class="step__title">Fill out the form</p>
              <p class="step__text">Your details, designation and a copy of your Barangay ID or appointment paper.</p>
            </div>
          </li>
          <li class="step">
            <span class="step__num">2</span>
            <div>
              <p class="step__title">Wait for approval</p>
              <p class="step__text">The administrator verifies your document and sets your access.</p>
            </div>
          </li>
          <li class="step">
            <span class="step__num">3</span>
            <div>
              <p class="step__title">Sign in</p>
              <p class="step__text">Use your username and password once approved.</p>
            </div>
          </li>
        </ol>
      </div>
    </section>

    <!-- ============ RIGHT: registration card ============ -->
    <main class="auth">
      <div class="card card--wide">
        <header class="card__header">
          <div class="card__logo">
            <img src="../IMAGES/logos/sk_logo.jpg" alt="Sangguniang Kabataan – Brgy. Humilog logo">
          </div>
          <div class="card__heading">
            <p class="card__eyebrow">Barangay Profiling &amp; Records System</p>
            <h2 class="card__title">STAFF SIGN UP</h2>
          </div>
        </header>

        <div class="card__body">
          <?php if ($error): ?>
            <div class="alert alert--error" role="alert"><?= e($error) ?></div>
          <?php endif; ?> 

          <p class="form__note">All fields marked <span class="req">*</span> are required.</p>

          <form id="registerForm" class="form" action="auth/register_process.php" method="post"
                enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= STAFF_DOC_MAX_BYTES ?>">

            <!-- Honeypot: invisible to people, bots fill it in. Must stay empty. -->
            <div class="hp-field" aria-hidden="true">
              <label for="website">Website</label>
              <input type="text" id="website" name="website" value="" tabindex="-1" autocomplete="off">
            </div>

            <!-- ---------- Personal information ---------- -->
            <fieldset class="form__section">
              <legend class="form__legend">Personal Information</legend>

              <div class="form__grid">
                <div class="field">
                  <label for="first_name">First Name <span class="req">*</span></label>
                  <input type="text" id="first_name" name="first_name" value="<?= old('first_name') ?>"
                         autocomplete="given-name" placeholder="e.g. Jessa Mae" maxlength="<?= NAME_MAX ?>" required <?= invalid('first_name') ?>>
                  <?= error_for('first_name') ?>
                </div>

                <div class="field">
                  <label for="middle_name">Middle Initial</label>
                  <input type="text" id="middle_name" name="middle_name" value="<?= old('middle_name') ?>"
                         autocomplete="off" autocapitalize="characters" placeholder="e.g. S." maxlength="6" <?= invalid('middle_name') ?>>
                  <?= error_for('middle_name') ?>
                </div>

                <div class="field">
                  <label for="last_name">Last Name <span class="req">*</span></label>
                  <input type="text" id="last_name" name="last_name" value="<?= old('last_name') ?>"
                         autocomplete="family-name" placeholder="e.g. Ocampo" maxlength="<?= NAME_MAX ?>" required <?= invalid('last_name') ?>>
                  <?= error_for('last_name') ?>
                </div>

                <div class="field">
                  <label for="suffix">Suffix</label>
                  <select id="suffix" name="suffix" <?= invalid('suffix') ?>>
                    <option value="">None</option>
                    <?= options(NAME_SUFFIXES, 'suffix') ?>
                  </select>
                  <?= error_for('suffix') ?>
                </div>

                <div class="field">
                  <label for="mobile">Mobile No. <span class="req">*</span></label>
                  <input type="tel" id="mobile" name="mobile" value="<?= old('mobile') ?>"
                         autocomplete="tel" inputmode="numeric" pattern="[0-9]*" placeholder="09123456789" maxlength="11" required <?= invalid('mobile') ?>>
                  <?= error_for('mobile') ?>
                </div>

                <div class="field">
                  <label for="email">Email Address <span class="req">*</span></label>
                  <input type="text" inputmode="email" autocapitalize="none" spellcheck="false" id="email" name="email" value="<?= old('email') ?>"
                         autocomplete="email" placeholder="name@example.com" maxlength="<?= EMAIL_MAX ?>" required <?= invalid('email') ?>>
                  <?= error_for('email') ?>
                </div>
              </div>
            </fieldset>

            <!-- ---------- Barangay assignment ---------- -->
            <fieldset class="form__section">
              <legend class="form__legend">Barangay Assignment</legend>

              <div class="form__grid">
                <div class="field">
                  <label for="position">Position / Designation <span class="req">*</span></label>
                  <select id="position" name="position" required <?= invalid('position') ?>>
                    <option value="">Select your position</option>
                    <?= options(STAFF_POSITIONS, 'position') ?>
                  </select>
                  <?= error_for('position') ?>
                </div>

                <div class="field">
                  <label for="purok">Assigned Purok / Area <span class="req">*</span></label>
                  <select id="purok" name="purok" required <?= invalid('purok') ?>>
                    <option value="">Select purok / area</option>
                    <?= options(PUROKS, 'purok') ?>
                  </select>
                  <?= error_for('purok') ?>
                </div>

                <div class="field">
                  <label for="staff_id">
                    Barangay ID No.
                    <span class="badge-auto">Auto-generated</span>
                  </label>
                  <input type="text" id="staff_id" value="<?= e($staffIdPreview) ?>"
                         placeholder="Select a position first" readonly tabindex="-1"
                         class="input--readonly" aria-describedby="staffIdHint">
                  <p class="field__help" id="staffIdHint">Based on your designation. Final number is assigned when you submit.</p>
                </div>

                <div class="field">
                  <label for="requested_role">Requested Access <span class="req">*</span></label>
                  <select id="requested_role" name="requested_role" required <?= invalid('requested_role') ?>>
                    <option value="">Select access level</option>
                    <?= options(ACCESS_LEVELS, 'requested_role') ?>
                  </select>
                  <?= error_for('requested_role') ?>
                </div>
              </div>
            </fieldset>

            <!-- ---------- Login credentials ---------- -->
            <fieldset class="form__section">
              <legend class="form__legend">Sign-in Credentials</legend>

              <div class="form__grid">
                <div class="field field--full">
                  <label for="username">Username <span class="req">*</span></label>
                  <input type="text" id="username" name="username" value="<?= old('username') ?>"
                         autocomplete="username" autocapitalize="none" spellcheck="false"
                         placeholder="e.g. Jessa.Ocampo1" maxlength="<?= USERNAME_MAX ?>" required <?= invalid('username') ?>>
                  <p class="field__help">4–20 characters · at least 1 capital letter and 1 number · only dot (.) and underscore (_) allowed</p>
                  <?= error_for('username') ?>
                </div>

                <div class="field">
                  <label for="password">Password <span class="req">*</span></label>
                  <div class="input-group">
                    <input type="password" id="password" name="password"
                           autocomplete="new-password" placeholder="Create a password" maxlength="<?= PASSWORD_MAX ?>" required <?= invalid('password') ?>>
                    <button type="button" class="input-group__btn" data-toggle-password="password" aria-label="Show password">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                  </div>
                  <p class="field__hint" id="capsHint" hidden>Caps Lock is on</p>
                  <?= error_for('password') ?>
                </div>

                <div class="field">
                  <label for="confirm_password">Confirm Password <span class="req">*</span></label>
                  <div class="input-group">
                    <input type="password" id="confirm_password" name="confirm_password"
                           autocomplete="new-password" placeholder="Re-type password" maxlength="<?= PASSWORD_MAX ?>" required <?= invalid('confirm_password') ?>>
                    <button type="button" class="input-group__btn" data-toggle-password="confirm_password" aria-label="Show password">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                  </div>
                  <?= error_for('confirm_password') ?>
                </div>
              </div>

              <ul class="pw-rules" id="pwRules" aria-label="Password requirements">
                <li class="pw-rule" data-rule="length"><?= PASSWORD_MIN ?>–<?= PASSWORD_MAX ?> characters</li>
                <li class="pw-rule" data-rule="case">Upper &amp; lowercase</li>
                <li class="pw-rule" data-rule="number">A number</li>
                <li class="pw-rule" data-rule="symbol">A symbol</li>
              </ul>
            </fieldset>

            <!-- ---------- Upload ---------- -->
            <div class="upload-field">
              <div class="dropzone" id="dropzone" <?= isset($errors['id_document']) ? 'data-invalid="true"' : '' ?>>
                <span class="dropzone__icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                </span>
                <div class="dropzone__text">
                  <p class="dropzone__title" id="docTitle">Upload Barangay ID or Appointment Paper <span class="req">*</span></p>
                  <p class="dropzone__meta" id="docMeta">JPG, PNG or PDF · max 5 MB · or drag the file here</p>
                </div>
                <button type="button" class="btn btn-outline" id="browseBtn">Browse</button>
                <button type="button" class="dropzone__remove" id="removeDoc" hidden aria-label="Remove selected file">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
                <input type="file" id="id_document" name="id_document" class="visually-hidden"
                       accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                       aria-labelledby="docTitle" aria-describedby="docMeta id_documentError" required>
              </div>
              <?= error_for('id_document') ?>
            </div>

            <!-- ---------- Consent ---------- -->
            <div class="consent-field">
              <label class="checkbox checkbox--top">
                <input type="checkbox" id="agree" name="agree" <?= !empty($old) && empty($errors['agree']) ? 'checked' : '' ?> <?= invalid('agree') ?>>
                <span class="checkbox__box" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
                <span>
                  I agree to handle resident information in accordance with the Data Privacy Act of 2012
                  (RA 10173) and barangay data policies.
                </span>
              </label>
              <?= error_for('agree') ?>
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="registerBtn">
              <svg class="btn__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
              <span class="btn__label">Sign Up</span>
            </button>
          </form>

          <div class="info-note" role="note">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            <p>Your account will stay <strong>“Pending”</strong> until a Barangay Admin approves it. You cannot sign in until then.</p>
          </div>

          <p class="card__footer">
            Already have an account? <a class="link" href="barangay_login.php">Sign in</a>
          </p>
        </div><!-- /.card__body -->
      </div>

      <p class="copyright">© <?= date('Y') ?> Barangay Profiling &amp; Records System</p>
    </main>
  </div>

  <script>
    window.REGISTER_CONFIG = {
      previewUrl: 'auth/staff_id_preview.php',
      maxBytes: <?= STAFF_DOC_MAX_BYTES ?>,
      types: <?= json_encode(array_keys(STAFF_DOC_TYPES)) ?>,
      limits: <?= json_encode([
          'nameMin' => NAME_MIN, 'nameMax' => NAME_MAX, 'middleMax' => MIDDLE_MAX,
          'emailMax' => EMAIL_MAX, 'userMin' => USERNAME_MIN, 'userMax' => USERNAME_MAX,
          'pwMin' => PASSWORD_MIN, 'pwMax' => PASSWORD_MAX,
      ]) ?>,
      reserved: <?= json_encode(RESERVED_USERNAMES) ?>,
      disposable: <?= json_encode(DISPOSABLE_EMAIL_DOMAINS) ?>,
      accessRules: <?= json_encode(ACCESS_ALLOWED_POSITIONS) ?>,
      positions: <?= json_encode(STAFF_POSITIONS) ?>,
      accessLabels: <?= json_encode(ACCESS_LEVELS) ?>
    };
  </script>
  <script src="<?= e(asset('JS/register.js')) ?>"></script>
</body>
</html>
