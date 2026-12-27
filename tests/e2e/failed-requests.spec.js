import { expect } from '@playwright/test'
import { test as base, login, create } from './helpers.ts'

const NOT_SAVED = 'Något gick fel, och ändringen kanske inte sparades. Försök igen.'

// Nothing is reported to Sentry from localhost, but it is from this address, which leads to the same server.
const test = base.extend({
  baseURL: ({ baseURL }, use) => use(baseURL.replace('//localhost', '//reported.localhost')),
})

let reportedToSentry

test.beforeEach(async ({ page }) => {
  // The failures here are made up, so they must not reach the real Sentry.
  reportedToSentry = []
  await page.route('**/*.sentry.io/**', (route) => {
    reportedToSentry.push(route.request().postData())
    return route.fulfill({ json: {} })
  })
})

// Fails the requests made by the page, but not the page itself when it has the same URL.
const fail = (page, url, status = 500) =>
  page.route(url, (route) =>
    route.request().resourceType() === 'document' ? route.fallback() : route.fulfill({ status, json: {} }),
  )
const toasts = (page) => page.locator('.v-toast__item')

test('A failed request that the page does not handle is shown and reported', async ({ page }) => {
  await login(page, { role: 'admin' })
  const name = `Event ${Date.now()}`
  const event = await create(page, '\\App\\Models\\Event', { name, date: '2030-01-01' })
  await fail(page, `**/admin/events/${event.id}`)

  await page.goto('/admin/events')
  await page.getByRole('row', { name }).locator('svg').nth(1).click()
  await page.getByRole('button', { name: 'Radera' }).click()

  await expect(toasts(page)).toHaveText(NOT_SAVED)
  await expect
    .poll(() => reportedToSentry.some((data) => data.includes(`/admin/events/${event.id} failed: 500`)))
    .toBe(true)

  // Failing again does not add another one.
  const secondFailure = page.waitForResponse(`**/admin/events/${event.id}`)
  await page.getByRole('button', { name: 'Radera' }).click()
  await secondFailure
  await expect(toasts(page)).toHaveCount(1)
})

test('A failed request in an async click handler is shown and reported', async ({ page }) => {
  await login(page, { role: 'admin' })
  await fail(page, '**/admin/accounts')

  await page.goto('/admin/accounts')
  await page.getByLabel('Nya konton, ett per rad').fill('Test;Testsson;test@example.com')
  await page.getByRole('button', { name: 'Skapa konton' }).click()

  await expect(toasts(page)).toHaveText(NOT_SAVED)
  // Reported as unhandled, as it was before there was a message.
  await expect.poll(() => reportedToSentry.some((data) => data.includes('"handled":false'))).toBe(true)
})

test('Errors on localhost are not reported', async ({ page, baseURL }) => {
  const fail = (message) =>
    page.evaluate(
      (text) =>
        void setTimeout(() => {
          throw new Error(text)
        }),
      message,
    )

  await page.goto(`${baseURL.replace('reported.', '')}/styrkelyft`)
  await fail('from localhost')
  await page.goto('/styrkelyft')
  await fail('from the other address')

  await expect.poll(() => reportedToSentry.some((data) => data.includes('from the other address'))).toBe(true)
  expect(reportedToSentry.some((data) => data.includes('from localhost'))).toBe(false)
})

test('An expired session asks for a reload', async ({ page }) => {
  await login(page, { role: 'admin' })
  await fail(page, '**/admin/news', 419)

  await page.goto('/admin/news')
  await page.getByPlaceholder('Nyhetens titel').fill('Some title')
  await page.getByRole('button', { name: 'Skapa nyhet' }).click()

  await expect(toasts(page)).toContainText('Ladda om den')
})

test('A page with its own error message shows only that one', async ({ page }) => {
  await login(page, { role: 'admin' })
  const member = await create(page, 'User')
  await fail(page, '**/ren-vinnare-education')

  await page.goto('/admin/accounts')
  await page.getByTestId(`settings-${member.id}`).click()
  const toggle = page.getByTestId('ren-vinnare-education-toggle')
  await toggle.click()

  await expect(toasts(page)).toHaveText('Kunde inte uppdatera Ren Vinnare-status')
  await expect(toggle.locator('input')).not.toBeChecked()
})

test('The slideshow never shows an error message', async ({ page }) => {
  await fail(page, '**/some-failing-request')

  await page.goto('/slideshow')
  await page.evaluate(() => void window.axios.post('/some-failing-request'))
  await expect.poll(() => reportedToSentry.length).toBeGreaterThan(0)
  await expect(toasts(page)).toHaveCount(0)
})

test('Presence that could not be saved is shown as not confirmed', async ({ page }) => {
  await login(page, { role: 'admin' })
  const event = await create(page, '\\App\\Models\\Event', { date: '2030-01-01' })
  await create(page, 'EventRegistration', { event_id: event.id, status: 1 })
  await fail(page, `**/events/${event.id}/registrations/*`)

  await page.goto(`/admin/events/${event.id}`)
  await page.locator('tbody label').click()

  await expect(toasts(page)).toHaveText(NOT_SAVED)
  await expect(page.locator('tbody input[type="checkbox"]')).not.toBeChecked()
})

test('Confirmed presence is still shown after filtering the list', async ({ page }) => {
  await login(page, { role: 'admin' })
  const event = await create(page, '\\App\\Models\\Event', { date: '2030-01-01' })
  await create(page, 'EventRegistration', { event_id: event.id, status: 1, presence_confirmed: false })

  await page.goto(`/admin/events/${event.id}`)
  await page.locator('tbody label').click()
  await expect(toasts(page)).toContainText('Närvaro bekräftad')

  const filter = page.getByRole('combobox').first()
  await filter.selectOption('0')
  await expect(page.locator('tbody label')).toHaveCount(0)
  await filter.selectOption('1')
  await expect(page.locator('tbody input[type="checkbox"]')).toBeChecked()
})

test('A competition registration that could not be saved stays open', async ({ page }) => {
  await login(page, { role: 'admin' })
  const competition = await create(page, 'Competition', { date: '2030-01-01' })
  await create(page, 'CompetitionRegistration', { competition_id: competition.id, status: 1 })
  await fail(page, `**/competitions/${competition.id}/registrations/*`)

  await page.goto(`/admin/competitions/${competition.id}`)
  await page.getByTestId('competition-table').locator('.fa-pencil').click()
  await page.getByPlaceholder('Ev. ytterligare info').fill('Some comment')
  await page.getByRole('button', { name: 'Uppdatera' }).click()

  await expect(toasts(page)).toHaveText(NOT_SAVED)
  await expect(page.getByPlaceholder('Ev. ytterligare info')).toHaveValue('Some comment')
})

test('A payment that could not be saved is shown as not paid', async ({ page }) => {
  await login(page, { role: 'admin' })
  const member = await create(page, 'User')
  await create(page, 'Payment', { user_id: member.id, type: 'MEMBERSHIP', year: new Date().getFullYear() })
  await fail(page, '**/payments/*')

  await page.goto('/admin/accounts')
  const cell = page
    .getByRole('row', { name: `${member.first_name} ${member.last_name}` })
    .getByTestId(`membership-${new Date().getFullYear()}`)
  await cell.locator('label').click()

  await expect(toasts(page)).toHaveText(NOT_SAVED)
  await expect(cell.locator('input')).not.toBeChecked()
})

test('The admin is told how many accounts were created', async ({ page }) => {
  await login(page, { role: 'admin' })
  const member = await create(page, 'User')
  const email = `new-${member.id}@example.com`

  await page.goto('/admin/accounts')
  await page.getByLabel('Nya konton, ett per rad').fill(`Ny;Medlem;${email}\nGammal;Medlem;${member.email}`)
  await page.getByRole('button', { name: 'Skapa konton' }).click()

  await expect(toasts(page)).toHaveText('1 konto har skapats. 1 fanns redan.')
})

test('A news item is deleted only after a question', async ({ page }) => {
  await login(page, { role: 'admin' })
  const title = `News ${Date.now()}`
  const news = await create(page, 'NewsItem', { title, body: 'Some text' })

  await page.goto(`/admin/news/${news.id}`)
  await page.getByRole('button', { name: 'Radera nyhet' }).click()
  await expect(page.getByText(`Är du säker på att du vill radera ${title}?`)).toBeVisible()
  await page.getByRole('button', { name: 'Nej' }).click()
  await expect(page.getByRole('dialog')).toBeHidden()

  await page.getByRole('button', { name: 'Radera nyhet' }).click()
  await page.getByRole('dialog').getByRole('button', { name: 'Radera' }).click()
  await page.waitForURL('**/insidan')
  await expect(page.getByRole('heading', { name: 'Nyheter', exact: true })).toBeVisible()
  await expect(page.getByText(title)).toHaveCount(0)
})
