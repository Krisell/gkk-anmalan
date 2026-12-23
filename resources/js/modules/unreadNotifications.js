import axios from 'axios'
import { isInstalledApp } from './installedApp.js'

const CHANGED = 'notifications-changed'

/** Call it when a notification may have been sent to the member from this page. */
export const notificationsChanged = () => window.dispatchEvent(new Event(CHANGED))

/** Calls update with the number of new notifications, each time it may have changed while the page is open. */
export function watchUnreadNotifications(update) {
  async function refresh() {
    try {
      const { data } = await axios.get('/notifications/unread')
      update(data.count)
    } catch {
      // Such as without a connection. The number is right again when the next page is opened.
    }
  }

  window.addEventListener(CHANGED, refresh)
  // From public/sw.js, when a push notification arrives
  navigator.serviceWorker?.addEventListener('message', ({ data }) => {
    if (data === CHANGED) {
      void refresh()
    }
  })
  // The browser may show the page as it was when the member goes back to it.
  window.addEventListener('pageshow', ({ persisted }) => {
    if (persisted) {
      void refresh()
    }
  })
  // The app keeps its page while it is in the background. Not on the website, since that would wake the server each time
  // somebody goes back to the tab.
  if (isInstalledApp()) {
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') {
        void refresh()
      }
    })
  }
}

/**
 * The server marks the notifications about a page as read when the page is fetched. If it was fetched early (see
 * loadOnTouch.js), the server waits until the page tells that it is shown.
 */
export async function pageShown(update) {
  try {
    const { data } = await axios.post('/notifications/page-shown', { path: window.location.pathname })
    update(data.count)
  } catch {
    // They are still new, and can be read under the bell.
  }
}
