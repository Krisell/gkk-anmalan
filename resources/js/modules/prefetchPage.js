import { router } from '@inertiajs/vue3'
import { loadWholePage } from './loadOnTouch.js'

/** Fetches a page before it is opened, for loadPagesOnTouch. Inertia uses the answer also when it has not arrived yet. */
export function prefetchPage(href) {
  // The landing page is not loaded by Inertia.
  if (new URL(href).pathname === '/') {
    return loadWholePage(href)
  }

  let cancel = null
  router.prefetch(href, { onCancelToken: (token) => (cancel = token.cancel) }, { cacheFor: '5s' })

  return () => {
    cancel?.()
    router.flush(href)
  }
}
