/* mydeviceservice staff panel service worker.
 *
 * Its only job is to make the technician and agent panels installable. It
 * deliberately caches nothing: panel pages contain customer data, so every
 * request goes straight to the network.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', () => { /* network only */ });
