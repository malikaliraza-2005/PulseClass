/* PulseClass live page (design.md §6.3).
 * Phase 3: the QR code of the join URL (FR-1.6 AC3) and the Hide join info toggle.
 * Phase 4 adds the 3 s poll and the Confusion Map rendering.
 */
(function () {
  'use strict';

  const QR_SIZE = 192;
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
    try {
      new window.QRCode(box, {
        text: url,
        width: QR_SIZE,
        height: QR_SIZE,
        colorDark: '#1B2433',
        colorLight: '#FFFFFF',
        correctLevel: window.QRCode.CorrectLevel.M
      });
    } catch (err) {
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

  renderQr();
  setUpJoinToggle();
}());
