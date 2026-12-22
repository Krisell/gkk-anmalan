import { createApp, defineAsyncComponent } from 'vue'
import * as Sentry from '@sentry/vue'
import { firebaseConfig } from './firebaseConfig.js'

import ToastPlugin from 'vue-toast-notification'
import FloatingVue from 'floating-vue'
import 'vue-toast-notification/dist/theme-bootstrap.css'
import axios from 'axios'
import { showFailedRequests } from './modules/failedRequests.js'

import News from './components/News.vue'
import Login from './components/Login.vue'
import AuthTabs from './components/AuthTabs.vue'
import Event from './components/Event.vue'
import Header from './components/Header.vue'
import Events from './components/Events.vue'
import Profile from './components/Profile.vue'
import Records from './components/Records.vue'
import AdminNews from './components/AdminNews.vue'
import Documents from './components/Documents.vue'
import EventCard from './components/EventCard.vue'
import Navigation from './components/Navigation.vue'
import Agreements from './components/Agreements.vue'
import AdminEvent from './components/AdminEvent.vue'
import AdminEvents from './components/AdminEvents.vue'
import Competition from './components/Competition.vue'
import AdminResults from './components/AdminResults.vue'
import Competitions from './components/Competitions.vue'
import AdminAccounts from './components/AdminAccounts.vue'
import AdminPayments from './components/AdminPayments.vue'
import AdminSlideshow from './components/AdminSlideshow.vue'
import Slideshow from './components/Slideshow/Slideshow.vue'
import AdminNewsEmail from './components/AdminNewsEmail.vue'
import AdminDocuments from './components/AdminDocuments.vue'
import CompetitionCard from './components/CompetitionCard.vue'
import AdminCompetition from './components/AdminCompetition.vue'
import AdminCompetitions from './components/AdminCompetitions.vue'
import AdminPaymentTools from './components/AdminPaymentTools.vue'
import AdminActivityLogs from './components/AdminActivityLogs.vue'
import SignDocument from './components/SignDocument.vue'
import AdminSignatureRequest from './components/AdminSignatureRequest.vue'
import AdminSignatureRequests from './components/AdminSignatureRequests.vue'
import LagSM from './components/LagSM.vue'
import PointsHighScore from './components/PointsHighScore.vue'
import Secretariat from './components/Secretariat/Secretariat.vue'
import AdminMinutesList from './components/Minutes/AdminMinutesList.vue'
import AdminProvaPa from './components/AdminProvaPa.vue'
import AdminBoard from './components/Board/AdminBoard.vue'
import AdminAnnualMeeting from './components/AdminAnnualMeeting.vue'

window.axios = axios

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'

window.firebase.initializeApp(firebaseConfig)

if (typeof window.firebase.analytics === 'function') {
  window.firebase.analytics()
}

const app = createApp({
  config: {
    isCustomComponent: (tag) => tag.startsWith('trix-editor'),
  },
})

app.use(ToastPlugin)
app.use(FloatingVue)

import 'floating-vue/dist/style.css'

app.mixin({
  methods: {
    location(url) {
      window.location = url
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
app.component('GkkAuthTabs', AuthTabs)
app.component('GkkEvent', Event)
app.component('GkkHeader', Header)
app.component('GkkEvents', Events)
app.component('GkkProfile', Profile)
app.component('GkkRecords', Records)
app.component('GkkAdminNews', AdminNews)
app.component('GkkDocuments', Documents)
app.component('GkkEventCard', EventCard)
app.component('GkkSlideshow', Slideshow)
app.component('GkkNavigation', Navigation)
app.component('GkkAdminEvent', AdminEvent)
app.component('GkkAgreements', Agreements)
app.component('GkkAdminEvents', AdminEvents)
app.component('GkkCompetition', Competition)
app.component('GkkAdminResults', AdminResults)
app.component('GkkCompetitions', Competitions)
app.component('GkkAdminAccounts', AdminAccounts)
app.component('GkkAdminPayments', AdminPayments)
app.component('GkkAdminSlideshow', AdminSlideshow)
app.component('GkkAdminDocuments', AdminDocuments)
app.component('GkkAdminNewsEmail', AdminNewsEmail)
app.component('GkkCompetitionCard', CompetitionCard)
app.component('GkkAdminCompetition', AdminCompetition)
app.component('GkkAdminCompetitions', AdminCompetitions)
app.component('GkkAdminPaymentTools', AdminPaymentTools)
app.component('GkkAdminActivityLogs', AdminActivityLogs)
app.component('GkkSignDocument', SignDocument)
app.component('GkkAdminSignatureRequest', AdminSignatureRequest)
app.component('GkkAdminSignatureRequests', AdminSignatureRequests)
app.component('LagSM', LagSM)
app.component('GkkPointsHighScore', PointsHighScore)
app.component('GkkSecretariat', Secretariat)
app.component('GkkAdminMinutesList', AdminMinutesList)
app.component('GkkAdminProvaPa', AdminProvaPa)
app.component('GkkAdminBoard', AdminBoard)
app.component('GkkAdminAnnualMeeting', AdminAnnualMeeting)
// Loaded on demand, so the rich text editor (Tiptap) is only downloaded on the minutes page.
app.component(
  'GkkAdminMinutesEditor',
  defineAsyncComponent(() => import('./components/Minutes/AdminMinutesEditor.vue')),
)

if (!window.location.hostname.endsWith('.test')) {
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
