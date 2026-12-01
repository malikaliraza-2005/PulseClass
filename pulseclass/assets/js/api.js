/*
 * PulseClass front-end core (docs/api.md §4).
 * Defines the only two globals: apiRequest() and showToast(). ES2017.
 */
(function () {
  'use strict';

  const TOAST_CONTAINER_ID = 'pc-toasts';
  const TOAST_LIMIT = 3;
  const TOAST_DELAY_MS = 4000;
  const TOAST_ERROR_DELAY_MS = 6000;
  const TOAST_VARIANTS = ['primary', 'secondary', 'success', 'danger', 'warning', 'info'];
  const TOAST_ERROR_VARIANTS = ['danger', 'warning'];
  const TOAST_HIDING_ATTR = 'data-pc-hiding';
  const LOGIN_PATH = '../instructor/login.php';
  const REQUEST_TIMEOUT_MS = 10000;

  function apiBase() {
    return document.body.dataset.apiBase || '';
  }

  function makeError(code, message, status) {
    const err = new Error(message || code);
    err.code = code;
    err.status = status;
    return err;
  }

  function csrfToken() {
    const tag = document.querySelector('meta[name="csrf-token"]');
    return tag ? tag.getAttribute('content') : null;
  }

  function isObject(value) {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
  }

  /**
   * Calls a JSON endpoint under the API base.
   * Resolves with the envelope's data; rejects with an Error carrying .code and .status.
   */
  async function apiRequest(path, { method = 'GET', body = null } = {}) {
    const base = apiBase();
    const verb = String(method).toUpperCase();
    const init = {
      method: verb,
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin',
      cache: 'no-store'
    };

    if (verb === 'POST') {
      init.headers['Content-Type'] = 'application/json';
      const token = csrfToken();
      if (token) {
        init.headers['X-CSRF-Token'] = token;
      }
      init.body = JSON.stringify(body === null ? {} : body);
    }

    // A stalled request must not freeze a poll loop: abort it after REQUEST_TIMEOUT_MS
    const controller = typeof AbortController === 'function' ? new AbortController() : null;
    if (controller) {
      init.signal = controller.signal;
    }
    const timer = controller ? setTimeout(function () { controller.abort(); }, REQUEST_TIMEOUT_MS) : null;
    const timedOut = function () { return controller !== null && controller.signal.aborted; };

    let response;
    let envelope = null;
    try {
      try {
        response = await fetch(base + path, init);
      } catch (e) {
        throw makeError('NETWORK', 'The request could not reach the server.', 0);
      }
      try {
        envelope = await response.json();
      } catch (e) {
        if (timedOut()) {
          throw makeError('NETWORK', 'The request could not reach the server.', 0);
        }
        envelope = null;
      }
    } finally {
      clearTimeout(timer);
    }

    let error;
    if (isObject(envelope) && envelope.status === 'success' && response.ok) {
      return envelope.data;
    } else if (isObject(envelope) && envelope.status === 'error' && typeof envelope.code === 'string') {
      error = makeError(envelope.code, typeof envelope.message === 'string' ? envelope.message : '', response.status);
    } else {
      error = makeError('SERVER_ERROR', 'The server sent an invalid response.', response.status);
    }

    if (response.status === 401) {
      window.location.href = base + LOGIN_PATH;
    }
    throw error;
  }

  // Disposes and removes a toast. Called only from hidden.bs.toast, after Bootstrap's transition
  // callbacks have run, so no queued callback can touch a disposed instance.
  function removeToast(toast) {
    const instance = window.bootstrap.Toast.getInstance(toast);
    if (instance) {
      instance.dispose();
    }
    toast.remove();
  }

  // Evicts a toast by hiding it (the fade finishes, then hidden.bs.toast removes it).
  // Never dispose() mid-transition: Bootstrap's queued callback would then hit a null element.
  function evictToast(toast) {
    toast.setAttribute(TOAST_HIDING_ATTR, '');
    const instance = window.bootstrap.Toast.getInstance(toast);
    if (instance && toast.classList.contains('show')) {
      instance.hide();
    } else {
      removeToast(toast);
    }
  }

  /** Shows a Bootstrap toast in the single aria-live container, built with createElement and textContent only. */
  // link (optional): { href, text } adds one link after the message, e.g. "Rejoin" (design.md §8).
  function showToast(message, variant = 'secondary', link = null) {
    const container = document.getElementById(TOAST_CONTAINER_ID);
    if (!container || !window.bootstrap) {
      return;
    }
    const tone = TOAST_VARIANTS.indexOf(variant) === -1 ? 'secondary' : variant;

    // At most TOAST_LIMIT toasts: hide the oldest ones that are not already on their way out
    const current = Array.prototype.filter.call(container.children, function (el) {
      return !el.hasAttribute(TOAST_HIDING_ATTR);
    });
    while (current.length >= TOAST_LIMIT) {
      evictToast(current.shift());
    }

    const toast = document.createElement('div');
    toast.className = 'toast border-' + tone;
    toast.setAttribute('aria-atomic', 'true');

    const row = document.createElement('div');
    row.className = 'd-flex align-items-center';

    const text = document.createElement('div');
    text.className = 'toast-body';
    text.textContent = String(message);
    if (link !== null && typeof link === 'object' && typeof link.href === 'string' && typeof link.text === 'string') {
      const anchor = document.createElement('a');
      anchor.href = link.href;
      anchor.textContent = link.text;
      anchor.className = 'ms-2 fw-semibold';
      text.appendChild(anchor);
    }

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close pc-toast-close ms-auto flex-shrink-0';
    close.setAttribute('data-bs-dismiss', 'toast');
    close.setAttribute('aria-label', 'Close');

    row.appendChild(text);
    row.appendChild(close);
    toast.appendChild(row);
    container.appendChild(toast);

    // Autohide and the close button also start here, so mark the toast as leaving
    toast.addEventListener('hide.bs.toast', function () {
      toast.setAttribute(TOAST_HIDING_ATTR, '');
    });
    toast.addEventListener('hidden.bs.toast', function () {
      removeToast(toast);
    }, { once: true });

    const delay = TOAST_ERROR_VARIANTS.indexOf(tone) === -1 ? TOAST_DELAY_MS : TOAST_ERROR_DELAY_MS;
    window.bootstrap.Toast.getOrCreateInstance(toast, { autohide: true, delay: delay }).show();
  }

  window.apiRequest = apiRequest;
  window.showToast = showToast;
}());
