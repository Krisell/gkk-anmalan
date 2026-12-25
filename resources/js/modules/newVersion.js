// A deploy replaces the built files, and their names change with their content. Inertia notices the new version on the
// next navigation and then loads that page from scratch (see HandleInertiaRequests::version). This is for what is
// loaded without asking the server first, e.g. a dialog, or when the deploy happens in the middle of a navigation.

const KEY = 'reloaded-for-missing-file'

// The page that is being opened, if any. It is then the one to load, rather than the one that is left.
let destination = null
let reloading = false

function loadFromScratch() {
  if (destination && destination.href.split('#')[0] !== window.location.href.split('#')[0]) {
    window.location.assign(destination)
  } else {
    window.location.reload()
  }
}

/**
 * Gets the new version when a file that no longer exists is asked for. Only once in ten minutes, so that a file that
 * can't be loaded at all never makes the page reload over and over.
 */
export function reloadForMissingFiles() {
  window.addEventListener('vite:preloadError', () => {
    if (reloading || Date.now() - Number(sessionStorage.getItem(KEY)) < 10 * 60 * 1000) {
      return
    }
    reloading = true
    sessionStorage.setItem(KEY, Date.now())
    loadFromScratch()
  })
}

/** Loads the file of the page at `url`. */
export async function loadPage(load, url) {
  destination = new URL(url, window.location.origin)

  try {
    return (await load()).default
  } catch (error) {
    if (reloading) {
      // The browser is about to replace the page, so there is nothing to show.
      return new Promise(() => {})
    }
    throw error
  } finally {
    destination = null
  }
}
