import { devices, expect } from '@playwright/test'
import { test } from './helpers.ts'

const headings = (page) => page.getByRole('heading', { level: 2 })
const installButton = (page) => page.getByRole('button', { name: 'Installera appen' })

test.describe('on an iPhone', () => {
  test.use({ userAgent: devices['iPhone 15'].userAgent, viewport: { width: 390, height: 844 } })

  test('the install page shows the steps for iPhone first', async ({ page }) => {
    await page.goto('/app')

    await expect(headings(page)).toHaveText(['iPhone', 'Android'])
    await expect(installButton(page)).toHaveCount(0)
  })
})

test.describe('on Android', () => {
  test.use({ userAgent: devices['Pixel 7'].userAgent, viewport: { width: 390, height: 844 } })

  test('the app can be installed with a button', async ({ page }) => {
    await page.goto('/app')
    await expect(headings(page)).toHaveText(['Android', 'iPhone'])

    // The browser that runs the tests never offers to install anything.
    await page.evaluate(() => {
      const event = new Event('beforeinstallprompt')
      event.prompt = async () => window.dispatchEvent(new Event('appinstalled'))
      window.dispatchEvent(event)
    })
    await installButton(page).click()

    await expect(page.getByRole('status')).toContainText('Klart!')
    await expect(installButton(page)).toHaveCount(0)
  })
})

test('the installed app opens Insidan instead of the install page', async ({ page }) => {
  await page.addInitScript(() => Object.defineProperty(navigator, 'standalone', { value: true }))

  await page.goto('/app')

  await expect(page).toHaveURL('/insidan')
})
