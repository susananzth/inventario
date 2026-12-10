// Service worker mínimo: hace la app instalable. No guarda páginas ni datos (ventas sin conexión: fase propia).
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', () => {});
