import { expect } from '@playwright/test'
import { test, login, php, create } from './helpers.ts'

// The page starts with the current month, so the browser is told that it is this one.
const nextYear = 2027
const today = (page, date = '2026-12-15') => page.clock.setFixedTime(new Date(`${date}T12:00:00`))

test('An admin can plan the year and decide a date', async ({ page }) => {
  // Left from an earlier try, if the test is retried.
  await php(page, `App\\Models\\YearPlanItem::where('title', 'Träningsläger')->delete()`)
  await today(page)
  await login(page, { role: 'admin' })
  await page.goto('/admin/year-plan')
  await page.getByRole('button', { name: 'Nästa år', exact: true }).click()
  await expect(page.getByTestId('year')).toHaveText(String(nextYear))

  // Something that takes place every year, at about the same time.
  await page.getByRole('button', { name: 'Lägg till' }).click()
  const dialog = page.getByRole('dialog')
  await dialog.getByLabel('Vad').fill('Träningsläger')
  await dialog.getByLabel('Från månad').selectOption('mars')
  await dialog.getByLabel('Till månad').selectOption('april')
  await dialog.getByRole('button', { name: 'Lägg till' }).click()
  await expect(dialog).toHaveCount(0)

  // It gets a date for next year.
  await page.getByRole('button', { name: 'Träningsläger, Mars–april' }).press('Enter')
  await dialog.getByLabel('Datum', { exact: true }).fill(`${nextYear}-03-13`)
  await dialog.getByRole('button', { name: 'Spara datum' }).click()
  await expect(dialog).toHaveCount(0)
  const marker = page.getByRole('button', { name: 'Träningsläger, 13 mars' }).locator('circle')
  await marker.click()
  await expect(dialog.getByRole('heading', { name: 'Träningsläger' })).toBeVisible()
  await page.keyboard.press('Escape')
  await expect(dialog).toHaveCount(0)

  // The year after that, it is still approximate.
  await page.getByRole('button', { name: 'Lista' }).click()
  await expect(page.getByRole('button', { name: /13 mars.*Träningsläger/ })).toBeVisible()
  await expect(page.getByRole('button', { name: /Mars–april.*Träningsläger/ })).toHaveCount(0)
  await page.getByRole('button', { name: 'Visa fler månader' }).click()
  await expect(page.getByRole('button', { name: /Mars–april.*Träningsläger/ })).toBeVisible()

  // It is checked off for one year at a time.
  const done = page.getByRole('button', { name: 'Klart: Träningsläger' })
  await done.last().click()
  await expect(done.last()).toHaveAttribute('aria-pressed', 'true')
  await expect(done.first()).toHaveAttribute('aria-pressed', 'false')

  // An important deadline is marked, and the admins can be reminded of it.
  await page.getByRole('button', { name: /13 mars.*Träningsläger/ }).click()
  await dialog.getByRole('button', { name: 'Redigera' }).click()
  // A click is ignored during the first moments that the dialogs change places.
  await expect(dialog).toHaveCount(1)
  await page
    .getByRole('dialog', { name: 'Redigera' })
    .getByLabel('Viktig deadline')
    .selectOption('Påminn 2 veckor innan')
  await page.getByRole('dialog', { name: 'Redigera' }).getByRole('button', { name: 'Spara' }).click()
  await expect(dialog).toHaveCount(0)
  await expect(page.getByRole('button', { name: /13 mars.*Träningsläger.*Viktig deadline/ })).toBeVisible()

  // The chosen view is kept, and the item can be removed.
  await page.reload()
  await page.getByRole('button', { name: /13 mars.*Träningsläger/ }).click()
  await dialog.getByRole('button', { name: 'Ta bort', exact: true }).click()
  await dialog.getByRole('button', { name: 'Ja, ta bort' }).click()
  await expect(dialog).toHaveCount(0)
  await expect(page.getByRole('button', { name: /Träningsläger/ })).toHaveCount(0)

  // Everything is in the activity log.
  await page.goto('/admin/activity-logs')
  await page.getByPlaceholder('Sök').fill('träningsläger')
  const log = (text) => page.getByRole('row').filter({ hasText: text }).first()
  await expect(log('Årshjul: tillagt')).toContainText('Träningsläger: Mars–april, varje år')
  await expect(log('Årshjul: datum bestämt')).toContainText(`Träningsläger: 13 mars ${nextYear}`)
  await expect(log('Årshjul: klart')).toContainText('Träningsläger')
  await expect(log('Årshjul: ändrat')).toContainText('Träningsläger: påminnelse ingen → 14 dagar innan')
  await expect(log('Årshjul: borttaget')).toContainText('Träningsläger')
})

test('The plan is shown as a wheel, a calendar and a list', async ({ page }) => {
  // Made-up items, as the club's own are not in the repository.
  const items = [
    ['Årsmöte', 'meeting', '02-01', '03-31', true, true],
    ...['01-13', '02-10', '03-10', '04-14', '05-12', '08-18', '09-08', '10-13', '11-10', '12-08'].map((day) => [
      'Styrelsemöte',
      'meeting',
      day,
      day,
      false,
      false,
    ]),
    ['Bokslut', 'economy', '01-01', '01-31', true, true],
    ['Fakturera medlemsavgifter', 'economy', '01-11', '01-20', true, true],
    ['Budget för nästa år', 'economy', '11-01', '12-31', true, true],
    ['Klubbmästerskap', 'competition', '05-11', '06-10', true, true],
    ['Distriktsmästerskap', 'competition', '10-02', '10-03', false, false],
    ['Serietävling', 'competition', '03-20', '03-21', false, false],
    ['Julfest', 'members', '12-11', '12-20', true, true],
    ['Städdag', 'members', '04-24', '04-24', false, false],
    ['Sommarstängt', 'other', '07-01', '08-10', true, false],
  ]
  await php(page, `App\\Models\\YearPlanItem::whereNotIn('title', ['Träningsläger', 'Glömd sak'])->delete()`)
  for (const [title, category, from, to, yearly, approximate] of items) {
    await php(
      page,
      `App\\Models\\YearPlanItem::create(['title' => '${title}', 'category' => '${category}', 'starts_on' => '${nextYear}-${from}', 'ends_on' => '${nextYear}-${to}', 'repeats_yearly' => ${yearly}, 'approximate' => ${approximate}])`,
    )
  }
  await today(page)
  await login(page, { role: 'admin' })
  await page.goto('/admin/year-plan')
  await page.waitForTimeout(600)
  await page.screenshot({ path: 'test-results/year-plan-this-year.png', fullPage: true })
  await page.getByRole('button', { name: 'Nästa år', exact: true }).click()

  // The middle of the wheel tells more about what is pointed at.
  const wheel = page.getByRole('group', { name: `Årshjul ${nextYear}` })
  await wheel.scrollIntoViewIfNeeded()
  await wheel.getByRole('button', { name: 'Serietävling, 20–21 mars', exact: true }).locator('circle').hover()
  await expect(wheel.locator('foreignObject')).toContainText('20–21 mars')
  await page.waitForTimeout(600)
  await page.screenshot({ path: 'test-results/year-plan-hover.png' })

  await wheel.getByRole('button', { name: 'Visa oktober' }).locator('text').click()
  await page.mouse.move(0, 0)
  await page.evaluate(() => window.scrollTo(0, 0))
  await expect(page.getByTestId('month').getByText('Distriktsmästerskap', { exact: true })).toBeVisible()
  await page.waitForTimeout(600)
  await page.screenshot({ path: 'test-results/year-plan-wheel.png', fullPage: true })

  await page.getByRole('button', { name: 'Kalender' }).click()
  await expect(page.getByRole('region', { name: 'juli 2027' }).getByText('Sommarstängt')).toBeVisible()
  await page.screenshot({ path: 'test-results/year-plan-calendar.png', fullPage: true })

  await page.getByRole('button', { name: 'Lista' }).click()
  await page.screenshot({ path: 'test-results/year-plan-list.png', fullPage: true })

  await page.getByRole('button', { name: 'Hjul' }).click()
  await page.setViewportSize({ width: 390, height: 844 })
  await page.waitForTimeout(600)
  await page.screenshot({ path: 'test-results/year-plan-mobile.png', fullPage: true })

  await page.getByRole('button', { name: 'Lägg till' }).click()
  await expect(page.getByRole('dialog').getByLabel('Vad')).toBeVisible()
  await page.waitForTimeout(400)
  await page.screenshot({ path: 'test-results/year-plan-form.png' })
})

test('A competition is included, and is changed on its own page', async ({ page }) => {
  // Far from the other tests, which look at next year.
  const year = nextYear + 2
  await php(page, `App\\Models\\Competition::where('name', 'Hämtad tävling')->delete()`)
  const competition = await create(page, 'Competition', { name: 'Hämtad tävling', date: `${year}-05-08` })
  await today(page)
  await login(page, { role: 'admin' })
  await page.goto('/admin/year-plan')
  for (let i = 0; i < 3; i++) await page.getByRole('button', { name: 'Nästa år', exact: true }).click()

  await page.getByRole('button', { name: 'Hämtad tävling, 8 maj' }).locator('circle').first().click()
  const dialog = page.getByRole('dialog')
  await expect(dialog.getByText('Hämtas automatiskt från Tävlingsanmälan')).toBeVisible()
  await expect(dialog.getByRole('button', { name: 'Redigera' })).toHaveCount(0)
  await expect(dialog.getByRole('button', { name: 'Ta bort' })).toHaveCount(0)
  await page.waitForTimeout(400)
  await page.screenshot({ path: 'test-results/year-plan-source.png' })

  await dialog.getByRole('button', { name: 'Öppna tävlingen' }).click()
  await expect(page).toHaveURL(new RegExp(`/admin/competitions/${competition.id}$`))
})

test('The calendar starts with this month, and earlier months can be shown', async ({ page }) => {
  await php(page, `App\\Models\\YearPlanItem::where('title', 'Glömd sak')->delete()`)
  await php(
    page,
    `App\\Models\\YearPlanItem::create(['title' => 'Glömd sak', 'category' => 'other', 'starts_on' => '2027-02-03', 'ends_on' => '2027-02-03', 'repeats_yearly' => false, 'approximate' => false])`,
  )
  await today(page, '2027-05-15')
  await login(page, { role: 'admin' })
  await page.goto('/admin/year-plan')
  await page.getByRole('button', { name: 'Kalender' }).click()

  const months = page.getByRole('region')
  await expect(months).toHaveCount(12)
  await expect(months.first()).toHaveAccessibleName('maj 2027')
  await expect(months.last()).toHaveAccessibleName('april 2028')

  // It tells if something is not done there.
  const earlier = page.getByRole('button', { name: 'Visa tidigare månader' })
  await expect(earlier).toContainText(/\d+ inte klara/)
  await earlier.click()
  await expect(months.first()).toHaveAccessibleName('februari 2027')
  await expect(months.first().getByText('Glömd sak', { exact: true })).toBeVisible()
  await page.screenshot({ path: 'test-results/year-plan-rolling.png' })

  // The plan starts in December 2026.
  await earlier.click()
  await expect(months.first()).toHaveAccessibleName('december 2026')
  await expect(earlier).toHaveCount(0)
  await page.getByRole('button', { name: 'Hjul' }).click()
  await page.getByRole('button', { name: 'Föregående år' }).click()
  await expect(page.getByTestId('year')).toHaveText('2026')
  await expect(page.getByRole('button', { name: 'Föregående år' })).toBeDisabled()
  await php(page, `App\\Models\\YearPlanItem::where('title', 'Glömd sak')->delete()`)
})
