/* PulseClass dashboard (FR-1.3, FR-1.7; design.md §6.4, §7.11).
 * Every active lecture's End button opens the one shared End modal (Phase 6 D1); this
 * script puts that lecture's id into the modal's hidden field and its title on the name
 * line, so the instructor sees which lecture ends. The modal opens with focus on Keep running.
 */
(function () {
  'use strict';

  const modal = document.getElementById('pc-end-modal');
  const field = document.getElementById('pc-end-lecture');
  if (modal === null || field === null) {
    return;
  }
  const nameLine = document.getElementById('pc-end-name');

  // Bootstrap passes the button that opened the modal as relatedTarget.
  modal.addEventListener('show.bs.modal', function (event) {
    const opener = event.relatedTarget;
    const id = opener ? opener.getAttribute('data-lecture-id') : null;
    field.value = id || '';
    const name = opener ? opener.getAttribute('data-lecture-title') : null;
    if (nameLine !== null) {
      nameLine.textContent = name || '';   // textContent: user text stays text (SEC-6)
      nameLine.hidden = !name;
    }
  });

  // §7.11: Keep running is focused by default (live.js has the same handler for its modal).
  modal.addEventListener('shown.bs.modal', function () {
    const keep = modal.querySelector('[data-pc-modal-focus]');
    if (keep !== null) {
      keep.focus();
    }
  });
}());
