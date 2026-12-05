/**
 * GKK Wrapped 2026: the club's year in numbers, for the Wrapped slide (Wrapped2026Slide.vue).
 *
 * A snapshot from the Swedish Powerlifting Federation's results database (data.styrkelyft.se, whose API sends no CORS
 * headers, so the screen can't fetch it itself), taken 3 December 2026: every result registered for Göteborg KK (club
 * 7) in 2026, fetched a month at a time from https://data-api.styrkelyft.se/api/results?start_date=…&end_date=… as in
 * App\Services\StyrkelyftResults, and each lifter's earlier results (?person=<id>) for the personal bests.
 *
 * - Personal bests: lifts heavier than the lifter's best at earlier competitions, classic and equipped apart, as on
 *   the competition results slide (StyrkelyftResults::withPersonalBests). A lifter's first competition is not counted.
 * - Tons: the totals, and the bench press at bench press competitions.
 * - Club records: the records broken at competitions in 2026 (goteborgkk.se/klubbrekord), counting those beaten again
 *   later in the year, as on the club records slide (SlideshowSnapshot::recordsBroken). The records table also keeps
 *   rows that never were records (no heavier than the record at the time); they don't count.
 * - New members: from the board.
 */

export const SNAPSHOT_DATE = '3 december 2026'
export const YEAR = 2026

// The year in numbers. `value` is counted up when the slide comes on screen.
export const NUMBERS = [
  { key: 'members', value: 24, label: 'nya medlemmar', note: 'Välkomna till klubben!', accent: true },
  { key: 'lifters', value: 52, label: 'GKK:are på tävling', note: '32 herrar och 20 damer' },
  { key: 'starts', value: 107, label: 'registrerade resultat', note: 'från januari till november' },
  { key: 'competitions', value: 19, label: 'tävlingar', note: 'från klubbserien till VM' },
  { key: 'pbs', value: 110, label: 'personbästa', note: 'på tävling, av 30 olika lyftare', accent: true },
  { key: 'debuts', value: 11, label: 'tävlingsdebuter', note: 'första tävlingen någonsin' },
  { key: 'records', value: 12, label: 'nya klubbrekord', note: 'satta på tävling under året' },
  { key: 'kilos', value: 36.8, label: 'ton lyfta på tävling', note: '36 819 kg, ungefär sex elefanter' },
]

// A number the Swedish way: a space between thousands (36 819) and a decimal comma (112,5).
export function formatNumber(value) {
  return new Intl.NumberFormat('sv-SE', { maximumFractionDigits: 1 }).format(value)
}

// The value shown while counting up to `to`, at `progress` (0–1), easing out so it slows down near the end. Whole
// numbers count in whole steps, others in tenths.
export function countUp(to, progress) {
  const clamped = Math.min(Math.max(progress, 0), 1)
  const step = Number.isInteger(to) ? 1 : 10
  return Math.round(to * (1 - (1 - clamped) ** 3) * step) / step
}
