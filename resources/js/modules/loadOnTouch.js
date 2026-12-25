import { router } from '@inertiajs/vue3'

// Only pages that are the same whether or not somebody looks at them. Never /fn, where a link can send an invoice.
// Not the landing page, which is not loaded by Inertia.
const PAGES = [
  /^\/(insidan|profile|points|cleaning|member-documents)$/,
  /^\/(competitions|events)(\/\d+)?$/,
  /^\/admin\/[a-z-]+(\/\d+)?$/,
  /^\/(styrkelyft|gkk|medlem|dokument|traning|prova-pa|klubbrekord)$/,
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
 * tenth of a second later. Inertia then uses the answer for the click, also when it has not arrived yet.
 */
export function loadPagesOnTouch() {
  let href = null
  let cancel = null
  // So that the page is never shown when it has become old.
  const forget = () => {
    cancel?.()
    if (href) {
      router.flush(href)
    }
    href = null
    cancel = null
  }

  document.addEventListener('pointerdown', (event) => {
    forget()

    const link = event.target.closest?.('a[href]')
    if (event.button !== 0 || !link || !canLoadEarly(link)) {
      return
    }

    href = link.href
    router.prefetch(href, { onCancelToken: (token) => (cancel = token.cancel) }, { cacheFor: '5s' })
  })
  // The finger scrolled the page instead.
  document.addEventListener('pointercancel', forget)
  // The page is being opened. It may still be waiting for the answer, which then must not be cancelled.
  router.on('before', ({ detail: { visit } }) => {
    if (!visit.prefetch && !visit.async) {
      href = null
      cancel = null
    }
  })
}
