import moment from 'moment'

const FORMAT = 'YYYY-MM-DD'

export const STATUTES_URL =
  'https://firebasestorage.googleapis.com/v0/b/goteborg-kraftsportklubb.appspot.com/o/uploaded%2FN0TGPEf5Nto75XNm2Nux7Lpojez7pz.pdf?alt=media&token=3204252d-8c0c-43f0-baa2-de7b11ca277c'

// What has to happen around the annual meeting, from the club's statutes (v2.1, adopted 2022-02-19). Each step's
// deadline is counted from the meeting's date, and `source` is the paragraph that sets it (none when the deadline is our
// own recommendation). `short` is what the overview shows, and
// `upload` suggests a name for the document that belongs to the task. Checked off tasks are saved by their key, so keep the keys when changing the texts.
const STEPS = [
  {
    offset: { months: -2 },
    tasks: [
      { key: 'book-venue', short: 'Datum och lokal', title: 'Bestäm datum och boka lokal', owner: 'Styrelsen' },
      {
        key: 'announce-date',
        short: 'Förvarning till medlemmarna',
        title: 'Förvarna medlemmarna om datumet och sista dag för motioner',
        owner: 'Styrelsen',
      },
      {
        key: 'ask-incumbents',
        short: 'Fråga dem vars mandat går ut',
        title: 'Fråga dem vars mandat går ut om de ställer upp igen',
        description: 'Informera sedan medlemmarna om avsägelser, och om att de får föreslå kandidater.',
        owner: 'Valberedningen',
        source: '4 kap 2 §',
      },
    ],
    notes: [
      {
        short: 'Sista dag för medlemskap med rösträtt',
        text: 'Sista dag att bli beviljad medlemskap för att få rösträtt på mötet.',
        source: '3 kap 4 §',
      },
    ],
  },
  {
    offset: { months: -1 },
    tasks: [
      {
        key: 'accounts-to-auditors',
        short: 'Räkenskaper till revisorerna',
        title: 'Lämna räkenskaperna till revisorerna',
        description: 'Årsbokslut med resultat- och balansräkning för det gångna året.',
        owner: 'Kassören',
        source: '5 kap 1 §',
      },
    ],
  },
  {
    offset: { weeks: -4 },
    tasks: [
      {
        key: 'motions',
        short: 'Yttranden över motionerna',
        title: 'Samla in motionerna och skriv yttranden över dem',
        description: 'Yttrandena ska vara skriftliga och läggs ut med de övriga handlingarna.',
        owner: 'Styrelsen',
        source: '3 kap 2 §',
      },
    ],
    notes: [{ short: 'Motionsstopp', text: 'Sista dag för medlemmar att lämna in motioner.', source: '3 kap 2 §' }],
  },
  {
    offset: { weeks: -3 },
    tasks: [
      {
        key: 'notice',
        short: 'Kallelse och föredragningslista',
        title: 'Skicka kallelse och förslag till föredragningslista',
        description:
          'Ska ange var handlingarna finns, och ta upp stadgeändringar och andra väsentliga frågor. Vänta gärna tills motionstiden har gått ut.',
        owner: 'Styrelsen',
        source: '3 kap 1 §',
      },
      {
        key: 'notice-forum',
        short: 'Kallelse på Discord',
        title: 'Publicera kallelsen på Discord',
        owner: 'Styrelsen',
        source: '3 kap 1 §',
      },
      {
        key: 'notice-venue',
        short: 'Kallelse i klubblokalen',
        title: 'Anslå kallelsen i klubblokalen',
        owner: 'Styrelsen',
        source: '3 kap 1 §',
      },
      {
        key: 'nominations',
        upload: (year) => `Valberedningens förslag ${year}`,
        short: 'Valberedningens förslag',
        title: 'Presentera valberedningens förslag',
        description: 'Även namnen på övriga som har föreslagits.',
        owner: 'Valberedningen',
        source: '4 kap 2 §',
      },
    ],
  },
  {
    offset: { days: -14 },
    tasks: [
      {
        key: 'audit-report',
        short: 'Revisionsberättelse till styrelsen',
        title: 'Lämna revisionsberättelsen till styrelsen',
        owner: 'Revisorerna',
        source: '5 kap 1 §',
      },
    ],
  },
  {
    offset: { weeks: -1 },
    tasks: [
      {
        key: 'annual-report',
        upload: (year) => `Verksamhetsberättelse ${year - 1}`,
        short: 'Verksamhetsberättelse',
        title: 'Lägg ut verksamhetsberättelsen',
        owner: 'Styrelsen',
        source: '3 kap 1 §',
      },
      {
        key: 'financial-statements',
        upload: (year) => `Årsbokslut ${year - 1}`,
        short: 'Årsbokslut',
        title: 'Lägg ut årsbokslutet',
        owner: 'Kassören',
        source: '3 kap 1 §',
      },
      {
        key: 'publish-audit-report',
        upload: (year) => `Revisionsberättelse ${year - 1}`,
        short: 'Revisionsberättelse',
        title: 'Lägg ut revisionsberättelsen',
        owner: 'Styrelsen',
        source: '3 kap 1 §',
      },
      {
        key: 'plan-and-budget',
        upload: (year) => `Verksamhetsplan och budget ${year}`,
        short: 'Verksamhetsplan och budget',
        title: 'Lägg ut verksamhetsplan och budget',
        owner: 'Styrelsen',
        source: '3 kap 1 §',
      },
      {
        key: 'proposals',
        upload: (year) => `Förslag och motioner ${year}`,
        short: 'Förslag och motioner',
        title: 'Lägg ut styrelsens förslag och motionerna med yttranden',
        description: 'Däribland förslaget till medlemsavgifter.',
        owner: 'Styrelsen',
        source: '3 kap 1 §',
      },
    ],
  },
  {
    offset: {},
    meeting: true,
    tasks: [
      {
        key: 'voting-register',
        short: 'Röstlängd',
        title: 'Ta fram röstlängden',
        description:
          'Rösträtt har den som fyller minst 12 år under året, har varit medlem i minst två månader och har betalat avgiften.',
        owner: 'Styrelsen',
        source: '3 kap 4 §',
      },
      {
        key: 'chair-and-secretary',
        short: 'Förslag på mötesfunktionärer',
        title: 'Ha förslag på mötesordförande, sekreterare, justerare och rösträknare',
        owner: 'Styrelsen',
      },
    ],
  },
  {
    offset: { months: 1 },
    tasks: [
      {
        key: 'constituent-meeting',
        short: 'Konstituerande möte',
        title: 'Håll konstituerande möte och besluta om firmateckning',
        owner: 'Nya styrelsen',
        source: '1 kap 6 §',
      },
      {
        key: 'publish-minutes',
        short: 'Årsmötesprotokoll',
        title: 'Justera och publicera årsmötesprotokollet',
        owner: 'Nya styrelsen',
      },
    ],
  },
]

export const TASK_COUNT = STEPS.reduce((sum, step) => sum + step.tasks.length, 0)

/** The steps with the deadline each gets when the meeting is held on the given date. */
export function stepsFor(date) {
  return STEPS.map((step) => ({ ...step, deadline: moment(date, FORMAT).add(step.offset).format(FORMAT) }))
}

/** The last day the statutes allow the meeting to be held (3 kap 1 §). */
export function lastAllowedDate(year) {
  return moment({ year, month: 1 }).endOf('month').format(FORMAT)
}

/** Every Saturday in February, the days the meeting is usually held on. */
export function suggestedDates(year) {
  const day = moment({ year, month: 1 }).isoWeekday(6)
  if (day.month() !== 1) {
    day.add(1, 'week')
  }

  const dates = []
  for (; day.month() === 1; day.add(1, 'week')) {
    dates.push(day.format(FORMAT))
  }

  return dates
}

/** The meeting to prepare for: this year's until the end of March, when its follow-up is done, then next year's. */
export function upcomingYear(today) {
  return moment(today).month() < 3 ? moment(today).year() : moment(today).year() + 1
}

/** The document folder to suggest for the meeting's documents: the one named after it, or else the first. */
export function annualMeetingFolder(folders) {
  return folders.find((folder) => /årsmöte/i.test(folder.name)) ?? folders[0]
}
