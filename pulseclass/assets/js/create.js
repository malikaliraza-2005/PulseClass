/* PulseClass create lecture: add and remove topic rows, 3 to 6 (FR-1.4 AC2; design.md §6.5).
 * Rows are numbered in order; Remove is disabled at the minimum and Add topic at the maximum,
 * with the reason in a title attribute and the helper text. Repeated topic names
 * (case-insensitive, trimmed) are flagged with setCustomValidity; forms.js shows the message.
 * PHP is the authority on every rule.
 */
(function () {
  'use strict';

  const list = document.getElementById('topic-list');
  const addButton = document.getElementById('add-topic');
  const help = document.getElementById('topics-help');
  if (list === null || addButton === null || help === null) {
    return;
  }

  // Limits and wording come from create.php (PHP owns the rules).
  const MIN = parseInt(list.getAttribute('data-min'), 10);
  const MAX = parseInt(list.getAttribute('data-max'), 10);
  const HELP_DEFAULT = help.textContent;
  const HELP_FULL = list.getAttribute('data-help-full');
  const REMOVE_TITLE = list.getAttribute('data-remove-title');
  const MISSING_REMOVABLE = list.getAttribute('data-missing-removable');
  const MISSING_FIXED = list.getAttribute('data-missing-fixed');
  const DUPLICATE_MESSAGE = list.getAttribute('data-duplicate');
  if (isNaN(MIN) || isNaN(MAX)) {
    return;
  }

  function rows() {
    return Array.prototype.slice.call(list.querySelectorAll('.pc-topic-field'));
  }

  function inputOf(row) {
    return row.querySelector('input');
  }

  // Number every row 1..n: label, input id, feedback id, and the Remove button's hidden text.
  function renumber() {
    rows().forEach(function (row, index) {
      const n = index + 1;
      const label = row.querySelector('label');
      const input = inputOf(row);
      const feedback = row.querySelector('.invalid-feedback');
      const removeHint = row.querySelector('[data-pc-remove-topic] .visually-hidden');

      label.textContent = 'Topic ' + n;
      label.setAttribute('for', 'topic-' + n);
      input.id = 'topic-' + n;
      feedback.id = 'topic-' + n + '-feedback';
      input.setAttribute('data-feedback', feedback.id);
      // Keep any shared description (the list-level count error) after the row's own (UI-3-17).
      const extra = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (ref) {
        return ref !== '' && !/^topic-\d+-feedback$/.test(ref);
      });
      input.setAttribute('aria-describedby', [feedback.id].concat(extra).join(' '));
      if (removeHint !== null) {
        removeHint.textContent = ' topic ' + n;
      }
    });
  }

  function updateButtons() {
    const count = rows().length;
    const atMin = count <= MIN;
    const atMax = count >= MAX;

    rows().forEach(function (row) {
      const remove = row.querySelector('[data-pc-remove-topic]');
      // "or remove this row" only while Remove works (UI-3-8).
      inputOf(row).setAttribute('data-missing-message', atMin ? MISSING_FIXED : MISSING_REMOVABLE);
      remove.disabled = atMin;
      if (atMin) {
        remove.title = REMOVE_TITLE;
      } else {
        remove.removeAttribute('title');
      }
    });

    addButton.disabled = atMax;
    help.textContent = atMax ? HELP_FULL : HELP_DEFAULT;

    // The server's "Add 3 to 6 topics." goes once the count is right (UI-3-17).
    const countFeedback = document.getElementById('topics-feedback');
    if (countFeedback !== null && count >= MIN && count <= MAX) {
      countFeedback.hidden = true;
    }
  }

  // Later rows that repeat an earlier name (ignoring case and outer spaces) are invalid.
  function checkDuplicates() {
    const seen = {};
    rows().forEach(function (row) {
      const input = inputOf(row);
      const key = input.value.trim().toLowerCase();
      if (key !== '' && Object.prototype.hasOwnProperty.call(seen, key)) {
        input.setCustomValidity(DUPLICATE_MESSAGE);
      } else {
        input.setCustomValidity('');
        if (key !== '') {
          seen[key] = true;
        }
      }
    });
  }

  function newRow() {
    const template = rows()[0];
    const row = template.cloneNode(true);
    const input = inputOf(row);
    input.value = '';
    input.classList.remove('is-invalid');
    input.removeAttribute('aria-invalid');
    input.removeAttribute('autofocus');
    input.setCustomValidity('');
    row.querySelector('.invalid-feedback').textContent = '';
    return row;
  }

  addButton.addEventListener('click', function () {
    if (rows().length >= MAX) {
      return;
    }
    const row = newRow();
    list.appendChild(row);
    renumber();
    updateButtons();
    inputOf(row).focus();
  });

  list.addEventListener('click', function (event) {
    const button = event.target.closest('[data-pc-remove-topic]');
    if (button === null || button.disabled) {
      return;
    }
    const row = button.closest('.pc-topic-field');
    const all = rows();
    const index = all.indexOf(row);
    if (all.length <= MIN || index < 0) {
      return;
    }
    row.parentNode.removeChild(row);
    renumber();
    checkDuplicates();
    updateButtons();
    // No input event fires on a removal: ask forms.js to re-check the rows still marked
    // invalid (a removed duplicate frees its twin, UI-3-7).
    list.dispatchEvent(new Event('input', { bubbles: true }));
    // Keep focus in the list: the row that moved up, or the new last row.
    const remaining = rows();
    inputOf(remaining[Math.min(index, remaining.length - 1)]).focus();
  });

  list.addEventListener('input', checkDuplicates);

  // Without JS the buttons stay hidden and the form keeps its server-rendered rows.
  rows().forEach(function (row) {
    row.querySelector('[data-pc-remove-topic]').hidden = false;
  });
  addButton.hidden = false;
  renumber();
  checkDuplicates();
  updateButtons();
}());
