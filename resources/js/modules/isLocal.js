/** Errors and visits during development and in the e2e tests are not reported. */
export const isLocal =
  ['localhost', '127.0.0.1'].includes(window.location.hostname) || window.location.hostname.endsWith('.test')
