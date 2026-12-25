import axios from 'axios'
import * as Sentry from '@sentry/vue'
import { router } from '@inertiajs/vue3'
import { useToast } from 'vue-toast-notification'
import { UploadError } from './FirebaseFileUpload.js'

const SESSION_EXPIRED = 'Sidan har varit öppen för länge. Ladda om den och försök igen. Du kan behöva logga in på nytt.'
const NOT_LOADED = 'Något gick fel, och uppgifterna kunde inte hämtas. Försök igen.'
const NOT_SAVED = 'Något gick fel, och ändringen kanske inte sparades. Försök igen.'
const NOT_UPLOADED = 'Filen kunde inte laddas upp. Försök igen.'

const OPTIONS = { position: 'top', duration: 8000 }

function messageFor(method, status) {
  if (status === 401 || status === 419) {
    return SESSION_EXPIRED
  }

  return method === 'get' ? NOT_LOADED : NOT_SAVED
}

/** For a form that does not show the server's validation messages. */
export function showNotSaved() {
  useToast().error(NOT_SAVED, OPTIONS)
}

/**
 * Shows an error message for the requests and uploads that fail without the code that made them handling it, both those
 * made with axios and Inertia's. Call it after Sentry is started, since both wrap Vue's error handler and Sentry reports
 * the errors as handled if there already is one.
 */
export function showFailedRequests(app) {
  const shown = new Set()
  let leaving = false

  function show(message) {
    // Nobody can act on a message on the hall's screen, and in the live stream every viewer would see it.
    // The same message is never shown twice at the same time, e.g. when several requests fail at once.
    if (document.querySelector('meta[name="unattended-screen"]') || shown.has(message)) {
      return
    }

    shown.add(message)
    useToast().error(message, { ...OPTIONS, onDismiss: () => shown.delete(message) })
  }

  function showError(error) {
    if (error instanceof UploadError) {
      // Also when leaving the page, since a signed PDF is downloaded, which looks like that, right before it is uploaded.
      const message = messageFor('post', error.cause?.response?.status)
      show(message === NOT_SAVED ? NOT_UPLOADED : message)
      return
    }

    // Leaving the page cancels its requests, which looks like an aborted request or a network error.
    if (!axios.isAxiosError(error) || (!error.response && (leaving || error.code === 'ECONNABORTED'))) {
      return
    }

    show(messageFor(error.config?.method, error.response?.status))
  }

  window.addEventListener('unhandledrejection', (event) => showError(event.reason))

  // Vue takes care of the errors from async click handlers itself, so they never become unhandled rejections.
  const { errorHandler } = app.config
  app.config.errorHandler = (error, ...details) => {
    showError(error)

    if (!errorHandler) {
      throw error
    }

    errorHandler(error, ...details)
  }

  // The page that is being opened, or what is being saved. Not a page that is only fetched early, since nobody has asked
  // for it yet (loadOnTouch.js). If it is asked for later, it is loaded again.
  let visit = null
  router.on('before', (event) => {
    if (!event.detail.visit.prefetch) {
      visit = event.detail.visit
    }
  })
  router.on('navigate', () => (visit = null))

  function visitFailed(status, reason) {
    if (!visit) {
      return
    }

    show(messageFor(visit.method, status))
    Sentry.captureException(new Error(`${visit.method} ${visit.url.pathname} failed: ${reason}`))
  }

  // An answer that is not an Inertia page. Without this, Inertia shows it in a dialog.
  router.on('httpException', (event) => {
    const { status, headers } = event.detail.response
    if (headers['x-inertia']) {
      // One of our own error pages, shown like any other page.
      return
    }

    event.preventDefault()

    if (visit?.method === 'get' && !visit.async) {
      // A link to something that is not an Inertia page, e.g. a PDF, or an error that the server has a page for.
      window.location.assign(visit.url)
    } else {
      visitFailed(status, status)
    }
  })

  router.on('networkError', (event) => {
    event.preventDefault()
    if (!leaving) {
      visitFailed(null, event.detail.error.message)
    }
  })

  function leave() {
    leaving = true
    // The page may also stay, e.g. when the link was to a file that is downloaded.
    setTimeout(() => (leaving = false), 5000)
  }

  window.addEventListener('beforeunload', leave)
  // Safari on iPhone has no beforeunload event.
  window.navigation?.addEventListener('navigate', (event) => event.destination.sameDocument || leave())
}
