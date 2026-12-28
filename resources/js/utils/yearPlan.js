import { getSwedishMonthName } from './date.js'

/** The keys are the ones in App\Models\YearPlanItem. */
export const CATEGORIES = [
  { key: 'competition', name: 'Tävling', color: '#314270' },
  { key: 'meeting', name: 'Möten och styrelse', color: '#0f766e' },
  { key: 'economy', name: 'Ekonomi och bidrag', color: '#b45309' },
  { key: 'members', name: 'Medlemmar och aktiviteter', color: '#be185d' },
  { key: 'other', name: 'Administration och övrigt', color: '#64748b' },
]

export const categoryOf = (item) => CATEGORIES.find(({ key }) => key === item.category) ?? CATEGORIES.at(-1)

/** Where what isn't added to the plan itself comes from. The keys are the ones in App\Services\YearPlan. */
export const SOURCES = {
  competition: { name: 'Tävlingsanmälan', open: 'Öppna tävlingen' },
  event: { name: 'Funktionärsanmälan', open: 'Öppna eventet' },
  'annual-meeting': { name: 'Årsmöte', open: 'Öppna årsmötet' },
}

/** Only what is added to the plan itself can be checked off. */
export const canBeDone = ({ item }) => !item.source

/** Whether an important deadline has passed without being checked off. */
export const isOverdue = ({ item, done, ends_on }, today) => Boolean(item.important) && !done && ends_on < today

/** When the club started to use the plan. Nothing is shown before it. Months are written as in '2026-12'. */
export const FIRST_MONTH = '2026-12'

export function addMonths(month, count) {
  const [year, number] = month.split('-').map(Number)
  const index = year * 12 + number - 1 + count
  return `${Math.floor(index / 12)}-${pad((index % 12) + 1)}`
}

export function monthsBetween(from, to) {
  const months = []
  for (let month = from; month <= to; month = addMonths(month, 1)) months.push(month)
  return months
}

/** The parts of a month that an approximate time can start and end in. */
export const PARTS = [
  { name: 'Början av', from: 1, to: 10 },
  { name: 'Mitten av', from: 11, to: 20 },
  { name: 'Slutet av', from: 21, to: 31 },
]

const split = (date) => date.split('-').map(Number)
const pad = (number) => String(number).padStart(2, '0')
const partOf = (day) => PARTS.findIndex(({ to }) => day <= to)

export const daysInMonth = (year, month) => new Date(year, month, 0).getDate()

/** The date, or the last day of the month if the month is shorter than that. Months are 1-12. */
export const dateString = (year, month, day) => `${year}-${pad(month)}-${pad(Math.min(day, daysInMonth(year, month)))}`

/** 0 for January 1st */
export function dayOfYear(date) {
  const [year, month, day] = split(date)
  return Math.round((Date.UTC(year, month - 1, day) - Date.UTC(year, 0, 1)) / 86400000)
}

/** The dates of an approximate time, e.g. from the middle of March to the end of April. The parts are indexes in PARTS. */
export function approximateDates(year, { fromPart, fromMonth, toPart, toMonth }) {
  const endsNextYear = toMonth < fromMonth || (toMonth === fromMonth && toPart < fromPart)

  return {
    starts_on: dateString(year, fromMonth, PARTS[fromPart].from),
    ends_on: dateString(year + (endsNextYear ? 1 : 0), toMonth, PARTS[toPart].to),
  }
}

/** The opposite of approximateDates. */
export function approximateParts({ starts_on, ends_on }) {
  const [, fromMonth, fromDay] = split(starts_on)
  const [, toMonth, toDay] = split(ends_on)

  return { fromPart: partOf(fromDay), fromMonth, toPart: partOf(toDay), toMonth }
}

/**
 * When an item takes place the year it starts, which for one that repeats every year is on the date decided for that
 * year, if there is one. Null if it doesn't take place that year.
 */
function occurrenceStarting(item, year) {
  const [startYear, startMonth, startDay] = split(item.starts_on)
  const [endYear, endMonth, endDay] = split(item.ends_on)

  if (!item.repeats_yearly && startYear !== year) return null

  const decided = item.repeats_yearly ? item.dates.find((date) => date.year === year) : null
  const approximate = item.approximate && !decided
  // The end of February is a day later in a leap year.
  const lastDay = approximate && partOf(endDay) === 2 ? 31 : endDay

  return {
    key: `${item.id}-${year}`,
    item,
    year,
    approximate,
    decided: Boolean(decided),
    // Who checked it off that year, and when
    done: item.done?.find((done) => done.year === year) ?? null,
    starts_on: decided?.starts_on ?? dateString(year, startMonth, startDay),
    ends_on: decided?.ends_on ?? dateString(year + endYear - startYear, endMonth, lastDay),
  }
}

/** Everything that takes place in the months, in order, including what goes on past either end of them. */
export function occurrencesBetween(items, fromMonth, toMonth) {
  const [fromYear, toYear] = [fromMonth, toMonth].map((month) => Number(month.slice(0, 4)))
  const years = Array.from({ length: toYear - fromYear + 2 }, (_, index) => fromYear - 1 + index)

  return items
    .flatMap((item) => years.map((year) => occurrenceStarting(item, year)))
    .filter(
      (occurrence) => occurrence && occurrence.starts_on <= `${toMonth}-31` && occurrence.ends_on >= `${fromMonth}-01`,
    )
    .sort(
      (a, b) =>
        a.starts_on.localeCompare(b.starts_on) ||
        a.ends_on.localeCompare(b.ends_on) ||
        a.item.title.localeCompare(b.item.title, 'sv'),
    )
}

export const occurrencesIn = (items, year) => occurrencesBetween(items, `${year}-01`, `${year}-12`)

export function isInMonth({ starts_on, ends_on }, year, month) {
  return starts_on <= dateString(year, month, 31) && ends_on >= dateString(year, month, 1)
}

/** E.g. "13–14 mars", "Mars–april" or "Mitten av mars". The year is only included if it differs from the shown one. */
export function describeWhen({ starts_on, ends_on, approximate }, shownYear) {
  const [startYear, startMonth, startDay] = split(starts_on)
  const [endYear, endMonth, endDay] = split(ends_on)
  const month = (number, year) => getSwedishMonthName(number - 1) + (year === shownYear ? '' : ` ${year}`)
  const start = month(startMonth, startYear)
  const end = month(endMonth, endYear)

  if (!approximate) {
    if (starts_on === ends_on) return `${startDay} ${start}`
    return start === end ? `${startDay}–${endDay} ${end}` : `${startDay} ${start} – ${endDay} ${end}`
  }

  const [fromPart, toPart] = [partOf(startDay), partOf(endDay)]
  let text
  if (fromPart === 0 && toPart === 2) text = start === end ? start : `${start}–${end}`
  else if (start === end && fromPart === toPart) text = `${PARTS[fromPart].name} ${start}`
  else text = `${PARTS[fromPart].name} ${start} – ${PARTS[toPart].name.toLowerCase()} ${end}`

  return text[0].toUpperCase() + text.slice(1)
}

/** The changes in the activity log. The keys are the actions in App\Http\Controllers\YearPlanController. */
export const LOG_ACTIONS = {
  'year-plan-created': 'Årshjul: tillagt',
  'year-plan-updated': 'Årshjul: ändrat',
  'year-plan-deleted': 'Årshjul: borttaget',
  'year-plan-date-decided': 'Årshjul: datum bestämt',
  'year-plan-date-removed': 'Årshjul: datum borttaget',
  'year-plan-completed': 'Årshjul: klart',
  'year-plan-uncompleted': 'Årshjul: inte klart',
  'year-plan-imported': 'Årshjul: importerat',
}

/** What a change was about, e.g. "Klubbmästerskap: namn KM → Klubbmästerskap". */
export function describeLog({ title, year, before, after, imported, removed }) {
  if (imported !== undefined) {
    return `${imported} händelser` + (removed.length ? `, ersatte ${removed.length}` : '')
  }

  const when = (item) =>
    item.repeats_yearly ? `${describeWhen(item, Number(item.starts_on.slice(0, 4)))}, varje år` : describeWhen(item)
  if (!before || !after) return `${title}: ${when(before ?? after)}`

  if (year) {
    const dateOf = (item) => item.dates.find((date) => date.year === year)
    const [from, to] = [dateOf(before), dateOf(after)].map((date) => date && describeWhen(date))
    return from === to ? `${title} ${year}` : `${title}: ${from && to ? `${from} → ${to}` : (to ?? from)}`
  }

  const changes = [
    ['namn', (item) => item.title],
    ['kategori', (item) => categoryOf(item).name],
    ['tid', when],
    // The number of days could be chosen at first.
    ['viktig deadline', (item) => ((item.important ?? item.remind_days_before) ? 'ja' : 'nej')],
  ]
    .map(([name, valueOf]) => [name, valueOf(before), valueOf(after)])
    .filter(([, from, to]) => from !== to)
    .map(([name, from, to]) => `${name} ${from} → ${to}`)
  if ((before.description ?? '') !== (after.description ?? '')) changes.push('beskrivningen')
  if (before.dates.length > after.dates.length) changes.push('bestämda datum borttagna')

  return changes.length ? `${title}: ${changes.join(', ')}` : title
}

/**
 * Places the occurrences in lanes where they don't overlap, preferably next to others in the same category. Those too
 * short for their name get room for it beside them, after or before, but not past New Year.
 *
 * @param {number} minDays - The least room to give an occurrence, so that single days are possible to see and click
 * @param {(occurrence: object, lane: number) => number} labelDays - The room its name needs in a lane. Without it, there
 * is no room for names.
 * @return {{ occurrence: object, from: number, to: number, side: 'inside' | 'after' | 'before' }[][]}
 */
export function lanesFor(occurrences, year, minDays, labelDays = () => 0) {
  const days = dayOfYear(`${year}-12-31`) + 1
  const lanes = []

  for (const occurrence of occurrences) {
    let from = occurrence.starts_on < `${year}-01-01` ? 0 : dayOfYear(occurrence.starts_on)
    let to = occurrence.ends_on > `${year}-12-31` ? days : dayOfYear(occurrence.ends_on) + 1
    const length = Math.max(minDays, to - from)
    from = Math.min(Math.max(0, from - (length - (to - from)) / 2), days - length)
    to = from + length

    const placeIn = (lane, index) => {
      const label = labelDays(occurrence, index)
      const options =
        label <= length
          ? [{ side: 'inside', roomFrom: from, roomTo: to }]
          : [
              { side: 'after', roomFrom: from, roomTo: to + label },
              { side: 'before', roomFrom: from - label, roomTo: to },
            ].filter(({ roomFrom, roomTo }) => roomFrom >= 0 && roomTo <= days)
      const option = options.find(({ roomFrom, roomTo }) =>
        lane.every((other) => other.roomTo + 1 <= roomFrom || roomTo + 1 <= other.roomFrom),
      )
      return option && { index, placed: { occurrence, from, to, ...option } }
    }

    const possible = lanes.map(placeIn).filter(Boolean)
    const isSameCategory = ({ index }) =>
      lanes[index].some((other) => other.occurrence.item.category === occurrence.item.category)
    const chosen = possible.find(isSameCategory) ?? possible[0]

    if (chosen) lanes[chosen.index].push(chosen.placed)
    else {
      const { placed } = placeIn([], lanes.length) ?? {
        placed: { occurrence, from, to, side: 'inside', roomFrom: from, roomTo: to },
      }
      lanes.push([placed])
    }
  }

  return lanes
}
