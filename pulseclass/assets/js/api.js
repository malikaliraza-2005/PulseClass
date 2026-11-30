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
  const LOGIN_PATH = '../instructor/login.php';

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

    let response;
    try {
      response = await fetch(base + path, init);
    } catch (e) {
      throw makeError('NETWORK', 'The request could not reach the server.', 0);
    }

    let envelope = null;
    try {
      envelope = await response.json();
    } catch (e) {
      envelope = null;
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

  function removeToast(toast) {
    const instance = window.bootstrap.Toast.getInstance(toast);
    if (instance) {
      instance.dispose();
    }
    toast.remove();
  }

  /** Shows a Bootstrap toast in the single aria-live container, built with createElement and textContent only. */
  function showToast(message, variant = 'secondary') {
    const container = document.getElementById(TOAST_CONTAINER_ID);
    if (!container || !window.bootstrap) {
      return;
    }
    const tone = TOAST_VARIANTS.indexOf(variant) === -1 ? 'secondary' : variant;

    // At most TOAST_LIMIT toasts: drop the oldest
    while (container.children.length >= TOAST_LIMIT) {
      removeToast(container.firstElementChild);
    }

    const toast = document.createElement('div');
    toast.className = 'toast border-' + tone;
    toast.setAttribute('aria-atomic', 'true');

    const row = document.createElement('div');
    row.className = 'd-flex align-items-center';

    const text = document.createElement('div');
    text.className = 'toast-body';
    text.textContent = String(message);

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close pc-toast-close ms-auto flex-shrink-0';
    close.setAttribute('data-bs-dismiss', 'toast');
    close.setAttribute('aria-label', 'Close');

    row.appendChild(text);
    row.appendChild(close);
    toast.appendChild(row);
    container.appendChild(toast);

    toast.addEventListener('hidden.bs.toast', function () {
      removeToast(toast);
    });

    const delay = TOAST_ERROR_VARIANTS.indexOf(tone) === -1 ? TOAST_DELAY_MS : TOAST_ERROR_DELAY_MS;
    window.bootstrap.Toast.getOrCreateInstance(toast, { autohide: true, delay: delay }).show();
  }

  window.apiRequest = apiRequest;
  window.showToast = showToast;
}());
