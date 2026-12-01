// Service worker mínimo do Painel LSHubs (PWA). Só existe pra o navegador
// oferecer "Instalar app" -- não guarda nada em cache: o painel sempre busca
// dado fresco do servidor.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', () => {});
