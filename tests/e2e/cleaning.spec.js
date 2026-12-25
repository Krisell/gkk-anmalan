import { expect } from '@playwright/test'
import { test, login, create, php } from './helpers.ts'

// There is only one schedule at a time.
test.describe.configure({ mode: 'serial' })
test.beforeEach(({ page }) => php(page, 'App\\Models\\CleaningPeriod::query()->delete()'))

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
  await page.getByRole('button', { name: 'Slumpa alla direkt' }).click()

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
  await memberPage.getByRole('link', { name: 'Kryssa i vad ni har gjort' }).click()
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

test('members pick their period before the rest are randomized, and tick off what they have done', async ({
  page,
  browser,
}) => {
  const lastName = `Väljare${Date.now()}`
  const anna = `Anna ${lastName}`
  await create(page, 'User', {}, 8)
  await login(page, { role: 'admin', first_name: 'Admin', last_name: 'Städ' })
  const memberContext = await browser.newContext()
  const memberPage = await memberContext.newPage()
  await login(memberPage, { first_name: 'Anna', last_name: lastName })

  await page.goto('/admin/cleaning')
  await expect(page.getByLabel('Börjar').locator('option:checked')).toHaveText(/^Vecka \d+ \(\d+ [a-z]+ \d{4}\)$/)
  await page.getByRole('button', { name: 'Låt medlemmarna välja' }).click()
  await page.getByRole('button', { name: 'Ja, öppna valet' }).click()
  await expect(page.getByTestId('picking')).toContainText('0 av')
  await expect(page.getByRole('heading', { name: 'Nytt schema' })).toHaveCount(0)

  await memberPage.goto('/insidan')
  await expect(memberPage.getByText('Välj när du vill städa')).toBeVisible()
  await memberPage.getByRole('link', { name: 'Välj period' }).click()
  const periods = memberPage.getByTestId(/^pick-/)
  await periods
    .nth(0)
    .getByRole('button', { name: /plats 1/ })
    .click()
  await expect(periods.nth(0)).toContainText(anna)
  await periods
    .nth(1)
    .getByRole('button', { name: /plats 1/ })
    .click()
  await expect(periods.nth(1)).toContainText(anna)
  await expect(periods.nth(0)).not.toContainText(anna)
  await memberPage.screenshot({ path: 'test-results/cleaning-pick.png', fullPage: true })
  await memberPage.goto('/insidan')
  await expect(memberPage.getByText('Du har valt att städa vecka')).toBeVisible()

  await page.reload()
  await expect(page.getByTestId('picking')).toContainText('1 av')
  await page.screenshot({ path: 'test-results/admin-cleaning-picking.png', fullPage: true })
  await page.getByRole('button', { name: 'Slumpa resten' }).click()
  await page.getByRole('button', { name: 'Ja, slumpa resten' }).click()
  const second = page
    .getByTestId('draft')
    .getByTestId(/^period-/)
    .nth(1)
  await expect(second).toContainText(anna)
  await expect(second.getByRole('button', { name: /^Ta bort/ })).not.toHaveCount(1)
  await expect(second.getByLabel('Valde själv')).toHaveCount(1)
  await page.getByRole('button', { name: 'Slumpa om resten' }).click()
  await expect(second).toContainText(anna)
  await page.getByRole('button', { name: 'Aktivera schemat' }).click()
  await page.getByRole('button', { name: 'Ja, aktivera' }).click()
  await expect(page.getByText('Aktivt. Medlemmarna ser det på Insidan.')).toBeVisible()

  // When it is her turn
  await php(
    page,
    `App\\Models\\CleaningPeriod::whereHas('cleaners', fn ($query) => $query->where('last_name', '${lastName}'))->update(['starts_on' => today(), 'ends_on' => today()->addDays(13)])`,
  )
  await memberPage.goto('/insidan')
  await memberPage.getByRole('link', { name: 'Kryssa i vad ni har gjort' }).click()
  const vacuum = memberPage.getByRole('checkbox', { name: 'Dammsug golv och ställningar' })
  await vacuum.check()
  await expect(memberPage.getByRole('listitem').filter({ has: vacuum })).toContainText(anna)
  await memberPage.reload()
  await expect(vacuum).toBeChecked()
  await memberPage.screenshot({ path: 'test-results/cleaning-checklist.png', fullPage: true })

  await page.reload()
  await page.getByText('1 av 6 gjort').click()
  await expect(page.getByText(`Dammsug golv och ställningar (${anna},`)).toBeVisible()
  await page.screenshot({ path: 'test-results/admin-cleaning-active.png', fullPage: true })
  await memberContext.close()
})
