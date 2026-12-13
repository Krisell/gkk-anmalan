import { describe, expect, it } from 'vite-plus/test'
import { lastAllowedDate, stepsFor, suggestedDates, upcomingYear } from '../../resources/js/modules/AnnualMeeting.js'

describe('annual meeting', () => {
  it('counts the deadlines from the meeting date', () => {
    expect(stepsFor('2027-02-27').map((step) => step.deadline)).toEqual([
      '2026-12-27',
      '2027-01-27',
      '2027-01-30',
      '2027-02-06',
      '2027-02-13',
      '2027-02-20',
      '2027-02-27',
      '2027-03-27',
    ])
  })

  it('has a unique key for every task', () => {
    const keys = stepsFor('2027-02-27').flatMap((step) => step.tasks.map((task) => task.key))

    expect(new Set(keys).size).toBe(keys.length)
    // What the route accepts.
    keys.forEach((key) => expect(key).toMatch(/^[a-z-]{1,64}$/))
  })

  it('knows the last day the meeting can be held', () => {
    expect(lastAllowedDate(2027)).toBe('2027-02-28')
    expect(lastAllowedDate(2028)).toBe('2028-02-29')
  })

  it('suggests the Saturdays in February', () => {
    expect(suggestedDates(2027)).toEqual(['2027-02-06', '2027-02-13', '2027-02-20', '2027-02-27'])
    // February starts on a Saturday in 2020 and on a Sunday in 2026.
    expect(suggestedDates(2020)).toEqual(['2020-02-01', '2020-02-08', '2020-02-15', '2020-02-22', '2020-02-29'])
    expect(suggestedDates(2026)).toEqual(['2026-02-07', '2026-02-14', '2026-02-21', '2026-02-28'])
  })

  it('moves on to next year after March', () => {
    expect(upcomingYear('2026-12-13')).toBe(2027)
    expect(upcomingYear('2027-03-31')).toBe(2027)
    expect(upcomingYear('2027-04-01')).toBe(2028)
  })
})
