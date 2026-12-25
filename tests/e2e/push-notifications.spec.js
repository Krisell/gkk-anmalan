import { expect } from '@playwright/test'
import { test, login } from './helpers.ts'

test('a member can turn on notifications, test them and turn them off', async ({ page }) => {
  // The browser that runs the tests has no push service, and always says that notifications are blocked.
  await page.addInitScript(() => {
    Object.defineProperty(Notification, 'permission', { value: 'default' })
    Notification.requestPermission = async () => 'granted'
    let subscription = null
    PushManager.prototype.getSubscription = async () => subscription
    PushManager.prototype.subscribe = async () =>
      (subscription = {
        endpoint: 'https://fcm.googleapis.com/fcm/send/1',
        toJSON: () => ({ endpoint: subscription.endpoint, keys: { p256dh: 'made-up', auth: 'made-up' } }),
        unsubscribe: async () => (subscription = null),
      })
  })
  let tests = 0
  await page.route('**/push-subscriptions/test', (route) => {
    tests++

    return route.fulfill({ status: 204 })
  })
  await login(page)
  await page.goto('/profile')
  const notifications = page.getByTestId('notifications')

  await expect(notifications.getByText('Du får inga notiser')).toBeVisible()
  await notifications.getByRole('button', { name: 'Slå på notiser' }).click()
  await expect(notifications.getByText('Du får notiser')).toBeVisible()

  await notifications.getByRole('button', { name: 'Skicka ett test' }).click()
  await expect(notifications.getByRole('status')).toHaveText('Två notiser är skickade till dina enheter.')
  expect(tests).toBe(1)

  await notifications.getByRole('button', { name: 'Stäng av' }).click()
  await expect(notifications.getByText('Du får inga notiser')).toBeVisible()
})
