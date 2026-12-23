import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import { isInstalledApp, reloadWhenOpenedAgain } from '../../resources/js/modules/installedApp.js'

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
