import { createApp, h } from 'vue'
import * as Sentry from '@sentry/vue'
import { createInertiaApp } from '@inertiajs/vue3'
import ToastPlugin from 'vue-toast-notification'
import FloatingVue from 'floating-vue'
import axios from 'axios'
import 'vue-toast-notification/dist/theme-sugar.css'
import 'floating-vue/dist/style.css'

import { showFailedRequests } from './modules/failedRequests.js'
import { loadGoogleScripts } from './modules/googleScripts.js'
import { isInstalledApp, refreshWhenOpenedAgain, stayInSameWindow } from './modules/installedApp.js'
import { isLocal } from './modules/isLocal.js'
import { loadPagesOnTouch } from './modules/loadOnTouch.js'
import { loadPage, reloadForMissingFiles } from './modules/newVersion.js'
import { markOpeningPages } from './modules/openingPage.js'
import { prefetchPage } from './modules/prefetchPage.js'
import { animatePageLoads, transitionFor } from './modules/pageTransitions.js'
import { forgetPagesAfterSaving } from './modules/refresh.js'
import { layoutFor } from './layouts/layoutFor.js'
import PageNotLoaded from './components/PageNotLoaded.vue'

window.axios = axios

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'

reloadForMissingFiles()
forgetPagesAfterSaving()
animatePageLoads()
loadPagesOnTouch(prefetchPage)
markOpeningPages()

if (isInstalledApp()) {
  refreshWhenOpenedAgain()
  stayInSameWindow()

  // The app is only for Insidan. For the landing page, see landing.js.
  if (window.location.pathname === '/app') {
    window.location.replace('/insidan')
  }
}

// Each page is a file of its own in the build, so a visitor only downloads the pages they open.
const pages = import.meta.glob('./pages/**/*.vue')

const start = () =>
  createInertiaApp({
    // The title and the meta tags follow the page prop `head`, see App\Support\PageHead.
    serverHead: true,
    progress: { color: '#45557e' },
    layout: layoutFor,
    defaults: { visitOptions: (href, options) => ({ viewTransition: transitionFor(href, options) }) },
    async resolve(name, page) {
      // Loaded together with this file, see app.blade.php.
      if (window.firstPage?.name === name) {
        return window.firstPage.component
      }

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

      app.config.globalProperties.isInstalledApp = isInstalledApp()

      if (!isLocal) {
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

// The first page's file uses code from this one, which therefore runs first. This waits until both have run, but not so
// long that the browser shows an empty page.
queueMicrotask(() => void start())

void loadGoogleScripts({ statistics: !isLocal, uploads: true })
