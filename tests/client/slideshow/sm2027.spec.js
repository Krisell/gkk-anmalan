import { describe, expect, it } from 'vite-plus/test'
import {
  CLUBS,
  HOME_CLUB,
  homePlace,
  ordinal,
  ranking,
  totals,
} from '../../../resources/js/components/Slideshow/sm2027.js'

describe('SM bench 2027 club ranking', () => {
  const clubs = [
    ['A', 0, 1, 2, 3],
    ['B', 1, 1, 1, 1],
    ['C', 0, 0, 2, 2],
    ['D', 0, 0, 0, 3],
    ['E', 0, 0, 0, 1],
    [HOME_CLUB, 0, 0, 1, 0],
  ]

  it('ranks the clubs by lifters, with ties sharing a rank and every club tied at the cut', () => {
    const rows = ranking(clubs, 2)
    expect(rows.map((row) => [row.name, row.rank, row.total])).toEqual([
      ['A', 1, 6],
      ['B', 2, 4],
      ['C', 2, 4],
      [HOME_CLUB, 5, 1],
    ])
    expect(rows[0].counts).toEqual({ ungdom: 0, junior: 1, senior: 2, master: 3 })
  })

  it('always includes the home club', () => {
    expect(ranking(clubs, 1).map((row) => row.name)).toEqual(['A', HOME_CLUB])
    expect(ranking(CLUBS).some((row) => row.home)).toBe(true)
  })

  it('counts the lifters and clubs', () => {
    expect(totals(clubs)).toEqual({ lifters: 19, clubs: 6 })
  })

  it('says where the home club stands', () => {
    expect(homePlace(ranking(clubs))).toEqual({ place: '5:e', label: 'delad största klubben' })
    expect(
      homePlace(
        ranking([
          [HOME_CLUB, 0, 1, 0, 0],
          ['A', 0, 2, 0, 0],
        ]),
      ),
    ).toEqual({
      place: '2:a',
      label: 'största klubben',
    })
    expect(homePlace(ranking([['A', 0, 1, 0, 0]]))).toBeNull()
  })

  it('writes Swedish ordinals', () => {
    expect([1, 2, 3, 4, 11, 12, 21, 22, 101].map(ordinal)).toEqual([
      '1:a',
      '2:a',
      '3:e',
      '4:e',
      '11:e',
      '12:e',
      '21:a',
      '22:a',
      '101:a',
    ])
  })
})
