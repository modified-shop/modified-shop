/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// Lock overlay of the admin area after inactivity. Vanilla JS, no jQuery.
// The script tag carries the data: data-ca-admin-remaining (seconds until the lock), -endpoint,
// -logoff, -login, -password, -totp, -passkey (1 or 0), -passkey-token, -csrf-name, -csrf-token, -texts (JSON).
// Once a minute it asks lock_status as a background call (Ajax header: it does not count as activity and
// does not keep the session alive). When the session has ended, the page leaves for the login.
// The overlay covers the page and changes nothing under it, so unsaved input stays.
// The passkey button is built at load time, customers_auth_passkey.js (loaded after this file) binds it.
(function () {
  'use strict';

  // popups of the admin in a frame are covered by the overlay of the page around them
  if (window.top !== window.self || typeof window.fetch !== 'function' || typeof window.URLSearchParams !== 'function') {
    return;
  }

  var script = document.currentScript || document.querySelector('script[data-ca-admin-endpoint]');
  if (!script) {
    return;
  }

  var POLL = 60000;
  var UNLOCKED_HASH = '#customers_auth_unlocked';

  function attr(name) {
    return script.getAttribute('data-ca-admin-' + name) || '';
  }

  var texts = {};
  try {
    texts = JSON.parse(attr('texts')) || {};
  } catch (e) {
    texts = {};
  }

  var config = {
    endpoint: attr('endpoint'),
    logoff: attr('logoff'),
    login: attr('login'),
    password: attr('password') === '1',
    totp: attr('totp') === '1',
    passkey: attr('passkey') === '1',
    passkeyToken: attr('passkey-token'),
    csrfName: attr('csrf-name'),
    csrfToken: attr('csrf-token')
  };

  var deadline = Date.now() + (parseInt(attr('remaining'), 10) || 0) * 1000;
  var overlay = null;
  var box = null;
  var form = null;
  var message = null;
  var fieldPassword = null;
  var fieldCode = null;
  var submit = null;
  var open = false;
  var checking = false;
  // the switch of the function went off while the page was open: no more calls, no overlay
  var stopped = false;
  var timers = [];
  var previousFocus = null;

  function text(key) {
    return (typeof texts[key] === 'string') ? texts[key] : '';
  }

  function element(tag, attributes, content) {
    var node = document.createElement(tag);
    for (var name in attributes) {
      if (Object.prototype.hasOwnProperty.call(attributes, name)) {
        node.setAttribute(name, attributes[name]);
      }
    }
    if (content) {
      node.textContent = content;
    }
    return node;
  }

  function url(action) {
    return config.endpoint + (config.endpoint.indexOf('?') >= 0 ? '&' : '?') + 'action=' + encodeURIComponent(action);
  }

  // the answer as {status, data, gone}; data is null when the body is no JSON
  // gone: the admin redirected the call away, which it only does for a session that has ended
  function call(method, action, fields) {
    var options = {
      method: method,
      credentials: 'same-origin',
      cache: 'no-store',
      headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
    };
    if (method === 'POST') {
      var body = new URLSearchParams();
      for (var key in fields) {
        if (Object.prototype.hasOwnProperty.call(fields, key)) {
          body.append(key, fields[key]);
        }
      }
      options.headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
      options.body = body.toString();
    }
    return window.fetch(url(action), options).then(function (response) {
      return response.json().then(function (data) {
        return {status: response.status, data: data, gone: false};
      }, function () {
        return {status: response.status, data: null, gone: response.redirected === true};
      });
    });
  }

  // the session has ended: nothing is left to unlock, the login page is the next step
  function leave() {
    var target = config.login || config.logoff;
    if (target !== '') {
      window.location.href = target;
      return true;
    }
    return false;
  }

  function takeToken(data) {
    if (data && typeof data.csrf_name === 'string' && typeof data.csrf_token === 'string' && data.csrf_name !== '') {
      config.csrfName = data.csrf_name;
      config.csrfToken = data.csrf_token;
    }
  }

  function setMessage(content) {
    if (message) {
      message.textContent = content || '';
    }
  }

  function focusable() {
    var nodes = box.querySelectorAll('input, button, a[href]');
    var list = [];
    for (var i = 0; i < nodes.length; i++) {
      if (!nodes[i].disabled && !nodes[i].hasAttribute('hidden') && nodes[i].offsetParent !== null) {
        list.push(nodes[i]);
      }
    }
    return list;
  }

  function build() {
    overlay = element('div', {'class': 'ca-lock', 'id': 'ca-lock-overlay', 'hidden': 'hidden'});
    box = element('div', {
      'class': 'ca-lock-box',
      'role': 'dialog',
      'aria-modal': 'true',
      'aria-labelledby': 'ca-lock-title',
      'aria-describedby': 'ca-lock-text',
      'tabindex': '-1'
    });
    box.appendChild(element('h2', {'id': 'ca-lock-title'}, text('title')));
    box.appendChild(element('p', {'id': 'ca-lock-text'}, text('text')));

    if (config.password) {
      form = element('form', {'method': 'post', 'autocomplete': 'off', 'novalidate': 'novalidate'});
      form.appendChild(element('label', {'for': 'ca-lock-password'}, text('password')));
      fieldPassword = element('input', {'type': 'password', 'id': 'ca-lock-password', 'name': 'password', 'autocomplete': 'current-password'});
      form.appendChild(fieldPassword);
      if (config.totp) {
        form.appendChild(element('label', {'for': 'ca-lock-code'}, text('code')));
        fieldCode = element('input', {'type': 'text', 'id': 'ca-lock-code', 'name': 'totp_code', 'inputmode': 'numeric', 'autocomplete': 'one-time-code', 'maxlength': '10'});
        form.appendChild(fieldCode);
      }
      submit = element('button', {'type': 'submit'}, text('unlock'));
      form.appendChild(submit);
      form.addEventListener('submit', onSubmit);
      box.appendChild(form);
    }

    if (config.passkey && config.passkeyToken !== '') {
      // same order as on the login pages: the button of the form, "or", the passkey
      if (config.password) {
        box.appendChild(element('p', {'class': 'ca-lock-or', 'data-ca-with-passkey': '1', 'hidden': 'hidden'}, text('or')));
      }
      box.appendChild(element('button', {
        'type': 'button',
        'class': 'ca-lock-passkey',
        'data-ca-passkey': 'confirm',
        'data-ca-endpoint': config.endpoint + (config.endpoint.indexOf('?') >= 0 ? '&' : '?') + 'ca_overlay=1',
        'data-ca-token': config.passkeyToken,
        'data-ca-error': text('error_passkey'),
        'hidden': 'hidden'
      }, text('passkey')));
    }

    message = element('p', {'role': 'alert', 'data-ca-message': ''});
    box.appendChild(message);
    if (!config.password && !config.passkey) {
      setMessage(text('error_no_way'));
    }

    if (config.logoff !== '') {
      var paragraph = element('p');
      paragraph.appendChild(element('a', {'href': config.logoff}, text('logoff')));
      box.appendChild(paragraph);
    }

    overlay.appendChild(box);
    document.body.appendChild(overlay);
  }

  function showOverlay() {
    if (open || !overlay) {
      return;
    }
    open = true;
    previousFocus = document.activeElement;
    setMessage((!config.password && !config.passkey) ? text('error_no_way') : '');
    overlay.removeAttribute('hidden');
    var first = fieldPassword || focusable()[0] || box;
    first.focus();
  }

  function hideOverlay() {
    if (!open) {
      return;
    }
    open = false;
    overlay.setAttribute('hidden', 'hidden');
    if (fieldPassword) {
      fieldPassword.value = '';
    }
    if (fieldCode) {
      fieldCode.value = '';
    }
    setMessage('');
    if (previousFocus && document.body.contains(previousFocus) && typeof previousFocus.focus === 'function') {
      previousFocus.focus();
    }
    previousFocus = null;
  }

  function stop() {
    stopped = true;
    for (var i = 0; i < timers.length; i++) {
      window.clearInterval(timers[i]);
    }
    hideOverlay();
  }

  // asks the server; with force the overlay shows even without an answer, because the time has run out
  function check(force) {
    if (checking || stopped) {
      return;
    }
    checking = true;
    call('GET', 'lock_status').then(function (result) {
      checking = false;
      var data = result.data;
      if (data && data.customers_auth_off) {
        stop();
        return;
      }
      // the session has ended: sign in again instead of asking for a proof that can no longer unlock
      if (((data && data.customers_auth_ended) || result.gone) && leave()) {
        return;
      }
      if (data && data.customers_auth_locked) {
        showOverlay();
        return;
      }
      if (data && data.success === true) {
        takeToken(data);
        if (data.locked) {
          showOverlay();
        } else {
          deadline = Date.now() + Math.max(3, parseInt(data.remaining, 10) || 0) * 1000;
          hideOverlay();
        }
        return;
      }
      // no JSON and no redirect: an error page answered
      showOverlay();
      setMessage(text('error_session'));
    }, function () {
      checking = false;
      if (force) {
        showOverlay();
      }
    });
  }

  function onSubmit(event) {
    event.preventDefault();
    if (submit.disabled) {
      return;
    }
    submit.disabled = true;
    setMessage('');

    var fields = {password: fieldPassword.value, totp_code: fieldCode ? fieldCode.value : ''};
    if (config.csrfName !== '') {
      fields[config.csrfName] = config.csrfToken;
    }

    call('POST', 'unlock', fields).then(function (result) {
      var data = result.data;
      submit.disabled = false;
      if (data && data.customers_auth_off) {
        stop();
        return;
      }
      if (((data && data.customers_auth_ended) || result.gone) && leave()) {
        return;
      }
      if (data && data.success === true) {
        hideOverlay();
        check(false);
        return;
      }
      if (data && data.success === false) {
        takeToken(data);
        setMessage(typeof data.message === 'string' ? data.message : text('error_request'));
        fieldPassword.value = '';
        if (fieldCode) {
          fieldCode.value = '';
        }
        fieldPassword.focus();
        return;
      }
      // a refused token comes as the locked answer; the status call brings a new one
      if (data && data.customers_auth_locked) {
        setMessage(text('error_request'));
        check(false);
        return;
      }
      setMessage(text('error_session'));
    }, function () {
      submit.disabled = false;
      setMessage(text('error_request'));
    });
  }

  function onKeydown(event) {
    if (!open) {
      return;
    }
    if (event.key === 'Escape' || event.key === 'Esc') {
      event.preventDefault();
      event.stopPropagation();
      return;
    }
    if (event.key === 'Tab') {
      var list = focusable();
      if (list.length === 0) {
        event.preventDefault();
        box.focus();
        return;
      }
      var first = list[0];
      var last = list[list.length - 1];
      if (!box.contains(document.activeElement)) {
        event.preventDefault();
        first.focus();
      } else if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  }

  function onFocusin(event) {
    if (open && !box.contains(event.target)) {
      var first = fieldPassword || focusable()[0] || box;
      first.focus();
    }
  }

  // the passkey script ends with this hash on the page, the status call decides
  function onHashchange() {
    if (window.location.hash === UNLOCKED_HASH) {
      if (window.history && typeof window.history.replaceState === 'function') {
        window.history.replaceState(null, '', window.location.pathname + window.location.search);
      }
      check(false);
    }
  }

  // calls of the page that the lock refused
  function watchAjax() {
    if (typeof XMLHttpRequest === 'undefined' || !XMLHttpRequest.prototype.send) {
      return;
    }
    var send = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.send = function () {
      this.addEventListener('load', function () {
        if (this.status !== 403) {
          return;
        }
        var locked = false;
        try {
          if ((this.responseType === '' || this.responseType === 'text')
            && this.responseText.indexOf('customers_auth_locked') !== -1) {
            var data = JSON.parse(this.responseText);
            locked = !!(data && data.customers_auth_locked);
          }
        } catch (e) {
          // not our answer
        }
        // a server that replaces error answers hides the body of the lock, the status call decides then
        check(locked);
      });
      return send.apply(this, arguments);
    };
  }

  function start() {
    build();
    document.addEventListener('keydown', onKeydown, true);
    document.addEventListener('focusin', onFocusin, true);
    window.addEventListener('hashchange', onHashchange);
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) {
        check(false);
      }
    });
    watchAjax();

    timers.push(window.setInterval(function () {
      check(false);
    }, POLL));
    // the clock of the page may run late in a background tab, so it counts on its own and the server confirms
    timers.push(window.setInterval(function () {
      if (!open && Date.now() >= deadline) {
        deadline = Date.now() + 5000;
        check(true);
      }
    }, 1000));

    if (parseInt(attr('remaining'), 10) <= 0) {
      check(true);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
