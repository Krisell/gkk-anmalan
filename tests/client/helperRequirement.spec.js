import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import { createApp } from 'vue'
import Profile from '../../resources/js/pages/Member/Profile.vue'
import { meetsHelperRequirement } from '../../resources/js/modules/HelperRequirement.js'

const helpedAt = (date) => ({ presence_confirmed: true, event: { date } })

function profilePage(date, memberSince = '2020-01-01') {
  const element = document.createElement('div')
  const app = createApp(Profile, {
    user: { created_at: memberSince, event_registrations: date ? [helpedAt(date)] : [] },
    payments: [],
    lastHelperDate: date,
    agreementStatuses: { membership: {}, anti_doping: {} },
  })
  app.mount(element)
  const text = element.textContent
  app.unmount()

  return text
}

describe('helper requirement', () => {
  beforeEach(() => {
    vi.useFakeTimers()
    vi.setSystemTime(new Date(2026, 11, 22, 12, 0))
  })

  afterEach(() => vi.useRealTimers())

  it('is met by a member who helped recently', () => {
    expect(meetsHelperRequirement([helpedAt('2026-11-30')])).toBe(true)
  })

  it('is still met when a year has passed', () => {
    expect(meetsHelperRequirement([helpedAt('2025-12-22')])).toBe(true)
  })

  it('is met until one year and three weeks have passed, whatever the time of day', () => {
    for (const [hours, minutes] of [
      [0, 0],
      [12, 0],
      [23, 59],
    ]) {
      vi.setSystemTime(new Date(2026, 11, 22, hours, minutes))

      expect(meetsHelperRequirement([helpedAt('2025-12-01')])).toBe(true)
      expect(meetsHelperRequirement([helpedAt('2025-11-30')])).toBe(false)
    }
  })

  it('counts a year as a calendar year, also when it has a leap day', () => {
    vi.setSystemTime(new Date(2028, 11, 22, 12, 0))

    expect(meetsHelperRequirement([helpedAt('2027-12-01')])).toBe(true)
    expect(meetsHelperRequirement([helpedAt('2027-11-30')])).toBe(false)
  })

  it('is met when only one of several times is recent enough', () => {
    expect(meetsHelperRequirement([helpedAt('2020-05-01'), helpedAt('2026-05-01')])).toBe(true)
  })

  it('does not count a deleted event', () => {
    expect(meetsHelperRequirement([{ presence_confirmed: true, event: null }])).toBe(false)
  })

  it('does not count an event without a date', () => {
    expect(meetsHelperRequirement([helpedAt(null)])).toBe(false)
  })

  it('does not count a time that is not confirmed', () => {
    expect(meetsHelperRequirement([{ presence_confirmed: false, event: { date: '2026-11-30' } }])).toBe(false)
  })

  it('is not met without any registrations', () => {
    expect(meetsHelperRequirement([])).toBe(false)
    expect(meetsHelperRequirement(undefined)).toBe(false)
  })

  it('is shown on the profile page, with a warning when it soon runs out', () => {
    expect(profilePage('2026-02-21')).toContain('Funktionärskrav uppfyllt')
    expect(profilePage('2026-02-20')).toContain('Funktionärskrav löper snart ut')
    expect(profilePage('2025-12-01')).toContain('Funktionärskrav löper snart ut')
    expect(profilePage('2025-11-30')).toContain('Funktionärskrav ej uppfyllt')
    expect(profilePage(null)).toContain('Funktionärskrav ej uppfyllt')
    expect(profilePage(null, '2026-10-01')).toContain('Funktionärskrav löper snart ut')
  })

  it('has the same limit on the profile page when the year has a leap day', () => {
    vi.setSystemTime(new Date(2028, 11, 22, 12, 0))

    expect(profilePage('2027-12-01')).toContain('Funktionärskrav löper snart ut')
    expect(profilePage('2027-11-30')).toContain('Funktionärskrav ej uppfyllt')
  })
})
