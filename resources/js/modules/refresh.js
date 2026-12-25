import { router } from '@inertiajs/vue3'
import axios from 'axios'
import { showNotSaved } from './failedRequests.js'

/**
 * Options for router.post() and the like, when the page should show the new state after the change. The page starts over
 * with fresh props, as after a reload, so dialogs are closed and local copies of the props are made again. If the server
 * does not accept the input, the page is left as it is, with what was filled in.
 */
export const REFRESH_AFTER_SAVE = { preserveScroll: true, preserveState: 'errors', onError: showNotSaved }

/** Starts the page over with fresh props, as a reload but without loading the app again. */
export function refresh() {
  router.visit(window.location.href, { preserveScroll: true, replace: true })
}

/**
 * The back button shows a page as it was when it was opened, from the browser's history. After something has been saved
 * it may be outdated, e.g. a list where one's own registration is missing. The history is encrypted, so throwing away
 * the key makes Inertia ask the server for those pages again.
 */
export function forgetPagesAfterSaving() {
  axios.interceptors.response.use((response) => {
    if (response.config.method !== 'get') {
      router.clearHistory()
    }
    return response
  })

  router.on('finish', (event) => {
    if (event.detail.visit.method !== 'get') {
      router.clearHistory()
    }
  })
}
