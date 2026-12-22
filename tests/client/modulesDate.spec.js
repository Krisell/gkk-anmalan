import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import Dates from '../../resources/js/modules/Date'

describe('Date module', () => {
  beforeEach(() => {
    vi.useFakeTimers()
    vi.setSystemTime(new Date(2026, 11, 22, 12))
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('writes a date in Swedish', () => {
    expect(Dates.string('2026-12-22')).toBe('Tisdag, 22 december')
    expect(Dates.string('2027-02-28')).toBe('Söndag, 28 februari')
    expect(Dates.string('2027-01-01 00:00:00')).toBe('Fredag, 1 januari')
    expect(Dates.string(null)).toBe('Datum ännu ej bestämt')
  })

  it('writes the month of a date', () => {
    expect(Dates.month('2026-01-01')).toBe('januari')
    expect(Dates.month('2026-12-31')).toBe('december')
  })

  it('knows whether a date is within a year', () => {
    expect(Dates.withinAYear('2025-12-22')).toBe(false)
    expect(Dates.withinAYear('2025-12-23')).toBe(true)
    expect(Dates.withinAYear('2027-01-01')).toBe(true)
    expect(Dates.withinAYear(null)).toBe(false)
  })
})
