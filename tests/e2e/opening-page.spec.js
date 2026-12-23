import { randomUUID } from 'node:crypto'
import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

/** Opens the page, which takes a while, and tells what was marked right before it was shown. */
async function openSlowly(page, path, element, spinner) {
  await page.route(`**${path}`, async (route) => {
    await new Promise((resolve) => setTimeout(resolve, 1000))
    await route.fallback()
  })
  await page.evaluate((spinner) => {
    window.addEventListener('pagehide', () => {
      const marked = [...document.querySelectorAll('[data-opening]')]
      const seen = marked.map((node) => [
        node.innerText.split('\n').find((line) => /KM|nyhet/.test(line)),
        getComputedStyle(spinner ? node.querySelector(spinner) : node, '::after').opacity,
      ])
      sessionStorage.setItem('marked', JSON.stringify(seen))
    })
  }, spinner)

  await element.click()
  await expect(page).toHaveURL(path)
  await expect(page.locator('[data-opening]')).toHaveCount(0)

  return page.evaluate(() => JSON.parse(sessionStorage.getItem('marked')))
}

test('A card stays pressed until its page is shown, with a spinner if it is slow', async ({ page }) => {
  // Without fetching the page early, which would make it fast
  await page.addInitScript(() => (HTMLScriptElement.supports = () => false))
  await login(page, { email: `opening-${randomUUID()}@example.com` })
  const competition = await create(page, 'Competition', { name: 'KM', date: '2030-02-06' })
  const path = `/competitions/${competition.id}`
  await page.goto('/competitions')

  expect(await openSlowly(page, path, page.locator(`a[href="${path}"]`), '.fa-angle-right')).toEqual([['KM', '1']])
})

test('A button that opens a page stays pressed', async ({ page }) => {
  await login(page, { role: 'admin', email: `opening-${randomUUID()}@example.com` })
  await page.goto('/insidan')

  const button = page.getByRole('button', { name: 'Skapa nyhet' })
  expect(await openSlowly(page, '/admin/news', button)).toEqual([['Skapa nyhet', '1']])
})
