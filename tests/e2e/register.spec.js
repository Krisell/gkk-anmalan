import { expect } from '@playwright/test'
import { test, login, update, first } from './helpers.ts'

test('A user can register', async ({ page }) => {
  await page.goto('/register')

  const email = Math.random().toString(36).substring(7) + '@example.com'

  await expect(page.getByLabel('Förnamn')).toBeVisible()
  await page.getByLabel('Förnamn').fill('A User')
  await page.getByLabel('Efternamn').fill('Test Usersson')
  await page.getByLabel('Födelseår').fill('1990')
  await page.getByLabel('Epost').fill(email)
  await page.locator('input[name="password"]').fill('password')
  await page.getByLabel('Bekräfta lösenord').fill('password')
  await page.getByRole('button', { name: 'Skapa konto' }).click()
  await expect(page.getByText('Välkommen till GKK!')).toBeVisible()
  await expect(page.getByText('Tävlingsanmälan')).toBeVisible()

  const user = await first(page, 'User', { email })

  expect(user.first_name).toBe('A User')
  expect(user.last_name).toBe('Test Usersson')
  expect(user.email).toBe(email)
  expect(user.birth_year).toBe(1990)
})

test('Missing data triggers validation errors and user error messages', async ({ page }) => {
  await page.goto('/register')

  const email = Math.random().toString(36).substring(7) + '@example.com'

  await page.getByLabel('Förnamn').fill('A User')

  await page.getByRole('button', { name: 'Skapa konto' }).click()
  await expect(page.getByText('Välkommen till GKK!')).toBeHidden()

  await page.getByLabel('Efternamn').fill('Test Usersson')
  await page.getByLabel('Födelseår').fill('1990')
  await page.getByLabel('Epost').fill(email)
  await page.locator('input[name="password"]').fill('password')

  await page.getByRole('button', { name: 'Skapa konto' }).click()
  await expect(page.getByText('Välkommen till GKK!')).toBeHidden()

  await page.getByLabel('Bekräfta lösenord').fill('password')
  await page.getByRole('button', { name: 'Skapa konto' }).click()
  await expect(page.getByText('Välkommen till GKK!')).toBeVisible()
})

test('What is wrong is shown at the field, and what was typed is kept instead of the prefilled address', async ({
  page,
}) => {
  await page.goto('/register?email=prefilled@example.com')
  await page.getByLabel('Förnamn').fill('Kurt')
  await page.getByLabel('Efternamn').fill('Svensson')
  await page.getByLabel('Födelseår').fill('1990')
  await page.getByLabel('Epost').fill('typed@example.com')
  await page.locator('input[name="password"]').fill('12345')
  await page.getByLabel('Bekräfta lösenord').fill('12345')
  await page.getByRole('button', { name: 'Skapa konto' }).click()

  await expect(page.getByText('Lösenordet måste vara minst 6 tecken.')).toBeVisible()
  await expect(page.getByLabel('Förnamn')).toHaveValue('Kurt')
  await expect(page.getByLabel('Epost')).toHaveValue('typed@example.com')
})

test('An address from Google sign-in without an account is explained and filled in', async ({ page }) => {
  // The braces would become 2 if Vue compiled the address as template code
  const email = 'kurt+{{1+1}}@example.com'
  await page.goto(`/register?email=${encodeURIComponent(email)}`)

  await expect(page.getByText(`Det finns inget konto med adressen ${email} än.`)).toBeVisible()
  await expect(page.getByLabel('Epost')).toHaveValue(email)

  await page.locator('form').getByRole('link', { name: 'logga in' }).click()
  await expect(page.getByRole('heading', { name: 'Välkommen tillbaka' })).toBeVisible()
  await expect(page.getByLabel('Epost')).toHaveValue('')
})

test('A new user can accept agreements', async ({ page }) => {
  const user = await login(page)
  await update(
    page,
    'User',
    { id: user.id },
    {
      membership_agreement_signed_at: null,
      anti_doping_agreement_signed_at: null,
    },
  )

  await page.goto('/insidan')

  await page.getByRole('button', { name: 'Godkänn medlemsavtalet' }).click()
  await page.getByRole('button', { name: 'Ja, godkänn avtalet' }).click()

  await expect(page.getByText('signerat')).toBeVisible()

  await page.getByRole('button', { name: 'Godkänn antidopingavtalet' }).click()
  await page.getByRole('button', { name: 'Ja, godkänn avtalet' }).click()

  await expect(page.getByText('signerat')).toBeHidden()
})

test('An existing user need to accept agreements signed more than one year ago', async ({ page }) => {
  const user = await login(page)
  await update(
    page,
    'User',
    { id: user.id },
    {
      membership_agreement_signed_at: '2020-03-05',
      anti_doping_agreement_signed_at: '2020-03-05',
    },
  )

  await page.goto('/insidan')

  await page.getByRole('button', { name: 'Godkänn medlemsavtalet' }).click()
  await page.getByRole('button', { name: 'Ja, godkänn avtalet' }).click()

  await expect(page.getByText('signerat')).toBeVisible()

  await page.getByRole('button', { name: 'Godkänn antidopingavtalet' }).click()
  await page.getByRole('button', { name: 'Ja, godkänn avtalet' }).click()

  await expect(page.getByText('signerat')).toBeHidden()
})
