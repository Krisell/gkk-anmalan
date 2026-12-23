const RELOAD_AFTER = 60 * 60 * 1000

/** Whether the site was opened from the phone's home screen, as an app of its own without the browser around it. */
export function isInstalledApp() {
  return window.matchMedia?.('(display-mode: standalone)').matches || window.navigator.standalone === true
}

/**
 * The phone keeps the app's page as it was, also overnight, and the app has no button for reloading it. So when it is
 * opened again after a while, it is reloaded, to show what is new and to not save with a session that has expired.
 */
export function reloadWhenOpenedAgain(reload = () => window.location.reload()) {
  let hiddenAt = null

  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden') {
      hiddenAt = Date.now()
    } else if (hiddenAt !== null && Date.now() - hiddenAt >= RELOAD_AFTER) {
      reload()
    }
  })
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
