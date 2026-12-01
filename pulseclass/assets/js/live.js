/* PulseClass live page (design.md §6.3).
 * - The QR code of the join URL (FR-1.6 AC3) and the Hide join info toggle.
 * - The Confusion Map: polls get_live_stats (FR-5.1) with a setTimeout chain every
 *   data-poll-ms (2.5 s, Phase 4 D1) and renders what PHP computed: score, band,
 *   bar, breakdown strip and counts (FR-5.2, FR-5.3), voters (FR-5.4) and the status line.
 *   JS never computes a score or a band.
 * - The question queue (FR-6.1) from the same poll, in the server's order, text set with
 *   textContent only (SEC-6). It does not re-order under the pointer or focus (§9.3).
 *   Mark answered / Hide (FR-6.2) post to moderate_question; api.js adds the X-CSRF-Token.
 *   Answered questions go to the "Answered (n)" collapse; hidden ones go everywhere.
 */
(function () {
  'use strict';

  // Drawn at this size and scaled down by CSS (.pc-qr), so it stays sharp on a projector.
  const QR_SIZE = 320;
  const NARROW = '(max-width: 991.98px)';

  // ----- QR code (qrcode.min.js, vendored) -----
  function renderQr() {
    const box = document.getElementById('pc-qr');
    if (box === null) {
      return;
    }
    const url = box.getAttribute('data-join-url');
    if (!url || typeof window.QRCode !== 'function') {
      return;   // no library: the PIN and URL text still work
    }
    // Colours from the design tokens, so the CSS stays the single source.
    const styles = window.getComputedStyle(document.documentElement);
    const dark = styles.getPropertyValue('--pc-ink').trim() || '#000000';
    const light = styles.getPropertyValue('--pc-board').trim() || '#FFFFFF';
    try {
      new window.QRCode(box, {
        text: url,
        width: QR_SIZE,
        height: QR_SIZE,
        colorDark: dark,
        colorLight: light,
        correctLevel: window.QRCode.CorrectLevel.M
      });
    } catch (err) {
      // No half-drawn canvas: the PIN and URL text still work (CODE-3-6).
      while (box.firstChild) {
        box.removeChild(box.firstChild);
      }
      return;
    }
    // The library adds a canvas and an <img> copy of it; give the image a text alternative.
    const img = box.querySelector('img');
    if (img !== null) {
      img.alt = 'QR code for the join link';
      img.removeAttribute('title');
    }
    const canvas = box.querySelector('canvas');
    if (canvas !== null) {
      canvas.setAttribute('aria-hidden', 'true');
    }
    box.removeAttribute('title');
  }

  // ----- Hide / Show join info (Bootstrap collapse) -----
  function setUpJoinToggle() {
    const details = document.getElementById('join-details');
    const toggle = document.getElementById('join-toggle');
    if (details === null || toggle === null || typeof window.bootstrap === 'undefined') {
      return;
    }
    details.addEventListener('shown.bs.collapse', function () {
      toggle.textContent = 'Hide join info';
    });
    details.addEventListener('hidden.bs.collapse', function () {
      toggle.textContent = 'Show join info';
    });
    // Below lg the panel starts as its one-line form (design.md §6.3).
    if (window.matchMedia && window.matchMedia(NARROW).matches) {
      details.classList.remove('show');
      toggle.setAttribute('aria-expanded', 'false');
      toggle.textContent = 'Show join info';
    }
  }

  // ----- Confusion Map (design.md §6.3, §7.2, §7.3, §7.9) -----
  const BAND_LABELS = {
    good: 'Good',
    watch: 'Watch',
    attention: 'Needs attention',
    none: 'No votes yet'
  };
  const LEVELS = ['understood', 'confused', 'lost'];
  // Wording: design.md §10 (Live status, Live errors)
  const STATUS_OK_SR = 'Connected';
  const STATUS_LOST = 'Reconnecting…';
  const STATUS_ENDED = 'Lecture ended';
  const STATUS_STOPPED = 'Not available';
  const TOAST_LOST = 'Connection lost, retrying…';
  const TOAST_BACK = 'Reconnected';
  const TOAST_SERVER = 'Something went wrong on the server. Try again.';
  const TOAST_STOPPED = "This lecture can't be shown. Open it from your lectures.";
  // Moderation (design.md §8 Live: questions, §10)
  const TOAST_ANSWERED = 'Marked answered';
  const TOAST_HIDDEN = 'Question hidden';
  const TOAST_EXPIRED = 'Your page expired. Reload and try again.';
  const TOAST_MODERATE_FAILED = "That didn't go through. Try again.";
  const MODERATE_ACTIONS = { answer: 'Mark answered', hide: 'Hide' };

  const pollMs = parseInt(document.body.getAttribute('data-poll-ms'), 10);
  const lectureId = parseInt(document.body.getAttribute('data-lecture-id'), 10);
  let connectionLost = false;
  let firstRender = true;

  function pad(n) {
    return String(n).padStart(2, '0');
  }

  // srText: what screen readers hear; it changes only when the connection state changes (§7.9).
  function setStatus(text, lost, srText) {
    const visual = document.getElementById('pc-status-text');
    const sr = document.getElementById('pc-status-sr');
    const status = document.getElementById('pc-status');
    if (visual !== null) {
      visual.textContent = text;
    }
    if (status !== null) {
      status.classList.toggle('pc-status-lost', lost);
    }
    // Screen readers hear only connection changes, never each timestamp (§7.9).
    if (sr !== null) {
      const message = srText || (lost ? STATUS_LOST : STATUS_OK_SR);
      if (sr.textContent !== message) {
        sr.textContent = message;
      }
    }
  }

  function countsText(b, total) {
    if (total === 0) {
      return '0 votes';   // the line keeps its height, so rows never jump (UI-4-6)
    }
    return b.understood + ' got it, ' + b.confused + ' confused, ' + b.lost + ' lost (' +
      total + (total === 1 ? ' vote)' : ' votes)');
  }

  function renderTopic(topic) {
    const row = document.querySelector('.pc-topic-row[data-topic-id="' + topic.topic_id + '"]');
    if (row === null) {
      return;
    }
    const band = Object.prototype.hasOwnProperty.call(BAND_LABELS, topic.band) ? topic.band : 'none';
    const label = BAND_LABELS[band];
    const hasScore = typeof topic.score === 'number';
    const name = row.querySelector('.pc-topic-name').textContent;

    row.setAttribute('data-band', band);
    row.setAttribute('aria-label', hasScore
      ? name + ', score ' + topic.score + ', ' + label.toLowerCase()
      : name + ', ' + label.toLowerCase());

    row.querySelector('.pc-topic-score').textContent = hasScore ? String(topic.score) : '–';
    row.querySelector('.pc-band-word').textContent = label;

    const progress = row.querySelector('.pc-topic-bar');
    const bar = progress.querySelector('.progress-bar');
    // A topic with no votes is a full-width graphite bar labelled "No votes yet" (FR-5.3 AC1).
    bar.style.width = (hasScore ? topic.score : 100) + '%';
    if (hasScore) {
      progress.setAttribute('aria-valuenow', String(topic.score));
      progress.setAttribute('aria-valuetext', topic.score + ', ' + label);
    } else {
      progress.removeAttribute('aria-valuenow');   // FR-5.3 AC4
      progress.setAttribute('aria-valuetext', label);
    }

    const total = topic.total_votes;
    const parts = row.querySelectorAll('.pc-breakdown > .progress');
    LEVELS.forEach(function (level, i) {
      const share = total > 0 ? (100 * topic.breakdown[level] / total) : 0;
      if (parts[i]) {
        parts[i].style.width = share + '%';
      }
    });
    row.querySelector('.pc-counts').textContent = countsText(topic.breakdown, total);
  }

  // ----- Question queue (FR-6.1; design.md §7.7, §9.2, §9.3) -----
  const qList = document.getElementById('pc-question-list');
  const qLoading = document.getElementById('pc-questions-loading');
  const qEmpty = document.getElementById('pc-questions-empty');
  const qCount = document.getElementById('pc-question-count');
  const qHeading = document.getElementById('questions-heading');
  const qItems = {};   // question_id -> <li>
  // Questions moderated here: kept out of the open list even if a poll that started before
  // the moderation still lists them; dropped once the server stops listing them.
  const moderated = {};
  const aWrap = document.getElementById('pc-answered-wrap');
  const aList = document.getElementById('pc-answered-list');
  const aCount = document.getElementById('pc-answered-count');
  let answeredKey = '';
  // When this page last answered or hid a question: a poll that started before that
  // carries an old Answered list, which must not undo the change (CODE-5-2).
  let moderatedAt = 0;
  let pointerInList = false;

  if (qList !== null) {
    qList.addEventListener('mouseenter', function () { pointerInList = true; });
    qList.addEventListener('mouseleave', function () { pointerInList = false; });
  }

  // "▲ 7" on screen; "7 upvotes" for screen readers (an aria-label on a span is not reliable).
  // student.js has the same function (page scripts cannot share code, CODE-7-4).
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

  function makeQuestion(id) {
    const li = document.createElement('li');
    li.className = 'list-group-item px-0 pc-live-question';
    li.setAttribute('data-question-id', String(id));

    const votes = document.createElement('span');
    votes.className = 'pc-live-question-votes pc-num';

    const body = document.createElement('div');
    const text = document.createElement('p');
    text.dir = 'auto';   // Urdu questions read right to left, isolated per item (QA-5-2, SEC-5-1)
    text.className = 'pc-question-text mb-1';
    text.id = 'pc-q-' + id;
    body.appendChild(text);

    // §7.7: Mark answered (outline) and Hide (danger link). The question text describes each
    // button, so a screen reader hears which question it acts on.
    const actions = document.createElement('div');
    actions.className = 'd-flex flex-wrap gap-2 pc-moderate';
    Object.keys(MODERATE_ACTIONS).forEach(function (action) {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = action === 'answer' ? 'btn btn-sm btn-outline-primary' : 'btn btn-sm btn-link text-danger';
      button.setAttribute('data-action', action);
      button.setAttribute('aria-describedby', text.id);
      button.textContent = MODERATE_ACTIONS[action];
      actions.appendChild(button);
    });
    body.appendChild(actions);

    li.appendChild(votes);
    li.appendChild(body);
    return li;
  }

  function fillQuestion(li, q) {
    setUpvoteCount(li.querySelector('.pc-live-question-votes'), q.upvotes);
    li.querySelector('.pc-question-text').textContent = q.question_text;   // SEC-6: text only
  }

  function renderQuestions(questions) {
    if (qList === null) {
      return;
    }
    const active = document.activeElement;
    const focusInList = active !== null && qList.contains(active);
    // §9.3: while the pointer is over the list or focus is in it, only update in place;
    // new, gone and re-ordered items wait for the next poll after that.
    const frozen = pointerInList || focusInList;
    const seen = {};

    const listed = {};
    questions.forEach(function (q) { listed[q.question_id] = true; });
    Object.keys(moderated).forEach(function (id) {
      if (!listed[id]) {
        delete moderated[id];   // the server has caught up
      }
    });
    questions = questions.filter(function (q) { return !moderated[q.question_id]; });

    questions.forEach(function (q, index) {
      const id = q.question_id;
      seen[id] = true;
      let li = qItems[id];
      if (li) {
        fillQuestion(li, q);
      } else if (!frozen) {
        li = makeQuestion(id);
        qItems[id] = li;
        fillQuestion(li, q);
      }
      if (!frozen && qList.children[index] !== li) {
        qList.insertBefore(li, qList.children[index] || null);
      }
    });

    if (!frozen) {
      Object.keys(qItems).forEach(function (id) {
        if (!seen[id]) {
          qItems[id].remove();
          delete qItems[id];
        }
      });
    }
    // §9.2 needs no restore here: while focus is in the list it is frozen, so nothing focused
    // is ever removed by a poll (removeQuestion() handles a moderated item).

    if (qLoading !== null) {
      qLoading.hidden = true;
    }
    if (qEmpty !== null) {
      qEmpty.hidden = qList.children.length > 0;
    }
    if (qCount !== null) {
      qCount.textContent = '(' + questions.length + ')';
    }
  }

  // One "Answered (n)" item: the count, then the text. No controls (FR-6.2 AC2).
  function makeAnswered(id, upvotes, questionText) {
    const li = document.createElement('li');
    li.className = 'list-group-item px-0 pc-live-question';
    li.setAttribute('data-question-id', String(id));
    const votes = document.createElement('span');
    votes.className = 'pc-live-question-votes pc-num';
    setUpvoteCount(votes, upvotes);
    const text = document.createElement('p');
    text.dir = 'auto';
    text.className = 'pc-question-text mb-0';
    text.textContent = questionText;   // SEC-6: text only
    li.appendChild(votes);
    li.appendChild(text);
    return li;
  }

  // "Answered (n)" (FR-6.2 AC2): rebuilt only when its content changes.
  function renderAnswered(answered, started) {
    if (aList === null || started < moderatedAt) {
      return;
    }
    const key = answered.map(function (q) { return q.question_id + ':' + q.upvotes; }).join(',');
    if (key !== answeredKey) {
      answeredKey = key;
      while (aList.firstChild) {
        aList.removeChild(aList.firstChild);
      }
      answered.forEach(function (q) {
        aList.appendChild(makeAnswered(q.question_id, q.upvotes, q.question_text));
      });
    }
    if (aCount !== null) {
      aCount.textContent = String(answered.length);
    }
    if (aWrap !== null) {
      aWrap.hidden = answered.length === 0;
    }
  }

  // Puts a just-answered question at the top of "Answered (n)" without waiting for a poll.
  function addAnswered(openItem) {
    const id = openItem.getAttribute('data-question-id');
    // Already listed (answered in another tab, QA-5-4): nothing to add.
    if (aList === null || aList.querySelector('li[data-question-id="' + id + '"]') !== null) {
      return;
    }
    const upvotes = parseInt(openItem.querySelector('.pc-live-question-votes').getAttribute('data-count'), 10) || 0;
    aList.insertBefore(makeAnswered(id, upvotes, openItem.querySelector('.pc-question-text').textContent), aList.firstChild);
    answeredKey = '';   // the next poll rebuilds the list in the server's order
    if (aCount !== null) {
      aCount.textContent = String(aList.children.length);
    }
    if (aWrap !== null) {
      aWrap.hidden = false;
    }
  }

  // Takes a question out of the open list at once, after a moderation that succeeded.
  function removeQuestion(id) {
    const li = qItems[id];
    if (!li) {
      return;
    }
    const hadFocus = li.contains(document.activeElement);
    li.remove();
    delete qItems[id];
    moderated[id] = true;
    if (hadFocus && qHeading !== null) {
      qHeading.focus();   // §9.2
    }
    const left = qList.children.length;
    if (qEmpty !== null) {
      qEmpty.hidden = left > 0;
    }
    if (qCount !== null) {
      qCount.textContent = '(' + left + ')';
    }
  }

  // §7.7: while a request is pending the item fades and its buttons are aria-disabled
  // (not disabled, so the focused button keeps focus, UI-4-3).
  function setModerating(li, on) {
    li.classList.toggle('pc-pending', on);
    li.setAttribute('aria-busy', on ? 'true' : 'false');
    Array.prototype.forEach.call(li.querySelectorAll('button[data-action]'), function (b) {
      if (on) {
        b.setAttribute('aria-disabled', 'true');
      } else {
        b.removeAttribute('aria-disabled');
      }
    });
  }

  async function moderate(button) {
    const li = button.closest('.pc-live-question');
    const id = li ? parseInt(li.getAttribute('data-question-id'), 10) : NaN;
    const action = button.getAttribute('data-action');
    if (isNaN(id) || li.classList.contains('pc-pending') || !Object.prototype.hasOwnProperty.call(MODERATE_ACTIONS, action)) {
      return;
    }
    setModerating(li, true);
    try {
      const data = await apiRequest('moderate_question.php', {
        method: 'POST',
        body: { question_id: id, action: action }
      });
      // FR-6.2 AC4: if it was already moderated (another tab), the status says how.
      moderatedAt = Date.now();
      if (data.status === 'answered') {
        addAnswered(li);   // shown at once; the next poll brings the server's order
      }
      removeQuestion(id);
      showToast(data.status === 'hidden' ? TOAST_HIDDEN : TOAST_ANSWERED, 'success');
    } catch (err) {
      setModerating(li, false);
      if (err.code === 'UNAUTHENTICATED') {
        return;   // api.js is already redirecting to login
      }
      if (err.code === 'NOT_FOUND') {
        removeQuestion(id);   // it no longer exists
        return;
      }
      if (err.code === 'NETWORK' && connectionLost) {
        return;   // the poll's "Connection lost" toast is already showing (QA-5-5)
      }
      showToast(err.code === 'CSRF_INVALID' ? TOAST_EXPIRED
        : err.code === 'NETWORK' ? TOAST_LOST : TOAST_MODERATE_FAILED, 'danger');
    }
  }

  if (qList !== null) {
    qList.addEventListener('click', function (event) {
      const button = event.target.closest('button[data-action]');
      if (button !== null) {
        moderate(button);
      }
    });
  }

  // started: when this poll's request was sent (Date.now()).
  function render(data, started) {
    const topics = Array.isArray(data.topics) ? data.topics : [];
    topics.forEach(renderTopic);
    renderQuestions(Array.isArray(data.questions) ? data.questions : []);
    renderAnswered(Array.isArray(data.answered) ? data.answered : [], started);

    const voters = document.getElementById('pc-voters-count');
    if (voters !== null) {
      voters.textContent = String(data.active_voters);
    }
    const empty = document.getElementById('pc-empty-note');
    if (empty !== null) {
      empty.hidden = topics.some(function (t) { return t.total_votes > 0; });
    }

    // Nothing animates on page load (§4.5): transitions switch on after the first render.
    if (firstRender) {
      firstRender = false;
      window.requestAnimationFrame(function () {
        window.requestAnimationFrame(function () {
          document.documentElement.classList.add('pc-map-ready');
        });
      });
    }
  }

  // FR-5.1 AC4: polling stops; rows stop breathing and the join panel stops inviting (UI-4-9).
  function showEnded() {
    document.documentElement.classList.add('pc-lecture-ended');
    const note = document.getElementById('pc-ended');
    if (note !== null) {
      note.hidden = false;
    }
    // The whole grid cell goes, so the questions panel moves up beside the map (UI-7-5).
    const panel = document.querySelector('.pc-live-join');
    if (panel !== null) {
      panel.hidden = true;
    }
    const endButton = document.getElementById('pc-end-open');
    if (endButton !== null) {
      endButton.hidden = true;   // already ended (for example in another tab)
    }
    setStatus(STATUS_ENDED, false, STATUS_ENDED);
  }

  async function poll() {
    const started = Date.now();
    let again = true;
    try {
      const data = await apiRequest('get_live_stats.php?lecture_id=' + encodeURIComponent(lectureId));
      render(data, started);
      const now = new Date();
      setStatus('Updated ' + pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds()), false);
      if (connectionLost) {
        connectionLost = false;
        showToast(TOAST_BACK, 'success');
      }
      if (data.lecture && data.lecture.status === 'ended') {
        again = false;   // FR-5.1 AC4
        showEnded();
      }
    } catch (err) {
      if (!err.code) {
        console.error(err);   // a rendering bug, not the network: keep it visible (CODE-7-7)
      }
      if (err.code === 'UNAUTHENTICATED') {
        return;          // api.js is already redirecting to login (FR-5.1 AC2)
      }
      if (err.code === 'FORBIDDEN' || err.code === 'NOT_FOUND' || err.code === 'INVALID_INPUT') {
        again = false;   // retrying cannot help
        setStatus(STATUS_STOPPED, true, STATUS_STOPPED);
        showToast(TOAST_STOPPED, 'danger');
      } else {
        // NETWORK or SERVER_ERROR: keep polling; one toast per outage (FR-5.1 AC3)
        setStatus(STATUS_LOST, true);
        if (!connectionLost) {
          connectionLost = true;
          showToast(err.code === 'SERVER_ERROR' ? TOAST_SERVER : TOAST_LOST, 'danger');
        }
      }
    }
    if (again) {
      // Start-to-start spacing, so the interval does not grow by the request time.
      window.setTimeout(poll, Math.max(0, pollMs - (Date.now() - started)));
    }
  }

  // §7.11: the End modal opens with focus on Keep running (dashboard.js has the same handler).
  const endModal = document.getElementById('pc-end-modal');
  if (endModal !== null) {
    endModal.addEventListener('shown.bs.modal', function () {
      const keep = endModal.querySelector('[data-pc-modal-focus]');
      if (keep !== null) {
        keep.focus();
      }
    });
  }

  renderQr();
  setUpJoinToggle();
  if (!isNaN(pollMs) && !isNaN(lectureId) && document.querySelector('.pc-topic-row') !== null) {
    poll();
  }
}());
