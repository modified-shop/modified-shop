/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

// Draws the QR code of the TOTP setup. Needs qrcode.js.
// Without JavaScript the page keeps the key as text.
(function () {
  'use strict';

  var SVG_NS = 'http://www.w3.org/2000/svg';

  function drawQr(box) {
    var uri = box.getAttribute('data-otpauth');
    if (!uri || typeof qrcode !== 'function') {
      return false;
    }

    var qr;
    try {
      qr = qrcode(0, 'M');
      qr.addData(uri);
      qr.make();
    } catch (e) {
      return false;
    }

    var count = qr.getModuleCount();
    var margin = 4;
    var size = count + margin * 2;
    var path = '';
    var row, col, start;

    // one horizontal run of dark modules per path segment
    for (row = 0; row < count; row++) {
      start = -1;
      for (col = 0; col <= count; col++) {
        if (col < count && qr.isDark(row, col)) {
          if (start < 0) {
            start = col;
          }
        } else if (start >= 0) {
          path += 'M' + (start + margin) + ' ' + (row + margin) + 'h' + (col - start) + 'v1h-' + (col - start) + 'z';
          start = -1;
        }
      }
    }

    var svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 ' + size + ' ' + size);
    svg.setAttribute('width', '200');
    svg.setAttribute('height', '200');
    svg.setAttribute('shape-rendering', 'crispEdges');
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', box.getAttribute('data-alt') || '');
    svg.style.maxWidth = '100%';
    svg.style.height = 'auto';

    // white background and margin keep the code readable in dark themes
    var bg = document.createElementNS(SVG_NS, 'rect');
    bg.setAttribute('width', size);
    bg.setAttribute('height', size);
    bg.setAttribute('fill', '#fff');
    svg.appendChild(bg);

    var shape = document.createElementNS(SVG_NS, 'path');
    shape.setAttribute('d', path);
    shape.setAttribute('fill', '#000');
    svg.appendChild(shape);

    box.appendChild(svg);
    return true;
  }

  function toggle(selector, show) {
    var items = document.querySelectorAll(selector);
    for (var i = 0; i < items.length; i++) {
      if (show) {
        items[i].removeAttribute('hidden');
        items[i].style.display = '';
      } else {
        items[i].setAttribute('hidden', 'hidden');
        items[i].style.display = 'none';
      }
    }
  }

  function init() {
    var boxes = document.querySelectorAll('[data-otpauth]');
    for (var i = 0; i < boxes.length; i++) {
      if (drawQr(boxes[i])) {
        toggle('[data-ca-qr-on]', true);
        toggle('[data-ca-qr-off]', false);
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
