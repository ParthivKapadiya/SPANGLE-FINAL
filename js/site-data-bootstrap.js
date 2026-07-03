/**
 * Static hosts (Vercel, etc.): embed content/site.json before deferred CMS scripts run.
 * PHP hosts still use api/site-data.js.php, which overwrites this when present.
 */
(function () {
  'use strict';

  if (window.__SPANGLE_SITE__ && typeof window.__SPANGLE_SITE__ === 'object') {
    return;
  }

  var host = window.location.hostname || '';
  var isStaticHost =
    /\.vercel\.app$/i.test(host) ||
    host === 'vercel.app' ||
    host === 'now.sh' ||
    /\.now\.sh$/i.test(host);

  if (!isStaticHost) {
    return;
  }

  try {
    var xhr = new XMLHttpRequest();
    xhr.open('GET', 'content/site.json?_=' + Date.now(), false);
    xhr.send(null);
    if (xhr.status >= 200 && xhr.status < 300 && xhr.responseText) {
      window.__SPANGLE_SITE__ = JSON.parse(xhr.responseText);
    }
  } catch (e) {
    /* content-bridge.js falls back to async fetch */
  }
})();
