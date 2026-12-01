/* PulseClass form helpers (architecture.md §4; design.md §6.7).
 *
 * - form.pc-validate (with novalidate): checks the HTML constraints on submit, marks
 *   invalid fields with is-invalid and aria-invalid, and focuses the first invalid field.
 *   The message goes into the element named by the field's data-feedback (an id): an
 *   empty required field uses data-missing-message, anything else data-invalid-message
 *   (falling back to each other). After a failed submit, fields are re-checked as the
 *   user types. PHP is the authority; this is only a convenience.
 * - data-match="<id>" on a field: it must equal that field (password confirmation).
 * - A page script may call setCustomValidity(message) on a field; that message is shown.
 * - input[data-pc-code]: a pasted code keeps only letters and digits.
 * - button[data-pc-password-toggle="<id>"] (rendered hidden, aria-pressed="false"): shows or
 *   hides that password field. Without JS the button stays hidden.
 */
(function () {
  'use strict';

  function feedbackFor(field) {
    const id = field.getAttribute('data-feedback');
    return id ? document.getElementById(id) : null;
  }

  function checkMatch(field) {
    const otherId = field.getAttribute('data-match');
    if (!otherId) {
      return;
    }
    const other = document.getElementById(otherId);
    const mismatch = other !== null && field.value !== '' && field.value !== other.value;
    field.setCustomValidity(mismatch ? (field.getAttribute('data-invalid-message') || 'mismatch') : '');
  }

  function messageFor(field) {
    // A message set with setCustomValidity (data-match here, duplicates in create.js) wins.
    if (field.validity.customError && field.validationMessage) {
      return field.validationMessage;
    }
    const missing = field.getAttribute('data-missing-message');
    const invalid = field.getAttribute('data-invalid-message');
    if (field.validity.valueMissing) {
      return missing || invalid;
    }
    return invalid || missing;
  }

  function showState(field) {
    checkMatch(field);
    const feedback = feedbackFor(field);

    if (field.checkValidity()) {
      field.classList.remove('is-invalid');
      field.removeAttribute('aria-invalid');
      // Clear the old message so aria-describedby never reads a fixed error.
      if (feedback !== null) {
        feedback.textContent = '';
      }
      return true;
    }

    field.classList.add('is-invalid');
    field.setAttribute('aria-invalid', 'true');
    const message = messageFor(field);
    if (feedback !== null && message) {
      feedback.textContent = message;
    }
    return false;
  }

  function fieldsOf(form) {
    return Array.prototype.filter.call(form.elements, function (el) {
      return (el.tagName === 'INPUT' || el.tagName === 'SELECT' || el.tagName === 'TEXTAREA') &&
        el.type !== 'hidden' && el.willValidate;
    });
  }

  function setUpForm(form) {
    let submitted = false;
    const button = form.querySelector('button[type="submit"]');

    form.addEventListener('submit', function (event) {
      submitted = true;
      let firstInvalid = null;

      fieldsOf(form).forEach(function (field) {
        if (!showState(field) && firstInvalid === null) {
          firstInvalid = field;
        }
      });

      if (firstInvalid !== null) {
        event.preventDefault();
        firstInvalid.focus();
        return;
      }

      // Valid: stop a double submit (a second POST would hit the duplicate-email check).
      if (button !== null) {
        window.setTimeout(function () { button.disabled = true; }, 0);
      }
    });

    // Back/forward can restore this page from memory: the button must work again.
    window.addEventListener('pageshow', function () {
      if (button !== null) {
        button.disabled = false;
      }
    });

    form.addEventListener('input', function (event) {
      // The target is a field, or (from page scripts) a container: then only re-check.
      const field = event.target;
      const isField = fieldsOf(form).indexOf(field) !== -1;
      if (isField && (submitted || field.classList.contains('is-invalid'))) {
        showState(field);
      }
      // Editing one field can fix or break another: re-check its confirmation, and every
      // field already marked invalid (for example a duplicate topic further down).
      fieldsOf(form).forEach(function (other) {
        if (other === field) {
          return;
        }
        if (other.classList.contains('is-invalid') ||
            (submitted && other.getAttribute('data-match') === field.id)) {
          showState(other);
        }
      });
    });
  }

  // A pasted code keeps only its letters and digits, before maxlength can cut it short
  // (" K7QM3X" would otherwise become " K7QM3"). The server also trims (FR-2.1 AC2).
  function setUpCodeInput(input) {
    input.addEventListener('paste', function (event) {
      const data = event.clipboardData ? event.clipboardData.getData('text') : '';
      if (!data) {
        return;
      }
      event.preventDefault();
      const max = input.maxLength > 0 ? input.maxLength : 6;
      const start = input.selectionStart === null ? input.value.length : input.selectionStart;
      const end = input.selectionEnd === null ? input.value.length : input.selectionEnd;
      // Keep the end of a longer paste: "Code: K7QM3X" gives "K7QM3X", not "CODEK7" (UI-3-16).
      const cleaned = data.replace(/[^A-Za-z0-9]/g, '');
      const joined = input.value.slice(0, start) + cleaned + input.value.slice(end);
      const value = joined.length > max ? joined.slice(-max) : joined;
      input.value = value;
      input.dispatchEvent(new Event('input', { bubbles: true }));
    });
  }

  function setUpPasswordToggle(button) {
    const field = document.getElementById(button.getAttribute('data-pc-password-toggle'));
    if (field === null) {
      return;
    }
    button.hidden = false;
    button.addEventListener('click', function () {
      const show = field.type === 'password';
      field.type = show ? 'text' : 'password';
      // The label stays "Show"; aria-pressed and the filled .active style carry the state
      // (a toggle must not change its name).
      button.setAttribute('aria-pressed', show ? 'true' : 'false');
      button.classList.toggle('active', show);
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll('form.pc-validate'), setUpForm);
  Array.prototype.forEach.call(document.querySelectorAll('[data-pc-password-toggle]'), setUpPasswordToggle);
  Array.prototype.forEach.call(document.querySelectorAll('input[data-pc-code]'), setUpCodeInput);
}());
