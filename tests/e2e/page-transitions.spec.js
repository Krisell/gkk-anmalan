import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

// Notes how the page was animated, and whether a page that is loaded had been drawn before it was shown.
async function watch(page) {
  // Chromium sometimes skips the animation when the requests are intercepted and the page was fetched early.
  await page.unroute('**/*')
  await page.addInitScript(() => {
    const note = ({ ready }) =>
      void ready.then(() => (window.pageChange = document.documentElement.dataset.pageChange ?? 'fade'))

    window.addEventListener('pagereveal', ({ viewTransition }) => {
      window.navbarWasReady = !!document.querySelector('nav')
      if (viewTransition) {
        note(viewTransition)
      }
    })

    // Between two pages in Vue
    const start = document.startViewTransition.bind(document)
    document.startViewTransition = (...options) => {
      const viewTransition = start(...options)
      note(viewTransition)
      return viewTransition
    }
  })
}

test('Pages slide in and out in the installed app', async ({ page }) => {
  await watch(page)
  await page.addInitScript(() => {
    const matchMedia = window.matchMedia.bind(window)
    window.matchMedia = (query) => (query === '(display-mode: standalone)' ? { matches: true } : matchMedia(query))
  })
  await login(page)
  const competition = await create(page, 'Competition', { name: 'KM', date: '2030-02-06' })
  const change = () => page.waitForFunction(() => window.pageChange).then((result) => result.jsonValue())
  const pageLoads = []
  page.on('request', (request) => request.isNavigationRequest() && pageLoads.push(request.url()))

  await page.goto('/insidan')
  await page.locator('a[href="/competitions"]:visible').first().click()
  await page.waitForURL('/competitions')
  expect(await change()).toBe('forward')
  expect(pageLoads).toHaveLength(1)

  await page.goto(`/competitions/${competition.id}`)
  await page.locator('main').getByRole('link', { name: 'Tävlingsanmälan' }).click()
  await page.waitForURL('/competitions')
  expect(await change()).toBe('back')
  await expect(page.locator('html')).not.toHaveAttribute('data-page-change')
})

test('Pages fade in a browser, and the first public page does not wait for the code', async ({ page }) => {
  await watch(page)

  await page.goto('/')
  await expect(page.locator('script[blocking]')).toHaveCount(0)
  expect(await page.evaluate(() => window.pageChange)).toBeUndefined()

  await page.getByRole('link', { name: 'Klubbrekord' }).first().click()
  await page.waitForURL('/klubbrekord')
  expect(await page.waitForFunction(() => window.pageChange).then((result) => result.jsonValue())).toBe('fade')
  expect(await page.evaluate(() => window.navbarWasReady)).toBe(true)
})
