import { router } from '@inertiajs/vue3'
import { beforeAll, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import { canLoadEarly, loadPagesOnTouch } from '../../resources/js/modules/loadOnTouch.js'
import { prefetchPage } from '../../resources/js/modules/prefetchPage.js'

function link(href, attributes = {}) {
  const element = Object.assign(document.createElement('a'), { href, ...attributes })
  element.innerHTML = '<span>Länk</span>'
  document.body.append(element)

  return element
}

describe('the pages that are fetched when their links are touched', () => {
  it.each([
    '/insidan',
    '/competitions',
    '/competitions/12',
    '/events/3',
    '/admin/accounts',
    '/admin/events/3',
    '/medlem',
  ])('includes %s', (path) => expect(canLoadEarly(link(path))).toBe(true))

  it.each([
    '/fn/invoices/email/12',
    '/fn/disconnect',
    '/notifications',
    '/notifications/01a2a3b7-c034-75ba-920a-f67d7aa1e2ca',
    '/auth/google',
    '/admin/minutes/new?copy=2',
    '/dm2026/inbjudan.pdf',
    'https://example.com/competitions',
  ])('does not include %s', (path) => expect(canLoadEarly(link(path))).toBe(false))

  it('does not include links to files and new tabs', () => {
    expect(canLoadEarly(link('/competitions', { target: '_blank' }))).toBe(false)
    expect(canLoadEarly(link('/competitions', { download: 'fil' }))).toBe(false)
  })
})

describe('loading a page when its link is touched', () => {
  const cancel = vi.fn()
  const touch = (element, type = 'pointerdown', options = {}) =>
    element.dispatchEvent(new MouseEvent(type, { bubbles: true, button: 0, ...options }))

  beforeAll(() => loadPagesOnTouch(prefetchPage))

  beforeEach(() => {
    document.body.innerHTML = ''
    vi.restoreAllMocks()
    touch(document.body)
    cancel.mockClear()
    vi.spyOn(router, 'prefetch').mockImplementation((_, options) => options.onCancelToken({ cancel }))
    vi.spyOn(router, 'flush').mockImplementation(() => {})
  })

  it('fetches the page of the link', () => {
    const competitions = link('/competitions')
    touch(competitions.firstChild)

    expect(router.prefetch).toHaveBeenCalledExactlyOnceWith(competitions.href, expect.anything(), expect.anything())
  })

  it('forgets the page when the finger scrolled instead, or touches something else', () => {
    const competitions = link('/competitions')
    touch(competitions)
    touch(competitions, 'pointercancel')
    expect(cancel).toHaveBeenCalledTimes(1)
    expect(router.flush).toHaveBeenLastCalledWith(competitions.href)

    touch(competitions)
    touch(document.body)
    expect(cancel).toHaveBeenCalledTimes(2)
  })

  it('does not cancel a page that is being opened', () => {
    touch(link('/competitions'))
    document.dispatchEvent(new CustomEvent('inertia:before', { detail: { visit: { method: 'get' } } }))
    touch(document.body)

    expect(cancel).not.toHaveBeenCalled()
  })

  it('has the browser fetch the landing page, which is not loaded by Inertia', () => {
    window.history.replaceState({}, '', '/klubbrekord')
    HTMLScriptElement.supports = () => true
    const rules = () => document.querySelector('script[type=speculationrules]')?.textContent
    const landing = link('/')
    touch(landing)
    expect(rules()).toContain(landing.href)
    expect(router.prefetch).not.toHaveBeenCalled()

    touch(document.body)
    expect(rules()).toBeUndefined()
    window.history.replaceState({}, '', '/')
  })

  it('does nothing for other buttons and other pages', () => {
    touch(link('/competitions'), 'pointerdown', { button: 2 })
    touch(link('/fn/disconnect'))

    expect(router.prefetch).not.toHaveBeenCalled()
  })
})
