import { expect } from '@playwright/test'
import { test } from './helpers.ts'

test('What a page tells search engines goes away when another page is opened', async ({ page }) => {
  const data = page.locator('head script[type="application/ld+json"]')
  await page.goto('/prova-pa')
  await expect(data).toHaveCount(1)

  await page.locator('[data-cy="navbar"] a[href="/klubbrekord"]').click()
  await expect(page).toHaveTitle(/^Klubbrekord/)
  await expect(data).toHaveCount(0)

  await page.goBack()
  await expect(page).toHaveTitle(/^Prova på/)
  await expect(data).toHaveCount(1)
})
