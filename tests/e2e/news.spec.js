import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

test.use({ viewport: { width: 390, height: 844 } })

const title = 'Julfest lördag 12 december, samt gemensam träning och fika helgen efter'
const link = 'https://example.com/enlanglanksomintekanbrytasnagonstansochsomarbredareanskarmen'

// The width of the page, compared with the screen.
const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)

test('news with long titles and links fit on a phone', async ({ page }) => {
  await login(page, { role: 'admin' })
  const item = await create(page, 'NewsItem', {
    title,
    body: `<div>Hej medlemmar!<br><br><strong>Julfest lördag 12 december</strong><br>Vi ses i lokalen klockan 18. Alla är välkomna, och det går bra att ta med en vän.<br><br>Anmälan: <a href="${link}">${link}</a></div>`,
  })
  await page.goto('/insidan')
  // Only the latest news is open, and another test may have created a later one.
  const news = page.locator(`#news-${item.id}`)
  if (await news.getByText('Klicka för att visa').isVisible()) {
    await news.getByRole('heading', { name: title }).click()
  }

  await expect(news.getByRole('link', { name: link })).toBeVisible()
  expect(await overflow(page)).toBe(0)
})
