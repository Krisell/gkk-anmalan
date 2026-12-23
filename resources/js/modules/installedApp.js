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
