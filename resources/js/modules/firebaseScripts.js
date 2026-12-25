import { firebaseConfig } from '../firebaseConfig.js'

const FIREBASE = 'https://www.gstatic.com/firebasejs/7.22.0'

function load(name) {
  return new Promise((resolve, reject) => {
    const script = document.createElement('script')
    script.src = `${FIREBASE}/${name}.js`
    // In the order they are added
    script.async = false
    script.onload = resolve
    script.onerror = () => reject(new Error(`${name} could not be loaded`))
    document.head.append(script)
  })
}

let loading = null

/**
 * Firebase, which is only used for uploading files, and therefore not loaded until then. Fails if the scripts are
 * blocked, e.g. by an ad blocker. The next upload then tries again.
 */
export function loadFirebase() {
  loading ??= Promise.all(['firebase-app', 'firebase-auth', 'firebase-storage'].map(load)).then(
    () => window.firebase.initializeApp(firebaseConfig),
    (error) => {
      loading = null
      throw error
    },
  )

  return loading
}
