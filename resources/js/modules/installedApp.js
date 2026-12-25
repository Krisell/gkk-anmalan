import axios from 'axios'
import { forgetNotifications, rememberNotifications, tappedNotification } from './tappedNotification.js'

const RELOAD_AFTER = 60 * 60 * 1000

/** Whether the site was opened from the phone's home screen, as an app of its own without the browser around it. */
export function isInstalledApp() {
  return window.matchMedia?.('(display-mode: standalone)').matches || window.navigator.standalone === true
}

/**
 * The phone keeps the app's page as it was, also overnight, and the app has no button for reloading it. So when it is
 * opened again after a while, it is reloaded, to show what is new and to not save with a session that has expired. If it
 * is opened with a notification, it shows the page that the notification is about.
 */
export function refreshWhenOpenedAgain(
  visit = (url) => window.location.assign(url),
  reload = () => window.location.reload(),
) {
  let hiddenAt = null
  let hasTyped = false
  let isLeaving = false

  async function openTappedNotification() {
    const url = await tappedNotification()

    // It may have been swiped away instead of tapped, and what the member has typed would be lost.
    if (!url || hasTyped) {
      return false
    }

    visit(url)

    return true
  }

  document.addEventListener('input', () => (hasTyped = true))
  // Another page is shown, without what was typed on the last one.
  document.addEventListener('inertia:navigate', () => (hasTyped = false))
  // The page is also hidden when the member goes to another one.
  window.addEventListener('pagehide', () => {
    isLeaving = true
    forgetNotifications()
  })
  window.addEventListener('pageshow', () => (isLeaving = false))
  document.addEventListener('visibilitychange', async () => {
    if (document.visibilityState === 'hidden') {
      hiddenAt = Date.now()

      if (!isLeaving) {
        void rememberNotifications()
      }
    } else {
      const isOld = hiddenAt !== null && Date.now() - hiddenAt >= RELOAD_AFTER

      if (!(await openTappedNotification()) && isOld) {
        reload()
      }
    }
  })

  // The phone may have had to load the page again to save memory. It sometimes does so before the app is shown.
  if (document.visibilityState === 'visible') {
    void openTappedNotification()
  }
}

/**
 * Keeps the member signed in, once each time the app is started. On an iPhone, the app gets a copy of Safari's login when
 * it is installed, but that one only lasts for a few hours.
 */
export async function staySignedIn() {
  const key = 'stays-signed-in'
  if (sessionStorage.getItem(key)) {
    return
  }

  // Nothing the member has to know about if it fails. It is tried again on the next page.
  await axios.post('/app/stay-signed-in').then(
    () => sessionStorage.setItem(key, 'true'),
    () => {},
  )
}

/**
 * Opens our own pages in the same window in the app, also when a link asks for a new one. A new window has no tabs or
 * back button there, so there would be no way back. Other sites get a window with a button for closing it.
 */
export function stayInSameWindow() {
  document.addEventListener(
    'click',
    (event) => {
      const link = event.target.closest?.('a[target="_blank"]')
      if (link?.origin === window.location.origin) {
        link.target = '_self'
      }
    },
    true,
  )
}

/**
 * A new tab for one of our own pages, or the same window in the app. Call it before awaiting anything, so that popup
 * blockers see the tab as a direct result of the click.
 */
export function newTab() {
  if (isInstalledApp()) {
    return { open: (url) => window.location.assign(url), close: () => {} }
  }

  const tab = window.open('', '_blank')
  return { open: (url) => (tab.location = url), close: () => tab.close() }
}
