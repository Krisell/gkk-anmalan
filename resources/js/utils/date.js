/**
 * Calculate ISO week number according to Swedish standard
 * This function handles the Swedish/ISO week numbering system where:
 * - Weeks start on Monday
 * - First week of the year is the one with the first Thursday
 *
 * @param {Date} date - The date to get the week number for
 * @return {number} - The ISO week number
 */
export function getISOWeek(date) {
  // Copy date to avoid modifying the original
  const d = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()))

  // Set to nearest Thursday: current date + 4 - current day number
  // Make Sunday's day number 7
  const dayNum = d.getUTCDay() || 7
  d.setUTCDate(d.getUTCDate() + 4 - dayNum)

  // Get first day of year
  const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1))

  // Calculate full weeks between the first day of year and the current date's Thursday
  return Math.ceil(((d - yearStart) / 86400000 + 1) / 7)
}

/**
 * Get Swedish month name for a given month index
 *
 * @param {number} monthIndex - Month index (0-11)
 * @return {string} - Swedish month name
 */
export function getSwedishMonthName(monthIndex) {
  const monthNames = [
    'januari',
    'februari',
    'mars',
    'april',
    'maj',
    'juni',
    'juli',
    'augusti',
    'september',
    'oktober',
    'november',
    'december',
  ]
  return monthNames[monthIndex]
}

/**
 * @param {Date} date
 * @return {string} - The date where the user is, e.g. '2027-01-11'
 */
export function toDateString(date) {
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${date.getFullYear()}-${month}-${day}`
}

/**
 * This week's Monday and the ones after it, to choose from
 *
 * @param {Date} from - A day in the first week
 * @param {number} count - The number of Mondays
 * @return {{date: string, label: string}[]} - E.g. { date: '2027-01-11', label: 'Vecka 2 (11 januari 2027)' }
 */
export function upcomingMondays(from, count) {
  return Array.from({ length: count }, (_, index) => {
    const monday = new Date(from.getFullYear(), from.getMonth(), from.getDate() - ((from.getDay() + 6) % 7) + index * 7)
    const day = `${monday.getDate()} ${getSwedishMonthName(monday.getMonth())} ${monday.getFullYear()}`

    return { date: toDateString(monday), label: `Vecka ${getISOWeek(monday)} (${day})` }
  })
}

/**
 * @param {string} date - A date and time from the server
 * @return {string} - In the user's time zone, e.g. '23 dec. 2026 14:14'
 */
export function formatDateTime(date) {
  return new Date(date).toLocaleString('sv-SE', { dateStyle: 'medium', timeStyle: 'short' })
}

/**
 * The years whose fees are followed up. From December to February both the old and the new year are included: fees for
 * the new year are already being paid, and the books for the old one are not closed.
 *
 * @param {Date} date
 * @return {number[]} - E.g. [2026, 2027] in December 2026
 */
export function yearsWithFees(date) {
  const year = date.getFullYear()

  if (date.getMonth() === 11) return [year, year + 1]
  if (date.getMonth() <= 1) return [year - 1, year]

  return [year]
}
