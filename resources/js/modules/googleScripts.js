import { firebaseConfig } from '../firebaseConfig.js'

const FIREBASE = 'https://www.gstatic.com/firebasejs/7.22.0'

function load(name) {
  return new Promise((resolve, reject) => {
    const script = document.createElement('script')
    script.src = `${FIREBASE}/${name}.js`
    // In the order they are added
    script.async = false
    script.onload = resolve
    script.onerror = reject
    document.head.append(script)
  })
}

/**
 * Firebase, which is used for uploading files. The page is started first, so that it doesn't have to wait for the
 * scripts. They are missing if they are blocked, e.g. by an ad blocker, and then only uploading doesn't work.
 */
export async function loadGoogleScripts() {
  try {
    await Promise.all(['firebase-app', 'firebase-auth', 'firebase-storage'].map(load))
  } catch {
    // The rest of the site works without them.
  }

  window.firebase?.initializeApp(firebaseConfig)
}
