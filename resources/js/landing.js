// The landing page is in Blade, see resources/views/landing.blade.php. This is all the JavaScript it needs.
import { loadGoogleScripts } from './modules/googleScripts.js'
import { isInstalledApp } from './modules/isInstalledApp.js'
import { isLocal } from './modules/isLocal.js'
import { loadPagesOnTouch } from './modules/loadOnTouch.js'
import { markOpeningPages } from './modules/openingPage.js'
import { animatePageLoads } from './modules/pageTransitions.js'

animatePageLoads()
loadPagesOnTouch()
markOpeningPages()

// The app is only for Insidan.
if (isInstalledApp()) {
  window.location.replace('/insidan')
}

const button = document.getElementById('menu-button')
const menu = document.getElementById('menu')
const backdrop = document.getElementById('menu-backdrop')

function showMenu(open) {
  menu.hidden = !open
  backdrop.hidden = !open
  button.setAttribute('aria-expanded', open)
  button.firstElementChild.classList.toggle('menu-icon-open', open)
}

button.addEventListener('click', () => showMenu(menu.hidden))
backdrop.addEventListener('click', () => showMenu(false))

// The browser may keep the page and show it again as it was, when the visitor goes back.
window.addEventListener('pagehide', () => showMenu(false))

// The bell is only there for members, so other visitors don't download this.
const bell = document.getElementById('bell')

if (bell) {
  const badge = bell.lastElementChild

  void import('./modules/unreadNotifications.js').then(({ watchUnreadNotifications }) =>
    watchUnreadNotifications((count) => {
      bell.setAttribute('aria-label', count > 0 ? `Notiser, ${count} ${count === 1 ? 'ny' : 'nya'}` : 'Notiser')
      badge.hidden = count === 0
      badge.textContent = count > 9 ? '9+' : count
    }),
  )
}

void loadGoogleScripts({ statistics: !isLocal, uploads: false })
