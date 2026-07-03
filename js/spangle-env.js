/**
 * Sets data-public-base (localhost) and data-media-base (Vercel/static demo) before site scripts run.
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

  if (isStaticDemo) {
    root.setAttribute('data-media-base', readMediaBase());
    return;
  }

  if (!isLocal) {
    return;
  }

  var scripts = document.getElementsByTagName('script');
  var i;
  var src;
  var base;

  for (i = scripts.length - 1; i >= 0; i--) {
    src = scripts[i].getAttribute('src') || '';
    if (src.indexOf('content-bridge') !== -1 || src.indexOf('site-data') !== -1) {
      try {
        base = new URL(src, window.location.href).href.replace(
          /\/(js\/content-bridge\.js|api\/site-data\.js\.php|js\/site-data-bootstrap\.js)(\?.*)?$/i,
          ''
        );
        root.setAttribute('data-public-base', base);
        return;
      } catch (e) {
        break;
      }
    }
  }

  base = window.location.origin + window.location.pathname.replace(/\/[^/]*$/, '');
  root.setAttribute('data-public-base', base.replace(/\/$/, ''));
})();
