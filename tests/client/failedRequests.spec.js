import { AxiosError } from 'axios'
import { createApp, h } from 'vue'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import { showFailedRequests } from '../../resources/js/modules/failedRequests.js'
import { UploadError } from '../../resources/js/modules/FirebaseFileUpload.js'

const NOT_SAVED = 'Något gick fel, och ändringen kanske inte sparades. Försök igen.'

const failed = (status = 500, method = 'post') =>
  new AxiosError('Request failed', 'ERR_BAD_RESPONSE', { method }, {}, { status })
const noResponse = (code = 'ERR_NETWORK') => new AxiosError('Network Error', code, { method: 'post' }, {})

const messages = () => [...document.querySelectorAll('.v-toast__item')].map((toast) => toast.textContent)

// jsdom has no PromiseRejectionEvent.
const reject = (reason) => window.dispatchEvent(Object.assign(new Event('unhandledrejection'), { reason }))

describe('messages for failed requests', () => {
  let listeners
  let inertiaListeners
  let app

  // An app with a button whose click handler fails, as an async method in a component does.
  function start({ error, errorHandler } = {}) {
    app = createApp({ render: () => h('button', { onClick: async () => await error }, 'Spara') })
    app.config.errorHandler = errorHandler
    showFailedRequests(app)
    app.mount(document.body.appendChild(document.createElement('div')))
  }

  beforeEach(() => {
    vi.useFakeTimers()
    listeners = vi.spyOn(window, 'addEventListener')
    inertiaListeners = vi.spyOn(document, 'addEventListener')
  })

  afterEach(() => {
    app.unmount()
    listeners.mock.calls.forEach(([event, listener]) => window.removeEventListener(event, listener))
    inertiaListeners.mock.calls.forEach(([event, listener]) => document.removeEventListener(event, listener))
    vi.restoreAllMocks()
    vi.useRealTimers()
    document.head.innerHTML = ''
    document.body.innerHTML = ''
  })

  it('shows that a change may not have been saved', () => {
    start()
    reject(failed())

    expect(messages()).toEqual([NOT_SAVED])
  })

  it('says something else when nothing was to be saved', () => {
    start()
    reject(failed(500, 'get'))

    expect(messages()).toEqual(['Något gick fel, och uppgifterna kunde inte hämtas. Försök igen.'])
  })

  it.each([401, 419])('asks for a reload when the session has expired (%i)', (status) => {
    start()
    reject(failed(status))

    expect(messages()).toEqual([
      'Sidan har varit öppen för länge. Ladda om den och försök igen. Du kan behöva logga in på nytt.',
    ])
  })

  it('shows when the server could not be reached', () => {
    start()
    reject(noResponse())

    expect(messages()).toEqual([NOT_SAVED])
  })

  it('shows that a file could not be uploaded', () => {
    start()
    reject(new UploadError('Some error', { cause: { code: 'storage/unauthorized' } }))

    expect(messages()).toEqual(['Filen kunde inte laddas upp. Försök igen.'])
  })

  it('asks for a reload when the session had expired before an upload', () => {
    start()
    reject(new UploadError('Some error', { cause: failed(401, 'get') }))

    expect(messages()).toEqual([
      'Sidan har varit öppen för länge. Ladda om den och försök igen. Du kan behöva logga in på nytt.',
    ])
  })

  it('leaves other errors alone', () => {
    start()
    reject(new Error('Something else'))
    reject(undefined)

    expect(messages()).toEqual([])
  })

  it('shows the same message once at a time', () => {
    start()
    reject(failed())
    reject(failed(503))
    expect(messages()).toEqual([NOT_SAVED])

    vi.advanceTimersByTime(9000)
    expect(messages()).toEqual([])

    reject(failed())
    expect(messages()).toEqual([NOT_SAVED])
  })

  it('shows nothing for requests cancelled by leaving the page', () => {
    start()
    reject(noResponse('ECONNABORTED'))
    window.dispatchEvent(new Event('beforeunload'))
    reject(noResponse())
    expect(messages()).toEqual([])

    // The page stayed, e.g. because the link was to a file.
    vi.advanceTimersByTime(5000)
    reject(noResponse())
    expect(messages()).toEqual([NOT_SAVED])
  })

  it('shows a failed upload right after a download, which looks like leaving the page', () => {
    start()
    window.dispatchEvent(new Event('beforeunload'))
    reject(new UploadError('Some error'))

    expect(messages()).toEqual(['Filen kunde inte laddas upp. Försök igen.'])
  })

  it('shows nothing on a screen that nobody watches', () => {
    document.head.innerHTML = '<meta name="unattended-screen">'
    start()
    reject(failed())

    expect(messages()).toEqual([])
  })

  it('shows errors that Vue catches, and passes them on to Sentry', async () => {
    const error = failed()
    const errorHandler = vi.fn()
    start({ error: Promise.reject(error), errorHandler })
    document.querySelector('button').click()
    await vi.advanceTimersByTimeAsync(0)

    expect(messages()).toEqual([NOT_SAVED])
    expect(errorHandler).toHaveBeenCalledWith(error, expect.anything(), expect.any(String))
  })
  describe('Inertia visits', () => {
    const inertia = (name, detail) => {
      const event = new CustomEvent(`inertia:${name}`, { cancelable: true, detail })
      document.dispatchEvent(event)
      return event
    }
    const visit = (method, options) =>
      inertia('before', { visit: { method, url: new URL('https://goteborgkk.se/admin/news'), ...options } })
    const answer = (status, headers = {}) => inertia('httpException', { response: { status, headers } })

    it('shows that a change may not have been saved, instead of the answer in a dialog', () => {
      start()
      visit('post')

      expect(answer(500).defaultPrevented).toBe(true)
      expect(messages()).toEqual([NOT_SAVED])
    })

    it('asks for a reload when the session has expired', () => {
      start()
      visit('post')
      answer(419)

      expect(messages()).toEqual([expect.stringContaining('Ladda om den')])
    })

    it("leaves the site's own error pages to Inertia", () => {
      start()
      visit('get')

      expect(answer(404, { 'x-inertia': 'true' }).defaultPrevented).toBe(false)
      expect(messages()).toEqual([])
    })

    it('says nothing about a page that was only fetched early', () => {
      start()
      visit('get', { prefetch: true })

      expect(inertia('networkError', { error: new Error('Network error') }).defaultPrevented).toBe(true)
      expect(answer(500).defaultPrevented).toBe(true)
      expect(messages()).toEqual([])
    })

    it('shows when the server could not be reached, but not when the page is being left', () => {
      start()
      visit('post')
      window.dispatchEvent(new Event('beforeunload'))
      inertia('networkError', { error: new Error('Network error') })
      expect(messages()).toEqual([])

      vi.advanceTimersByTime(5000)
      expect(inertia('networkError', { error: new Error('Network error') }).defaultPrevented).toBe(true)
      expect(messages()).toEqual([NOT_SAVED])
    })
  })
})
