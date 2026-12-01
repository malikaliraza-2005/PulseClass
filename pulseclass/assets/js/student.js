/* PulseClass student page (design.md §6.2, §7.1).
 * Phase 4: voting (FR-3.2). The pressed state comes from the server on load (Phase 4 D2);
 * a click sends the vote, and only a successful response changes the pressed button.
 * Phase 5 adds questions, upvotes and the 5 s poll.
 */
(function () {
  'use strict';

  const lectureId = parseInt(document.body.getAttribute('data-lecture-id'), 10);
  if (isNaN(lectureId)) {
    return;
  }

  // Toast text per error code (design.md §8, Join: topics). JS branches on code, never message.
  const VOTE_ERRORS = {
    NOT_JOINED: "Your session expired. Reopen the join link.",
    NETWORK: "Couldn't reach the server. Check your Wi-Fi and try again.",
    LECTURE_ENDED: 'This session has ended.'
  };
  const VOTE_ERROR_DEFAULT = "Your vote didn't go through. Try again.";

  function buttonsOf(group) {
    return Array.prototype.slice.call(group.querySelectorAll('button[data-level]'));
  }

  function setPressed(group, level) {
    buttonsOf(group).forEach(function (button) {
      const on = button.getAttribute('data-level') === level;
      button.classList.toggle('active', on);
      button.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  }

  function pressedLevel(group) {
    const pressed = group.querySelector('button[aria-pressed="true"]');
    return pressed ? pressed.getAttribute('data-level') : null;
  }

  function setPending(group, button, pending) {
    group.classList.toggle('pc-pending', pending);
    buttonsOf(group).forEach(function (b) {
      b.disabled = pending;
    });
    const existing = button.querySelector('.spinner-border');
    if (pending && existing === null) {
      const spinner = document.createElement('span');
      spinner.className = 'spinner-border spinner-border-sm me-2';
      spinner.setAttribute('aria-hidden', 'true');
      button.insertBefore(spinner, button.firstChild);
    } else if (!pending && existing !== null) {
      existing.remove();
    }
  }

  // 410: the lecture ended. Remove every vote control and show the ended note (design.md §6.2).
  function showEnded() {
    Array.prototype.forEach.call(document.querySelectorAll('.pc-vote-group'), function (group) {
      group.remove();
    });
    const note = document.getElementById('pc-ended');
    if (note !== null) {
      note.hidden = false;
    }
  }

  async function vote(group, button) {
    const level = button.getAttribute('data-level');
    const topicId = parseInt(group.getAttribute('data-topic-id'), 10);
    const previous = pressedLevel(group);
    if (group.classList.contains('pc-pending') || level === previous || isNaN(topicId)) {
      return;
    }

    setPending(group, button, true);
    try {
      const data = await apiRequest('submit_feedback.php', {
        method: 'POST',
        body: { lecture_id: lectureId, topic_id: topicId, understanding_level: level }
      });
      setPending(group, button, false);
      setPressed(group, data.understanding_level);
    } catch (err) {
      setPending(group, button, false);
      setPressed(group, previous);   // FR-3.2 AC3: the previous selection stays
      if (err.code === 'LECTURE_ENDED') {
        showEnded();
      }
      showToast(VOTE_ERRORS[err.code] || VOTE_ERROR_DEFAULT, 'danger');
      if (document.body.contains(button)) {
        button.focus();
      }
    }
  }

  document.addEventListener('click', function (event) {
    const button = event.target.closest('.pc-vote-group button[data-level]');
    if (button === null) {
      return;
    }
    vote(button.closest('.pc-vote-group'), button);
  });
}());
