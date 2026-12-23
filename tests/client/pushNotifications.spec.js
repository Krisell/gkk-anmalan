import fs from 'node:fs'
import axios from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import { status, turnOn } from '../../resources/js/modules/pushNotifications.js'

const subscription = { endpoint: 'https://web.push.apple.com/1', toJSON: () => ({ endpoint: subscription.endpoint }) }
let pushManager
let post

beforeEach(() => {
  pushManager = { getSubscription: vi.fn(async () => null), subscribe: vi.fn(async () => subscription) }
  const registration = { pushManager }
  vi.stubGlobal('PushManager', class {})
  vi.stubGlobal('Notification', { permission: 'default', requestPermission: vi.fn(async () => 'granted') })
  Object.defineProperty(navigator, 'serviceWorker', {
    configurable: true,
    value: { getRegistration: async () => registration, register: vi.fn(), ready: Promise.resolve(registration) },
  })
  post = vi.spyOn(axios, 'post').mockResolvedValue({})
})

afterEach(() => {
  delete navigator.serviceWorker
  vi.unstubAllGlobals()
  vi.restoreAllMocks()
})

describe('status', () => {
  it('is unsupported on an iPhone when the site is not on the home screen', async () => {
    vi.stubGlobal('PushManager', undefined)
    delete window.PushManager

    expect(await status()).toBe('unsupported')
  })

  it('is blocked when the member has said no', async () => {
    Notification.permission = 'denied'

    expect(await status()).toBe('blocked')
  })

  it('is off without a subscription', async () => {
    expect(await status()).toBe('off')
    expect(post).not.toHaveBeenCalled()
  })

  it('is on with a subscription, and tells the server in case it has lost it', async () => {
    pushManager.getSubscription.mockResolvedValue(subscription)

    expect(await status()).toBe('on')
    expect(post).toHaveBeenCalledWith('/push-subscriptions', { endpoint: subscription.endpoint })
  })
})

describe('turnOn', () => {
  it('subscribes with the key of the site and saves the device', async () => {
    expect(await turnOn('-_8')).toBe('on')

    expect(pushManager.subscribe).toHaveBeenCalledWith({
      userVisibleOnly: true,
      applicationServerKey: new Uint8Array([251, 255]),
    })
    expect(post).toHaveBeenCalledWith('/push-subscriptions', { endpoint: subscription.endpoint })
  })

  it.each([
    ['denied', 'blocked'],
    ['default', 'off'],
  ])('does nothing when the answer is %s', async (permission, state) => {
    Notification.requestPermission.mockResolvedValue(permission)

    expect(await turnOn('-_8')).toBe(state)
    expect(pushManager.subscribe).not.toHaveBeenCalled()
  })
})

describe('the service worker', () => {
  /** Runs public/sw.js, and returns what it does at an event. */
  function serviceWorker(self) {
    const listeners = {}
    // oxlint-disable-next-line typescript/no-implied-eval
    new Function('self', fs.readFileSync('public/sw.js', 'utf8'))({
      ...self,
      addEventListener: (name, listener) => (listeners[name] = listener),
    })

    return listeners
  }

  it.each([
    ['', vi.fn()],
    [', also when the number on the icon fails', vi.fn().mockRejectedValue(new Error('Not allowed'))],
    [', also without numbers on icons', undefined],
  ])('shows the notification that arrives, and tells the open pages%s', async (_, setAppBadge) => {
    const showNotification = vi.fn()
    const page = { postMessage: vi.fn() }
    const waitUntil = vi.fn()
    const message = { title: 'Ny tävling: Serie 1', body: 'Anmäl dig', data: { url: '/competitions/1', unread: 3 } }

    serviceWorker({
      registration: { showNotification },
      clients: { matchAll: async () => [page] },
      navigator: { setAppBadge },
    }).push({
      data: { json: () => message },
      waitUntil,
    })
    await waitUntil.mock.calls[0][0]

    expect(showNotification).toHaveBeenCalledWith('Ny tävling: Serie 1', { body: 'Anmäl dig', data: message.data })
    expect(page.postMessage).toHaveBeenCalledWith('notifications-changed')
    if (setAppBadge) {
      expect(setAppBadge).toHaveBeenCalledExactlyOnceWith(3)
    }
  })

  async function tap({ opened, windows }) {
    const clients = { openWindow: vi.fn(async () => opened), matchAll: async () => windows }
    const notification = { close: vi.fn(), data: { url: '/competitions/1' } }
    const waitUntil = vi.fn()

    serviceWorker({ clients }).notificationclick({ notification, waitUntil })
    await waitUntil.mock.calls[0][0]

    expect(clients.openWindow).toHaveBeenCalledWith('/competitions/1')
    expect(notification.close).toHaveBeenCalled()
  }

  it('opens the page of the notification', async () => {
    const other = { navigate: vi.fn() }

    await tap({ opened: {}, windows: [other] })

    expect(other.navigate).not.toHaveBeenCalled()
  })

  it('opens the page in the app that is already running on an iPhone, where no new window can be opened', async () => {
    const app = { navigate: vi.fn() }

    await tap({ opened: null, windows: [app] })

    expect(app.navigate).toHaveBeenCalledWith('/competitions/1')
  })
})
