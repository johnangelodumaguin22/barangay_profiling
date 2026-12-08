/**
 * Login page behaviour
 *  - Real-time username warnings while typing (leading/double space, spaces, characters)
 *  - Quick "required" check before sending (the server checks again)
 *  - Caps Lock warning on the password field
 *  - Loading state on the Sign In button to prevent double submits
 */
(function () {
  'use strict';

  const form      = document.getElementById('loginForm');
  if (!form) return;

  const username  = document.getElementById('username');
  const password  = document.getElementById('password');
  const capsHint  = document.getElementById('capsHint');
  const button    = document.getElementById('signInBtn');
  const label     = button.querySelector('.btn__label');

  const errors = {
    username: document.getElementById('usernameError'),
    password: document.getElementById('passwordError'),
  };

  function setError(input, message) {
    errors[input.name].textContent = message;
    if (message) {
      input.setAttribute('aria-invalid', 'true');
      input.setAttribute('aria-describedby', errors[input.name].id);
    } else {
      input.removeAttribute('aria-invalid');
      input.removeAttribute('aria-describedby');
    }
  }

  /** Username rules that can be shown while typing (same as the server). */
  function checkUsernameLive(value) {
    if (/^\s/u.test(value)) return 'Username cannot start with a space.';
    if (/\s{2,}/u.test(value)) return 'Username cannot contain double spaces.';
    if (/\s/u.test(value.replace(/\s+$/u, ''))) return 'Username cannot contain spaces.';
    if (/[^A-Za-z0-9._\s]/.test(value)) return 'Username can only contain letters, numbers, dot (.) and underscore (_).';
    return '';
  }

  // Real time: warn on every keystroke
  username.addEventListener('input', () => setError(username, checkUsernameLive(username.value)));
  password.addEventListener('input', () => setError(password, ''));

  // Caps Lock warning
  ['keydown', 'keyup'].forEach((evt) => {
    password.addEventListener(evt, (e) => {
      if (typeof e.getModifierState === 'function') {
        capsHint.hidden = !e.getModifierState('CapsLock');
      }
    });
  });
  password.addEventListener('blur', () => { capsHint.hidden = true; });

  form.addEventListener('submit', (e) => {
    let firstInvalid = null;

    const uError = username.value.trim() === '' && !/^\s/u.test(username.value)
      ? 'Please enter your username.'
      : checkUsernameLive(username.value);
    if (uError) {
      setError(username, uError);
      firstInvalid = firstInvalid || username;
    }
    if (password.value === '') {
      setError(password, 'Please enter your password.');
      firstInvalid = firstInvalid || password;
    }

    if (firstInvalid) {
      e.preventDefault();
      firstInvalid.focus();
      return;
    }

    // Prevent double submission
    button.disabled = true;
    button.classList.add('is-loading');
    label.textContent = 'Signing in…';
  });

  // Put the cursor where the user needs it
  (username.value ? password : username).focus();
})();
