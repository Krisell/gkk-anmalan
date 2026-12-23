import axios from 'axios'

const URL = '/push-subscriptions'

/** On an iPhone, only when the site is opened from the home screen. */
export function isSupported() {
  return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window
}

async function currentSubscription() {
  const registration = await navigator.serviceWorker.getRegistration()

  return registration?.pushManager.getSubscription()
}

const save = (subscription) => axios.post(URL, subscription.toJSON())

/** One of 'unsupported', 'blocked', 'on' and 'off', for this device. */
export async function status() {
  if (!isSupported()) {
    return 'unsupported'
  }

  if (Notification.permission === 'denied') {
    return 'blocked'
  }

  const subscription = await currentSubscription()
  if (!subscription) {
    return 'off'
  }

  // The server may have lost it, or another member may have been signed in on this device.
  await save(subscription)

  return 'on'
}

/** Has to be called right when the member clicks, or the browser won't ask for permission. */
export async function turnOn(publicKey) {
  const permission = await Notification.requestPermission()
  if (permission !== 'granted') {
    return permission === 'denied' ? 'blocked' : 'off'
  }

  await navigator.serviceWorker.register('/sw.js')
  const registration = await navigator.serviceWorker.ready
  const subscription = await registration.pushManager.subscribe({
    userVisibleOnly: true,
    applicationServerKey: Uint8Array.from(atob(publicKey.replace(/-/g, '+').replace(/_/g, '/')), (c) =>
      c.charCodeAt(0),
    ),
  })
  await save(subscription)

  return 'on'
}

export async function turnOff() {
  const subscription = await currentSubscription()
  if (subscription) {
    await axios.delete(URL, { data: { endpoint: subscription.endpoint } })
    await subscription.unsubscribe()
  }

  return 'off'
}

export const sendTest = () => axios.post(`${URL}/test`)
