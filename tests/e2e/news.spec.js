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

test('the news from before the last year are shown when the member asks for them', async ({ page }) => {
  await login(page)
  const old = await create(page, 'NewsItem', {
    title: 'Nyhet från 2021',
    body: '<div>Text från 2021</div>',
    published_at_date: '2021-03-28',
  })
  await create(page, 'NewsItem', { title: 'Ny nyhet', body: '<div>Text</div>' })
  await page.goto('/insidan')
  await expect(page.getByRole('heading', { name: 'Ny nyhet' }).first()).toBeVisible()
  await expect(page.locator(`#news-${old.id}`)).toHaveCount(0)

  await page.getByRole('button', { name: /^Visa äldre nyheter \(\d+\)$/ }).click()

  await page.locator(`#news-${old.id}`).getByRole('heading', { name: 'Nyhet från 2021' }).click()
  await expect(page.getByText('Text från 2021')).toBeVisible()
  await expect(page.getByRole('button', { name: /Visa äldre nyheter/ })).toHaveCount(0)
})
