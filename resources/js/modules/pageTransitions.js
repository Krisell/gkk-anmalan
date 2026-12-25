import { isInstalledApp } from './isInstalledApp.js'

const LEFT_PAGE = 'left-page'

/**
 * Which way the page moves in the app: 'forward' from Insidan to one of its pages, or from a list to one of its items,
 * 'back' the other way, and otherwise null, such as between two pages in the menu.
 */
export function direction(from, to) {
  if (!from || from === to) {
    return null
  }

  const isInside = (path, parent) => parent === '/insidan' || path.startsWith(`${parent}/`)
  if (isInside(from, to)) {
    return 'back'
  }
  return isInside(to, from) ? 'forward' : null
}

/** The animations are in page-transitions.css. Without a way, the page fades. */
function animate(viewTransition, from) {
  const way = isInstalledApp() && direction(from, window.location.pathname)
  if (way) {
    const root = document.documentElement
    root.dataset.pageChange = way
    const done = () => delete root.dataset.pageChange
    viewTransition.finished.then(done, done)
  }
}

/**
 * The option `viewTransition` for Inertia's visits. Browsers that can't do it show the new page directly. Only for
 * going to another page, and not for saving something or showing the same page again.
 */
export function transitionFor(href, { method = 'get', async = false } = {}) {
  const from = window.location.pathname
  if (method !== 'get' || async || new URL(href, window.location.href).pathname === from) {
    return false
  }

  return (viewTransition) => animate(viewTransition, from)
}

/**
 * The same for when a whole page is loaded, such as to and from the landing page. The browser then animates by itself
 * (see @view-transition in page-transitions.css), and this decides how.
 */
export function animatePageLoads() {
  let wentBack = performance.getEntriesByType('navigation')[0]?.type === 'back_forward'

  // Both run once for every page change: pageswap on the old page, and pagereveal on the new one before it is shown.
  window.addEventListener('pageswap', () => {
    sessionStorage.setItem(LEFT_PAGE, window.location.pathname)
    // If this page is shown again, it is because the browser kept it.
    wentBack = true
  })
  window.addEventListener('pagereveal', ({ viewTransition }) => {
    if (!viewTransition) {
      return
    }
    // Fails when the animation is interrupted, e.g. by another page change, which is not an error.
    viewTransition.ready.catch(() => {})

    // The content's own fade would come on top of this one.
    document.documentElement.classList.add('skip-intro')

    // Safari (the only one with navigator.standalone) has its own animation for swiping back.
    if (wentBack && 'standalone' in navigator) {
      viewTransition.skipTransition()
      return
    }

    animate(viewTransition, sessionStorage.getItem(LEFT_PAGE))
  })
}
