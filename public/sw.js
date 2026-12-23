// Shows the push notifications (app/Notifications/PushMessage.php). It doesn't handle any requests, so the pages load as
// they do without it.
self.addEventListener('install', () => self.skipWaiting())

self.addEventListener('push', (event) => {
  const { title, ...options } = event.data.json()
  event.waitUntil(self.registration.showNotification(title, options))
})

self.addEventListener('notificationclick', (event) => {
  event.notification.close()
  event.waitUntil(self.clients.openWindow(event.notification.data.url))
})
