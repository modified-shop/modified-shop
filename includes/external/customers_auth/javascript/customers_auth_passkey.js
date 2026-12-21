/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// Passkey login, registration and confirmation (WebAuthn). Vanilla JS, no jQuery.
// Elements: data-ca-passkey="login|register|confirm|repair", data-ca-endpoint, data-ca-token,
// data-ca-name (id of the name field, register), data-ca-return (target after a confirmation), data-ca-error (fallback text),
// data-ca-message (text for errors), data-ca-unsupported (shown without WebAuthn),
// data-ca-with-passkey (shown together with the buttons, e.g. an "or" between two ways).
// repair (login_admin.php): no session on that page, so without data-ca-token the token is asked for first;
// with e-mail and password filled in, the confirmed passkey sends the form of the page, otherwise the
// success text data-ca-success tells the admin to fill them in.
// The elements are buttons or links (role="button"). Without WebAuthn support they stay hidden.
(function () {
  'use strict';

  // the login page and the login box may both load the script; one run binds every button of the page
  if (window.customersAuthPasskey) {
    return;
  }
  window.customersAuthPasskey = true;

  var CONDITIONAL_RESTART = 100000; // the server challenge lives 120 seconds
  var CONDITIONAL_RETRIES = 3;
  var state = {controller: null, timer: null, busy: false, leaving: false, loginButton: null, failures: 0, refused: false, expired: false};

  function supported() {
    return !!(window.PublicKeyCredential && navigator.credentials
      && typeof navigator.credentials.create === 'function'
      && typeof navigator.credentials.get === 'function');
  }

  function show(element, visible) {
    if (visible) {
      element.removeAttribute('hidden');
      element.style.display = '';
    } else {
      element.setAttribute('hidden', 'hidden');
      element.style.display = 'none';
    }
  }

  function b64uToBuffer(text) {
    var base64 = String(text).replace(/-/g, '+').replace(/_/g, '/');
    while (base64.length % 4) {
      base64 += '=';
    }
    var binary = window.atob(base64);
    var bytes = new Uint8Array(binary.length);
    for (var i = 0; i < binary.length; i++) {
      bytes[i] = binary.charCodeAt(i);
    }
    return bytes.buffer;
  }

  function bufferToB64u(buffer) {
    var bytes = new Uint8Array(buffer);
    var binary = '';
    for (var i = 0; i < bytes.length; i++) {
      binary += String.fromCharCode(bytes[i]);
    }
    return window.btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }

  function descriptors(list) {
    var result = [];
    for (var i = 0; i < list.length; i++) {
      var item = {};
      for (var key in list[i]) {
        if (Object.prototype.hasOwnProperty.call(list[i], key)) {
          item[key] = list[i][key];
        }
      }
      item.id = b64uToBuffer(list[i].id);
      result.push(item);
    }
    return result;
  }

  // options of the server in the JSON form of WebAuthn level 3
  function unwrap(options) {
    return (options && options.publicKey) ? options.publicKey : options;
  }

  function creationOptions(json) {
    json = unwrap(json);
    if (typeof PublicKeyCredential.parseCreationOptionsFromJSON === 'function') {
      return PublicKeyCredential.parseCreationOptionsFromJSON(json);
    }
    var options = {};
    for (var key in json) {
      if (Object.prototype.hasOwnProperty.call(json, key)) {
        options[key] = json[key];
      }
    }
    options.challenge = b64uToBuffer(json.challenge);
    options.user = {id: b64uToBuffer(json.user.id), name: json.user.name, displayName: json.user.displayName};
    if (json.excludeCredentials) {
      options.excludeCredentials = descriptors(json.excludeCredentials);
    }
    return options;
  }

  function requestOptions(json) {
    json = unwrap(json);
    if (typeof PublicKeyCredential.parseRequestOptionsFromJSON === 'function') {
      return PublicKeyCredential.parseRequestOptionsFromJSON(json);
    }
    var options = {};
    for (var key in json) {
      if (Object.prototype.hasOwnProperty.call(json, key)) {
        options[key] = json[key];
      }
    }
    options.challenge = b64uToBuffer(json.challenge);
    if (json.allowCredentials) {
      options.allowCredentials = descriptors(json.allowCredentials);
    }
    return options;
  }

  // the shape the server expects, Base64url for all binary values
  function serialize(credential) {
    var response = credential.response;
    var data = {
      id: credential.id,
      rawId: bufferToB64u(credential.rawId),
      type: credential.type,
      response: {clientDataJSON: bufferToB64u(response.clientDataJSON)}
    };
    if (response.attestationObject) {
      data.response.attestationObject = bufferToB64u(response.attestationObject);
      data.response.transports = (typeof response.getTransports === 'function') ? response.getTransports() : [];
    } else {
      data.response.authenticatorData = bufferToB64u(response.authenticatorData);
      data.response.signature = bufferToB64u(response.signature);
      data.response.userHandle = response.userHandle ? bufferToB64u(response.userHandle) : null;
    }
    return data;
  }

  function withAction(url, action) {
    var hash = url.indexOf('#');
    if (hash >= 0) {
      url = url.substring(0, hash);
    }
    return url + (url.indexOf('?') >= 0 ? '&' : '?') + 'action=' + encodeURIComponent(action);
  }

  function post(url, action, fields) {
    var body = new URLSearchParams();
    body.append('action', action);
    for (var key in fields) {
      if (Object.prototype.hasOwnProperty.call(fields, key)) {
        body.append(key, fields[key]);
      }
    }
    return window.fetch(withAction(url, action), {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'Accept': 'application/json'
      },
      body: body.toString()
    }).then(function (response) {
      return response.json().catch(function () {
        return {success: false};
      }).then(function (data) {
        // 403: this session cannot sign in here, e.g. it signed in meanwhile in another tab
        if (response.status === 403) {
          // a proxy may answer with any body
          if (!data || typeof data !== 'object') {
            data = {success: false};
          }
          data.caRefused = true;
        }
        return data;
      });
    });
  }

  function messageBox(button) {
    var node = button;
    while (node && node !== document) {
      node = node.parentNode;
      if (node && node.querySelector) {
        var found = node.querySelector('[data-ca-message]');
        if (found) {
          return found;
        }
      }
    }
    return null;
  }

  function showMessage(button, text) {
    var box = messageBox(button);
    if (box) {
      box.textContent = text || '';
    }
  }

  function failure(button, error, conditional) {
    if (error && window.console && typeof window.console.warn === 'function') {
      window.console.warn('customers_auth passkey:', error.name, error.message);
    }
    // the own abort and a refused autofill need no text; after a click the browser gives no reason, so the text always shows
    if (error && (error.name === 'AbortError' || (conditional && error.name === 'NotAllowedError'))) {
      return;
    }
    var text = (error && error.caMessage) ? error.caMessage : (button.getAttribute('data-ca-error') || '');
    showMessage(button, text);
  }

  function serverError(data) {
    var error = new Error('server');
    error.caMessage = (data && typeof data.message === 'string') ? data.message : '';
    error.caRefused = !!(data && data.caRefused);
    return error;
  }

  function proceed(data) {
    state.leaving = true;
    if (!data.next) {
      window.location.reload();
      return;
    }
    if (data.post) {
      var form = document.createElement('form');
      form.method = 'post';
      form.action = data.next;
      var field = document.createElement('input');
      field.type = 'hidden';
      field.name = 'ca_token';
      field.value = data.token || '';
      form.appendChild(field);
      document.body.appendChild(form);
      form.submit();
      return;
    }
    window.location.href = data.next;
  }

  // one run: options, browser dialog, verification, next page
  function run(button, conditional, signal) {
    var mode = button.getAttribute('data-ca-passkey');
    var endpoint = button.getAttribute('data-ca-endpoint') || '';
    var token = button.getAttribute('data-ca-token') || '';
    var name = '';

    if (mode === 'register') {
      var field = document.getElementById(button.getAttribute('data-ca-name') || '');
      name = field ? String(field.value).replace(/^\s+|\s+$/g, '') : '';
    }

    var tokenPromise = Promise.resolve(token);
    if (!token && mode === 'repair') {
      tokenPromise = post(endpoint, 'passkey_token', {mode: mode}).then(function (data) {
        if (!data || data.success !== true || typeof data.token !== 'string' || data.token === '') {
          throw serverError(data);
        }
        token = data.token;
        return token;
      });
    }

    return tokenPromise.then(function () {
      return post(endpoint, 'passkey_options', {ca_token: token, mode: mode});
    }).then(function (data) {
      if (!data || data.success !== true) {
        throw serverError(data);
      }
      var json = data.options ? data.options : data;
      var credentialPromise;

      if (mode === 'register') {
        credentialPromise = navigator.credentials.create({publicKey: creationOptions(json)});
      } else {
        var request = {publicKey: requestOptions(json)};
        if (conditional) {
          request.mediation = 'conditional';
          request.signal = signal;
        }
        credentialPromise = navigator.credentials.get(request);
      }
      return credentialPromise;
    }).then(function (credential) {
      if (!credential) {
        throw new Error('empty');
      }
      var fields = {ca_token: token, mode: mode, credential: JSON.stringify(serialize(credential))};
      if (mode === 'register') {
        fields.name = name;
      }
      if (button.getAttribute('data-ca-return')) {
        fields['return'] = button.getAttribute('data-ca-return');
      }
      return post(endpoint, 'passkey_verify', fields);
    }).then(function (data) {
      if (!data || data.success !== true) {
        throw serverError(data);
      }
      if (mode === 'repair') {
        showMessage(button, button.getAttribute('data-ca-success') || '');
        var form = button.form;
        if (form && form.elements.email_address && form.elements.password
          && form.elements.email_address.value !== '' && form.elements.password.value !== '') {
          state.leaving = true;
          form.submit();
        }
        return;
      }
      proceed(data);
    });
  }

  function stopConditional() {
    if (state.timer) {
      window.clearTimeout(state.timer);
      state.timer = null;
    }
    if (state.controller) {
      state.controller.abort();
      state.controller = null;
    }
  }

  // autofill of the email field offers the passkeys, no address needed
  function startConditional() {
    var input = document.querySelector('input[autocomplete*="webauthn"]');
    var button = state.loginButton;
    if (!input || !button || state.leaving || state.refused || typeof window.AbortController !== 'function'
      || typeof PublicKeyCredential.isConditionalMediationAvailable !== 'function') {
      return;
    }

    state.expired = false;
    stopConditional();
    PublicKeyCredential.isConditionalMediationAvailable().then(function (available) {
      if (!available || state.busy || state.leaving) {
        return;
      }
      var controller = new AbortController();
      state.controller = controller;
      state.timer = window.setTimeout(function () {
        state.timer = null;
        // a hidden tab asks for a new challenge only when it shows again
        if (document.hidden) {
          state.expired = true;
          return;
        }
        startConditional();
      }, CONDITIONAL_RESTART);

      run(button, true, controller.signal).catch(function (error) {
        var aborted = (state.controller !== controller);
        if (aborted || state.leaving) {
          return;
        }
        // the answer stays the same until the page loads again; the customer did nothing, so no text
        if (error && error.caRefused) {
          state.refused = true;
          return;
        }
        failure(button, error, true);
        // another request took over, e.g. of a password manager; a new one would only compete with it
        if (error && error.name === 'AbortError') {
          return;
        }
        // no endless loop when the server keeps refusing
        state.failures++;
        if (state.failures < CONDITIONAL_RETRIES) {
          startConditional();
        }
      });
    }).catch(function () {});
  }

  function onClick(event) {
    event.preventDefault();
    var button = event.currentTarget;
    if (state.busy) {
      return;
    }

    state.busy = true;
    button.disabled = true;
    button.setAttribute('aria-disabled', 'true'); // a link has no disabled state
    showMessage(button, '');
    stopConditional();

    var promise;
    try {
      promise = run(button, false, null);
    } catch (error) {
      promise = Promise.reject(error);
    }

    promise.catch(function (error) {
      failure(button, error);
    }).then(function () {
      state.busy = false;
      button.disabled = false;
      button.removeAttribute('aria-disabled');
      if (!state.leaving && state.failures < CONDITIONAL_RETRIES) {
        startConditional();
      }
    });
  }

  function init() {
    var buttons = document.querySelectorAll('[data-ca-passkey]');
    var unsupported = document.querySelectorAll('[data-ca-unsupported]');
    var companions = document.querySelectorAll('[data-ca-with-passkey]');
    var i;

    if (!supported() || typeof window.fetch !== 'function' || typeof window.URLSearchParams !== 'function') {
      for (i = 0; i < buttons.length; i++) {
        show(buttons[i], false);
      }
      for (i = 0; i < unsupported.length; i++) {
        show(unsupported[i], true);
      }
      return;
    }

    for (i = 0; i < buttons.length; i++) {
      show(buttons[i], true);
      buttons[i].addEventListener('click', onClick);
      if (buttons[i].getAttribute('data-ca-passkey') === 'login' && !state.loginButton) {
        state.loginButton = buttons[i];
      }
    }
    // the autofill reports to the button in the form of its field, not to one of the login box
    var field = document.querySelector('input[autocomplete*="webauthn"]');
    var own = (field && field.form) ? field.form.querySelector('[data-ca-passkey="login"]') : null;
    if (own) {
      state.loginButton = own;
    }
    for (i = 0; i < companions.length; i++) {
      show(companions[i], true);
    }

    document.addEventListener('visibilitychange', function () {
      if (!document.hidden && state.expired) {
        startConditional();
      }
    });
    startConditional();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
