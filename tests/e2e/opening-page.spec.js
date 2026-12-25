import { randomUUID } from 'node:crypto'
import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

/** Opens the page, which takes a while. The element that is marked should show a spinner until the page is shown. */
async function openSlowly(page, path, element, spinner) {
  await page.route(`**${path}`, async (route) => {
    await new Promise((resolve) => setTimeout(resolve, 1500))
    await route.fallback()
  })

  await element.click()
  const marked = page.locator('[data-opening]')
  await expect(marked).toHaveCount(1)
  const text = await marked.innerText()
  await expect(spinner ? marked.locator(spinner) : marked).toHaveCSS('opacity', '1', { pseudo: 'after' })
  expect(new URL(page.url()).pathname).not.toBe(path)

  await expect(page).toHaveURL(path)
  await expect(marked).toHaveCount(0)

  return text
}

test('A card stays pressed until its page is shown, with a spinner if it is slow', async ({ page }) => {
  await login(page, { email: `opening-${randomUUID()}@example.com` })
  const competition = await create(page, 'Competition', { name: 'KM', date: '2030-02-06' })
  const path = `/competitions/${competition.id}`
  await page.goto('/competitions')

  expect(await openSlowly(page, path, page.locator(`a[href="${path}"]`), '.fa-angle-right')).toContain('KM')
})

test('A button that opens a page stays pressed', async ({ page }) => {
  await login(page, { role: 'admin', email: `opening-${randomUUID()}@example.com` })
  await page.goto('/insidan')

  const button = page.getByRole('button', { name: 'Skapa nyhet' })
  expect(await openSlowly(page, '/admin/news', button)).toBe('Skapa nyhet')
})

test('A link on the landing page stays pressed', async ({ page }) => {
  // The page can't be read reliably while the next one loads, so this notes what is marked when it is left.
  await page.addInitScript(() =>
    window.addEventListener('pagehide', () =>
      sessionStorage.setItem('marked', document.querySelector('[data-opening]')?.innerText ?? ''),
    ),
  )
  await page.goto('/')

  await page.getByRole('link', { name: 'Klubbrekord' }).first().click()
  await page.waitForURL('/klubbrekord')
  expect(await page.evaluate(() => sessionStorage.getItem('marked'))).toBe('Klubbrekord')
})
