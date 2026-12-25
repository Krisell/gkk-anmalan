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
}

function mark(element) {
  const surface = surfaceOf(element)
  if (surface === marked) {
    return
  }

  unmark()
  marked = surface
  marked.dataset.opening = ''
}

const later = (action, ms) => {
  clearTimeout(timer)
  timer = setTimeout(() => action(), ms)
}

function keepMarked(element) {
  mark(element)
  later(unmark, GIVE_UP)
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

/** Inertia's events. Not with its router, which the landing page would then have to download. */
const onInertia = (name, action) => document.addEventListener(`inertia:${name}`, action)

/**
 * Marks a link from when it is pressed until the next page is shown (see opening-page.css), and what was clicked when
 * code opens a page or saves something with Inertia.
 *
 * For links that load a whole page, it can't wait for the click. Safari stops drawing the page as soon as the next one
 * starts to load, and only what has already been drawn goes on, including the animation of a spinner that is not to be
 * seen until later.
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
  // An ordinary link. Inertia's have been handled by now, and are marked below.
  document.addEventListener('click', (event) => {
    const link = linkOf(event)
    if (link && !event.defaultPrevented) {
      keepMarked(link)
    }
  })

  // A form that is not sent with Inertia, such as signing out on the landing page.
  document.addEventListener('submit', (event) => {
    if (event.submitter && !event.defaultPrevented && !event.target.target) {
      keepMarked(event.submitter)
    }
  })

  const isInForeground = (visit) => !visit.prefetch && !visit.async
  // Not 'start', which doesn't come for a page that has been fetched early.
  onInertia('before', ({ detail: { visit } }) => {
    if (isInForeground(visit) && clicked?.isConnected) {
      keepMarked(clicked)
    }
    clicked = null
  })
  onInertia('navigate', unmark)
  onInertia('finish', ({ detail: { visit } }) => {
    if (isInForeground(visit)) {
      unmark()
    }
  })

  // Back on this page, which the browser kept as it was.
  window.addEventListener('pageshow', unmark)
}
