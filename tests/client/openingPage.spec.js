import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import { markOpeningPages } from '../../resources/js/modules/openingPage.js'

describe('what is pressed stays marked until the next page is shown', () => {
  const add = (html) => {
    document.body.innerHTML = html
    return document.body.firstElementChild
  }
  const send = (element, type, options = {}) =>
    element.dispatchEvent(new MouseEvent(type, { bubbles: true, cancelable: true, button: 0, ...options }))
  const click = (element, options) => {
    // jsdom can't open pages, and says so in the console.
    window.addEventListener('click', (event) => event.preventDefault(), { once: true })
    send(element, 'click', options)
  }
  const isMarked = (element) => element.dataset.opening !== undefined

  beforeAll(() => markOpeningPages())
  beforeEach(() => vi.useFakeTimers())
  afterEach(() => {
    window.dispatchEvent(new Event('pageshow'))
    vi.useRealTimers()
  })

  it('marks a link while the finger is down, and keeps it marked after the click', () => {
    const link = add('<a href="/events"><span>Funktionärsanmälan</span></a>')
    send(link.firstChild, 'pointerdown')
    expect(isMarked(link)).toBe(false)
    vi.advanceTimersByTime(60)
    expect(isMarked(link)).toBe(true)

    send(link.firstChild, 'pointerup')
    click(link.firstChild)
    vi.advanceTimersByTime(5000)
    expect(isMarked(link)).toBe(true)

    // It was a link to a file.
    vi.advanceTimersByTime(3000)
    expect(isMarked(link)).toBe(false)
  })

  it('is not marked when the finger scrolls the page, or is lifted somewhere else', () => {
    const link = add('<a href="/events">Funktionärsanmälan</a>')
    send(link, 'pointerdown')
    send(link, 'pointercancel')
    vi.advanceTimersByTime(60)
    expect(isMarked(link)).toBe(false)

    send(link, 'pointerdown')
    vi.advanceTimersByTime(60)
    send(document.body, 'pointerup')
    vi.advanceTimersByTime(100)
    expect(isMarked(link)).toBe(false)
  })

  it('marks the whole card of a link that covers it, but not for another link in the card', () => {
    const card = add(
      '<div class="pressable"><a class="card-link" href="/events/1">SM</a><a href="/events">Alla</a></div>',
    )
    click(card.firstChild)
    expect(isMarked(card)).toBe(true)

    click(card.lastChild)
    expect(isMarked(card)).toBe(false)
    expect(isMarked(card.lastChild)).toBe(true)
  })

  const inertia = (name, visit = {}) =>
    document.dispatchEvent(new CustomEvent(`inertia:${name}`, { detail: { visit: { method: 'get', ...visit } } }))

  it('marks the row when code opens the page, until the page is shown', () => {
    const row = add('<table><tr class="pressable"><td>SM</td></tr></table>').querySelector('tr')
    row.addEventListener('click', () => inertia('before'))
    click(row.firstChild)
    vi.advanceTimersByTime(5000)
    expect(isMarked(row)).toBe(true)

    inertia('navigate')
    expect(isMarked(row)).toBe(false)
  })

  it('marks the button that saves something until it is saved, but not for what happens in the background', () => {
    const button = add('<button>Spara</button>')
    button.addEventListener('click', () => inertia('before', { method: 'post' }))
    click(button)
    inertia('finish', { prefetch: true })
    expect(isMarked(button)).toBe(true)
    inertia('finish', { method: 'post' })
    expect(isMarked(button)).toBe(false)

    const other = add('<button>Visa</button>')
    other.addEventListener('click', () => inertia('before', { async: true }))
    click(other)
    expect(isMarked(other)).toBe(false)
  })

  it('is not marked any more when the member comes back to the page', () => {
    const link = add('<a href="/events">Funktionärsanmälan</a>')
    click(link)
    window.dispatchEvent(new Event('pageshow'))
    expect(isMarked(link)).toBe(false)
  })

  it.each([
    ['a new tab', '<a href="/events" target="_blank">Länk</a>', {}],
    ['a new tab with the keyboard', '<a href="/events">Länk</a>', { metaKey: true }],
    ['a file', '<a href="/events" download>Länk</a>', {}],
    ['another site', '<a href="https://example.com/">Länk</a>', {}],
    ['a part of the same page', '<a href="#top">Länk</a>', {}],
  ])('does nothing for %s', (_, html, options) => {
    const link = add(html)
    send(link, 'pointerdown', options)
    vi.advanceTimersByTime(60)
    click(link, options)
    expect(isMarked(link)).toBe(false)
  })
})
