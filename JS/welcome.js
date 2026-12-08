/**
 * Welcome page behaviour
 *  - Privacy Policy / Terms of Service open in a dialog (Esc, ✕ or a click outside closes it)
 *  - Opening the page with #privacy or #terms in the address opens that dialog
 */
(function () {
  'use strict';

  function open(id) {
    const dlg = document.getElementById(id);
    if (dlg && typeof dlg.showModal === 'function' && !dlg.open) dlg.showModal();
  }

  document.querySelectorAll('[data-dialog]').forEach((link) => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      open(link.dataset.dialog);
    });
  });

  document.querySelectorAll('dialog.modal').forEach((dlg) => {
    dlg.querySelectorAll('[data-close]').forEach((btn) => btn.addEventListener('click', () => dlg.close()));
    // Click on the dark backdrop (outside the box) closes it
    dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
  });

  const fromHash = { '#privacy': 'privacyDialog', '#terms': 'termsDialog' }[location.hash];
  if (fromHash) open(fromHash);
})();
