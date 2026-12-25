import axios from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import {
  forgetNotifications,
  rememberNotifications,
  tappedNotification,
} from '../../resources/js/modules/tappedNotification.js'

const MINUTE = 60

describe('tappedNotification', () => {
  let shown

  beforeEach(() => {
    vi.useFakeTimers({ toFake: ['Date'] })
    shown = []
    navigator.standalone = true
    vi.stubGlobal('Notification', { permission: 'granted' })
    Object.defineProperty(navigator, 'serviceWorker', {
      configurable: true,
      value: { getRegistration: async () => ({ getNotifications: async () => shown.map((tag) => ({ tag })) }) },
    })
  })

  afterEach(() => {
    sessionStorage.clear()
    delete navigator.standalone
    delete navigator.serviceWorker
    vi.useRealTimers()
    vi.unstubAllGlobals()
    vi.restoreAllMocks()
  })

  /** The app is in the background for ten minutes. Each message is given as the number of seconds since it was sent. */
  async function openAgain({ sent, shownBefore = [], shownAfter = [] }) {
    vi.spyOn(axios, 'get').mockResolvedValue({
      data: Object.entries(sent).map(([tag, age]) => ({ tag, age, url: `/${tag}` })),
    })
    shown = shownBefore
    await rememberNotifications()
    vi.advanceTimersByTime(10 * MINUTE * 1000)
    shown = shownAfter

    return tappedNotification()
  }

  it.each([
    ['arrived in the meantime and is gone', { sent: { a: MINUTE } }, '/a'],
    ['was there before and is gone', { sent: { a: 60 * MINUTE }, shownBefore: ['a'] }, '/a'],
    ['is the only one that is gone', { sent: { a: 2 * MINUTE, b: MINUTE }, shownAfter: ['b'] }, '/a'],
    ['was sent right before the app was closed', { sent: { a: 10 * MINUTE + 5 } }, '/a'],
  ])('opens the notification that %s', async (_, given, url) => {
    expect(await openAgain(given)).toBe(url)
  })

  it.each([
    ['nothing was sent', { sent: {} }],
    ['it is still in the list', { sent: { a: MINUTE }, shownAfter: ['a'] }],
    ['it was gone already when the app was closed', { sent: { a: 60 * MINUTE } }],
  ])('opens nothing when %s', async (_, given) => {
    expect(await openAgain(given)).toBeNull()
  })

  it('opens nothing when the server can not be reached', async () => {
    vi.spyOn(axios, 'get').mockRejectedValue(new Error('offline'))

    await rememberNotifications()

    expect(await tappedNotification()).toBeNull()
  })

  it('opens the same notification only once', async () => {
    expect(await openAgain({ sent: { a: MINUTE } })).toBe('/a')
    expect(await tappedNotification()).toBeNull()
  })

  it('opens nothing when the member went to another page instead', async () => {
    const get = vi.spyOn(axios, 'get')
    const remembered = rememberNotifications()
    forgetNotifications()
    await remembered

    expect(await tappedNotification()).toBeNull()
    expect(get).not.toHaveBeenCalled()
  })

  it.each([
    ['on other phones and computers', () => delete navigator.standalone],
    ['when notifications are off', () => (Notification.permission = 'default')],
  ])('asks for nothing %s', async (_, change) => {
    const get = vi.spyOn(axios, 'get')
    change()
    await rememberNotifications()

    expect(await tappedNotification()).toBeNull()
    expect(get).not.toHaveBeenCalled()
  })
})
