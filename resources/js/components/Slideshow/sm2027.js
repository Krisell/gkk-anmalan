/**
 * Club statistics for the Swedish championships in classic bench press 2027 (SM & RM Bänkpress, data.styrkelyft.se
 * competition 1924), for the SM bench slide (Sm2027Slide.vue).
 *
 * Only classic bench press (CBP) counts: equipped bench (EBP) and para bench (PBP) are left out, as are registrations
 * that are not approved. The API sends no CORS headers, so the screen can't fetch it itself: this is a snapshot. To
 * update it, fetch
 *   https://data-api.styrkelyft.se/api/registrations?competition=1924&page_size=999
 * and count the approved CBP registrations per club (person.club.name) and age group, then update SNAPSHOT_DATE.
 */

export const SNAPSHOT_DATE = '30 november 2026 (anmälan stängd)'
export const HOME_CLUB = 'Göteborg KK'
// From /api/competitions/1924, for the slide's subtitle.
export const COMPETITION = { dates: '16–17 januari 2027', location: 'Falkenberg' }

// The age groups, in the order their segments are drawn. All the master classes (M1–M4) are one group.
export const AGE_GROUPS = [
  { key: 'ungdom', label: 'Ungdom' },
  { key: 'junior', label: 'Junior' },
  { key: 'senior', label: 'Senior' },
  { key: 'master', label: 'Master' },
]

// Each club: [name, ungdom, junior, senior, master].
export const CLUBS = [
  ['Falkenbergs KSK', 0, 4, 5, 6],
  ['Göteborg KK', 0, 1, 6, 7],
  ['ASK Eskilstuna', 0, 2, 1, 8],
  ['Borlänge AK', 0, 1, 3, 7],
  ['Malmö Lyftarklubb', 0, 0, 1, 10],
  ['Stockholms AK', 0, 2, 0, 7],
  ['Sundbybergs TK', 0, 1, 5, 3],
  ['Södertälje AK', 0, 0, 1, 8],
  ['Hallsbergs AK', 1, 1, 5, 1],
  ['Vedums AIS', 1, 0, 1, 6],
  ['IKSU', 0, 1, 1, 5],
  ['Föreningen Pure Power', 1, 2, 2, 1],
  ['Huddinge SK', 0, 2, 0, 4],
  ['Lunds TK', 0, 2, 3, 1],
  ['TK Trossö', 1, 2, 1, 2],
  ['Linköpings AK', 0, 2, 1, 2],
  ['Täby AK', 0, 0, 2, 3],
  ['Göteborgs SK', 0, 1, 1, 2],
  ['Karlstads AK', 0, 2, 1, 1],
  ['Luleå AK', 0, 1, 1, 2],
  ['Sundsvalls AK', 3, 0, 1, 0],
  ['Örebro KK', 2, 0, 2, 0],
  ['Arvika TC Atletklubb', 0, 0, 0, 3],
  ['Borås AK', 0, 0, 2, 1],
  ['Falköpings TK', 0, 1, 0, 2],
  ['Föreningen Mics Gym', 0, 0, 1, 2],
  ['HAK Greppet', 1, 0, 1, 1],
  ['Hällefors Atletklubb', 0, 0, 0, 3],
  ['Håbo AK', 0, 0, 0, 3],
  ['Kungälvs Atletklubb', 0, 1, 1, 1],
  ['NPC Powerlifting Club', 1, 1, 1, 0],
  ['Norbergs Atletklubb', 0, 1, 0, 2],
  ['Säffle AK', 0, 0, 0, 3],
  ['Varbergs Kraftsportsklubb', 1, 1, 1, 0],
  ['Väsby Atletklubb', 0, 0, 2, 1],
  ['Västerås KK', 0, 1, 1, 1],
  ['Gnesta Atletklubb', 0, 0, 0, 2],
  ['Hälsomagasinet Svalöv', 0, 0, 1, 1],
  ['Härryda Kraftsportsklubb', 0, 0, 0, 2],
  ['Järfälla AK', 0, 1, 1, 0],
  ['Kalmar AK', 1, 0, 0, 1],
  ['Nyköpings AK', 0, 1, 1, 0],
  ['Nynäshamns AK', 0, 0, 0, 2],
  ['Skellefteå AK', 1, 1, 0, 0],
  ['AK Sjöbo Kraftverk', 0, 0, 0, 1],
  ['Broddetorps GOIF', 0, 0, 0, 1],
  ['Degerfors AK', 0, 0, 0, 1],
  ['Falu AK', 0, 0, 0, 1],
  ['Forshaga AK', 0, 0, 0, 1],
  ['Härnösands AK', 0, 0, 1, 0],
  ['Jönköpings SK', 0, 0, 0, 1],
  ['Malmbergets Allmänna IF', 0, 0, 1, 0],
  ['Malmö Kraftsportklubb', 0, 1, 0, 0],
  ['Nora AK', 0, 0, 0, 1],
  ['Ramdala IF', 0, 0, 0, 1],
  ['Sommarhemmets Kraftsport', 0, 0, 0, 1],
  ['Steam Styrkelyftklubb', 0, 0, 0, 1],
  ['Storfors AK', 0, 0, 0, 1],
  ['Tyresö Styrkelyftklubb', 0, 0, 0, 1],
  ['Upsala TK', 0, 1, 0, 0],
  ['Visby Styrkeklubb', 0, 0, 0, 1],
  ['Värnamo Atletklubb', 1, 0, 0, 0],
  ['Växjö AK', 0, 0, 0, 1],
  ['Älvdalens Atletklubb', 0, 0, 1, 0],
]

export function totals(clubs = CLUBS) {
  return {
    lifters: clubs.reduce((sum, [, ...counts]) => sum + counts.reduce((a, b) => a + b, 0), 0),
    clubs: clubs.length,
  }
}

/**
 * The clubs with the most registered lifters, most first: every club ranked `top` or better (so clubs tied at the
 * cut are all in), and the home club always. Tied clubs share a rank (1, 2, 3, 3, 3, 6, …).
 */
export function ranking(clubs = CLUBS, top = 10) {
  const rows = clubs
    .map(([name, ...counts]) => ({
      name,
      counts: Object.fromEntries(AGE_GROUPS.map((group, index) => [group.key, counts[index] ?? 0])),
      total: counts.reduce((a, b) => a + b, 0),
    }))
    .sort((a, b) => b.total - a.total || a.name.localeCompare(b.name, 'sv'))

  rows.forEach((row, index) => {
    row.rank = index > 0 && row.total === rows[index - 1].total ? rows[index - 1].rank : index + 1
    row.home = row.name === HOME_CLUB
  })

  return rows.filter((row) => row.rank <= top || row.home)
}

// A Swedish ordinal: 1:a, 2:a, 3:e … 11:e, 12:e … 21:a, 22:a.
export function ordinal(n) {
  const lastTwo = n % 100
  return `${n}:${lastTwo !== 11 && lastTwo !== 12 && (n % 10 === 1 || n % 10 === 2) ? 'a' : 'e'}`
}

/**
 * Where the home club stands, for the slide's box: its place (e.g. "2:a") and what it is ("största klubben", or
 * "delad största klubben" when tied with another club), or null when it has no lifters registered.
 */
export function homePlace(rows = ranking()) {
  const home = rows.find((row) => row.home)
  if (!home) {
    return null
  }
  const shared = rows.some((row) => !row.home && row.rank === home.rank)
  return { place: ordinal(home.rank), label: `${shared ? 'delad ' : ''}största klubben` }
}
