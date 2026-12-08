/**
 * Super Admin layout behaviour
 *  - Mobile/tablet: open/close the sidebar drawer (button, backdrop, Esc)
 *  - Buttons/links for modules not built yet show a short "coming soon" note
 *  - Search box: not connected yet (needs the Residents module)
 */
(function () {
  'use strict';

  /* ---------- Sidebar drawer ---------- */
  const sidebar  = document.getElementById('saSidebar');
  const backdrop = document.getElementById('saBackdrop');
  const menuBtn  = document.getElementById('saMenuBtn');

  function setMenu(open) {
    sidebar.classList.toggle('is-open', open);
    backdrop.hidden = !open;
    menuBtn.setAttribute('aria-expanded', String(open));
    if (open) sidebar.querySelector('a, button').focus();
  }
  menuBtn.addEventListener('click', () => setMenu(!sidebar.classList.contains('is-open')));
  backdrop.addEventListener('click', () => setMenu(false));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && sidebar.classList.contains('is-open')) { setMenu(false); menuBtn.focus(); }
  });

  /* ---------- "Coming soon" toast ---------- */
  const toast = document.getElementById('saToast');
  let timer = null;
  function showToast(message) {
    toast.textContent = message;
    toast.hidden = false;
    clearTimeout(timer);
    timer = setTimeout(() => { toast.hidden = true; }, 2600);
  }

  document.querySelectorAll('[data-soon]').forEach((el) => {
    el.addEventListener('click', (e) => {
      e.preventDefault();
      showToast(`${el.dataset.soon} is not available yet — this module will be built next.`);
    });
  });

  /* ---------- Search (needs the Residents module) ---------- */
  document.getElementById('saSearch').addEventListener('submit', (e) => {
    e.preventDefault();
    showToast('Resident search will work once the Residents module is built.');
  });
})();
