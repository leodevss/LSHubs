// Service worker mínimo do Léo (PWA). Só existe pra o navegador oferecer
// "Instalar app" -- não guarda nada em cache: o painel sempre busca dado
// fresco do servidor (cobrança/agenda desatualizada seria pior que offline).
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', () => {});
