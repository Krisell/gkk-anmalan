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
 * Firebase, which is used for the visitor statistics and for uploading files. The page is started first, so that it
 * doesn't have to wait for them. They are missing if they are blocked, e.g. by an ad blocker, and then only uploading
 * doesn't work.
 */
export async function loadGoogleScripts({ statistics, uploads }) {
  const names = [
    'firebase-app',
    ...(uploads ? ['firebase-auth'] : []),
    ...(statistics ? ['firebase-analytics'] : []),
    ...(uploads ? ['firebase-storage'] : []),
  ]
  try {
    await Promise.all(names.map(load))
  } catch {
    // Some of them may have been loaded, such as when only the statistics are blocked.
  }

  if (window.firebase) {
    window.firebase.initializeApp(firebaseConfig)

    if (typeof window.firebase.analytics === 'function') {
      window.firebase.analytics()
    }
  }
}
