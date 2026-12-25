// Shows the push notifications (app/Notifications/PushMessage.php). It doesn't handle any requests, so the pages load as
// they do without it.
self.addEventListener('install', () => self.skipWaiting())
// Otherwise it can't open another page in a window that was opened before it was installed.
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()))

self.addEventListener('push', (event) => {
  const { title, ...options } = event.data.json()
  event.waitUntil(
    Promise.all([self.registration.showNotification(title, options), showOnAppIcon(options.data.unread), updateBell()]),
  )
})

// The same as in resources/js/modules/unreadNotifications.js, for when the app is closed
async function showOnAppIcon(count) {
  // Sent before the messages had it
  if (count === undefined) {
    return
  }

  try {
    await self.navigator.setAppBadge?.(count)
  } catch {
    // The notification is shown anyway.
  }
}

// In the pages that are open (resources/js/modules/unreadNotifications.js)
async function updateBell() {
  const pages = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
  pages.forEach((page) => page.postMessage('notifications-changed'))
}

self.addEventListener('notificationclick', (event) => {
  event.notification.close()
  event.waitUntil(open(event.notification.data.url))
})

async function open(url) {
  if (await self.clients.openWindow(url)) {
    return
  }

  // On an iPhone, nothing is opened if the app is already running. Its page is changed instead.
  const [app] = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
  await app?.navigate(url)
}
