// Service Worker for DisasterXReunite
const CACHE_NAME = 'disasterx-cache-v1';
const urlsToCache = [
  '/DisasterXReunite/',
  '/DisasterXReunite/index.php',
  '/DisasterXReunite/missing-list.php',
  '/DisasterXReunite/report-missing.php',
  '/DisasterXReunite/found-report.php',
  '/DisasterXReunite/view-person.php',
  '/DisasterXReunite/search.php',
  '/DisasterXReunite/assets/css/style.css',
  '/DisasterXReunite/assets/js/main.js',
  '/DisasterXReunite/assets/js/offline.js',
  'https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css'
];

// Install service worker and cache assets
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('📦 Caching app assets');
        return cache.addAll(urlsToCache);
      })
  );
});

// Activate and clean up old caches
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keyList => {
      return Promise.all(keyList.map(key => {
        if (key !== CACHE_NAME) {
          console.log('🗑️ Removing old cache:', key);
          return caches.delete(key);
        }
      }));
    })
  );
});

// Fetch with offline-first strategy
self.addEventListener('fetch', event => {
  // For API calls, try network first then cache
  if (event.request.url.includes('/api/')) {
    event.respondWith(
      fetch(event.request)
        .then(response => {
          return response;
        })
        .catch(() => {
          return caches.match(event.request);
        })
    );
  } 
  // For assets, use cache first then network
  else {
    event.respondWith(
      caches.match(event.request)
        .then(response => {
          return response || fetch(event.request);
        })
    );
  }
});

// Handle push notifications (for SOS alerts)
self.addEventListener('push', event => {
  const options = {
    body: event.data.text(),
    icon: 'assets/icons/icon-192x192.png',
    badge: 'assets/icons/icon-72x72.png',
    vibrate: [200, 100, 200],
    data: {
      url: '/DisasterXReunite/sos-alerts.php'
    }
  };
  
  event.waitUntil(
    self.registration.showNotification('🚨 SOS Emergency', options)
  );
});

// Handle notification click
self.addEventListener('notificationclick', event => {
  event.notification.close();
  event.waitUntil(
    clients.openWindow(event.notification.data.url)
  );
});