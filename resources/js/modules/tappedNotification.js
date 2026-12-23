import axios from 'axios'

// A message can be sent right before the app is put in the background, and arrive right after.
const MARGIN = 15 * 1000
// Kept for as long as the app is running, also if the phone has to load the page again to save memory.
const KEY = 'notifications-when-hidden'

async function shownTags() {
  const registration = await navigator.serviceWorker.getRegistration()

  return (await registration.getNotifications()).map(({ tag }) => tag)
}

/**
 * Finds out which notification the member tapped to get back to the app. An iPhone doesn't always tell the service worker
 * when the app is already running (https://bugs.webkit.org/show_bug.cgi?id=268797). It just shows the app again, on the
 * page it was on. But the notification that was tapped is gone from the phone's list.
 *
 * Call this when the app is put in the background, and tappedNotification() when it is shown again.
 */
export async function rememberNotifications() {
  // Only the iPhone has this problem, and it is the only one that has this property.
  if (!('standalone' in navigator) || window.Notification?.permission !== 'granted') {
    return
  }

  const hiddenAt = Date.now()
  sessionStorage.setItem(KEY, JSON.stringify({ hiddenAt, tags: [] }))
  const tags = await shownTags().catch(() => [])

  // Unless it was shown again, or left, before the phone answered.
  if (sessionStorage.getItem(KEY)) {
    sessionStorage.setItem(KEY, JSON.stringify({ hiddenAt, tags }))
  }
}

export function forgetNotifications() {
  sessionStorage.removeItem(KEY)
}

/** The address of the notification that was tapped, or null. One that was swiped away looks the same as one that was tapped. */
export async function tappedNotification() {
  const remembered = JSON.parse(sessionStorage.getItem(KEY))
  forgetNotifications()

  if (!remembered) {
    return null
  }

  try {
    const [{ data: messages }, tags] = await Promise.all([
      axios.get('/push-subscriptions/messages', { timeout: 10_000 }),
      shownTags(),
    ])
    const now = Date.now()
    const arrived = ({ tag, age }) => remembered.tags.includes(tag) || now - age * 1000 > remembered.hiddenAt - MARGIN

    return messages.findLast((message) => arrived(message) && !tags.includes(message.tag))?.url ?? null
  } catch {
    return null
  }
}
