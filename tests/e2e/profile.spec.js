import { expect } from '@playwright/test'
import { test, login, create, first } from './helpers.ts'

test('A taken email shows a message by the field on the profile page', async ({ page }) => {
  const taken = Math.random().toString(36).substring(7) + '@example.com'
  await create(page, 'User', { email: taken })
  const user = await login(page)

  await page.goto('/profile')
  await page.locator('input[type="email"]').fill(taken)
  await page.getByRole('button', { name: 'Uppdatera epost' }).click()

  await expect(page.getByText('Epostadressen används redan av ett annat konto.')).toBeVisible()
  expect((await first(page, 'User', { id: user.id })).email).toBe(user.email)
})
