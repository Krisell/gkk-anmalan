import { expect } from '@playwright/test'
import { test, login } from './helpers.ts'

test('The site works when the scripts from Google are blocked', async ({ page }) => {
  await page.route('https://www.gstatic.com/**', (route) => route.abort())

  await page.goto('/login')
  await expect(page.getByLabel('Lösenord', { exact: true })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Klubbrekord' }).first()).toBeVisible()
  await expect(page.getByRole('link', { name: 'Logga in med Google' })).toBeVisible()

  await login(page)
  await page.goto('/events')
  await expect(page.getByText('Anmäl dig som funktionär till tävlingar och event.')).toBeVisible()
})
