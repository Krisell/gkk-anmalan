const MONTHS = [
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

// A date without a time is midnight here, and not in UTC as new Date('2026-01-01') would make it.
const parse = (date) => new window.Date(date.length === 10 ? `${date}T00:00` : date.replace(' ', 'T'))

const Date = {
  string(date) {
    if (!date) {
      return 'Datum ännu ej bestämt'
    }

    let day = {
      0: 'Söndag',
      1: 'Måndag',
      2: 'Tisdag',
      3: 'Onsdag',
      4: 'Torsdag',
      5: 'Fredag',
      6: 'Lördag',
    }[parse(date).getDay()]

    return `${day}, ${parse(date).getDate()} ${Date.month(date)}`
  },
  month(date) {
    return MONTHS[parse(date).getMonth()]
  },
  withinAYear(date) {
    if (!date) {
      return false
    }

    const limit = new window.Date()
    limit.setDate(limit.getDate() - 365)

    return parse(date) > limit
  },
}

export default Date
