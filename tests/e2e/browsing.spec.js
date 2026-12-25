import { test, expect } from '@playwright/test'

test('homepage has title and links to intro page', async ({ page }) => {
  await page.goto('/')
  await expect(page.locator('body')).toContainText('Göteborg Kraftsportklubb')

  await page.locator('[data-cy="navbar"] > a[href="/styrkelyft"]').click()
  await expect(page.locator('body')).toContainText('I styrkelyft tävlar man i grenarna knäböj, bänkpress och marklyft')

  await page.locator('[data-cy="navbar"] > a[href="/gkk"]').click()
  await expect(page.locator('body')).toContainText(
    'Göteborg Kraftsportklubb bildades 1933 och har idag omkring 100 medlemmar',
  )

  await page.locator('[data-cy="navbar"] > a[href="/medlem"]').click()
  await expect(page.locator('body')).toContainText('Vill du bli medlem?')

  await page.locator('[data-cy="navbar"] > a[href="/traning"]').click()
  await expect(page.locator('body')).toContainText('Carl Öbergs bänkpressprogram')

  await page.locator('[data-cy="navbar"] > a[href="/dokument"]').click()
  await expect(page.locator('body')).toContainText('Samarbete med SportRehab')

  await page.locator('[data-cy="navbar"] > a[href="/klubbrekord"]').click()
  await expect(page.locator('body')).toContainText('Inga rekord registrerade än')

  await page.goto('/dm2026')
  await expect(page.locator('body')).toContainText('DM i klassisk')

  await page.locator('[data-cy="inside"] > a[href="/insidan"]').click()
  await expect(page.locator('body')).toContainText('Skapa konto')
})

test('the menu on phones works on the landing page, which is loaded from scratch from the other pages', async ({
  page,
}) => {
  await page.setViewportSize({ width: 390, height: 844 })
  const menu = page.getByRole('button', { name: 'Meny' })
  const links = page.getByRole('navigation')

  await page.goto('/')
  await expect(links.getByRole('link', { name: 'Medlemskap' })).toBeHidden()
  await menu.click()
  await links.getByRole('link', { name: 'Medlemskap' }).click()
  await expect(page.locator('body')).toContainText('Vill du bli medlem?')

  await menu.click()
  await links.getByRole('link', { name: /^Start/ }).click()
  await expect(page.getByRole('heading', { name: 'Styrka kommer från gemenskap' })).toBeVisible()
  await expect(page.locator('.v-toast__item')).toHaveCount(0)

  await page.goBack()
  await expect(page.locator('body')).toContainText('Vill du bli medlem?')
})
