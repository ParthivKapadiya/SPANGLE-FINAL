/**
 * Sets data-public-base (localhost) and data-media-base (Vercel/static demo).
 * Wires WebP → JPEG fallbacks for images with data-img-fallback.
 */
(function () {
  'use strict';

  var root = document.documentElement;
  var host = window.location.hostname || '';
  var isLocal = host === 'localhost' || host === '127.0.0.1';
  var isStaticDemo =
    /\.vercel\.app$/i.test(host) ||
    host === 'vercel.app' ||
    host === 'now.sh' ||
    /\.now\.sh$/i.test(host);

  function readMediaBase() {
    var mediaBase = 'https://www.archevoinfra.com';
    try {
      var xhr = new XMLHttpRequest();
      xhr.open('GET', 'content/media-base.json?_=' + Date.now(), false);
      xhr.send(null);
      if (xhr.status >= 200 && xhr.status < 300 && xhr.responseText) {
        var cfg = JSON.parse(xhr.responseText);
        if (cfg && cfg.mediaBase) {
          mediaBase = String(cfg.mediaBase).trim();
        }
      }
    } catch (e) {
      /* keep default */
    }
    return mediaBase.replace(/\/$/, '');
  }

  function wireImgFallbacks() {
    var imgs = document.querySelectorAll('img[data-img-fallback]');
    for (var i = 0; i < imgs.length; i++) {
      (function (img) {
        if (img.getAttribute('data-img-fb-wired') === '1') return;
        img.setAttribute('data-img-fb-wired', '1');
        img.addEventListener(
          'error',
          function () {
            var fb = img.getAttribute('data-img-fallback');
            if (!fb || img.getAttribute('src') === fb) return;
            img.setAttribute('src', fb);
          },
          { once: true }
        );
      })(imgs[i]);
    }
  }

  if (isStaticDemo) {
    root.setAttribute('data-media-base', readMediaBase());
  } else if (isLocal) {
    var scripts = document.getElementsByTagName('script');
    var base;
    var src;
    var j;
    for (j = scripts.length - 1; j >= 0; j--) {
      src = scripts[j].getAttribute('src') || '';
      if (src.indexOf('spangle-env') !== -1 || src.indexOf('content-bridge') !== -1) {
        try {
          base = new URL(src, window.location.href).href.replace(
            /\/(js\/spangle-env\.js|js\/content-bridge\.js)(\?.*)?$/i,
            ''
          );
          root.setAttribute('data-public-base', base);
          break;
        } catch (e) {
          break;
        }
      }
    }
    if (!root.getAttribute('data-public-base')) {
      base = window.location.origin + window.location.pathname.replace(/\/[^/]*$/, '');
      root.setAttribute('data-public-base', base.replace(/\/$/, ''));
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', wireImgFallbacks);
  } else {
    wireImgFallbacks();
  }

  window.SpanglePerf = { wireImgFallbacks: wireImgFallbacks };
})();
