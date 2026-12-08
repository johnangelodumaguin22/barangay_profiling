/**
 * Staff Registration page behaviour
 *
 * Mirrors the SERVER rules (PHP/includes/validation.php) so people see problems
 * right away. The server checks everything again — these checks are for
 * convenience only, never for security.
 *
 *  - REAL-TIME validation while typing:
 *      live mode  → only mistakes that are already certain (leading space, double
 *                   space, wrong characters, small first letter, too long…)
 *      full mode  → everything, incl. "required", "too short", "needs a number";
 *                   used when leaving a field, on submit, and while editing a
 *                   field the user has already left once
 *  - Barangay ID No. preview when a designation is chosen
 *  - Live password requirement chips
 *  - Upload box: Browse, drag & drop, type/size check, remove
 *  - Show / hide password, Caps Lock warning, loading state on submit
 */
(function () {
  'use strict';

  const form = document.getElementById('registerForm');
  if (!form) return;

  const CFG    = window.REGISTER_CONFIG || {};
  const L      = CFG.limits || {};
  const field  = (name) => form.elements[name];
  const button = document.getElementById('registerBtn');
  const label  = button.querySelector('.btn__label');
  const dropzone = document.getElementById('dropzone');

  /* =====================================================
     Rules (same as the server)
     Every check takes (value, live). live = true → skip the
     "not finished yet" errors (required, too short, missing parts).
     ===================================================== */
  const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);
  const rtrim = (v) => v.replace(/\s+$/u, '');   // the server also drops trailing spaces

  /** ALL inputs: no leading space, no double spaces. Checked on the raw value so it shows instantly. */
  function checkSpacing(v, labelText) {
    if (v !== '' && /^\s/u.test(v)) return `${cap(labelText)} cannot start with a space.`;
    if (/\s{2,}/u.test(v)) return `${cap(labelText)} cannot contain double spaces.`;
    return '';
  }

  /** Every word (split by space or hyphen) starts with a capital letter. */
  const wordsCapitalized = (v) => v.split(/[ \-]/u).filter(Boolean).every((w) => /^\p{Lu}/u.test(w));

  /** True if any word with 2+ letters is written in ALL CAPS ("JESSA", "Dela CRUZ", "O'NEIL"). */
  const hasAllCapsWord = (v) => v.split(/[ \-]/u).some((w) => {
    const letters = w.replace(/[^\p{L}]/gu, '');
    return letters.length >= 2 && !/\p{Ll}/u.test(letters);
  });

  function checkFirstName(value, live) {
    const sp = checkSpacing(value, 'first name'); if (sp) return sp;
    const v = rtrim(value);
    if (!v) return live ? '' : 'Please enter your first name.';
    const len = [...v].length;
    if (len > L.nameMax || (!live && len < L.nameMin)) return `First name must be ${L.nameMin}–${L.nameMax} characters.`;
    if (/\d/.test(v)) return 'First name cannot contain numbers.';
    if (/[^\p{L} ]/u.test(v)) return 'First name can only contain letters and single spaces — no special characters.';
    if (!wordsCapitalized(v)) return 'Each word in your first name must start with a capital letter (e.g. Jessa Mae).';
    if (hasAllCapsWord(v)) return 'All caps is not allowed in your first name (e.g. Jessa Mae).';
    if (/(\p{L})\1{2,}/iu.test(v)) return 'First name looks invalid (same letter repeated 3+ times).';
    return '';
  }

  function checkMiddleInitial(value, live) {
    const sp = checkSpacing(value, 'middle initial'); if (sp) return sp;
    const v = rtrim(value);
    if (!v) return '';
    if (/\s/u.test(v)) return 'Middle initial cannot contain spaces (e.g. S. or D.C.).';
    if (/[^\p{L}.]/u.test(v)) return 'Only letters and a dot (.) are allowed in the middle initial.';
    if (/\p{Ll}/u.test(v)) return 'Middle initial must be a capital letter (e.g. S.).';
    if (!/^(?:\p{Lu}\.?){1,3}$/u.test(v)) return 'Enter your middle initial like S. or D.C. (up to 3 letters).';
    return '';
  }

  function checkLastName(value, live) {
    const sp = checkSpacing(value, 'last name'); if (sp) return sp;
    const v = rtrim(value);
    if (!v) return live ? '' : 'Please enter your last name.';
    const len = [...v].length;
    if (len > L.nameMax || (!live && len < L.nameMin)) return `Last name must be ${L.nameMin}–${L.nameMax} characters.`;
    if (/\d/.test(v)) return 'Last name cannot contain numbers.';
    const badChars = /[^\p{L} '.\-]/u.test(v);
    // While typing, "Dela-" or "O'" are just unfinished — only the full check looks at the overall shape
    if (badChars || (!live && !/^\p{L}+(?:\.?[ '\-]?\p{L}+)*\.?$/u.test(v))) {
      return "Last name can only contain letters, single spaces, hyphens (-), apostrophes (') and periods.";
    }
    if (!wordsCapitalized(v)) return 'Each word in your last name must start with a capital letter (e.g. Dela Cruz).';
    if (hasAllCapsWord(v)) return 'All caps is not allowed in your last name (e.g. Dela Cruz).';
    if (/(\p{L})\1{2,}/iu.test(v)) return 'Last name looks invalid (same letter repeated 3+ times).';
    return '';
  }

  function checkMobile(value, live) {
    const sp = checkSpacing(value, 'mobile number'); if (sp) return sp;
    const v = rtrim(value);
    if (!v) return live ? '' : 'Please enter your mobile number.';
    if (!/^\d+$/.test(value)) return 'Mobile number must contain numbers only — no spaces, dashes or +.';
    if (!'09'.startsWith(v.slice(0, 2))) return 'Mobile number must start with 09 (e.g. 09123456789).';
    if (v.length > 11 || (!live && !/^09\d{9}$/.test(v))) return 'Mobile number must be 11 digits starting with 09 (e.g. 09123456789).';
    if (/^09(\d)\1{8}$/.test(v)) return 'Please enter your real mobile number.';
    return '';
  }

  function checkEmail(value, live) {
    const sp = checkSpacing(value, 'email'); if (sp) return sp;
    const raw = rtrim(value);
    if (!raw) return live ? '' : 'Please enter your email address.';
    if (/\s/u.test(raw)) return 'Email cannot contain spaces.';
    if (/\p{Lu}/u.test(raw)) return 'Email must not contain capital letters (e.g. name@gmail.com).';
    const e = raw;
    if (e.length > L.emailMax) return `Email must be ${L.emailMax} characters or fewer.`;
    if (/[^a-z0-9._%+\-@]/.test(e) || (e.match(/@/g) || []).length > 1) return 'Please enter a valid email address (e.g. name@gmail.com).';
    if (live) return '';
    if (!/^[a-z0-9._%+\-]+@[a-z0-9\-]+(\.[a-z0-9\-]+)*\.[a-z]{2,}$/.test(e)) return 'Please enter a valid email address (e.g. name@gmail.com).';
    if ((CFG.disposable || []).includes(e.split('@')[1])) return 'Temporary / disposable email addresses are not allowed.';
    return '';
  }

  function checkUsername(value, live) {
    const sp = checkSpacing(value, 'username'); if (sp) return sp;
    const u = rtrim(value);
    if (!u) return live ? '' : 'Please choose a username.';
    if (/\s/u.test(u)) return 'Username cannot contain spaces.';
    if (u.length > L.userMax || (!live && u.length < L.userMin)) return `Username must be ${L.userMin}–${L.userMax} characters.`;
    if (!/^[A-Za-z0-9._]+$/.test(u)) return 'Username can only contain letters, numbers, dot (.) and underscore (_).';
    if (!/^[A-Za-z]/.test(u)) return 'Username must start with a letter.';
    if (/[._]{2,}/.test(u)) return 'Username cannot have two dots/underscores in a row.';
    if ((u.match(/[A-Z]/g) || []).length >= 2 && !/[a-z]/.test(u)) return 'Username cannot be all caps — use small letters too (e.g. Jessa.Ocampo1).';
    if (live) return '';
    if (/[._]$/.test(u)) return 'Username cannot end with a dot (.) or underscore (_).';
    if (!/[A-Z]/.test(u)) return 'Username must have at least one capital letter (e.g. Jessa.Ocampo1).';
    if (!/\d/.test(u)) return 'Username must have at least one number (e.g. Jessa.Ocampo1).';
    if ((u.match(/[A-Za-z]/g) || []).length < 3) return 'Username must contain at least 3 letters (e.g. Jessa.Ocampo1).';
    const lower = u.toLowerCase();
    const base  = lower.replace(/[._\d]/g, '');
    if ((CFG.reserved || []).includes(lower) || (CFG.reserved || []).includes(base)) return 'This username is reserved. Please choose another.';
    return '';
  }

  function hasSequence(pw) {
    const s = pw.toLowerCase();
    const rows = ['0123456789', 'abcdefghijklmnopqrstuvwxyz', 'qwertyuiop', 'asdfghjkl', 'zxcvbnm'];
    return rows.some((row) => {
      const rev = [...row].reverse().join('');
      for (let i = 0; i + 4 <= row.length; i++) {
        if (s.includes(row.slice(i, i + 4)) || s.includes(rev.slice(i, i + 4))) return true;
      }
      return false;
    });
  }

  function checkPassword(pw, live) {
    if (!pw) return live ? '' : 'Please create a password.';
    const len = [...pw].length;
    if (/\s/.test(pw)) return 'Password cannot contain spaces.';
    if (len > L.pwMax) return `Password must be ${L.pwMax} characters or fewer.`;
    if (/(.)\1{2,}/u.test(pw)) return 'Password cannot repeat the same character 3 times in a row.';
    if (hasSequence(pw)) return 'Password cannot contain easy sequences like 1234, abcd or qwer.';
    const lower = pw.toLowerCase();
    const personal = [
      field('username').value, field('first_name').value, field('middle_name').value,
      field('last_name').value, field('email').value.split('@')[0],
    ].map((w) => w.trim().toLowerCase()).filter((w) => w.length >= 3);
    if (personal.some((w) => lower.includes(w))) return 'Password cannot contain your name, username or email.';
    if (live) return '';   // the chips below the field show what is still missing
    if (len < L.pwMin) return `Password must be at least ${L.pwMin} characters.`;
    const missing = [];
    if (!/[A-Z]/.test(pw)) missing.push('an uppercase letter');
    if (!/[a-z]/.test(pw)) missing.push('a lowercase letter');
    if (!/\d/.test(pw)) missing.push('a number');
    if (!/[^A-Za-z0-9]/.test(pw)) missing.push('a symbol (e.g. ! @ # $ %)');
    if (missing.length) return 'Password needs ' + missing.join(', ') + '.';
    return '';
  }

  function checkConfirm(live) {
    const c  = field('confirm_password').value;
    const pw = field('password').value;
    if (!c) return live ? '' : 'Please re-type your password.';
    // While typing: warn as soon as it stops matching the beginning of the password
    if (live) return pw.startsWith(c) ? '' : 'Passwords do not match.';
    return c === pw ? '' : 'Passwords do not match.';
  }

  function checkAccess() {
    const role = field('requested_role').value;
    const pos  = field('position').value;
    if (!role) return 'Please select the access you need.';
    if (!pos) return '';
    const allowed = (CFG.accessRules || {})[role] || [];
    if (!allowed.includes(pos)) {
      return `“${CFG.accessLabels[role]}” access can only be requested by: ${allowed.map((c) => CFG.positions[c]).join(', ')}.`;
    }
    return '';
  }

  const CHECKS = {
    first_name:       (live) => checkFirstName(field('first_name').value, live),
    middle_name:      (live) => checkMiddleInitial(field('middle_name').value, live),
    last_name:        (live) => checkLastName(field('last_name').value, live),
    mobile:           (live) => checkMobile(field('mobile').value, live),
    email:            (live) => checkEmail(field('email').value, live),
    position:         () => (field('position').value ? '' : 'Please select your position.'),
    purok:            () => (field('purok').value ? '' : 'Please select your assigned purok or area.'),
    requested_role:   () => checkAccess(),
    username:         (live) => checkUsername(field('username').value, live),
    password:         (live) => checkPassword(field('password').value, live),
    confirm_password: (live) => checkConfirm(live),
    agree:            () => (field('agree').checked ? '' : 'You must agree before submitting.'),
  };

  /* =====================================================
     Showing errors
     ===================================================== */
  function setError(name, message) {
    const input = field(name);
    const box   = document.getElementById(name + 'Error');
    if (!input || !box) return;
    box.textContent = message || '';
    if (name === 'id_document') {
      if (message) dropzone.dataset.invalid = 'true'; else delete dropzone.dataset.invalid;
      return;
    }
    if (message) {
      input.setAttribute('aria-invalid', 'true');
      input.setAttribute('aria-describedby', box.id);
    } else {
      input.removeAttribute('aria-invalid');
      input.removeAttribute('aria-describedby');
    }

    // Confirm Password: show a green "matched" note when both passwords are the same
    if (name === 'confirm_password') {
      const matched = !message && input.value !== '' && input.value === field('password').value;
      box.classList.toggle('is-success', matched);
      input.classList.toggle('is-matched', matched);
      if (matched) {
        box.textContent = '✓ Passwords match.';
        input.setAttribute('aria-describedby', box.id);
      }
    }
  }

  /** Fields the user has left at least once: from then on they get the FULL check while typing. */
  const touched = new Set();
  const runCheck = (name) => setError(name, CHECKS[name](!touched.has(name)));

  Object.keys(CHECKS).forEach((name) => {
    const input = field(name);
    if (!input) return;
    const isChoice = input.tagName === 'SELECT' || input.type === 'checkbox';

    if (isChoice) {
      input.addEventListener('change', () => { touched.add(name); runCheck(name); });
      return;
    }

    // Real time: every keystroke, paste or autofill
    input.addEventListener('input', () => runCheck(name));

    // Leaving the field: full check (but don't nag about a field that was never typed in)
    input.addEventListener('blur', () => {
      if (input.value === '' && !touched.has(name)) return;
      touched.add(name);
      runCheck(name);
    });
  });

  // Related fields
  field('position').addEventListener('change', () => {
    if (field('requested_role').value) setError('requested_role', checkAccess());
  });
  field('password').addEventListener('input', () => {
    if (field('confirm_password').value) runCheck('confirm_password');
  });
  ['username', 'first_name', 'middle_name', 'last_name', 'email'].forEach((n) => {
    field(n).addEventListener('input', () => {
      if (field('password').value) runCheck('password');
    });
  });

  // Values are NOT auto-corrected: spacing and capitalization mistakes are shown as errors.

  /* =====================================================
     Barangay ID No. preview
     ===================================================== */
  const staffId = document.getElementById('staff_id');
  let previewRequest = null;

  async function updateStaffId() {
    const code = field('position').value;
    if (previewRequest) previewRequest.abort();
    if (!code) {
      staffId.value = '';
      staffId.placeholder = 'Select a position first';
      return;
    }
    previewRequest = new AbortController();
    staffId.classList.add('is-loading');
    staffId.value = 'Generating…';
    try {
      const res  = await fetch(CFG.previewUrl + '?position=' + encodeURIComponent(code), {
        signal: previewRequest.signal,
        headers: { Accept: 'application/json' },
      });
      const data = await res.json();
      staffId.value = data.ok ? data.staff_id : '';
      staffId.placeholder = data.ok ? '' : 'Will be assigned on submit';
    } catch (err) {
      if (err.name === 'AbortError') return;
      staffId.value = '';
      staffId.placeholder = 'Will be assigned on submit';
    } finally {
      staffId.classList.remove('is-loading');
    }
  }
  field('position').addEventListener('change', updateStaffId);
  if (field('position').value && !staffId.value) updateStaffId();

  /* =====================================================
     Password chips
     ===================================================== */
  const RULES = {
    length: (pw) => [...pw].length >= L.pwMin && [...pw].length <= L.pwMax,
    case:   (pw) => /[A-Z]/.test(pw) && /[a-z]/.test(pw),
    number: (pw) => /\d/.test(pw),
    symbol: (pw) => /[^A-Za-z0-9\s]/.test(pw),
  };
  const chips = document.querySelectorAll('#pwRules [data-rule]');
  function updateChips() {
    const pw = field('password').value;
    chips.forEach((chip) => {
      const met = RULES[chip.dataset.rule](pw);
      chip.classList.toggle('is-met', met);
      chip.classList.toggle('is-missing', pw !== '' && !met);
    });
  }
  field('password').addEventListener('input', updateChips);

  /* =====================================================
     Show / hide password, Caps Lock
     ===================================================== */
  form.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = field(btn.dataset.togglePassword);
      const show  = input.type === 'password';
      input.type  = show ? 'text' : 'password';
      btn.classList.toggle('is-visible', show);
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  const capsHint = document.getElementById('capsHint');
  ['keydown', 'keyup'].forEach((evt) => {
    field('password').addEventListener(evt, (e) => {
      if (typeof e.getModifierState === 'function') capsHint.hidden = !e.getModifierState('CapsLock');
    });
  });
  field('password').addEventListener('blur', () => { capsHint.hidden = true; });

  /* =====================================================
     Upload box
     ===================================================== */
  const fileInput = field('id_document');
  const browseBtn = document.getElementById('browseBtn');
  const removeBtn = document.getElementById('removeDoc');
  const docTitle  = document.getElementById('docTitle');
  const docMeta   = document.getElementById('docMeta');
  const defaultTitle = docTitle.innerHTML;
  const defaultMeta  = docMeta.textContent;

  const formatSize = (b) => (b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB');

  function checkFile(file) {
    if (!file) return 'Please upload your Barangay ID or appointment paper.';
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    if (!['jpg', 'jpeg', 'png', 'pdf'].includes(ext) || !(CFG.types || []).includes(file.type)) {
      return 'Only JPG, PNG or PDF files are allowed.';
    }
    if (file.size === 0) return 'The file is empty.';
    if (file.size > CFG.maxBytes) return 'The file is too large. Maximum is 5 MB.';
    return '';
  }

  function showFile() {
    const file = fileInput.files[0];
    if (!file) {
      dropzone.classList.remove('has-file');
      docTitle.innerHTML = defaultTitle;
      docMeta.textContent = defaultMeta;
      removeBtn.hidden = true;
      browseBtn.textContent = 'Browse';
      return;
    }
    const problem = checkFile(file);
    if (problem) {
      fileInput.value = '';
      showFile();
      setError('id_document', problem);
      return;
    }
    setError('id_document', '');
    dropzone.classList.add('has-file');
    docTitle.textContent = file.name;
    docMeta.textContent = formatSize(file.size) + ' · ready to upload';
    removeBtn.hidden = false;
    browseBtn.textContent = 'Change';
  }

  browseBtn.addEventListener('click', () => fileInput.click());
  fileInput.addEventListener('change', showFile);
  removeBtn.addEventListener('click', () => { fileInput.value = ''; showFile(); browseBtn.focus(); });

  ['dragenter', 'dragover'].forEach((evt) =>
    dropzone.addEventListener(evt, (e) => { e.preventDefault(); dropzone.classList.add('is-dragover'); }));
  ['dragleave', 'drop'].forEach((evt) =>
    dropzone.addEventListener(evt, (e) => { e.preventDefault(); dropzone.classList.remove('is-dragover'); }));
  dropzone.addEventListener('drop', (e) => {
    if (!e.dataTransfer.files.length) return;
    const dt = new DataTransfer();
    dt.items.add(e.dataTransfer.files[0]);   // one file only
    fileInput.files = dt.files;
    showFile();
  });

  /* =====================================================
     Submit
     ===================================================== */
  form.addEventListener('submit', (e) => {
    let first = null;

    Object.keys(CHECKS).forEach((name) => {
      touched.add(name);
      const msg = CHECKS[name]();
      setError(name, msg);
      if (msg && !first) first = field(name);
    });

    const fileProblem = checkFile(fileInput.files[0]);
    setError('id_document', fileProblem);
    if (fileProblem && !first) first = browseBtn;

    if (first) {
      e.preventDefault();
      first.focus();
      return;
    }

    button.disabled = true;
    button.classList.add('is-loading');
    label.textContent = 'Submitting…';
  });

  /* =====================================================
     Initial focus
     ===================================================== */
  const firstInvalid = form.querySelector('[aria-invalid="true"]');
  if (firstInvalid) firstInvalid.focus();
  else if (dropzone.dataset.invalid) browseBtn.focus();
  else field('first_name').focus();
})();
