/** Whether the site was opened from the phone's home screen, as an app of its own without the browser around it. */
export function isInstalledApp() {
  return window.matchMedia?.('(display-mode: standalone)').matches || window.navigator.standalone === true
}
