import { expect } from '@playwright/test'
import { test, login } from './helpers.ts'

// The pages' own files are loaded on demand. This answers 404 for one of them, like for a file from before a deploy,
// for as long as `missing` says so (it gets the number of times the page has been loaded).
const loseFile = async (page, file, missing) => {
  const loads = { count: 0 }
  page.on('request', (request) => {
    if (request.isNavigationRequest()) {
      loads.count++
    }
  })
  await page.route(`**/build/assets/${file}-*.js`, (route) =>
    missing(loads.count) ? route.fulfill({ status: 404 }) : route.continue(),
  )

  return loads
}

test('A page that asks for a file from before a deploy reloads and is shown', async ({ page }) => {
  await login(page)
  const loads = await loseFile(page, 'Events', (count) => count === 1)

  await page.goto('/events')

  await expect(page.getByText('Anmäl dig som funktionär till tävlingar och event.')).toBeVisible()
  expect(loads.count).toBe(2)
})

test('A page whose file is still missing after a reload does not reload again', async ({ page }) => {
  await login(page)
  const loads = await loseFile(page, 'Events', () => true)

  await page.goto('/events')

  await expect.poll(() => loads.count).toBe(2)
  await page.waitForTimeout(1000)
  expect(loads.count).toBe(2)
  await expect(page.getByRole('link', { name: 'Funktionärsanmälan' })).toBeVisible()
})

test('A page whose file is missing during a client-side visit is loaded from scratch, not the page that was left', async ({
  page,
}) => {
  await login(page)
  await page.goto('/insidan')
  const loads = await loseFile(page, 'Events', (count) => count === 0)

  await page.getByRole('link', { name: 'Funktionärsanmälan' }).first().click()

  await expect(page.getByText('Anmäl dig som funktionär till tävlingar och event.')).toBeVisible()
  await expect(page).toHaveURL(/\/events$/)
  expect(loads.count).toBe(1)
})

test('Links do not load the page from scratch, until there is a new version', async ({ page }) => {
  const loads = { count: 0 }
  page.on('request', (request) => {
    if (request.isNavigationRequest()) {
      loads.count++
    }
  })
  const link = (href) => page.locator(`[data-cy="navbar"] a[href="${href}"]`)

  await page.goto('/styrkelyft')
  await link('/gkk').click()
  await expect(page).toHaveTitle(/^Om GKK/)
  expect(loads.count).toBe(1)

  // The page was loaded with another version than the one the server has now, as after a deploy.
  await page.route('**/medlem', (route) =>
    route.request().isNavigationRequest()
      ? route.continue()
      : route.continue({ headers: { ...route.request().headers(), 'x-inertia-version': 'before-the-deploy' } }),
  )
  await link('/medlem').click()
  await expect(page.locator('body')).toContainText('Vill du bli medlem?')
  await expect(page).toHaveURL(/\/medlem$/)
  expect(loads.count).toBe(2)
})
