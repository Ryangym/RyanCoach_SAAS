const CACHE_NAME = 'ryan-coach-v3'; // v3: troca de nome (AtletaMacro) — força atualizar o cache
const OFFLINE_URL = 'offline.html';

const STATIC_ASSETS = [
  OFFLINE_URL,
  'assets/css/style.css',
  'assets/css/menu.css',
  'assets/css/login.css',
  'assets/img/icones/icon-192.png',
  'assets/img/icones/icon-512.png',
  'assets/img/icones/icon-nav.png'
];

// 1. Instalação: faz cache apenas dos recursos estáticos essenciais (resiliente)
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return Promise.allSettled(
        STATIC_ASSETS.map((url) => cache.add(url))
      );
    }).then(() => self.skipWaiting())
  );
});

// 2. Ativação: remove caches antigos e assume controle imediato
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keyList) => {
      return Promise.all(
        keyList.map((key) => {
          if (key !== CACHE_NAME) {
            return caches.delete(key);
          }
        })
      );
    }).then(() => self.clients.claim())
  );
});

// 3. Interceptação (Fetch)
self.addEventListener('fetch', (event) => {
  const req = event.request;
  const url = new URL(req.url);

  // Nunca intercepta POST/PUT/DELETE, downloads de APK, actions ou endpoints AJAX
  if (
    req.method !== 'GET' ||
    url.origin !== self.location.origin ||
    url.pathname.includes('/actions/') ||
    url.pathname.includes('/ajax/') ||
    url.pathname.includes('/downloads/') ||
    url.pathname.endsWith('.apk') ||
    url.pathname.endsWith('baixar_apk.php')
  ) {
    return;
  }

  // Navegação de páginas PHP: sempre busca dados frescos na rede; se offline, mostra offline.html
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match(OFFLINE_URL))
    );
    return;
  }

  // Arquivos estáticos (CSS, JS, imagens, fontes): Network First com fallback para cache
  event.respondWith(
    fetch(req)
      .then((networkResponse) => {
        if (networkResponse && networkResponse.status === 200) {
          const clone = networkResponse.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(req, clone));
        }
        return networkResponse;
      })
      .catch(() => caches.match(req))
  );
});
