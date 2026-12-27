import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

test('Fortnox sync runs through all records by calling the endpoint repeatedly', async ({ page }) => {
  await login(page, { role: 'admin' })

  await page.route('**/admin/payment-tools/sync-customers/preview', (route) => {
    return route.fulfill({ json: { count: 2, message: '2 aktiva användare saknar Fortnox-kundnummer.' } })
  })

  const executeResponses = [
    { processed: true, status: 'ok', message: 'Anna Andersson', remaining: 1 },
    { processed: true, status: 'ok', message: 'Bertil Bengtsson', remaining: 0 },
  ]
  let executeCallCount = 0
  await page.route('**/admin/payment-tools/sync-customers/execute', (route) => {
    const i = executeCallCount++
    const payload = i < executeResponses.length ? executeResponses[i] : { processed: false, remaining: 0 }
    return route.fulfill({ json: payload })
  })

  await page.goto('/admin/payment-tools')

  const card = page.locator('.bg-white').filter({ hasText: 'Synka Fortnox-kunder' })
  await card.getByText('Synka Fortnox-kunder').click()
  await card.getByRole('button', { name: 'Förhandsgranska' }).click()

  await expect(card.getByText('2 aktiva användare saknar Fortnox-kundnummer.')).toBeVisible()

  await card.getByRole('button', { name: 'Kör' }).click()

  await expect(card.getByText('Klart! 2 poster behandlade.')).toBeVisible()
  expect(executeCallCount).toBe(2)
})

test('Fortnox verify payments accumulates paid count across calls', async ({ page }) => {
  await login(page, { role: 'admin' })

  await page.route('**/admin/payment-tools/verify-payments/preview', (route) => {
    return route.fulfill({ json: { count: 3, message: '3 fakturor är inte markerade som betalda.' } })
  })

  const executeResponses = [
    { processed: true, status: 'paid', paid: true, message: 'Anna - Faktura 1: Betald', remaining: 2 },
    { processed: true, status: 'unpaid', paid: false, message: 'Bertil - Faktura 2: Ej betald', remaining: 1 },
    { processed: true, status: 'paid', paid: true, message: 'Cecilia - Faktura 3: Betald', remaining: 0 },
  ]
  let executeCallCount = 0
  await page.route('**/admin/payment-tools/verify-payments/execute', (route) => {
    const i = executeCallCount++
    return route.fulfill({ json: executeResponses[i] })
  })

  await page.goto('/admin/payment-tools')

  const card = page.locator('.bg-white').filter({ hasText: 'Verifiera betalningar' })
  await card.getByText('Verifiera betalningar').click()
  await card.getByRole('button', { name: 'Förhandsgranska' }).click()

  await expect(card.getByText('3 fakturor är inte markerade som betalda.')).toBeVisible()

  await card.getByRole('button', { name: 'Kör' }).click()

  await expect(card.getByText('Klart! 3 poster behandlade. 2 markerade som betalda.')).toBeVisible()
  expect(executeCallCount).toBe(3)
})

test('Fortnox tools continue after a row that failed and show why it failed', async ({ page }) => {
  await login(page, { role: 'admin' })

  await page.route('**/admin/payment-tools/create-invoices/preview', (route) => {
    return route.fulfill({ json: { count: 3, message: '3 Medlemsavgift-betalningar saknar faktura.' } })
  })

  const executeResponses = [
    { processed: true, id: 11, status: 'ok', message: 'Faktura 1 skapad för Anna', remaining: 2 },
    { processed: true, id: 15, status: 'error', message: 'Fel för Bertil: Kunde inte hitta kund.', remaining: 1 },
    { processed: true, id: 19, status: 'ok', message: 'Faktura 2 skapad för Cecilia', remaining: 0 },
  ]
  const requests = []
  await page.route('**/admin/payment-tools/create-invoices/execute', (route) => {
    requests.push(route.request().postDataJSON())
    return route.fulfill({ json: executeResponses[requests.length - 1] })
  })

  await page.goto('/admin/payment-tools')

  const card = page.locator('.bg-white').filter({ hasText: 'Skapa Fortnox-fakturor' })
  await card.getByText('Skapa Fortnox-fakturor').click()
  await card.getByRole('button', { name: 'Förhandsgranska' }).click()
  await card.getByRole('button', { name: 'Kör' }).click()

  await expect(card.getByText('Klart! 3 poster behandlade. 1 misslyckades.')).toBeVisible()
  await expect(card.getByText('Fel för Bertil: Kunde inte hitta kund.')).toBeVisible()
  await expect(card.getByText('Faktura 1 skapad för Anna')).toBeHidden()

  expect(requests.map((request) => request.after_id)).toEqual([undefined, 11, 15])
  expect(requests.every((request) => request.type === 'MEMBERSHIP')).toBe(true)
})

test('License fees can be created for one competition', async ({ page }) => {
  await page.clock.setFixedTime(new Date('2026-12-28T12:00:00'))
  await login(page, { role: 'admin' })

  const name = `Serietävling ${Date.now()}`
  const [competition] = [
    await create(page, 'Competition', { name, date: '2027-05-08', show_status: 'show' }),
    await create(page, 'Competition', { name: `${name} förra året`, date: '2026-05-09', show_status: 'show' }),
  ]
  for (const competitor of [await create(page, 'User'), await create(page, 'User')]) {
    await create(page, 'CompetitionRegistration', {
      user_id: competitor.id,
      competition_id: competition.id,
      status: true,
    })
  }

  await page.goto('/admin/payment-tools')

  const card = page.locator('.bg-white').filter({ hasText: 'Generera licensavgifter' })
  await card.getByText('Generera licensavgifter').click()
  await card.getByRole('combobox').first().selectOption('2027')

  const competitions = card.getByLabel('Tävling')
  await expect(competitions.getByRole('option', { name: 'Alla tävlingar 2027' })).toBeAttached()
  await expect(competitions.getByRole('option', { name: `${name} (2027-05-08)` })).toBeAttached()
  await expect(competitions.getByRole('option', { name: `${name} förra året` })).not.toBeAttached()

  await competitions.selectOption(String(competition.id))
  await card.getByRole('button', { name: 'Förhandsgranska' }).click()
  const preview = card.getByText(`2 användare anmälda till ${name} saknar licens för 2027.`)
  await expect(preview).toBeVisible()

  // What was previewed is no longer what would be run
  await competitions.selectOption('')
  await expect(preview).toBeHidden()

  await competitions.selectOption(String(competition.id))
  await card.getByRole('button', { name: 'Förhandsgranska' }).click()
  await card.getByRole('button', { name: 'Kör' }).click()

  await expect(card.getByText('2 licensavgifter skapade för 2027.')).toBeVisible()
})

test('Members without a birth year are listed before the membership fees are created', async ({ page }) => {
  await login(page, { role: 'admin' })

  await page.route('**/admin/payment-tools/generate-memberships/preview', (route) => {
    return route.fulfill({
      json: {
        count: 2,
        message: '2 aktiva medlemmar saknar medlemsavgift för 2027.',
        warnings: [{ message: 'Anna Andersson (anna@example.com) saknar födelseår och får ingen avgift.' }],
      },
    })
  })

  await page.goto('/admin/payment-tools')

  const card = page.locator('.bg-white').filter({ hasText: 'Generera medlemsavgifter' })
  await card.getByText('Generera medlemsavgifter').click()
  await card.getByRole('button', { name: 'Förhandsgranska' }).click()

  await expect(card.getByText('Anna Andersson (anna@example.com) saknar födelseår')).toBeVisible()
  await expect(card.getByRole('button', { name: 'Kör' })).toBeVisible()
})
