import axios from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import {
  isInstalledApp,
  newTab,
  refreshWhenOpenedAgain,
  staySignedIn,
  stayInSameWindow,
} from '../../resources/js/modules/installedApp.js'
import {
  forgetNotifications,
  rememberNotifications,
  tappedNotification,
} from '../../resources/js/modules/tappedNotification.js'

vi.mock('../../resources/js/modules/tappedNotification.js', () => ({
  forgetNotifications: vi.fn(),
  rememberNotifications: vi.fn(),
  tappedNotification: vi.fn(async () => null),
}))

const MINUTE = 60 * 1000

afterEach(() => {
  vi.useRealTimers()
  vi.unstubAllGlobals()
  vi.restoreAllMocks()
})

describe('isInstalledApp', () => {
  it.each([true, false])('is told by the display mode (%s)', (matches) => {
    vi.stubGlobal('matchMedia', (query) => ({ matches: matches && query === '(display-mode: standalone)' }))

    expect(isInstalledApp()).toBe(matches)
  })
})

describe('refreshWhenOpenedAgain', () => {
  const setVisibility = (state) => {
    vi.spyOn(document, 'visibilityState', 'get').mockReturnValue(state)
    document.dispatchEvent(new Event('visibilitychange'))
  }

  beforeEach(() => {
    vi.useFakeTimers()
    tappedNotification.mockResolvedValue(null)
  })

  it.each([
    [59, 0],
    [60, 1],
  ])('after %i minutes in the background reloads %i times', async (minutes, times) => {
    const reload = vi.fn()
    refreshWhenOpenedAgain(vi.fn(), reload)

    setVisibility('hidden')
    vi.advanceTimersByTime(minutes * MINUTE)
    setVisibility('visible')
    await vi.runAllTimersAsync()

    expect(reload).toHaveBeenCalledTimes(times)
  })

  it('does not count the time the app is open', async () => {
    const reload = vi.fn()
    refreshWhenOpenedAgain(vi.fn(), reload)

    vi.advanceTimersByTime(120 * MINUTE)
    setVisibility('hidden')
    vi.advanceTimersByTime(MINUTE)
    setVisibility('visible')
    await vi.runAllTimersAsync()

    expect(reload).not.toHaveBeenCalled()
  })

  it.each([1, 120])('opens the page of a tapped notification after %i minutes', async (minutes) => {
    const [visit, reload] = [vi.fn(), vi.fn()]
    refreshWhenOpenedAgain(visit, reload)
    await vi.runAllTimersAsync()

    setVisibility('hidden')
    vi.advanceTimersByTime(minutes * MINUTE)
    tappedNotification.mockResolvedValue('/events')
    setVisibility('visible')
    await vi.runAllTimersAsync()

    expect(rememberNotifications).toHaveBeenCalled()
    expect(visit).toHaveBeenCalledExactlyOnceWith('/events')
    expect(reload).not.toHaveBeenCalled()
  })

  it('opens the page of a tapped notification when the phone had to load the page again', async () => {
    tappedNotification.mockResolvedValue('/events')
    const visit = vi.fn()

    refreshWhenOpenedAgain(visit)
    await vi.runAllTimersAsync()

    expect(visit).toHaveBeenCalledExactlyOnceWith('/events')
  })

  it('waits until the app is shown when the phone loads the page again before that', async () => {
    const visit = vi.fn()
    vi.spyOn(document, 'visibilityState', 'get').mockReturnValue('hidden')
    tappedNotification.mockResolvedValue('/events')
    refreshWhenOpenedAgain(visit)
    await vi.runAllTimersAsync()
    expect(visit).not.toHaveBeenCalled()

    setVisibility('visible')
    await vi.runAllTimersAsync()

    expect(visit).toHaveBeenCalledExactlyOnceWith('/events')
  })

  it('stays on the page when the member has typed something', async () => {
    const visit = vi.fn()
    refreshWhenOpenedAgain(visit)
    await vi.runAllTimersAsync()

    document.body.dispatchEvent(new Event('input', { bubbles: true }))
    setVisibility('hidden')
    tappedNotification.mockResolvedValue('/events')
    setVisibility('visible')
    await vi.runAllTimersAsync()

    expect(visit).not.toHaveBeenCalled()
  })

  it('remembers nothing when the member goes to another page', () => {
    refreshWhenOpenedAgain()
    rememberNotifications.mockClear()

    window.dispatchEvent(new Event('pagehide'))
    setVisibility('hidden')

    expect(forgetNotifications).toHaveBeenCalled()
    expect(rememberNotifications).not.toHaveBeenCalled()
    window.dispatchEvent(new Event('pageshow'))
  })
})

describe('staySignedIn', () => {
  beforeEach(() => sessionStorage.clear())

  it('is done once each time the app is started', async () => {
    const post = vi.spyOn(axios, 'post').mockResolvedValue({ status: 204 })

    await staySignedIn()
    await staySignedIn()

    expect(post).toHaveBeenCalledExactlyOnceWith('/app/stay-signed-in')
  })

  it('is tried again on the next page if it failed', async () => {
    const post = vi.spyOn(axios, 'post').mockRejectedValueOnce(new Error('offline')).mockResolvedValue({ status: 204 })

    await staySignedIn()
    await staySignedIn()

    expect(post).toHaveBeenCalledTimes(2)
  })
})

describe('stayInSameWindow', () => {
  it.each([
    ['/slideshow', '_self'],
    ['https://www.styrkelyft.se/', '_blank'],
  ])('opens %s in %s', (href, target) => {
    document.body.innerHTML = `<a href="${href}" target="_blank"><span>Öppna</span></a>`
    const link = document.querySelector('a')
    link.addEventListener('click', (event) => event.preventDefault())
    stayInSameWindow()

    link.querySelector('span').click()

    expect(link.target).toBe(target)
  })
})

describe('newTab', () => {
  it('opens a tab at once in a browser, and the page in it later', () => {
    vi.stubGlobal('matchMedia', () => ({ matches: false }))
    const tab = { close: vi.fn() }
    const open = vi.spyOn(window, 'open').mockReturnValue(tab)

    const opened = newTab()
    expect(open).toHaveBeenCalledWith('', '_blank')

    opened.open('/arsmote/2026/kallelse')
    expect(tab.location).toBe('/arsmote/2026/kallelse')

    opened.close()
    expect(tab.close).toHaveBeenCalled()
  })

  it('opens no tab in the app', () => {
    vi.stubGlobal('matchMedia', () => ({ matches: true }))
    const open = vi.spyOn(window, 'open')

    newTab().close()

    expect(open).not.toHaveBeenCalled()
  })
})
