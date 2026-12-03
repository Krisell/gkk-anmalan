import { describe, expect, it } from 'vite-plus/test'
import { countUp, formatNumber, NUMBERS } from '../../../resources/js/components/Slideshow/wrapped2026.js'

describe('GKK Wrapped 2026', () => {
  it('writes numbers the Swedish way', () => {
    expect(formatNumber(36819)).toBe('36 819')
    expect(formatNumber(112.5)).toBe('112,5')
    expect(formatNumber(24)).toBe('24')
  })

  it('counts up from zero to the number, and stays there', () => {
    expect(countUp(110, 0)).toBe(0)
    expect(countUp(110, -1)).toBe(0)
    expect(countUp(110, 0.5)).toBeGreaterThan(55)
    expect(countUp(110, 1)).toBe(110)
    expect(countUp(110, 2)).toBe(110)
    expect(countUp(36.8, 1)).toBe(36.8)
    expect(countUp(36.8, 0.5)).toBeCloseTo(32.2)
  })

  it('has eight numbers, each with a unique key', () => {
    expect(NUMBERS).toHaveLength(8)
    expect(new Set(NUMBERS.map((item) => item.key)).size).toBe(8)
  })
})
