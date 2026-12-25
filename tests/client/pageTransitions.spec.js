import { describe, expect, test } from 'vite-plus/test'
import { direction, transitionFor } from '../../resources/js/modules/pageTransitions.js'

describe('which way the page moves in the app', () => {
  test.each([
    ['/insidan', '/competitions', 'forward'],
    ['/competitions', '/competitions/5', 'forward'],
    ['/competitions/5', '/competitions', 'back'],
    ['/competitions/5', '/insidan', 'back'],
    ['/competitions', '/events', null],
    ['/events', '/events-archive', null],
    ['/insidan', '/insidan', null],
    [null, '/insidan', null],
  ])('%s to %s: %s', (from, to, way) => {
    expect(direction(from, to)).toBe(way)
  })
})

describe('when the change of page is animated', () => {
  test('to another page', () => expect(transitionFor('/events')).toBeTypeOf('function'))

  test.each([
    ['the same page', window.location.href, {}],
    ['saving', '/events', { method: 'post' }],
    ['the background', '/events', { async: true }],
  ])('not for %s', (_, href, options) => expect(transitionFor(href, options)).toBe(false))
})
