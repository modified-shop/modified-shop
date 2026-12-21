/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// Lock page of the admin area. The script tag carries data-ca-lock-endpoint and data-ca-lock-login.
// Once a minute it asks lock_status as a background call, like the overlay: the call is no activity and writes
// no session. The page loads nothing of the admin by itself: a restore in another tab keeps the session alive,
// and only when the session has ended the page leaves for the login.
(function () {
  'use strict';

  if (typeof window.fetch !== 'function') {
    return;
  }

  var script = document.currentScript || document.querySelector('script[data-ca-lock-endpoint]');
  if (!script) {
    return;
  }

  var endpoint = script.getAttribute('data-ca-lock-endpoint') || '';
  var login = script.getAttribute('data-ca-lock-login') || '';
  if (endpoint === '' || login === '') {
    return;
  }

  var timer = null;
  var checking = false;
  var stopped = false;

  function stop() {
    stopped = true;
    window.clearInterval(timer);
  }

  function check() {
    if (checking || stopped) {
      return;
    }
    checking = true;
    window.fetch(endpoint + (endpoint.indexOf('?') >= 0 ? '&' : '?') + 'action=lock_status', {
      method: 'GET',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
    }).then(function (response) {
      return response.json().then(function (data) {
        return {data: data, gone: false};
      }, function () {
        // the admin redirects the call away only for a session that has ended
        return {data: null, gone: response.redirected === true};
      });
    }).then(function (result) {
      checking = false;
      var data = result.data;
      // the switch went off: the page stays, its form leads back to the page
      if (data && data.customers_auth_off) {
        stop();
        return;
      }
      if ((data && data.customers_auth_ended) || result.gone) {
        stop();
        window.location.href = login;
      }
    }, function () {
      checking = false;
    });
  }

  timer = window.setInterval(check, 60000);
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) {
      check();
    }
  });
})();
