// Only pages that are the same whether or not somebody looks at them. Never /fn, where a link can send an invoice.
const PAGES = [
  /^\/(insidan|profile|points|cleaning|member-documents)$/,
  /^\/(competitions|events)(\/\d+)?$/,
  /^\/admin\/[a-z-]+(\/\d+)?$/,
  /^\/(styrkelyft|gkk|medlem|dokument|traning|prova-pa|klubbrekord)?$/,
]

/** Whether the page of the link can be fetched before the visitor has asked for it. */
export function canLoadEarly(link) {
  return (
    link.origin === window.location.origin &&
    !link.target &&
    !link.hasAttribute('download') &&
    !link.search &&
    link.pathname !== window.location.pathname &&
    PAGES.some((page) => page.test(link.pathname))
  )
}

/**
 * Has the browser fetch a whole page, for links to and from the landing page. Returns a function that throws it away.
 * Browsers without speculation rules (Safari before 27.3 and Firefox) load the page as usual.
 */
export function loadWholePage(href) {
  if (!HTMLScriptElement.supports?.('speculationrules')) {
    return () => {}
  }

  const rules = document.createElement('script')
  rules.type = 'speculationrules'
  rules.textContent = JSON.stringify({ prefetch: [{ urls: [href], eagerness: 'immediate' }] })
  document.head.append(rules)

  return () => rules.remove()
}

/**
 * Fetches the next page when a finger or the mouse button is pressed on its link, and not when it is let go about a
 * tenth of a second later. The answer is then used for the click. `load` returns a function that throws the page away.
 */
export function loadPagesOnTouch(load = loadWholePage) {
  let throwAway = null
  // So that the page is never shown when it has become old.
  const forget = () => {
    throwAway?.()
    throwAway = null
  }

  document.addEventListener('pointerdown', (event) => {
    forget()

    const link = event.target.closest?.('a[href]')
    if (event.button === 0 && link && canLoadEarly(link)) {
      throwAway = load(link.href)
    }
  })
  // The finger scrolled the page instead.
  document.addEventListener('pointercancel', forget)
  window.addEventListener('pageshow', forget)
  // Inertia is opening the page. It may still be waiting for the answer, which then must not be cancelled.
  document.addEventListener('inertia:before', ({ detail: { visit } }) => {
    if (!visit.prefetch && !visit.async) {
      throwAway = null
    }
  })
}
