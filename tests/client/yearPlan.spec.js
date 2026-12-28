import { describe, expect, it } from 'vite-plus/test'
import {
  addMonths,
  approximateDates,
  approximateParts,
  describeLog,
  describeWhen,
  isInMonth,
  isOverdue,
  lanesFor,
  monthsBetween,
  occurrencesBetween,
  occurrencesIn,
} from '../../resources/js/utils/yearPlan'

const item = (attributes) => ({
  id: 1,
  title: 'KM',
  category: 'competition',
  starts_on: '2026-03-01',
  ends_on: '2026-04-30',
  repeats_yearly: true,
  approximate: true,
  dates: [],
  ...attributes,
})
const dates = (occurrences) => occurrences.map(({ starts_on, ends_on }) => [starts_on, ends_on])

describe('occurrencesIn', () => {
  it('repeats a yearly item every year', () => {
    expect(dates(occurrencesIn([item()], 2025))).toEqual([['2025-03-01', '2025-04-30']])
    expect(dates(occurrencesIn([item()], 2030))).toEqual([['2030-03-01', '2030-04-30']])
  })

  it('shows an item for a single year only in that year', () => {
    const once = item({ repeats_yearly: false })
    expect(occurrencesIn([once], 2026)).toHaveLength(1)
    expect(occurrencesIn([once], 2027)).toHaveLength(0)
  })

  it('uses the decided date in its year only', () => {
    const decided = item({ dates: [{ year: 2027, starts_on: '2027-03-13', ends_on: '2027-03-14' }] })

    expect(occurrencesIn([decided], 2027)[0]).toMatchObject({ starts_on: '2027-03-13', approximate: false })
    expect(occurrencesIn([decided], 2028)[0]).toMatchObject({ starts_on: '2028-03-01', approximate: true })
  })

  it('shows what goes on over New Year at both ends of the year', () => {
    const winter = item({ starts_on: '2026-12-01', ends_on: '2027-01-31' })

    expect(dates(occurrencesIn([winter], 2027))).toEqual([
      ['2026-12-01', '2027-01-31'],
      ['2027-12-01', '2028-01-31'],
    ])
  })

  it('handles leap years', () => {
    const february = { starts_on: '2027-02-21', ends_on: '2027-02-28' }
    expect(dates(occurrencesIn([item(february)], 2028))).toEqual([['2028-02-21', '2028-02-29']])

    const leapDay = item({ approximate: false, starts_on: '2028-02-29', ends_on: '2028-02-29' })
    expect(dates(occurrencesIn([leapDay], 2027))).toEqual([['2027-02-28', '2027-02-28']])
  })
})

it('counts months over New Year', () => {
  expect(addMonths('2026-12', 1)).toBe('2027-01')
  expect(addMonths('2027-01', -1)).toBe('2026-12')
  expect(addMonths('2026-12', 11)).toBe('2027-11')
  expect(monthsBetween('2026-11', '2027-02')).toEqual(['2026-11', '2026-12', '2027-01', '2027-02'])
  expect(monthsBetween('2027-02', '2027-01')).toEqual([])
})

it('finds what takes place in a period over several years', () => {
  const autumn = item({ starts_on: '2026-11-01', ends_on: '2026-12-10' })

  expect(dates(occurrencesBetween([item(), autumn], '2026-12', '2028-03'))).toEqual([
    ['2026-11-01', '2026-12-10'],
    ['2027-03-01', '2027-04-30'],
    ['2027-11-01', '2027-12-10'],
    ['2028-03-01', '2028-04-30'],
  ])
})

it('is done one year at a time', () => {
  const done = { year: 2027, at: '2027-03-02T10:00:00Z', by: 'Anna Andersson' }

  expect(occurrencesIn([item({ done: [done] })], 2027)[0].done).toEqual(done)
  expect(occurrencesIn([item({ done: [done] })], 2028)[0].done).toBeNull()
})

it('is overdue only if it is important, over and not done', () => {
  const [important] = occurrencesIn([item({ important: true })], 2027)

  expect(isOverdue(important, '2027-04-30')).toBe(false)
  expect(isOverdue(important, '2027-05-01')).toBe(true)
  expect(isOverdue({ ...important, done: { year: 2027 } }, '2027-05-01')).toBe(false)
  expect(isOverdue(occurrencesIn([item()], 2027)[0], '2027-05-01')).toBe(false)
})

describe('approximate times', () => {
  it.each([
    [{ fromPart: 0, fromMonth: 3, toPart: 2, toMonth: 4 }, '2027-03-01', '2027-04-30', 'Mars–april'],
    [{ fromPart: 0, fromMonth: 2, toPart: 2, toMonth: 2 }, '2027-02-01', '2027-02-28', 'Februari'],
    [{ fromPart: 1, fromMonth: 5, toPart: 1, toMonth: 5 }, '2027-05-11', '2027-05-20', 'Mitten av maj'],
    [
      { fromPart: 2, fromMonth: 8, toPart: 0, toMonth: 9 },
      '2027-08-21',
      '2027-09-10',
      'Slutet av augusti – början av september',
    ],
    [{ fromPart: 0, fromMonth: 12, toPart: 2, toMonth: 1 }, '2027-12-01', '2028-01-31', 'December–januari 2028'],
  ])('%o', (parts, starts_on, ends_on, text) => {
    expect(approximateDates(2027, parts)).toEqual({ starts_on, ends_on })
    expect(approximateParts({ starts_on, ends_on })).toEqual(parts)
    expect(describeWhen({ starts_on, ends_on, approximate: true }, 2027)).toBe(text)
  })
})

describe('describeWhen for exact dates', () => {
  it.each([
    ['2027-03-13', '2027-03-13', '13 mars'],
    ['2027-03-13', '2027-03-14', '13–14 mars'],
    ['2027-04-30', '2027-05-02', '30 april – 2 maj'],
    ['2026-12-30', '2027-01-02', '30 december 2026 – 2 januari'],
  ])('%s to %s', (starts_on, ends_on, text) => {
    expect(describeWhen({ starts_on, ends_on, approximate: false }, 2027)).toBe(text)
  })
})

it('knows which months something is in', () => {
  const range = { starts_on: '2027-01-31', ends_on: '2027-03-01' }
  expect([1, 2, 3, 4].map((month) => isInMonth(range, 2027, month))).toEqual([true, true, true, false])
})

describe('lanesFor', () => {
  const lanes = (items) => lanesFor(occurrencesIn(items, 2027), 2027, 6)

  it('shares a lane unless they overlap', () => {
    const march = item({ ends_on: '2026-03-31' })
    const june = item({ id: 2, starts_on: '2026-06-01', ends_on: '2026-06-30' })

    expect(lanes([march, june])).toHaveLength(1)
    expect(lanes([march, item({ id: 3 })])).toHaveLength(2)
  })

  it('prefers a lane with the same category', () => {
    const [march, april] = [{ ends_on: '2026-03-31' }, { ends_on: '2026-03-31', starts_on: '2026-03-02' }]
    const placed = lanes([
      item(march),
      item({ ...april, id: 2, category: 'economy' }),
      item({ id: 3, category: 'economy', starts_on: '2026-06-01', ends_on: '2026-06-30' }),
    ])

    expect(placed.map((lane) => lane.map(({ occurrence }) => occurrence.item.id))).toEqual([[1], [2, 3]])
  })

  it('gives single days enough room, also at the ends of the year', () => {
    for (const day of ['2027-01-01', '2027-06-15', '2027-12-31']) {
      const [[{ from, to }]] = lanes([item({ approximate: false, starts_on: day, ends_on: day })])
      expect(to - from).toBe(6)
      expect(from).toBeGreaterThanOrEqual(0)
      expect(to).toBeLessThanOrEqual(365)
    }
  })

  it('still shows something whose name has no room anywhere', () => {
    expect(lanesFor(occurrencesIn([item()], 2027), 2027, 6, () => 400)).toHaveLength(1)
  })

  it('makes room for the names of short items, before them at the end of the year', () => {
    const on = (id, day) => item({ id, approximate: false, starts_on: day, ends_on: day })
    const lanesWithNames = (items) => lanesFor(occurrencesIn(items, 2027), 2027, 6, () => 30)

    expect(lanesWithNames([on(1, '2027-03-01'), on(2, '2027-03-20')])).toHaveLength(2)
    expect(lanesWithNames([on(1, '2027-03-01'), on(2, '2027-05-01')])).toHaveLength(1)
    expect(lanesWithNames([on(1, '2027-03-01')])[0][0].side).toBe('after')
    expect(lanesWithNames([on(1, '2027-12-20')])[0][0].side).toBe('before')
    expect(lanesWithNames([item()])[0][0].side).toBe('inside')
  })
})

describe('the activity log', () => {
  const plain = { ...item(), title: 'KM', category: 'competition', important: false, dates: [], done: [] }
  const decided = { ...plain, dates: [{ year: 2027, starts_on: '2027-03-13', ends_on: '2027-03-14' }] }
  const log = (data) => describeLog({ title: 'KM', year: null, before: plain, after: plain, ...data })

  it.each([
    ['added', { before: null }, 'KM: Mars–april, varje år'],
    ['added for one year', { before: null, after: { ...plain, repeats_yearly: false } }, 'KM: Mars 2026–april 2026'],
    ['removed', { after: null }, 'KM: Mars–april, varje år'],
    ['a decided date', { year: 2027, after: decided }, 'KM: 13–14 mars 2027'],
    ['a removed date', { year: 2027, before: decided }, 'KM: 13–14 mars 2027'],
    ['done', { year: 2027, after: { ...plain, done: [{ year: 2027 }] } }, 'KM 2027'],
    [
      'changed',
      { after: { ...plain, title: 'DM', category: 'other', important: true, description: 'Ny' } },
      'KM: namn KM → DM, kategori Tävling → Administration och övrigt, viktig deadline nej → ja, beskrivningen',
    ],
  ])('describes %s', (_, data, expected) => expect(log(data)).toBe(expected))

  it('describes entries from when the number of days could be chosen', () => {
    const { important, ...old } = plain
    const reminded = { ...old, remind_days_before: 14 }

    expect(important).toBe(false)
    expect(log({ before: old, after: reminded })).toBe('KM: viktig deadline nej → ja')
    expect(log({ before: reminded, after: { ...old, remind_days_before: 7 } })).toBe('KM')
  })

  it('describes an import', () => {
    expect(describeLog({ imported: 22, removed: [] })).toBe('22 händelser')
    expect(describeLog({ imported: 22, removed: [plain] })).toBe('22 händelser, ersatte 1')
  })
})
