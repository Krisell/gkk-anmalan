import { isInstalledApp } from './installedApp.js'

// Less than this, and the finger may be about to scroll.
const PRESSED = 50
// A click comes right after the finger or the mouse button is lifted, if it comes at all.
const NO_CLICK = 100
// The link may have been to a file, which doesn't replace the page.
const GIVE_UP = 8000

let clicked = null
let marked = null
let timer

/** What should look pressed: the whole card, when its link covers it. */
const surfaceOf = (element) => (element.matches('.card-link') ? element.closest('.pressable') : element)

function unmark() {
  clearTimeout(timer)
  delete marked?.dataset.opening
  marked = null
  document.documentElement.classList.remove('page-loading')
}

function mark(element) {
  const surface = surfaceOf(element)
  if (surface === marked) {
    return
  }

  unmark()
  marked = surface
  marked.dataset.opening = ''
  // The app has nothing of its own that shows that a page is loading.
  document.documentElement.classList.toggle('page-loading', isInstalledApp())
}

const later = (action, ms) => {
  clearTimeout(timer)
  timer = setTimeout(() => action(), ms)
}

function keepMarked(element) {
  mark(element)
  later(unmark, GIVE_UP)
}

/** For buttons and rows, where code opens the page. What was clicked is marked until the page is shown. */
export function openPage(url, visit = (address) => window.location.assign(address)) {
  if (!clicked?.isConnected) {
    visit(url)
    return
  }

  keepMarked(clicked)
  // See below about Safari. The timeout is for a page that isn't visible, and then isn't drawn.
  let opened = false
  const open = () => {
    if (!opened) {
      opened = true
      visit(url)
    }
  }
  requestAnimationFrame(() => setTimeout(open))
  setTimeout(open, 100)
}

const opensHere = (link, event) =>
  link.origin === window.location.origin &&
  !link.target &&
  !link.hasAttribute('download') &&
  link.pathname !== window.location.pathname &&
  // In a new tab or window
  !(event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)

const linkOf = (event) => {
  const link = event.target.closest?.('a[href]')
  return link && opensHere(link, event) ? link : null
}

/**
 * Marks a link from when it is pressed until the next page is shown (see opening-page.css).
 *
 * It can't wait for the click. Safari stops drawing the page as soon as the next one starts to load, and only what has
 * already been drawn goes on, including the animation of a spinner that is not to be seen until later.
 */
export function markOpeningPages() {
  let pressed = null

  document.addEventListener('pointerdown', (event) => {
    unmark()
    pressed = linkOf(event)
    // A link or button inside the link, which does something else
    if (pressed && event.target.closest('button, [role=link]')) {
      pressed = null
    }
    if (pressed) {
      later(() => mark(pressed), PRESSED)
    }
  })
  document.addEventListener('pointerup', () => {
    if (pressed) {
      mark(pressed)
      later(unmark, NO_CLICK)
    }
    pressed = null
  })
  // The finger scrolled the page instead.
  document.addEventListener('pointercancel', () => {
    pressed = null
    unmark()
  })

  // Before anything else handles the click, since that may be what opens the page.
  document.addEventListener(
    'click',
    (event) => (clicked = event.target.closest?.('a[href], button, [role=link], .pressable') ?? null),
    true,
  )
  document.addEventListener('click', (event) => {
    const link = linkOf(event)
    if (link && !event.defaultPrevented) {
      keepMarked(link)
    }
  })
  document.addEventListener('submit', (event) => {
    if (event.submitter && !event.defaultPrevented && !event.target.target) {
      keepMarked(event.submitter)
    }
  })

  // Back on this page, which the browser kept as it was.
  window.addEventListener('pageshow', unmark)
}
