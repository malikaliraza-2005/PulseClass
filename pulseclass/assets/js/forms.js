/* PulseClass form helpers (architecture.md §4; design.md §6.7).
 *
 * - form.pc-validate (with novalidate): checks the HTML constraints on submit, marks
 *   invalid fields with is-invalid and aria-invalid, fills each field's .invalid-feedback
 *   from its data-invalid-message, and focuses the first invalid field. After a failed
 *   submit, fields are re-checked as the user types. PHP is the authority; this is only
 *   a convenience.
 * - data-match="<id>" on a field: it must equal that field (password confirmation).
 * - button[data-pc-password-toggle="<id>"] (rendered hidden, aria-pressed="false"): shows or
 *   hides that password field. Without JS the button stays hidden.
 */
(function () {
  'use strict';

  function feedbackFor(field) {
    var id = field.getAttribute('data-feedback');
    return id ? document.getElementById(id) : null;
  }

  function checkMatch(field) {
    var otherId = field.getAttribute('data-match');
    if (!otherId) {
      return;
    }
    var other = document.getElementById(otherId);
    var mismatch = other !== null && field.value !== '' && field.value !== other.value;
    field.setCustomValidity(mismatch ? 'mismatch' : '');
  }

  function showState(field) {
    checkMatch(field);
    var valid = field.checkValidity();
    var feedback = feedbackFor(field);

    if (valid) {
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
    var message = field.getAttribute('data-invalid-message');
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
    var submitted = false;

    form.addEventListener('submit', function (event) {
      submitted = true;
      var firstInvalid = null;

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
      var button = form.querySelector('button[type="submit"]');
      if (button !== null) {
        window.setTimeout(function () { button.disabled = true; }, 0);
      }
    });

    form.addEventListener('input', function (event) {
      var field = event.target;
      if (!submitted && !field.classList.contains('is-invalid')) {
        return;
      }
      showState(field);
      // Editing the password re-checks its confirmation.
      fieldsOf(form).forEach(function (other) {
        if (other !== field && other.getAttribute('data-match') === field.id &&
            (submitted || other.classList.contains('is-invalid'))) {
          showState(other);
        }
      });
    });
  }

  function setUpPasswordToggle(button) {
    var field = document.getElementById(button.getAttribute('data-pc-password-toggle'));
    if (field === null) {
      return;
    }
    button.hidden = false;
    button.addEventListener('click', function () {
      var show = field.type === 'password';
      field.type = show ? 'text' : 'password';
      // The label stays "Show"; aria-pressed carries the state (a toggle must not change its name).
      button.setAttribute('aria-pressed', show ? 'true' : 'false');
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll('form.pc-validate'), setUpForm);
  Array.prototype.forEach.call(document.querySelectorAll('[data-pc-password-toggle]'), setUpPasswordToggle);
}());
