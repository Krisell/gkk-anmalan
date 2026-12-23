import { afterEach, beforeAll, beforeEach, describe, expect, it } from 'vite-plus/test'
import { canLoadEarly, loadPagesOnTouch } from '../../resources/js/modules/loadOnTouch.js'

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
  const rules = () =>
    [...document.querySelectorAll('script[type=speculationrules]')].map((s) => JSON.parse(s.textContent))
  const touch = (element, type = 'pointerdown', options = {}) =>
    element.dispatchEvent(new MouseEvent(type, { bubbles: true, button: 0, ...options }))

  beforeAll(() => {
    HTMLScriptElement.supports = (type) => type === 'speculationrules'
    loadPagesOnTouch()
  })

  beforeEach(() => (document.body.innerHTML = ''))
  afterEach(() => touch(document.body))

  it('fetches the page of the link', () => {
    const competitions = link('/competitions')
    touch(competitions.firstChild)

    expect(rules()).toEqual([{ prefetch: [{ urls: [competitions.href], eagerness: 'immediate' }] }])
  })

  it('forgets the page when the finger scrolled instead, or touches something else', () => {
    const competitions = link('/competitions')
    touch(competitions)
    touch(competitions, 'pointercancel')
    expect(rules()).toEqual([])

    touch(competitions)
    touch(document.body)
    expect(rules()).toEqual([])
  })

  it('does nothing for other buttons and other pages', () => {
    touch(link('/competitions'), 'pointerdown', { button: 2 })
    touch(link('/fn/disconnect'))

    expect(rules()).toEqual([])
  })
})
