/**
 * @file
 * Registra o service worker que impede o navegador de reusar /user/login antigo.
 */
(function () {
  'use strict';

  if (!('serviceWorker' in navigator)) {
    return;
  }

  const register = () => {
    navigator.serviceWorker.register('/ese-recaptcha-sw.js', { scope: '/' }).catch(() => {
      // Sem SW o login continua dependendo do HTML fresco e do gate.
    });
  };

  if (document.readyState === 'complete') {
    register();
  }
  else {
    window.addEventListener('load', register);
  }
})();
