import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

// The other tests add members to the same database meanwhile, so this only looks at its own, also when it is retried.
test('an admin randomizes a cleaning schedule, which members see once it is activated', async ({ page, browser }) => {
  const lastName = `Städare${Date.now()}`
  const names = ['Astrid', 'Bosse', 'Cilla', 'Disa'].map((name) => `${name} ${lastName}`)
  const [astrid, bosse, , disa] = names
  for (const [first_name, last_name] of names.map((name) => name.split(' '))) {
    await create(page, 'User', { first_name, last_name })
  }
  await login(page, { role: 'admin', first_name: 'Admin', last_name: 'Städ' })

  const memberContext = await browser.newContext()
  const memberPage = await memberContext.newPage()
  await login(memberPage, { first_name: 'Astrid', last_name: lastName })

  await page.goto('/insidan')
  await page.getByRole('link', { name: 'Städning' }).click()
  await expect(page.getByText('Vilande. Medlemmarna ser inget om städning.')).toBeVisible()
  await expect(page.getByText('Avstängda. Inga mail skickas till medlemmarna.')).toBeVisible()

  const exempted = page.waitForResponse('**/admin/cleaning/members/*')
  await page.getByRole('checkbox', { name: disa }).check()
  expect((await exempted).ok()).toBe(true)

  await page.getByLabel('Börjar').selectOption({ index: 0 })
  await page.getByLabel('Personer per grupp').selectOption('3–4')
  await page.getByRole('button', { name: 'Slumpa ett utkast' }).click()

  const draft = page.getByTestId('draft')
  for (const name of names.slice(0, 3)) {
    await expect(draft.getByRole('button', { name: `Ta bort ${name}` })).toHaveCount(1)
  }
  await expect(draft.getByRole('button', { name: `Ta bort ${disa}` })).toHaveCount(0)
  await page.screenshot({ path: 'test-results/admin-cleaning-draft.png', fullPage: true })

  // Only the admins see the draft.
  await memberPage.goto('/cleaning')
  await expect(memberPage.getByText('Det finns inget städschema just nu.')).toBeVisible()
  await memberPage.goto('/insidan')
  await expect(memberPage.getByText('Välkommen tillbaka')).toBeVisible()
  await expect(memberPage.getByText('städschemat')).toHaveCount(0)

  // Astrid is moved to the first group, which cleans now.
  const missing = draft.getByText('Inte med i utkastet')
  await draft.getByRole('button', { name: `Ta bort ${astrid}` }).click()
  await expect(missing).toContainText(astrid)
  await draft
    .getByLabel(/Lägg till i vecka/)
    .first()
    .selectOption(astrid)
  await expect(missing.filter({ hasText: astrid })).toHaveCount(0)

  await page.getByRole('button', { name: 'Aktivera schemat' }).click()
  await page.getByRole('button', { name: 'Ja, aktivera' }).click()
  await expect(page.getByText('Aktivt. Medlemmarna ser det på Insidan.')).toBeVisible()
  await expect(draft).toHaveCount(0)

  await memberPage.goto('/insidan')
  await expect(memberPage.getByText('Det är din tur att städa klubblokalen')).toBeVisible()
  await memberPage.screenshot({ path: 'test-results/cleaning-inside.png' })
  await memberPage.getByRole('link', { name: 'Visa städschemat' }).click()
  await expect(memberPage.getByRole('listitem').filter({ hasText: 'Din tur' })).toContainText(astrid)
  await expect(memberPage.getByText(bosse)).toBeVisible()
  await expect(memberPage.getByText(disa)).toHaveCount(0)
  await memberPage.screenshot({ path: 'test-results/cleaning-schedule.png', fullPage: true })

  await page.getByRole('button', { name: 'Avaktivera' }).click()
  await page.getByRole('button', { name: 'Ja, avaktivera' }).click()
  await expect(page.getByText('Vilande. Medlemmarna ser inget om städning.')).toBeVisible()
  await memberPage.reload()
  await expect(memberPage.getByText('Det finns inget städschema just nu.')).toBeVisible()
  await memberContext.close()
})
