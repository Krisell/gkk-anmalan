import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

test('An admin can view a page as a member and go back', async ({ page }) => {
  await login(page, { role: 'admin' })
  const event = await create(page, '\\App\\Models\\Event', { date: '2030-01-01' })

  await page.goto(`/events/${event.id}`)
  await expect(page.getByRole('link', { name: 'Admin' })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Konton' })).toBeVisible()

  await page.getByRole('button', { name: 'Visa som medlem' }).click()

  await expect(page.getByTestId('view-as-member-banner')).toBeVisible()
  await expect(page).toHaveURL(`/events/${event.id}`)
  await expect(page.getByRole('button', { name: 'Jag kan delta' })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Admin' })).toBeHidden()
  await expect(page.getByRole('link', { name: 'Konton' })).toBeHidden()

  await page.getByRole('button', { name: 'Tillbaka till admin' }).click()

  await expect(page.getByRole('link', { name: 'Konton' })).toBeVisible()
  await expect(page).toHaveURL(`/events/${event.id}`)
  await expect(page.getByTestId('view-as-member-banner')).toBeHidden()
})

test('An admin who views the site as a member comes to Insidan from an admin page, and can go back from one', async ({
  page,
}) => {
  await login(page, { role: 'admin' })

  await page.goto('/admin/accounts')
  await page.getByRole('button', { name: 'Visa som medlem' }).click()
  await expect(page).toHaveURL('/insidan')

  await page.goto('/admin/accounts')
  await expect(page.getByRole('heading', { name: 'Du har inte åtkomst' })).toBeVisible()

  await page.getByRole('button', { name: 'Tillbaka till admin' }).click()
  await expect(page.getByRole('heading', { name: 'Du har inte åtkomst' })).toBeHidden()
  await expect(page).toHaveURL('/admin/accounts')
  await expect(page.getByRole('button', { name: 'Visa som medlem' })).toBeVisible()
})

test('An admin can view the site as a member from the menu on a phone', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 })
  await login(page, { role: 'admin' })

  await page.goto('/insidan')
  await page.getByRole('button', { name: 'Meny' }).click()
  await page.getByRole('button', { name: 'Visa som medlem' }).click()
  await expect(page.getByTestId('view-as-member-banner')).toBeVisible()

  await page.getByRole('button', { name: 'Meny' }).click()
  await expect(page.getByRole('navigation').getByRole('link', { name: 'Profil' })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Konton' })).toBeHidden()
})
