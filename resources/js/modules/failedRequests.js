import axios from 'axios'
import { useToast } from 'vue-toast-notification'
import { UploadError } from './FirebaseFileUpload.js'

const SESSION_EXPIRED = 'Sidan har varit öppen för länge. Ladda om den och försök igen. Du kan behöva logga in på nytt.'
const NOT_LOADED = 'Något gick fel, och uppgifterna kunde inte hämtas. Försök igen.'
const NOT_SAVED = 'Något gick fel, och ändringen kanske inte sparades. Försök igen.'
const NOT_UPLOADED = 'Filen kunde inte laddas upp. Försök igen.'

function messageFor(error) {
  if (error instanceof UploadError) {
    // The page's sign-in to Firebase is only valid for an hour (App\Firebase::makeAdminJwt).
    return error.cause?.code === 'auth/invalid-custom-token' ? SESSION_EXPIRED : NOT_UPLOADED
  }

  const { config, response } = error
  if (response?.status === 401 || response?.status === 419) {
    return SESSION_EXPIRED
  }

  return config?.method === 'get' ? NOT_LOADED : NOT_SAVED
}

/**
 * Shows an error message for the requests and uploads that fail without the code that made them handling it. Call it
 * after Sentry is started, since both wrap Vue's error handler and Sentry reports the errors as handled if there already
 * is one.
 */
export function showFailedRequests(app) {
  // Nobody can act on a message on the hall's screen, and in the live stream every viewer would see it.
  if (document.querySelector('meta[name="unattended-screen"]')) {
    return
  }

  const shown = new Set()
  let leaving = false

  function show(error) {
    const isUpload = error instanceof UploadError
    if (!axios.isAxiosError(error) && !isUpload) {
      return
    }

    // Leaving the page cancels its requests, which looks like an aborted request or a network error. Uploads are shown
    // anyway, since a signed PDF is downloaded, which looks like leaving the page, right before it is uploaded.
    if (!isUpload && !error.response && (leaving || error.code === 'ECONNABORTED')) {
      return
    }

    // The same message is never shown twice at the same time, e.g. when several requests fail at once.
    const message = messageFor(error)
    if (shown.has(message)) {
      return
    }

    shown.add(message)
    useToast().error(message, { position: 'top', duration: 8000, onDismiss: () => shown.delete(message) })
  }

  window.addEventListener('unhandledrejection', (event) => show(event.reason))

  // Vue takes care of the errors from async click handlers itself, so they never become unhandled rejections.
  const { errorHandler } = app.config
  app.config.errorHandler = (error, ...details) => {
    show(error)

    if (!errorHandler) {
      throw error
    }

    errorHandler(error, ...details)
  }

  function leave() {
    leaving = true
    // The page may also stay, e.g. when the link was to a file that is downloaded.
    setTimeout(() => (leaving = false), 5000)
  }

  window.addEventListener('beforeunload', leave)
  // Safari on iPhone has no beforeunload event.
  window.navigation?.addEventListener('navigate', (event) => event.destination.sameDocument || leave())
}
