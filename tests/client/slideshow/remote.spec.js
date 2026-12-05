import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import {
  COMMAND_MAX_AGE_MS,
  PRESENCE_TIMEOUT_MS,
  controlOrder,
  inRotation,
  isFreshCommand,
  messageShown,
  nextInRotation,
  normalizeControl,
  onlineScreens,
  pageLabel,
  pageUrl,
  rotation,
  slideKey,
  slideLabel,
} from '../../../resources/js/components/Slideshow/remote.js'

describe('normalizeControl', () => {
  it('rotates as usual when nothing has been set', () => {
    const rotating = {
      paused: false,
      slide: null,
      message: null,
      page: null,
      footer: true,
      clock: false,
      rotation: {},
    }
    expect(normalizeControl(null)).toEqual(rotating)
    expect(
      normalizeControl({
        paused: 'yes',
        slide: 'slide-x',
        message: { text: '   ' },
        page: { url: 'javascript:alert(1)' },
      }),
    ).toEqual(rotating)
  })

  it('reads what the live control saved', () => {
    expect(normalizeControl({ paused: true, slide: 'slide-12', message: { id: 'm1', text: ' Stänger 21! ' } })).toEqual(
      {
        paused: true,
        slide: 'slide-12',
        message: { id: 'm1', text: 'Stänger 21!', until: null },
        page: null,
        footer: true,
        clock: false,
        rotation: {},
      },
    )
    expect(normalizeControl({ slide: 'records' }).slide).toBe('records')
    expect(normalizeControl({ slide: 'dm2026' }).slide).toBe('dm2026')
    expect(normalizeControl({ slide: 'swish' }).slide).toBe('swish')
    expect(normalizeControl({ slide: 'gm2027' }).slide).toBe('gm2027')
    expect(normalizeControl({ slide: 'swishx' }).slide).toBeNull()
  })

  it('hides the bottom bar only when asked, and shows the clock on its own only when asked', () => {
    expect(normalizeControl({ footer: false, clock: true })).toMatchObject({ footer: false, clock: true })
    expect(normalizeControl({ footer: 0, clock: 'yes' })).toMatchObject({ footer: true, clock: false })
  })

  it('cuts long messages', () => {
    expect(normalizeControl({ message: { text: 'x'.repeat(500) } }).message.text).toHaveLength(120)
  })

  it('reads when a message clears by itself', () => {
    const message = (fields) => normalizeControl({ message: { id: 'm1', text: 'Hej', ...fields } }).message
    expect(message({ at: 1000, duration: 30000 }).until).toBe(31000)
    expect(message({ at: 1000 }).until).toBeNull()
    expect(message({ at: '1000', duration: 30000 }).until).toBeNull()
    expect(message({ at: 1000, duration: -1 }).until).toBeNull()
    expect(message({ at: 1000, duration: 10 * 3600000 }).until).toBeNull()
  })
})

describe('messageShown', () => {
  it('shows a message until it is taken down, or until its time is up', () => {
    expect(messageShown(null, 0)).toBe(false)
    expect(messageShown({ text: 'Hej', until: null }, 10 ** 13)).toBe(true)
    expect(messageShown({ text: 'Hej', until: 31000 }, 30999)).toBe(true)
    expect(messageShown({ text: 'Hej', until: 31000 }, 31000)).toBe(false)
  })
})

describe('web pages', () => {
  it('shows only https pages', () => {
    expect(pageUrl(' https://se.powerliftinglive.com/screen?id=3001 ')).toBe(
      'https://se.powerliftinglive.com/screen?id=3001',
    )
    expect(pageUrl('se.powerliftinglive.com')).toBe('https://se.powerliftinglive.com/')
    expect(pageUrl('www.example.com/a?b=1')).toBe('https://www.example.com/a?b=1')
    expect(pageUrl('HTTP://example.com/page')).toBe('https://example.com/page')
    expect(pageUrl('ftp://example.com')).toBeNull()
    expect(pageUrl('javascript:alert(1)')).toBeNull()
    expect(pageUrl('data:text/html,<p>hi</p>')).toBeNull()
    expect(pageUrl('https://')).toBeNull()
    expect(pageUrl(`https://example.com/${'x'.repeat(2000)}`)).toBeNull()
    expect(pageUrl(42)).toBeNull()
  })

  it('reads the page the live control saved', () => {
    expect(normalizeControl({ page: { id: 'p1', url: 'https://example.com/a' } }).page).toEqual({
      id: 'p1',
      url: 'https://example.com/a',
    })
  })

  it('names a page by its address', () => {
    expect(pageLabel('https://example.com/')).toBe('Webbsida: example.com')
    expect(pageLabel('https://example.com/live/3001?x=1')).toBe('Webbsida: example.com/live/3001')
  })
})

describe('slides', () => {
  // After the Christmas party, whose slide is in the rotation by default only until then.
  beforeEach(() => {
    vi.useFakeTimers()
    vi.setSystemTime(new Date('2026-12-10T12:00:00'))
  })
  afterEach(() => vi.useRealTimers())

  it('has a stable key for each slide, including the club records', () => {
    expect(slideKey({ type: 'Klubbrekord', data: {} })).toBe('records')
    expect(slideKey({ id: 7, type: 'Slide', data: {} })).toBe('slide-7')
    expect(slideKey({ type: 'Dm2026', data: {} })).toBe('dm2026')
    expect(slideKey({ type: 'Swish', data: {} })).toBe('swish')
  })

  it('has all the slides, with the club records, visible slides and house rules in the rotation by default', () => {
    const slides = [
      { id: 1, type: 'Slide', data: {}, is_visible: true },
      { id: 2, type: 'Slide', data: {}, is_visible: false },
    ]
    const all = rotation(slides)
    expect(all.map(slideKey)).toEqual([
      'records',
      'slide-1',
      'slide-2',
      'sm2027',
      'lokalregler',
      'dm2026',
      'swish',
      'gm2027',
      'julfest2026',
      'wrapped2026',
    ])
    expect(all.filter((slide) => inRotation(slide, null)).map(slideKey)).toEqual([
      'records',
      'slide-1',
      'sm2027',
      'lokalregler',
    ])
    expect(rotation(null)).toHaveLength(8)
  })

  it('follows the rotation chosen in the live control, and the defaults for the rest', () => {
    const all = rotation([
      { id: 1, type: 'Slide', data: {}, is_visible: true },
      { id: 2, type: 'Slide', data: {}, is_visible: false },
    ])
    const control = normalizeControl({ rotation: { records: false, 'slide-2': true, dm2026: true, 'bad key': true } })
    expect(control.rotation).toEqual({ records: false, 'slide-2': true, dm2026: true })
    expect(all.filter((slide) => inRotation(slide, control)).map(slideKey)).toEqual([
      'slide-1',
      'slide-2',
      'sm2027',
      'lokalregler',
      'dm2026',
    ])
  })

  it('rotates the competition results after the club records, only when there are any', () => {
    const all = rotation([{ id: 1, type: 'Slide', data: {}, is_visible: true }], [], [{ id: 5 }])
    expect(all.map(slideKey)).toEqual([
      'records',
      'results',
      'slide-1',
      'sm2027',
      'lokalregler',
      'dm2026',
      'swish',
      'gm2027',
      'julfest2026',
      'wrapped2026',
    ])
    expect(inRotation(all[1], null)).toBe(true)
    expect(all[1].data.results).toEqual([{ id: 5 }])
    expect(slideLabel(all[1])).toBe('Senaste tävlingsresultaten')
    expect(rotation([], [], []).map(slideKey)).not.toContain('results')
    expect(rotation([], [], null).map(slideKey)).not.toContain('results')
  })

  it('gives the club records slide the records and how many were broken in the last year', () => {
    const records = rotation([], [{ id: 3 }], [], 12)[0]
    expect(records.data).toEqual({ records: [{ id: 3 }], recordsBroken: 12 })
  })

  it('rotates the Christmas party slide by default until the party', () => {
    vi.setSystemTime(new Date('2026-12-05T20:00:00'))
    const party = rotation([]).find((slide) => slide.type === 'Julfest2026')
    expect(inRotation(party, null)).toBe(true)
    expect(slideLabel(party)).toBe('Julfest 2026')

    const wrapped = rotation([]).find((slide) => slide.type === 'Wrapped2026')
    expect(inRotation(wrapped, null)).toBe(false)
    expect(slideLabel(wrapped)).toBe('GKK Wrapped 2026')
    expect(normalizeControl({ slide: 'wrapped2026' }).slide).toBe('wrapped2026')
    expect(inRotation(party, normalizeControl({ rotation: { julfest2026: false } }))).toBe(false)

    vi.setSystemTime(new Date('2026-12-06T08:00:00'))
    expect(
      inRotation(
        rotation([]).find((slide) => slide.type === 'Julfest2026'),
        null,
      ),
    ).toBe(false)
  })

  it('lists the DM, Swish, GM, Christmas party and Wrapped slides first in the live control', () => {
    const all = rotation([{ id: 1, type: 'Slide', data: {}, is_visible: true }])
    expect(controlOrder(all).map(slideKey)).toEqual([
      'dm2026',
      'swish',
      'gm2027',
      'julfest2026',
      'wrapped2026',
      'records',
      'slide-1',
      'sm2027',
      'lokalregler',
    ])
  })

  it('steps past the slides that are not in the rotation', () => {
    // records, slide-1, sm2027, lokalregler, dm2026, swish, gm2027, julfest2026, wrapped2026
    const all = rotation([{ id: 1, type: 'Slide', data: {}, is_visible: true }])
    expect(nextInRotation(all, 0)).toBe(1)
    expect(nextInRotation(all, 1)).toBe(2) // on to the SM bench clubs
    expect(nextInRotation(all, 2)).toBe(3) // on to the house rules
    expect(nextInRotation(all, 3)).toBe(0) // past the DM, Swish and GM slides, back to the club records
    expect(nextInRotation(all, 4)).toBe(0) // from the DM welcome when let go
    expect(nextInRotation(all, 0, -1)).toBe(3)

    // A competition day: only the DM welcome and the Swish slide.
    const off = { records: false, 'slide-1': false, sm2027: false, lokalregler: false, dm2026: true, swish: true }
    const competition = normalizeControl({ rotation: off })
    expect(nextInRotation(all, 0, 1, competition)).toBe(4)
    expect(nextInRotation(all, 4, 1, competition)).toBe(5)
    expect(nextInRotation(all, 5, 1, competition)).toBe(4)

    // Nothing in the rotation.
    const none = normalizeControl({ rotation: Object.fromEntries(all.map((slide) => [slideKey(slide), false])) })
    expect(nextInRotation(all, 0, 1, none)).toBe(-1)
  })

  it('names a slide by its text, or what it shows', () => {
    expect(slideLabel({ type: 'Klubbrekord' })).toBe('Senaste klubbrekorden')
    expect(slideLabel({ type: 'Slide', data: { text: ' DM i helgen ' } })).toBe('DM i helgen')
    expect(slideLabel({ type: 'Slide', data: { subText: 'Anmäl dig' } })).toBe('Anmäl dig')
    expect(slideLabel({ type: 'Slide', data: { image: 'https://example.com/a.jpg' } })).toBe('Bild')
    expect(slideLabel({ type: 'Slide', data: {} })).toBe('Tom slide')
  })
})

describe('isFreshCommand', () => {
  it('runs known commands given just now', () => {
    expect(isFreshCommand({ type: 'next', at: 1000 }, 1500)).toBe(true)
    expect(isFreshCommand({ type: 'reload', at: 1000 }, 1000 + COMMAND_MAX_AGE_MS + 1)).toBe(false)
    expect(isFreshCommand({ type: 'explode', at: 1000 }, 1000)).toBe(false)
    expect(isFreshCommand({ type: 'next' }, 1000)).toBe(false)
    expect(isFreshCommand({ type: 'flash', text: 'Hej', at: 1000 }, 1000)).toBe(false)
  })
})

describe('onlineScreens', () => {
  it('lists the screens that reported recently, newest first', () => {
    const now = 1_000_000
    const presence = {
      a: { at: now - 5000, slide: 'records' },
      b: { at: now - PRESENCE_TIMEOUT_MS - 1, slide: 'slide-1' },
      c: { at: now - 1000, slide: 'slide-2' },
      d: 'junk',
    }

    expect(onlineScreens(presence, now).map((screen) => screen.slide)).toEqual(['slide-2', 'records'])
    expect(onlineScreens(null, now)).toEqual([])
  })
})
