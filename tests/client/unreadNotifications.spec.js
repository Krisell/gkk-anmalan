import axios from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import * as installedApp from '../../resources/js/modules/installedApp.js'
import {
  notificationsChanged,
  showOnAppIcon,
  watchUnreadNotifications,
} from '../../resources/js/modules/unreadNotifications.js'

describe('watchUnreadNotifications', () => {
  let count
  let get
  let worker

  beforeEach(() => {
    count = null
    worker = new EventTarget()
    Object.defineProperty(navigator, 'serviceWorker', { configurable: true, value: worker })
    get = vi.spyOn(axios, 'get').mockResolvedValue({ data: { count: 2 } })
  })

  afterEach(() => {
    delete navigator.serviceWorker
    vi.restoreAllMocks()
  })

  const watch = ({ inApp = false } = {}) => {
    vi.spyOn(installedApp, 'isInstalledApp').mockReturnValue(inApp)
    watchUnreadNotifications((unread) => (count = unread))
  }

  it('asks for the number when one was sent from the page', async () => {
    watch()
    expect(get).not.toHaveBeenCalled()

    notificationsChanged()
    await vi.waitFor(() => expect(count).toBe(2))
  })

  it('asks for the number when one arrives on the device', async () => {
    watch()
    worker.dispatchEvent(new MessageEvent('message', { data: 'something else' }))
    expect(get).not.toHaveBeenCalled()

    worker.dispatchEvent(new MessageEvent('message', { data: 'notifications-changed' }))
    await vi.waitFor(() => expect(count).toBe(2))
  })

  it('asks for the number when the browser shows a saved page', async () => {
    watch()
    window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true }))
    await vi.waitFor(() => expect(count).toBe(2))
  })

  it('asks for the number when the member returns, but only in the app', async () => {
    watch()
    document.dispatchEvent(new Event('visibilitychange'))
    expect(get).not.toHaveBeenCalled()

    watch({ inApp: true })
    document.dispatchEvent(new Event('visibilitychange'))
    await vi.waitFor(() => expect(count).toBe(2))
  })

  it('keeps the number without a connection', async () => {
    get.mockRejectedValue(new Error('Network Error'))
    watch()
    notificationsChanged()
    await vi.waitFor(() => expect(get).toHaveBeenCalled())
    expect(count).toBeNull()
  })
})

describe('the number on the icon of the app', () => {
  afterEach(() => {
    delete navigator.setAppBadge
    vi.restoreAllMocks()
  })

  it('is only set in the app', async () => {
    const setAppBadge = vi.fn()
    navigator.setAppBadge = setAppBadge
    await showOnAppIcon(2)
    expect(setAppBadge).not.toHaveBeenCalled()

    vi.spyOn(installedApp, 'isInstalledApp').mockReturnValue(true)
    await showOnAppIcon(2)
    expect(setAppBadge).toHaveBeenCalledExactlyOnceWith(2)
  })

  it('is left out on phones that do not have it or do not allow it', async () => {
    vi.spyOn(installedApp, 'isInstalledApp').mockReturnValue(true)
    await expect(showOnAppIcon(2)).resolves.toBeUndefined()

    navigator.setAppBadge = vi.fn().mockRejectedValue(new Error('Not allowed'))
    await expect(showOnAppIcon(2)).resolves.toBeUndefined()
  })
})
