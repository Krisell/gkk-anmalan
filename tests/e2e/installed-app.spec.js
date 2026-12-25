import { expect } from '@playwright/test'
import { PDFDocument } from 'pdf-lib'
import { test, create, login } from './helpers.ts'

const signIn = async (page) => {
  const user = await create(page, 'User', { first_name: 'Anna' })
  await page.goto('/login')
  await page.getByLabel('Epost').fill(user.email)
  await page.getByLabel('Lösenord', { exact: true }).fill('password')
  await page.getByRole('button', { name: 'Logga in', exact: true }).click()
  await expect(page.getByText('Välkommen tillbaka, Anna!')).toBeVisible()
}

const openAsApp = (page) => page.addInitScript(() => Object.defineProperty(navigator, 'standalone', { value: true }))

const publicLink = (page) => page.getByRole('link', { name: /Klubbrekord|Om GKK|Läs om medlemskap/ })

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
  await openAsApp(page)
  await signIn(page)

  await endSession(context)
  await page.goto('/insidan')

  await expect(page.getByText('Välkommen tillbaka, Anna!')).toBeVisible()
})

test('a member who was signed in in the browser stays signed in in the app', async ({ page, context }) => {
  await signIn(page)

  await openAsApp(page)
  const request = page.waitForResponse('**/app/stay-signed-in')
  await page.goto('/insidan')
  expect((await request).status()).toBe(204)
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

test('the page can be reloaded in the app', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 })
  const reload = page.getByRole('button', { name: 'Ladda om' })

  await login(page)
  await page.goto('/insidan')
  await expect(page.getByRole('button', { name: 'Meny' })).toBeVisible()
  await expect(reload).toHaveCount(0)

  await openAsApp(page)
  await page.goto('/insidan')
  await page.evaluate(() => (window.isOldPage = true))
  await reload.click()

  await expect.poll(() => page.evaluate(() => window.isOldPage).catch(() => true)).toBeUndefined()
  await expect(reload).toBeVisible()
})

test('the app only has Insidan', async ({ page }) => {
  await openAsApp(page)
  await page.setViewportSize({ width: 390, height: 844 })

  await page.goto('/')
  await expect(page).toHaveURL('/insidan')
  await expect(page.getByRole('heading', { name: 'Insidan' })).toBeVisible()
  await expect(publicLink(page)).toHaveCount(0)
  await expect(page.getByRole('button', { name: 'Meny' })).toHaveCount(0)

  await page.goto('/login')
  await expect(page.getByLabel('Epost')).toBeVisible()
  await expect(publicLink(page)).toHaveCount(0)

  await login(page)
  await page.goto('/insidan')
  await page.getByRole('button', { name: 'Meny' }).click()
  await expect(page.getByRole('navigation').getByRole('link', { name: 'Profil' }).first()).toBeVisible()
  await expect(page.getByText('Hemsidan', { exact: true })).toHaveCount(0)
  await expect(publicLink(page)).toHaveCount(0)
  await expect(page.getByRole('link', { name: 'Göteborg Kraftsportklubb' })).toHaveAttribute('href', '/insidan')
})

test('the browser still has the public pages', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 })
  await login(page)

  await page.goto('/')
  await expect(page).toHaveURL('/')

  await page.goto('/insidan')
  await page.getByRole('button', { name: 'Meny' }).click()
  await expect(page.getByRole('link', { name: 'Klubbrekord' })).toBeVisible()

  await page.goto('/slideshow')
  await expect(page.locator('#app-back')).toBeHidden()
})

test('there is a way back from the slideshow in the app', async ({ page, context }) => {
  await openAsApp(page)
  await login(page, { role: 'superadmin' })
  await page.goto('/admin/slideshow')

  await page.getByRole('link', { name: 'Öppna bildspelet' }).click()
  await expect(page).toHaveURL('/slideshow')
  expect(context.pages()).toHaveLength(1)

  await page.getByRole('link', { name: 'Tillbaka' }).click()
  await expect(page).toHaveURL('/admin/slideshow')
})

test('a receipt is shown on top of the page in the app', async ({ page, context }) => {
  await openAsApp(page)
  const user = await login(page)
  await create(page, 'Payment', {
    user_id: user.id,
    type: 'MEMBERSHIP',
    year: 2025,
    fortnox_invoice_document_number: 123,
    sek_amount: 123,
    state: 'PAID',
  })
  const invoice = await PDFDocument.create()
  invoice.addPage()
  const body = Buffer.from(await invoice.save())
  await page.route('**/invoices/*', (route) => route.fulfill({ contentType: 'application/pdf', body }))

  await page.setViewportSize({ width: 390, height: 500 })
  await page.goto('/profile')
  await page.getByText('Visa kvitto').click()

  const receipt = page.getByRole('dialog', { name: 'Kvitto.pdf' })
  await expect(receipt.locator('canvas')).toBeInViewport()
  expect(context.pages()).toHaveLength(1)

  // Also when the page has been scrolled down
  expect(await page.evaluate(() => window.scrollY)).toBeGreaterThan(0)
  await expect(receipt.getByRole('button', { name: 'Stäng' })).toBeInViewport({ ratio: 1 })
  await receipt.getByRole('button', { name: 'Stäng' }).click()
  await expect(receipt).toHaveCount(0)
})

test('the preview of a news email keeps what is written in the app', async ({ page, context }) => {
  await openAsApp(page)
  await login(page, { role: 'superadmin' })
  const item = await create(page, 'NewsItem', { title: 'Julfest', body: 'Välkommen!' })
  await page.goto(`/admin/news/email/${item.id}`)
  await page.getByPlaceholder('Nyhetens titel').fill('Julfest på fredag')

  await page.getByRole('button', { name: 'Skicka som mail' }).click()
  await page.getByRole('button', { name: 'Se färdigt mail i webbläsaren' }).click()
  const preview = page.getByRole('dialog', { name: 'Förhandsvisning av mailet' })
  await expect(preview.frameLocator('iframe').getByText('Julfest på fredag').first()).toBeVisible()
  expect(context.pages()).toHaveLength(1)

  await preview.getByRole('button', { name: 'Stäng' }).click()
  await expect(page.getByPlaceholder('Nyhetens titel')).toHaveValue('Julfest på fredag')
})
