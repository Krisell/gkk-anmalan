import axios from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import {
  isInstalledApp,
  newTab,
  reloadWhenOpenedAgain,
  staySignedIn,
  stayInSameWindow,
} from '../../resources/js/modules/installedApp.js'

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

describe('reloadWhenOpenedAgain', () => {
  const setVisibility = (state) => {
    vi.spyOn(document, 'visibilityState', 'get').mockReturnValue(state)
    document.dispatchEvent(new Event('visibilitychange'))
  }

  beforeEach(() => vi.useFakeTimers())

  it.each([
    [59, 0],
    [60, 1],
  ])('after %i minutes in the background reloads %i times', (minutes, times) => {
    const reload = vi.fn()
    reloadWhenOpenedAgain(reload)

    setVisibility('hidden')
    vi.advanceTimersByTime(minutes * MINUTE)
    setVisibility('visible')

    expect(reload).toHaveBeenCalledTimes(times)
  })

  it('does not count the time the app is open', () => {
    const reload = vi.fn()
    reloadWhenOpenedAgain(reload)

    vi.advanceTimersByTime(120 * MINUTE)
    setVisibility('hidden')
    vi.advanceTimersByTime(MINUTE)
    setVisibility('visible')

    expect(reload).not.toHaveBeenCalled()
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
