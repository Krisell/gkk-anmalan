import { expect } from '@playwright/test'
import { test, login, php } from './helpers.ts'

test('A superadmin gets a draft, changes it and copies it', async ({ page, context }) => {
  await context.grantPermissions(['clipboard-read', 'clipboard-write'])
  // Claude's answers. The first time, it can't be reached.
  const requests = []
  await page.route('**/admin/email-replies/draft', (route) => {
    requests.push(route.request().postDataJSON())

    return route.fulfill(
      [
        { status: 503, json: {} },
        { json: { reply: 'Hej Kim! Välkommen på tisdag.', notes: ['Kolla vem som kan möta upp.'] } },
        { json: { reply: 'Hej Kim! Välkommen på onsdag.', notes: [] } },
      ][requests.length - 1],
    )
  })
  await login(page, { role: 'superadmin' })
  await page.goto('/insidan')
  await page.getByRole('link', { name: 'Mejlsvar' }).click()

  await page.getByLabel('Mejlet').fill('Hej! Kan jag provträna? /Kim')
  await page.getByRole('button', { name: 'Skriv förslag' }).click()
  await expect(page.getByRole('alert')).toContainText('Försök igen')
  await page.getByRole('button', { name: 'Skriv förslag' }).click()
  await expect(page.getByRole('alert')).toHaveCount(0)
  await expect(page.getByText('Kolla vem som kan möta upp.')).toBeVisible()

  // The change is made to what the admin has edited by hand.
  const reply = page.getByLabel('Svaret')
  await expect(reply).toHaveValue('Hej Kim! Välkommen på tisdag.')
  await reply.fill('Hejsan Kim! Välkommen på tisdag.')
  await page.getByLabel('Vad ska ändras?').fill('Onsdag i stället')
  await page.getByRole('button', { name: 'Ändra', exact: true }).click()
  await expect(reply).toHaveValue('Hej Kim! Välkommen på onsdag.')
  await expect(page.getByText('Innan du skickar')).toHaveCount(0)
  expect(requests.at(-1)).toEqual({
    message: 'Hej! Kan jag provträna? /Kim',
    draft: 'Hejsan Kim! Välkommen på tisdag.',
    change: 'Onsdag i stället',
  })

  await page.getByRole('button', { name: 'Kopiera' }).click()
  await expect(page.getByText('Svaret är kopierat.')).toBeVisible()
  expect(await page.evaluate(() => navigator.clipboard.readText())).toBe('Hej Kim! Välkommen på onsdag.')
})

test('A superadmin edits what the replies are based on', async ({ page }) => {
  // Left from an earlier try, if the test is retried.
  await php(page, `App\\Models\\EmailReplyText::query()->delete()`)
  await login(page, { role: 'superadmin' })
  await page.goto('/admin/email-replies')

  await page.getByRole('button', { name: 'Lägg till' }).click()
  await page.getByLabel('Rubrik').fill('Fakta om klubben')
  await page.getByLabel('Text', { exact: true }).fill('Medlemmar är på plats efter kl 16.')
  await page.getByRole('button', { name: 'Spara' }).click()

  const text = page.getByRole('button', { name: 'Fakta om klubben' })
  await expect(page.getByLabel('Rubrik')).toHaveCount(0)
  await text.click()
  await page.getByLabel('Text', { exact: true }).fill('Medlemmar är på plats efter kl 17.')
  await page.getByRole('button', { name: 'Spara' }).click()
  await expect(page.getByLabel('Rubrik')).toHaveCount(0)

  await page.reload()
  await text.click()
  await expect(page.getByLabel('Text', { exact: true })).toHaveValue('Medlemmar är på plats efter kl 17.')
  page.on('dialog', (dialog) => dialog.accept())
  await page.getByRole('button', { name: 'Ta bort' }).click()
  await expect(text).toHaveCount(0)
})

test('Other admins do not see the link', async ({ page }) => {
  await login(page, { role: 'admin' })
  await page.goto('/insidan')
  await expect(page.getByRole('link', { name: 'Årshjul' })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Mejlsvar' })).toHaveCount(0)
})
