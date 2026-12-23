import { expect } from '@playwright/test'
import { test, login } from './helpers.ts'

test('A visitor can register for the prova på competition, and an admin can edit and remove it', async ({ page }) => {
  test.skip(new Date() > new Date('2027-02-19T23:59:59+01:00'), 'The registration has closed')

  // Its own address, so that a retry doesn't find the registration from the first attempt.
  const email = `anna-${crypto.randomUUID()}@example.com`

  await page.goto('/prova-pa')
  // Also checks that Vue does not evaluate what a visitor has typed.
  await page.getByLabel('Namn').fill('Anna {{ 1 + 1 }}')
  await page.getByLabel('Födelsedatum').fill('1995-04-12')
  await page.getByLabel('E-post').fill(email)
  await expect(page.getByLabel('Knäböj', { exact: true })).toBeVisible()
  await page.getByText('Enbart bänkpress', { exact: true }).click()
  await expect(page.getByLabel('Knäböj', { exact: true })).toBeHidden()
  await page.getByLabel('Bänkpress', { exact: true }).fill('52.5')
  await page.locator('#anmalan').screenshot({ path: 'test-results/prova-pa-form.png' })
  await page.setViewportSize({ width: 390, height: 844 })
  await page.locator('#anmalan').screenshot({ path: 'test-results/prova-pa-form-mobile.png' })
  await page.setViewportSize({ width: 1280, height: 800 })
  await page.getByRole('button', { name: 'Skicka anmälan' }).click()
  await expect(page.getByRole('heading', { name: 'Tack för din anmälan!' })).toBeVisible()
  // Vue replaces the server's markup while the page loads, which would stop the screenshot.
  await page.waitForLoadState()
  await page.locator('#anmalan').screenshot({ path: 'test-results/prova-pa-thanks.png' })

  await login(page, { role: 'admin' })
  await page.goto('/admin/prova-pa')
  const row = page.getByRole('listitem').filter({ hasText: email })
  await expect(row).toContainText('Anna {{ 1 + 1 }}')
  await expect(row).toContainText(/Anmäld \d{1,2} [a-z]+ \d{4}/)
  await row.getByRole('button', { name: 'Redigera' }).click()
  await page.getByLabel('Namn').fill('Anna Andersson')
  await page.getByLabel('Gren').selectOption('styrkelyft')
  await page.getByLabel('Marklyft (kg)').fill('100')
  await page.screenshot({ path: 'test-results/admin-prova-pa.png', fullPage: true })
  await page.getByRole('button', { name: 'Spara' }).click()
  await expect(row).toContainText('Anna Andersson')
  await expect(row).toContainText('Marklyft 100 kg')

  await page.reload()
  await row.getByRole('button', { name: 'Ta bort Anna Andersson' }).click()
  await page.getByRole('button', { name: 'Ja, ta bort' }).click()
  // The dialog closes when the registration is deleted. Until then it hides the page behind it from getByRole.
  await expect(page.getByRole('button', { name: 'Ja, ta bort' })).toBeHidden()
  await expect(row).toBeHidden()
  await page.reload()
  await expect(page.getByRole('heading', { name: 'Prova på-tävling' })).toBeVisible()
  await expect(row).toBeHidden()
})
