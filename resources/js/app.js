import { createApp, defineAsyncComponent } from 'vue'
import * as Sentry from '@sentry/vue'

import ToastPlugin from 'vue-toast-notification'
import FloatingVue from 'floating-vue'
import 'vue-toast-notification/dist/theme-sugar.css'
import axios from 'axios'
import { showFailedRequests } from './modules/failedRequests.js'
import { isInstalledApp, refreshWhenOpenedAgain, stayInSameWindow } from './modules/installedApp.js'
import { animatePageChanges } from './modules/pageTransitions.js'
import { markOpeningPages, openPage } from './modules/openingPage.js'
import { loadPagesOnTouch } from './modules/loadOnTouch.js'
import { loadGoogleScripts } from './modules/googleScripts.js'

import News from './components/News.vue'
import Login from './components/Login.vue'
import Header from './components/Header.vue'
import AuthTabs from './components/AuthTabs.vue'
import Records from './components/Records.vue'
import Navigation from './components/Navigation.vue'
import CleaningOverview from './components/Cleaning/CleaningOverview.vue'

window.axios = axios

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'

// After a deploy, a page that is still open may ask for a file that no longer exists. Reloading gets the new version.
// Only once in ten minutes, so that a file that can't be loaded at all never makes the page reload over and over.
window.addEventListener('vite:preloadError', () => {
  const key = 'reloaded-for-missing-file'
  if (Date.now() - Number(sessionStorage.getItem(key)) < 10 * 60 * 1000) {
    return
  }
  sessionStorage.setItem(key, Date.now())
  window.location.reload()
})

const app = createApp({
  config: {
    isCustomComponent: (tag) => tag.startsWith('trix-editor'),
  },
})

animatePageChanges()
loadPagesOnTouch()
markOpeningPages()

app.config.globalProperties.isInstalledApp = isInstalledApp()
if (isInstalledApp()) {
  refreshWhenOpenedAgain()
  stayInSameWindow()

  // The app is only for Insidan.
  if (['/', '/app'].includes(window.location.pathname)) {
    window.location.replace('/insidan')
  }
}

app.use(ToastPlugin)
app.use(FloatingVue)

import 'floating-vue/dist/style.css'

app.mixin({
  methods: {
    location(url) {
      openPage(url)
    },
    reload() {
      window.location.reload()
    },
    log(text) {
      console.log(text)
    },
  },
})

app.component('GkkNews', News)
app.component('GkkLogin', Login)
app.component('GkkHeader', Header)
app.component('GkkRecords', Records)
app.component('GkkAuthTabs', AuthTabs)
app.component('GkkNavigation', Navigation)
app.component('GkkCleaningOverview', CleaningOverview)

// Loaded on demand, so a visitor only downloads the pages they open.
const pages = {
  LagSM: () => import('./components/LagSM.vue'),
  GkkEvent: () => import('./components/Event.vue'),
  GkkEvents: () => import('./components/Events.vue'),
  GkkInstallApp: () => import('./components/InstallApp.vue'),
  GkkProfile: () => import('./components/Profile.vue'),
  GkkNotifications: () => import('./components/Notifications.vue'),
  GkkPushNotifications: () => import('./components/PushNotifications.vue'),
  GkkDocuments: () => import('./components/Documents.vue'),
  GkkAgreements: () => import('./components/Agreements.vue'),
  GkkCompetition: () => import('./components/Competition.vue'),
  GkkCompetitions: () => import('./components/Competitions.vue'),
  GkkSignDocument: () => import('./components/SignDocument.vue'),
  GkkPointsHighScore: () => import('./components/PointsHighScore.vue'),
  GkkSlideshow: () => import('./components/Slideshow/Slideshow.vue'),
  GkkCleaningSchedule: () => import('./components/Cleaning/CleaningSchedule.vue'),
  GkkSecretariat: () => import('./components/Secretariat/Secretariat.vue'),
  GkkAdminNews: () => import('./components/AdminNews.vue'),
  GkkAdminEvent: () => import('./components/AdminEvent.vue'),
  GkkAdminEvents: () => import('./components/AdminEvents.vue'),
  GkkAdminBoard: () => import('./components/Board/AdminBoard.vue'),
  GkkAdminResults: () => import('./components/AdminResults.vue'),
  GkkAdminProvaPa: () => import('./components/AdminProvaPa.vue'),
  GkkAdminCleaning: () => import('./components/Cleaning/AdminCleaning.vue'),
  GkkAdminAccounts: () => import('./components/AdminAccounts.vue'),
  GkkAdminPayments: () => import('./components/AdminPayments.vue'),
  GkkAdminSlideshow: () => import('./components/AdminSlideshow.vue'),
  GkkAdminDocuments: () => import('./components/AdminDocuments.vue'),
  GkkAdminNewsEmail: () => import('./components/AdminNewsEmail.vue'),
  GkkAdminCompetition: () => import('./components/AdminCompetition.vue'),
  GkkAdminCompetitions: () => import('./components/AdminCompetitions.vue'),
  GkkAdminPaymentTools: () => import('./components/AdminPaymentTools.vue'),
  GkkAdminNotifications: () => import('./components/AdminNotifications.vue'),
  GkkAdminActivityLogs: () => import('./components/AdminActivityLogs.vue'),
  GkkAdminMinutesList: () => import('./components/Minutes/AdminMinutesList.vue'),
  GkkAdminMinutesEditor: () => import('./components/Minutes/AdminMinutesEditor.vue'),
  GkkAdminAnnualMeeting: () => import('./components/AdminAnnualMeeting.vue'),
  GkkAdminSignatureRequest: () => import('./components/AdminSignatureRequest.vue'),
  GkkAdminSignatureRequests: () => import('./components/AdminSignatureRequests.vue'),
}

for (const [name, load] of Object.entries(pages)) {
  app.component(name, defineAsyncComponent(load))
}

// Errors and visits during development and in the e2e tests are not reported.
const isLocal = ['localhost', '127.0.0.1'].includes(location.hostname) || location.hostname.endsWith('.test')

if (!isLocal) {
  Sentry.init({
    app,
    dsn: 'https://8bc6e0c7e49295e24ee19574114b058c@o4509509926060032.ingest.de.sentry.io/4509509927174224',
    sendDefaultPii: true,
    integrations: [],
  })
}

showFailedRequests(app)

// Mounting re-renders the server HTML inside #app, which restarts CSS entrance
// animations. If the page has already been painted (slow load, dev server),
// skip them so the content doesn't fade in a second time.
if (performance.getEntriesByName('first-contentful-paint').length > 0) {
  document.documentElement.classList.add('skip-intro')
}

app.mount('#app')

void loadGoogleScripts({ statistics: !isLocal })
