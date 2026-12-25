import { createApp, h } from 'vue'
import * as Sentry from '@sentry/vue'
import { createInertiaApp } from '@inertiajs/vue3'
import ToastPlugin from 'vue-toast-notification'
import FloatingVue from 'floating-vue'
import axios from 'axios'
import 'vue-toast-notification/dist/theme-sugar.css'
import 'floating-vue/dist/style.css'

import { firebaseConfig } from './firebaseConfig.js'
import { showFailedRequests } from './modules/failedRequests.js'
import { loadPage, reloadForMissingFiles } from './modules/newVersion.js'
import { forgetPagesAfterSaving } from './modules/refresh.js'
import { layoutFor } from './layouts/layoutFor.js'
import PageNotLoaded from './components/PageNotLoaded.vue'

window.axios = axios

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'

window.firebase.initializeApp(firebaseConfig)

if (typeof window.firebase.analytics === 'function') {
  window.firebase.analytics()
}

reloadForMissingFiles()
forgetPagesAfterSaving()

// Each page is a file of its own in the build, so a visitor only downloads the pages they open.
const pages = import.meta.glob('./pages/**/*.vue')

void createInertiaApp({
  // The title and the meta tags follow the page prop `head`, see App\Support\PageHead.
  serverHead: true,
  progress: { color: '#45557e' },
  layout: layoutFor,
  async resolve(name, page) {
    try {
      return await loadPage(pages[`./pages/${name}.vue`], page.url)
    } catch (error) {
      Sentry.captureException(error)
      return PageNotLoaded
    }
  },
  setup({ el, App, props, plugin }) {
    const app = createApp({ render: () => h(App, props) })

    app.use(plugin)
    app.use(ToastPlugin)
    app.use(FloatingVue)

    if (!window.location.hostname.endsWith('.test')) {
      Sentry.init({
        app,
        dsn: 'https://8bc6e0c7e49295e24ee19574114b058c@o4509509926060032.ingest.de.sentry.io/4509509927174224',
        sendDefaultPii: true,
        integrations: [],
      })
    }

    showFailedRequests(app)

    app.mount(el)
  },
})
