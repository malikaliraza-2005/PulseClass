/* PulseClass live page (design.md §6.3).
 * - The QR code of the join URL (FR-1.6 AC3) and the Hide join info toggle.
 * - The Confusion Map: polls get_live_stats (FR-5.1) with a setTimeout chain every
 *   data-poll-ms (2.5 s, Phase 4 D1) and renders what PHP computed: score, band,
 *   bar, breakdown strip and counts (FR-5.2, FR-5.3), voters (FR-5.4) and the status line.
 *   JS never computes a score or a band.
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

  function render(data) {
    const topics = Array.isArray(data.topics) ? data.topics : [];
    topics.forEach(renderTopic);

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
    const panel = document.querySelector('.pc-join-panel');
    if (panel !== null) {
      panel.hidden = true;
    }
    setStatus(STATUS_ENDED, false, STATUS_ENDED);
  }

  async function poll() {
    const started = Date.now();
    let again = true;
    try {
      const data = await apiRequest('get_live_stats.php?lecture_id=' + encodeURIComponent(lectureId));
      render(data);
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

  renderQr();
  setUpJoinToggle();
  if (!isNaN(pollMs) && !isNaN(lectureId) && document.querySelector('.pc-topic-row') !== null) {
    poll();
  }
}());
