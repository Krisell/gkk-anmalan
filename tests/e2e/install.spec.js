import { devices, expect } from '@playwright/test'
import { create, test } from './helpers.ts'

const headings = (page) => page.getByRole('heading', { level: 2 })
const installButton = (page) => page.getByRole('button', { name: 'Installera appen' })

test.describe('on an iPhone', () => {
  test.use({ userAgent: devices['iPhone 15'].userAgent, viewport: { width: 390, height: 844 } })

  test('the install page shows the steps for iPhone first', async ({ page }) => {
    await page.goto('/app')

    await expect(headings(page)).toHaveText(['iPhone', 'Android'])
    await expect(installButton(page)).toHaveCount(0)
  })

  test('a member signs in before installing the app', async ({ page }) => {
    const user = await create(page, 'User', { first_name: 'Anna' })
    await page.goto('/app')

    await page.getByRole('main').getByRole('link', { name: 'Logga in' }).click()
    await page.getByLabel('Epost').fill(user.email)
    await page.getByLabel('Lösenord', { exact: true }).fill('password')
    await page.getByRole('button', { name: 'Logga in', exact: true }).click()

    await expect(page).toHaveURL('/app')
    await expect(page.getByText('Du är inloggad som Anna')).toBeVisible()
  })
})

test.describe('in Chrome on an iPhone', () => {
  test.use({
    userAgent: devices['iPhone 15'].userAgent.replace(/Version\/\S+/, 'CriOS/143.0.0.0'),
    viewport: { width: 390, height: 844 },
  })

  test('the install page shows the steps for that browser', async ({ page }) => {
    await page.goto('/app')

    await expect(page.getByRole('listitem').first()).toContainText('Tryck på dela-knappen')
    // The login doesn't come along to the app.
    await expect(page.getByText('Logga in här först')).toHaveCount(0)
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
