// The landing page is in Blade, see resources/views/landing.blade.php. This is all the JavaScript it needs.
import { loadGoogleScripts } from './modules/googleScripts.js'
import { isInstalledApp } from './modules/installedApp.js'
import { isLocal } from './modules/isLocal.js'
import { animatePageLoads } from './modules/pageTransitions.js'

animatePageLoads()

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

void loadGoogleScripts({ statistics: !isLocal, uploads: false })
