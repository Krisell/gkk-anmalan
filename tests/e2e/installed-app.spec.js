import { expect } from '@playwright/test'
import { test, create } from './helpers.ts'

const signIn = async (page) => {
  const user = await create(page, 'User', { first_name: 'Anna' })
  await page.goto('/login')
  await page.getByLabel('Epost').fill(user.email)
  await page.getByLabel('Lösenord', { exact: true }).fill('password')
  await page.getByRole('button', { name: 'Logga in', exact: true }).click()
  await expect(page.getByText('Välkommen tillbaka, Anna!')).toBeVisible()
}

// As when the session has run out, but not what keeps the member signed in.
const endSession = (context) => context.clearCookies({ name: 'gkk_session' })

test('Chrome can install the site as an app', async ({ page }) => {
  await page.goto('/insidan')
  const client = await page.context().newCDPSession(page)

  const { errors, data } = await client.send('Page.getAppManifest')
  expect(errors).toEqual([])
  const manifest = JSON.parse(data)
  expect(manifest).toMatchObject({ display: 'standalone', start_url: '/insidan' })

  const { installabilityErrors } = await client.send('Page.getInstallabilityErrors')
  // The tests run in windows like incognito ones, which can't install anything.
  expect(installabilityErrors.filter(({ errorId }) => errorId !== 'in-incognito')).toEqual([])

  const touchIcon = await page.locator('link[rel="apple-touch-icon"]').getAttribute('href')
  expect((await page.request.get(touchIcon)).headers()['content-type']).toBe('image/png')
})

test('a member stays signed in in the app', async ({ page, context }) => {
  await page.addInitScript(() => Object.defineProperty(navigator, 'standalone', { value: true }))
  await signIn(page)

  await endSession(context)
  await page.goto('/insidan')

  await expect(page.getByText('Välkommen tillbaka, Anna!')).toBeVisible()
})

test('a member is signed out in a browser when the session ends', async ({ page, context }) => {
  await signIn(page)

  await endSession(context)
  await page.goto('/insidan')

  await expect(page.getByText('Skapa konto')).toBeVisible()
})
