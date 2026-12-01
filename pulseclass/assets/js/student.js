/* PulseClass student page (design.md §6.2, §7.1, §7.6).
 * - Voting (FR-3.2). The pressed state comes from the server on load (Phase 4 D2);
 *   a click sends the vote, and only a successful response changes the pressed button.
 * - Questions (FR-4.1 to FR-4.3): the form with its n/200 counter, and the feed, polled
 *   from get_questions every data-poll-ms (5 s) with a setTimeout chain. Question text is
 *   only ever set with textContent (SEC-6). The feed keeps focus and the item order is the
 *   server's (upvotes, then oldest first).
 * - Upvotes (FR-4.4; design.md §7.6): one button per question. Whether this browser already
 *   upvoted comes from the server (Phase 5 D1); the count is always the server's.
 */
(function () {
  'use strict';

  const lectureId = parseInt(document.body.getAttribute('data-lecture-id'), 10);
  if (isNaN(lectureId)) {
    return;
  }

  const joinUrl = document.body.getAttribute('data-join-url');
  const pollMs = parseInt(document.body.getAttribute('data-poll-ms'), 10);

  // Wording: design.md §8 and §10. JS branches on the error code, never on the message.
  const TOAST_EXPIRED = 'Your session expired. Reopen the join link.';
  const TOAST_NETWORK = "Couldn't reach the server. Check your Wi-Fi and try again.";
  const TOAST_BACK = 'Reconnected';
  const TOAST_POSTED = 'Question posted';
  const VOTE_ERROR_DEFAULT = "Your vote didn't go through. Try again.";
  const QUESTION_ERROR_DEFAULT = "Your question didn't go through. Try again.";
  const QUESTION_TOO_FAST = 'Please wait 30 seconds between questions.';
  const QUESTION_EMPTY = 'Enter a question.';
  const QUESTION_INVALID = 'Enter a question of 1 to 200 characters, using visible text.';
  const UPVOTE_ERROR_DEFAULT = "Your upvote didn't go through. Try again.";

  let ended = false;

  function rejoinLink(code) {
    return (code === 'NOT_JOINED' && joinUrl) ? { href: joinUrl, text: 'Rejoin' } : null;
  }

  // ----- Ended state (FR-4.3 AC3; design.md §6.2) -----
  // The vote, question and upvote controls go; the question list stays, static. Focus moves
  // to the note only if it was inside something removed, so an ended poll never steals focus.
  function showEnded() {
    if (ended) {
      return;
    }
    ended = true;
    const active = document.activeElement;
    let focusLost = false;
    ['pc-topics', 'pc-question-form', 'pc-tabs'].forEach(function (id) {
      const el = document.getElementById(id);
      if (el !== null) {
        if (active !== null && el.contains(active)) {
          focusLost = true;
        }
        el.remove();
      }
    });
    // Upvote buttons become plain counts, so the list stays readable but static.
    const feed = document.getElementById('pc-question-list');
    if (feed !== null) {
      Array.prototype.forEach.call(feed.querySelectorAll('button.pc-upvote'), function (button) {
        if (button === active) {
          focusLost = true;
        }
        const count = document.createElement('span');
        count.className = 'badge rounded-pill pc-num pc-count-badge';
        setUpvoteCount(count, parseInt(button.getAttribute('data-count'), 10) || 0);
        button.replaceWith(count);
      });
    }
    const note = document.getElementById('pc-ended');
    if (note !== null) {
      note.hidden = false;
      if (focusLost) {
        note.setAttribute('tabindex', '-1');
        note.focus();
      }
    }
  }

  // ----- Voting (FR-3.2) -----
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

  // Adds or removes the small spinner at the start of a button.
  function setSpinner(button, on) {
    const existing = button.querySelector('.spinner-border');
    if (on && existing === null) {
      const spinner = document.createElement('span');
      spinner.className = 'spinner-border spinner-border-sm me-2';
      spinner.setAttribute('aria-hidden', 'true');
      button.insertBefore(spinner, button.firstChild);
    } else if (!on && existing !== null) {
      existing.remove();
    }
  }

  // The group is marked busy with aria-disabled, not the disabled attribute: disabling the
  // focused button would throw keyboard focus to <body> (UI-4-3). Clicks are ignored while busy.
  function setPending(group, button, pending) {
    group.classList.toggle('pc-pending', pending);
    group.setAttribute('aria-busy', pending ? 'true' : 'false');
    buttonsOf(group).forEach(function (b) {
      if (pending) {
        b.setAttribute('aria-disabled', 'true');
      } else {
        b.removeAttribute('aria-disabled');
      }
    });
    setSpinner(button, pending);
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
        showEnded();                 // the note says it; no toast as well
        return;
      }
      const message = err.code === 'NOT_JOINED' ? TOAST_EXPIRED
        : err.code === 'NETWORK' ? TOAST_NETWORK : VOTE_ERROR_DEFAULT;
      showToast(message, 'danger', rejoinLink(err.code));
    }
  }

  document.addEventListener('click', function (event) {
    const button = event.target.closest('.pc-vote-group button[data-level]');
    if (button === null) {
      return;
    }
    vote(button.closest('.pc-vote-group'), button);
  });

  // ----- Question form (FR-4.1, FR-4.2) -----
  const form = document.getElementById('pc-question-form');
  const textarea = document.getElementById('question-text');
  const counter = document.getElementById('question-count');
  const feedback = document.getElementById('question-feedback');
  const postButton = document.getElementById('question-post');
  const maxChars = textarea !== null ? parseInt(textarea.getAttribute('maxlength'), 10) : NaN;
  // FR-4.1 AC1: the threshold comes from PHP (QUESTION_WARN_CHARS), never hard-coded (CODE-5-9).
  const warnAt = textarea !== null ? parseInt(textarea.getAttribute('data-warn-at'), 10) : NaN;
  let posting = false;

  // Counts what the browser's maxlength counts (UTF-16 units), so the counter and the limit
  // agree; the server counts characters (mb_strlen), which is never stricter.
  function updateCounter() {
    if (textarea === null || counter === null) {
      return;
    }
    const n = textarea.value.length;
    counter.textContent = n + '/' + maxChars;
    const warn = !isNaN(warnAt) && n >= warnAt;
    counter.classList.toggle('text-danger', warn);
    counter.classList.toggle('text-body-secondary', !warn);
  }

  function setQuestionError(message) {
    if (textarea === null || feedback === null) {
      return;
    }
    feedback.textContent = message || '';
    textarea.classList.toggle('is-invalid', Boolean(message));
    if (message) {
      textarea.setAttribute('aria-invalid', 'true');
    } else {
      textarea.removeAttribute('aria-invalid');
    }
  }

  async function postQuestion() {
    if (posting || ended) {
      return;
    }
    const text = textarea.value.trim();
    if (text === '') {
      setQuestionError(QUESTION_EMPTY);
      textarea.focus();
      return;
    }
    setQuestionError('');
    posting = true;
    postButton.setAttribute('aria-disabled', 'true');
    postButton.classList.add('pc-busy');
    setSpinner(postButton, true);
    try {
      await apiRequest('submit_question.php', {
        method: 'POST',
        body: { lecture_id: lectureId, question_text: text }
      });
      textarea.value = '';
      updateCounter();
      showToast(TOAST_POSTED, 'success');
      pollNow();   // FR-4.1 AC4: the list refreshes at once
    } catch (err) {
      if (err.code === 'LECTURE_ENDED') {
        showEnded();
      } else if (err.code === 'TOO_FAST') {
        showToast(QUESTION_TOO_FAST, 'warning');   // the text stays, so it can be sent later
      } else if (err.code === 'INVALID_INPUT') {
        setQuestionError(QUESTION_INVALID);
        textarea.focus();
      } else {
        const message = err.code === 'NOT_JOINED' ? TOAST_EXPIRED
          : err.code === 'NETWORK' ? TOAST_NETWORK : QUESTION_ERROR_DEFAULT;
        showToast(message, 'danger', rejoinLink(err.code));
      }
    } finally {
      posting = false;
      if (postButton.isConnected) {
        postButton.removeAttribute('aria-disabled');
        postButton.classList.remove('pc-busy');
        setSpinner(postButton, false);
      }
    }
  }

  if (form !== null && textarea !== null && postButton !== null) {
    textarea.addEventListener('input', function () {
      updateCounter();
      if (textarea.classList.contains('is-invalid') && textarea.value.trim() !== '') {
        setQuestionError('');
      }
    });
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      postQuestion();
    });
    updateCounter();
  }

  // ----- Question feed (FR-4.3; design.md §7.6, §9.2) -----
  const list = document.getElementById('pc-question-list');
  const loading = document.getElementById('pc-questions-loading');
  const empty = document.getElementById('pc-questions-empty');
  const tabCount = document.getElementById('pc-question-tab-count');
  const heading = document.getElementById('questions-heading');
  const items = {};   // question_id -> <li>
  // Upvotes this page made: a poll that started before the upvote still says "not upvoted",
  // so the button keeps its upvoted state until the server agrees (CODE-5-2).
  const upvotedHere = {};
  let connectionLost = false;
  let stopped = false;
  let pollTimer = null;
  let inFlight = false;
  let pollQueued = false;

  // "▲ 7" on screen; "7 upvotes" for screen readers (an aria-label on a span is not reliable).
  // live.js has the same function (page scripts cannot share code, CODE-7-4).
  function setUpvoteCount(el, n) {
    if (el.getAttribute('data-count') === String(n)) {
      return;   // unchanged: touch nothing
    }
    el.setAttribute('data-count', String(n));
    while (el.firstChild) {
      el.removeChild(el.firstChild);
    }
    const shown = document.createElement('span');
    shown.setAttribute('aria-hidden', 'true');
    shown.textContent = '▲ ' + n;
    const spoken = document.createElement('span');
    spoken.className = 'visually-hidden';
    spoken.textContent = n + (n === 1 ? ' upvote' : ' upvotes');
    el.appendChild(shown);
    el.appendChild(spoken);
  }

  function makeItem(id) {
    const li = document.createElement('li');
    li.className = 'list-group-item pc-question-item';
    li.setAttribute('data-question-id', String(id));

    const text = document.createElement('p');
    text.dir = 'auto';   // Urdu questions read right to left, isolated per item (QA-5-2, SEC-5-1)
    text.className = 'pc-question-text mb-2';
    text.id = 'pc-q-' + id;

    const foot = document.createElement('div');
    foot.className = 'd-flex align-items-center justify-content-between gap-3';

    const time = document.createElement('span');
    time.className = 'pc-question-time pc-num text-body-secondary';

    const votes = document.createElement('button');
    votes.type = 'button';
    votes.className = 'btn btn-outline-primary pc-num pc-upvote';
    votes.setAttribute('aria-describedby', text.id);   // which question it upvotes (UI-5-1)

    foot.appendChild(time);
    foot.appendChild(votes);
    li.appendChild(text);
    li.appendChild(foot);
    return li;
  }

  function fillItem(li, q) {
    li.querySelector('.pc-question-text').textContent = q.question_text;   // SEC-6: text only
    // HH:MM from the server's "YYYY-MM-DD HH:MM:SS" (Phase 5 D5): the server clock, no parsing.
    li.querySelector('.pc-question-time').textContent = String(q.created_at).slice(11, 16);
    const button = li.querySelector('.pc-upvote');
    if (button === null) {
      return;   // ended: the buttons are plain counts now (CODE-5-1)
    }
    if (q.upvoted === true) {
      delete upvotedHere[q.question_id];   // the server has caught up
    } else if (upvotedHere[q.question_id]) {
      return;   // a poll from before this page's upvote (CODE-5-2)
    }
    if (!button.classList.contains('pc-pending')) {   // an upvote in flight sets it itself
      setUpvoteButton(button, q.upvotes, q.upvoted === true);
    }
  }

  // §7.6: "▲ 7", named "Upvote. 7 votes"; once upvoted it looks disabled and is named
  // "Upvoted. 8 votes". aria-disabled, not disabled, so a focused button keeps focus (UI-4-3).
  function setUpvoteButton(button, n, upvoted) {
    const state = n + (upvoted ? ':1' : ':0');
    if (button.getAttribute('data-state') === state) {
      return;   // unchanged: touch nothing
    }
    button.setAttribute('data-state', state);
    button.setAttribute('data-count', String(n));
    button.textContent = '▲ ' + n;
    button.setAttribute('aria-label', (upvoted ? 'Upvoted. ' : 'Upvote. ') + n + (n === 1 ? ' vote' : ' votes'));
    button.classList.toggle('disabled', upvoted);
    if (upvoted) {
      button.setAttribute('aria-disabled', 'true');
    } else {
      button.removeAttribute('aria-disabled');
    }
  }

  async function upvote(button) {
    const li = button.closest('.pc-question-item');
    const questionId = li ? parseInt(li.getAttribute('data-question-id'), 10) : NaN;
    if (ended || isNaN(questionId) || button.classList.contains('pc-pending') ||
        button.getAttribute('aria-disabled') === 'true') {
      return;
    }
    button.classList.add('pc-pending', 'pc-busy');
    button.setAttribute('aria-busy', 'true');
    setSpinner(button, true);
    try {
      const data = await apiRequest('upvote_question.php', {
        method: 'POST',
        body: { lecture_id: lectureId, question_id: questionId }
      });
      // counted false means this browser had already upvoted: the same end state (FR-4.4 AC3).
      upvotedHere[questionId] = true;
      button.removeAttribute('data-state');
      setUpvoteButton(button, data.upvotes, true);
    } catch (err) {
      setSpinner(button, false);
      if (err.code === 'LECTURE_ENDED') {
        showEnded();
      } else if (err.code === 'NOT_FOUND') {
        pollNow();   // the question was answered or hidden: it leaves the list
      } else {
        const message = err.code === 'NOT_JOINED' ? TOAST_EXPIRED
          : err.code === 'NETWORK' ? TOAST_NETWORK : UPVOTE_ERROR_DEFAULT;
        showToast(message, 'danger', rejoinLink(err.code));
      }
    } finally {
      button.classList.remove('pc-pending', 'pc-busy');
      button.removeAttribute('aria-busy');
    }
  }

  if (list !== null) {
    list.addEventListener('click', function (event) {
      const button = event.target.closest('button.pc-upvote');
      if (button !== null) {
        upvote(button);
      }
    });
  }

  function renderQuestions(questions) {
    if (list === null) {
      return;
    }
    const active = document.activeElement;
    const focusInList = active !== null && list.contains(active);
    const seen = {};

    questions.forEach(function (q, index) {
      const id = q.question_id;
      seen[id] = true;
      let li = items[id];
      if (!li) {
        li = makeItem(id);
        items[id] = li;
      }
      fillItem(li, q);
      // Move only what is out of place, so most polls touch no nodes at all.
      if (list.children[index] !== li) {
        list.insertBefore(li, list.children[index] || null);
      }
    });

    let focusedGone = false;
    Object.keys(items).forEach(function (id) {
      if (!seen[id]) {
        if (focusInList && items[id].contains(active)) {
          focusedGone = true;
        }
        items[id].remove();
        delete items[id];
      }
    });

    // §9.2: a moved item keeps focus; if the focused item left, focus goes to the heading.
    if (focusedGone && heading !== null) {
      heading.focus();
    } else if (focusInList && document.activeElement !== active && active.isConnected) {
      active.focus({ preventScroll: true });
    }

    if (loading !== null) {
      loading.hidden = true;
    }
    if (empty !== null) {
      empty.hidden = questions.length > 0;
    }
    if (tabCount !== null) {
      tabCount.textContent = String(questions.length);
      tabCount.hidden = false;
    }
  }

  function scheduleNext(started) {
    if (stopped || ended) {
      return;
    }
    // Start-to-start spacing, so the interval does not grow by the request time.
    pollTimer = window.setTimeout(poll, Math.max(0, pollMs - (Date.now() - started)));
  }

  async function poll() {
    pollTimer = null;
    if (stopped || ended) {
      return;
    }
    if (inFlight) {
      pollQueued = true;
      return;
    }
    inFlight = true;
    const started = Date.now();
    try {
      const data = await apiRequest('get_questions.php?lecture_id=' + encodeURIComponent(lectureId));
      if (ended) {
        return;   // a vote, post or upvote got 410 while this poll was out (CODE-5-1)
      }
      renderQuestions(Array.isArray(data.questions) ? data.questions : []);
      if (connectionLost) {
        connectionLost = false;
        showToast(TOAST_BACK, 'success');
      }
      if (data.lecture_status === 'ended') {
        showEnded();   // FR-4.3 AC3: polling stops
      }
    } catch (err) {
      if (!err.code) {
        console.error(err);   // a rendering bug, not the network: keep it visible (CODE-7-7)
      }
      if (ended) {
        return;
      }
      if (err.code === 'NOT_JOINED') {
        stopped = true;   // Phase 5 D6
        showToast(TOAST_EXPIRED, 'danger', rejoinLink(err.code));
      } else if (err.code === 'NOT_FOUND' || err.code === 'INVALID_INPUT') {
        stopped = true;   // retrying cannot help
      } else if (!connectionLost) {
        connectionLost = true;   // NETWORK or SERVER_ERROR: keep polling, one toast per outage
        showToast(TOAST_NETWORK, 'danger');
      }
    } finally {
      inFlight = false;
    }
    if (pollQueued) {
      pollQueued = false;
      poll();
      return;
    }
    scheduleNext(started);
  }

  // Polls at once (after a post), without starting a second chain.
  function pollNow() {
    if (isNaN(pollMs)) {
      return;   // no data-poll-ms: never poll in a tight loop (CODE-5-8)
    }
    if (pollTimer !== null) {
      window.clearTimeout(pollTimer);
      pollTimer = null;
    }
    poll();
  }

  if (list !== null && !isNaN(pollMs)) {
    poll();
  }
}());
