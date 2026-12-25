// The landing page is in Blade, see resources/views/landing.blade.php. This is all the JavaScript it needs.
import { firebaseConfig } from './firebaseConfig.js'

const button = document.getElementById('menu-button')
const menu = document.getElementById('menu')
const backdrop = document.getElementById('menu-backdrop')

function showMenu(open) {
  menu.hidden = !open
  backdrop.hidden = !open
  button.setAttribute('aria-expanded', open)
  button.firstElementChild.classList.toggle('fa-bars', !open)
  button.firstElementChild.classList.toggle('fa-times', open)
}

button.addEventListener('click', () => showMenu(menu.hidden))
backdrop.addEventListener('click', () => showMenu(false))

// Missing when the visitor blocks scripts from Google.
if (typeof window.firebase?.analytics === 'function') {
  window.firebase.initializeApp(firebaseConfig)
  window.firebase.analytics()
}
