// ============================================
// OFFLINE STORAGE MANAGER
// ============================================

class OfflineStorage {
  constructor() {
    this.dbName = 'DisasterXDB';
    this.version = 1;
    this.initDB();
  }

  initDB() {
    const request = indexedDB.open(this.dbName, this.version);

    request.onerror = (event) => {
      console.error('Database error:', event.target.error);
    };

    request.onupgradeneeded = (event) => {
      const db = event.target.result;
      
      // Store for missing persons
      if (!db.objectStoreNames.contains('missing_persons')) {
        const missingStore = db.createObjectStore('missing_persons', { keyPath: 'id', autoIncrement: true });
        missingStore.createIndex('name', 'full_name', { unique: false });
        missingStore.createIndex('status', 'status', { unique: false });
        missingStore.createIndex('sync_status', 'sync_status', { unique: false });
      }

      // Store for pending reports (when offline)
      if (!db.objectStoreNames.contains('pending_reports')) {
        const pendingStore = db.createObjectStore('pending_reports', { keyPath: 'id', autoIncrement: true });
        pendingStore.createIndex('timestamp', 'timestamp', { unique: false });
      }

      // Store for found reports
      if (!db.objectStoreNames.contains('found_reports')) {
        const foundStore = db.createObjectStore('found_reports', { keyPath: 'id', autoIncrement: true });
      }

      // Store for downloaded database (for offline search)
      if (!db.objectStoreNames.contains('offline_data')) {
        const offlineStore = db.createObjectStore('offline_data', { keyPath: 'key' });
      }
    };

    request.onsuccess = (event) => {
      this.db = event.target.result;
      console.log('✅ Offline database ready');
      
      // Check if we need to download offline data
      this.checkOfflineData();
    };
  }

  // Save report when offline
  saveReportOffline(reportData, type = 'missing') {
    return new Promise((resolve, reject) => {
      const transaction = this.db.transaction(['pending_reports'], 'readwrite');
      const store = transaction.objectStore('pending_reports');
      
      const report = {
        ...reportData,
        type: type,
        timestamp: new Date().getTime(),
        sync_status: 'pending',
        offline_id: 'offline_' + Date.now()
      };

      const request = store.add(report);
      
      request.onsuccess = () => {
        console.log('📦 Report saved offline');
        
        // Register for background sync
        if ('serviceWorker' in navigator && 'SyncManager' in window) {
          navigator.serviceWorker.ready.then(registration => {
            registration.sync.register('sync-reports');
          });
        }
        
        resolve({ success: true, id: request.result });
      };

      request.onerror = (error) => {
        console.error('Error saving offline:', error);
        reject(error);
      };
    });
  }

  // Download data for offline use
  downloadOfflineData() {
    return new Promise((resolve, reject) => {
      fetch('/api/get-all-missing.php')
        .then(response => response.json())
        .then(data => {
          const transaction = this.db.transaction(['offline_data'], 'readwrite');
          const store = transaction.objectStore('offline_data');
          
          // Store all missing persons data
          store.put({ key: 'missing_persons', data: data, timestamp: Date.now() });
          
          resolve({ success: true, count: data.length });
        })
        .catch(error => {
          console.error('Failed to download offline data:', error);
          reject(error);
        });
    });
  }

  // Search offline data
  searchOffline(searchTerm) {
    return new Promise((resolve, reject) => {
      const transaction = this.db.transaction(['offline_data'], 'readonly');
      const store = transaction.objectStore('offline_data');
      const request = store.get('missing_persons');
      
      request.onsuccess = () => {
        const data = request.result?.data || [];
        const results = data.filter(person => 
          person.full_name.toLowerCase().includes(searchTerm.toLowerCase()) ||
          person.last_seen_location.toLowerCase().includes(searchTerm.toLowerCase())
        );
        resolve(results);
      };
      
      request.onerror = () => {
        reject([]);
      };
    });
  }

  // Check if we have offline data
  checkOfflineData() {
    const transaction = this.db.transaction(['offline_data'], 'readonly');
    const store = transaction.objectStore('offline_data');
    const request = store.get('missing_persons');
    
    request.onsuccess = () => {
      if (!request.result) {
        // No offline data, download it
        this.downloadOfflineData();
      } else {
        // Check if data is older than 1 day
        const age = Date.now() - request.result.timestamp;
        if (age > 24 * 60 * 60 * 1000) {
          // Data is old, download fresh
          this.downloadOfflineData();
        }
      }
    };
  }
}

// Initialize offline storage
const offlineStorage = new OfflineStorage();

// Network status monitor
window.addEventListener('online', () => {
  console.log('📡 Back online! Syncing data...');
  document.getElementById('offline-badge')?.remove();
  
  // Trigger sync
  if ('serviceWorker' in navigator && 'SyncManager' in window) {
    navigator.serviceWorker.ready.then(registration => {
      registration.sync.register('sync-reports');
    });
  }
});

window.addEventListener('offline', () => {
  console.log('📴 You are offline. Using local data...');
  
  // Show offline badge
  const badge = document.createElement('div');
  badge.id = 'offline-badge';
  badge.style.cssText = `
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: #f44336;
    color: white;
    padding: 10px 20px;
    border-radius: 50px;
    z-index: 9999;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    animation: pulse 1s infinite;
  `;
  badge.innerHTML = '📴 OFFLINE MODE - Data saved locally';
  document.body.appendChild(badge);
});