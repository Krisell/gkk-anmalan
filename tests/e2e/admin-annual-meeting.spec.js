import { expect } from '@playwright/test'
import { test, login } from './helpers.ts'

test('An admin can plan the annual meeting', async ({ page }) => {
  await page.clock.setFixedTime(new Date('2026-12-28T12:00:00'))
  await login(page, { role: 'admin' })
  await page.goto('/admin/annual-meeting')

  // Next year's meeting is chosen, and the deadlines follow the picked date right away.
  await expect(page.getByRole('combobox', { name: 'År' })).toHaveValue('2027')
  await page.getByRole('button', { name: '20 februari' }).click()
  await expect(page.getByRole('heading', { name: 'Senast lördag, 30 januari 2027' })).toBeVisible()
  await page.getByLabel('Mötesdatum').fill('2027-03-06')
  await expect(page.getByRole('alert')).toContainText('senast 28 februari')
  await page.getByRole('button', { name: '27 februari' }).click()
  await expect(page.getByRole('alert')).toBeHidden()
  await expect(page.getByText('3 uppgifter har passerat sin frist.')).toBeVisible()

  await page.getByRole('button', { name: 'Spara datum' }).click()
  await expect(page.getByText('Datumet är sparat')).toBeVisible()
  await page.getByRole('checkbox', { name: 'Bestäm datum och boka lokal' }).check()
  await expect(page.getByText('av 19 klara')).toBeVisible()
  await expect(page.getByText(/Klart \d+ \p{L}+ av /u)).toBeVisible()

  await page.screenshot({ path: 'test-results/admin-annual-meeting.png', fullPage: true })

  // Both the date and the task are still there after a reload, but not for another year.
  await page.reload()
  await expect(page.getByLabel('Mötesdatum')).toHaveValue('2027-02-27')
  await expect(page.getByRole('checkbox', { name: 'Bestäm datum och boka lokal' })).toBeChecked()
  await page.getByRole('combobox', { name: 'År' }).selectOption('2028')
  await expect(page.getByRole('checkbox', { name: 'Bestäm datum och boka lokal' })).not.toBeChecked()

  await page.setViewportSize({ width: 390, height: 844 })
  await page.reload()
  await expect(page.getByText('Datumet är sparat')).toBeVisible()
  await page.screenshot({ path: 'test-results/admin-annual-meeting-mobile.png', fullPage: true })
})
