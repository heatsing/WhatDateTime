(() => {
  'use strict';
  if (!window.isSecureContext || !('serviceWorker' in navigator) || !/^https?:$/.test(location.protocol)) return;
  function register() {
    navigator.serviceWorker.register('/sw.js', {scope: '/', updateViaCache: 'none'})
      .catch(() => console.warn('WhatDateTime offline mode is unavailable.'));
  }
  if (document.readyState === 'complete') register();
  else window.addEventListener('load', register, {once: true});
})();
