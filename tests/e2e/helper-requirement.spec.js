import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

/**
 * E2E tests for the helper requirement feature that prevents members who haven't
 * helped as function officials from registering for competitions unless they have
 * explicit admin approval.
 */

test('User without explicit approval cannot register for competition', async ({ page }) => {
  // Create a user without explicit approval (and no helper activity). The email makes sure that it is a new user, and not
  // one that another test has registered helper activity for.
  await login(page, {
    role: 'member',
    explicit_registration_approval: false,
    email: `not-helped-${Date.now()}@example.com`,
  })

  const competition = await create(page, 'Competition', {
    date: '2030-01-01',
    last_registration_at: '2029-12-01',
  })

  await page.goto('/competitions')
  await page.getByText(competition.name).click()

  // Fill out competition registration form
  await page
    .locator('div')
    .filter({ hasText: /^Herrar$/ })
    .getByRole('radio')
    .check()
  await page.getByRole('combobox').selectOption('74')
  await page.locator('.w-11').first().click()

  // Try to register - this should be blocked
  await page.getByRole('button', { name: 'Ja, jag vill tävla' }).click()

  // Should say why, and NOT show success (Sparat! button), indicating registration was blocked
  await expect(page.getByText('Du kan inte anmäla dig till tävlingar')).toBeVisible()
  await expect(page.getByRole('button', { name: 'Sparat!' })).not.toBeVisible()
})

test('User with explicit admin approval can register despite no helper activity', async ({ page }) => {
  // Create a user WITH explicit approval (despite no helper activity)
  await login(page, {
    role: 'member',
    explicit_registration_approval: true,
  })

  const competition = await create(page, 'Competition', {
    date: '2030-01-01',
    last_registration_at: '2029-12-01',
  })

  await page.goto('/competitions')
  await page.getByText(competition.name).click()

  // Fill out competition registration form
  await page
    .locator('div')
    .filter({ hasText: /^Herrar$/ })
    .getByRole('radio')
    .check()
  await page.getByRole('combobox').selectOption('74')
  await page.locator('.w-11').first().click()

  // Try to register - this should work due to explicit approval
  await page.getByRole('button', { name: 'Ja, jag vill tävla' }).click()

  // Should show success indicators (competition registration information)
  await expect(page.getByText('Information om tävlingsavgifter')).toBeVisible()
  await expect(page.getByText('Information om funktionärskrav')).toBeVisible()
})

test('User with recent helper activity can register for competition', async ({ page }) => {
  // Create a user without explicit approval but with recent helper activity
  const user = await login(page, {
    role: 'member',
    explicit_registration_approval: false,
    email: `test-${Date.now()}@example.com`,
  })

  // Create an event within the last year (recent enough to count as helper activity)
  const oneMonthAgo = new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10)
  const event = await create(page, '\\App\\Models\\Event', {
    date: oneMonthAgo,
  })

  // Create an event registration showing the user helped and attended
  await create(page, 'EventRegistration', {
    user_id: user.id,
    event_id: event.id,
    status: true,
    presence_confirmed: true,
  })

  const competition = await create(page, 'Competition', {
    date: '2030-01-01',
    last_registration_at: '2029-12-01',
  })

  await page.goto('/competitions')
  await page.getByText(competition.name).click()

  // Fill out competition registration form
  await page
    .locator('div')
    .filter({ hasText: /^Herrar$/ })
    .getByRole('radio')
    .check()
  await page.getByRole('combobox').selectOption('74')
  await page.locator('.w-11').first().click()

  // Try to register - this should work because user has recent helper activity
  await page.getByRole('button', { name: 'Ja, jag vill tävla' }).click()

  // Should show success indicators (competition registration information)
  await expect(page.getByText('Information om tävlingsavgifter')).toBeVisible()
  await expect(page.getByText('Information om funktionärskrav')).toBeVisible()

  // Verify that the "Sparat!" button appears, confirming successful registration
  await expect(page.getByRole('button', { name: 'Sparat!' })).toBeVisible()
})

test('User who helped a little more than a year ago can register for competition', async ({ page }) => {
  const user = await login(page, {
    role: 'member',
    explicit_registration_approval: false,
    email: `helped-last-year-${Date.now()}@example.com`,
  })

  // The requirement is one year plus three weeks
  const event = await create(page, '\\App\\Models\\Event', {
    date: new Date(Date.now() - 370 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10),
  })
  await create(page, 'EventRegistration', {
    user_id: user.id,
    event_id: event.id,
    status: true,
    presence_confirmed: true,
  })

  const competition = await create(page, 'Competition', {
    date: '2030-01-01',
    last_registration_at: '2029-12-01',
  })

  await page.goto(`/competitions/${competition.id}`)
  await page
    .locator('div')
    .filter({ hasText: /^Herrar$/ })
    .getByRole('radio')
    .check()
  await page.getByRole('combobox').selectOption('74')
  await page.locator('.w-11').first().click()
  await page.getByRole('button', { name: 'Ja, jag vill tävla' }).click()

  await expect(page.getByRole('button', { name: 'Sparat!' })).toBeVisible()
})

test('A deleted event does not count, and the pages still work for the member who helped there', async ({ page }) => {
  const user = await login(page, {
    role: 'member',
    explicit_registration_approval: false,
    email: `helped-at-deleted-event-${Date.now()}@example.com`,
    created_at: '2020-01-01', // The notice on Insidan is not shown to new members
  })

  const event = await create(page, '\\App\\Models\\Event', {
    date: new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10),
    deleted_at: new Date().toISOString().slice(0, 10),
  })
  await create(page, 'EventRegistration', {
    user_id: user.id,
    event_id: event.id,
    status: true,
    presence_confirmed: true,
  })

  await page.goto('/insidan')
  await expect(page.getByRole('heading', { name: 'Välkommen tillbaka' })).toBeVisible()
  await expect(page.getByText('Systemet kan inte se att du har hjälpt till som funktionär')).toBeVisible()

  const competition = await create(page, 'Competition', {
    date: '2030-01-01',
    last_registration_at: '2029-12-01',
  })

  await page.goto(`/competitions/${competition.id}`)
  await page.getByRole('button', { name: 'Ja, jag vill tävla' }).click()
  await expect(page.getByText('Du kan inte anmäla dig till tävlingar')).toBeVisible()
})

test('A member who has helped sees no notice about it on the start page', async ({ page }) => {
  const user = await login(page, {
    role: 'member',
    explicit_registration_approval: false,
    email: `helped-recently-${Date.now()}@example.com`,
    created_at: '2020-01-01',
  })
  const notice = page.getByText('Systemet kan inte se att du har hjälpt till som funktionär')
  await page.goto('/insidan')
  await expect(notice).toBeVisible()

  const event = await create(page, '\\App\\Models\\Event', {
    date: new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10),
  })
  await create(page, 'EventRegistration', {
    user_id: user.id,
    event_id: event.id,
    status: true,
    presence_confirmed: true,
  })
  await page.reload()

  await expect(page.getByRole('heading', { name: 'Välkommen tillbaka' })).toBeVisible()
  await expect(notice).toHaveCount(0)
})

test('Declining competition always works regardless of approval status', async ({ page }) => {
  // Create a user without explicit approval
  await login(page, {
    role: 'member',
    explicit_registration_approval: false,
  })

  const competition = await create(page, 'Competition', {
    date: '2030-01-01',
    last_registration_at: '2029-12-01',
  })

  await page.goto('/competitions')
  await page.getByText(competition.name).click()

  // Fill out form but decline to compete
  await page
    .locator('div')
    .filter({ hasText: /^Herrar$/ })
    .getByRole('radio')
    .check()
  await page.getByRole('combobox').selectOption('74')
  await page.locator('.w-11').first().click()

  // Decline competition - this should always work
  await page.getByRole('button', { name: 'Jag vill inte tävla' }).click()

  // Should show success (Sparat! button), indicating decline was accepted
  await expect(page.getByRole('button', { name: 'Sparat!' })).toBeVisible()
})
