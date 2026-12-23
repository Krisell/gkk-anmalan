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
 * Fetches the next page when a finger or the mouse button is pressed on its link, and not when it is let go about a
 * tenth of a second later. The browser then shows the page that it already has. In browsers without speculation rules
 * (Safari before 27.3 and Firefox) the pages are loaded as usual.
 */
export function loadPagesOnTouch() {
  if (!HTMLScriptElement.supports?.('speculationrules')) {
    return
  }

  let rules = null
  // The browser throws the page away when its rules are gone, so that it is never shown when it has become old.
  const forget = () => {
    rules?.remove()
    rules = null
  }

  document.addEventListener('pointerdown', (event) => {
    forget()

    const link = event.target.closest?.('a[href]')
    if (event.button !== 0 || !link || !canLoadEarly(link)) {
      return
    }

    rules = document.createElement('script')
    rules.type = 'speculationrules'
    rules.textContent = JSON.stringify({ prefetch: [{ urls: [link.href], eagerness: 'immediate' }] })
    document.head.append(rules)
  })
  // The finger scrolled the page instead.
  document.addEventListener('pointercancel', forget)
  // Back on this page, which the browser kept as it was.
  window.addEventListener('pageshow', forget)
}
