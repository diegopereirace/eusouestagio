/**
 * @file
 * Força a rede em navegações GET de /user/login.
 *
 * O HTML antigo dessa URL foi servido com max-age=3600. Enquanto essa cópia
 * vale, o navegador nem consulta o servidor e o gate novo não entra na página.
 */
self.addEventListener('install', (event) => {
  event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET' || request.mode !== 'navigate') {
    return;
  }

  let url;
  try {
    url = new URL(request.url);
  }
  catch (e) {
    return;
  }

  if (url.origin !== self.location.origin || url.pathname !== '/user/login') {
    return;
  }

  event.respondWith(
    fetch(request, { cache: 'reload', credentials: 'same-origin' }).catch(() => fetch(request)),
  );
});
