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
