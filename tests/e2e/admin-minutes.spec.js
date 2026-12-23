import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

test('An admin can write minutes and print them', async ({ page }) => {
  await login(page, { role: 'admin', first_name: 'Carl', last_name: 'Öberg' })
  await create(page, 'User', { first_name: 'Philip', last_name: 'Waagiström' })

  await page.goto('/admin/minutes')
  await page.getByRole('button', { name: 'Nytt protokoll' }).click()
  await expect(page.getByRole('heading', { name: 'Nytt protokoll' })).toBeVisible()

  await page.getByPlaceholder('t.ex. Discord (distans)').fill('Discord (distans)')

  // Attendees are picked from members or typed in freely.
  const attendee = page.getByPlaceholder('Välj medlem eller skriv ett namn')
  await attendee.fill('Carl Öberg')
  await attendee.press('Enter')
  await attendee.fill('Philip Waagiström')
  await attendee.press('Enter')
  await attendee.fill('Extern Gäst')
  await page.getByRole('button', { name: 'Lägg till', exact: true }).click()
  await page.locator('button:not([aria-label])', { hasText: 'Extern Gäst' }).click()

  await page.getByLabel('Mötesordförande').fill('Carl Öberg')
  await page.getByLabel('Protokolljusterare').fill('Philip Waagiström')

  await page.getByPlaceholder('Rubrik').fill('Julfest')
  const body = page.locator('.rich-text-editor .tiptap').first()
  await body.click()
  await page.keyboard.type('En budget ')

  // The toolbar is hidden until toggled.
  await expect(page.getByTitle('Fetstil (⌘B)')).toHaveCount(0)
  await page.getByTitle('Visa formatering').first().click()
  await page.getByTitle('Fetstil (⌘B)').click()
  await page.keyboard.type('godkändes')

  await page.getByRole('button', { name: 'Lägg till punkt' }).click()
  await page.getByPlaceholder('Rubrik').nth(1).fill('Inköp')

  await page.screenshot({ path: 'test-results/minutes-editor.png', fullPage: true })

  await page.getByRole('button', { name: 'Protokollalternativ' }).click()
  await page.getByRole('menuitem', { name: 'Spara' }).click()
  await expect(page.getByText('Protokollet är sparat.')).toBeVisible()
  await expect(page).toHaveURL(/\/admin\/minutes\/\d+$/)

  await page.goto(page.url() + '/print')
  await expect(page.getByText('Närvarande: Carl Öberg, Philip Waagiström')).toBeVisible()
  await expect(page.getByText('Frånvarande: Extern Gäst')).toBeVisible()
  await expect(page.getByText('Mötesordförande Carl Öberg öppnar mötet.')).toBeVisible()
  await expect(page.getByRole('heading', { name: '5. Julfest' })).toBeVisible()
  await expect(page.locator('strong', { hasText: 'godkändes' })).toBeVisible()
  await expect(page.getByRole('heading', { name: '6. Inköp' })).toBeVisible()
  await expect(page.getByRole('heading', { name: '8. Nästa möte' })).toBeVisible()
})

test('Minutes are reviewed by the adjuster and published to Dokument', async ({ page, browser }) => {
  await login(page, { role: 'admin' })
  await create(page, 'DocumentFolder', { name: 'Styrelseprotokoll', order: 1, only_administrators: false })

  await page.goto('/admin/minutes/new')
  await page.getByLabel('Protokolljusterare').fill('Philip Waagiström')
  await page.getByPlaceholder('Rubrik').fill('Julfest')
  await page.locator('.rich-text-editor .tiptap').first().click()
  await page.keyboard.type('En budget godkändes.')
  await page.getByRole('button', { name: 'Protokollalternativ' }).click()
  await page.getByRole('menuitem', { name: 'Spara' }).click()
  await expect(page.getByText('Utkast', { exact: true })).toBeVisible()

  await page.getByRole('button', { name: 'Skicka för justering' }).click()
  await expect(page.getByText('Väntar på justering av Philip Waagiström')).toBeVisible()
  const reviewUrl = await page.locator('input[readonly]').inputValue()

  // The adjuster opens the link without being logged in.
  const adjuster = await (await browser.newContext()).newPage()
  await adjuster.goto(reviewUrl)
  await expect(adjuster.getByText('En budget godkändes.')).toBeVisible()
  await adjuster.getByRole('button', { name: 'Justera protokollet' }).click()
  await expect(adjuster.getByText('Protokollet är justerat')).toBeVisible()

  await page.reload()
  await expect(page.getByText(/Justerat .* av Philip Waagiström/)).toBeVisible()
  await expect(page.getByPlaceholder('Rubrik')).toBeDisabled()
  await page.screenshot({ path: 'test-results/minutes-approved.png' })

  await page.getByRole('button', { name: 'Publicera' }).click()
  await expect(page.getByText('Finns under Dokument i mappen ”Styrelseprotokoll”')).toBeVisible()

  await login(page, { first_name: 'Vanlig', last_name: 'Medlem' })
  await page.goto('/member-documents')
  const minutesLink = page.getByRole('link', { name: /Styrelsemöte \d+, \d{4} \(/ })
  await expect(minutesLink).toBeVisible()

  const popup = page.waitForEvent('popup')
  await minutesLink.click()
  const published = await popup
  await expect(published.getByText('En budget godkändes.')).toBeVisible()
  await expect(published.getByText(/Justerat .* av Philip Waagiström/)).toBeVisible()
})

test('The agenda is shown beside the minutes and follows along when scrolling', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 800 })
  await login(page, { role: 'admin' })
  await page.goto('/admin/minutes/new')

  const agenda = page.getByRole('navigation', { name: 'Dagordning' })
  const titles = ['Julfest', 'Inköp', 'Årsmöte', 'Ungdomsträning']
  for (const [index, title] of titles.entries()) {
    if (index > 0) {
      await page.getByRole('button', { name: 'Lägg till punkt' }).click()
    }
    await page.getByPlaceholder('Rubrik').nth(index).fill(title)
  }
  await expect(agenda.getByRole('listitem')).toHaveText([
    /1\..*Mötets öppnande/,
    /2\..*Sekreterare och protokolljusterare/,
    /3\..*Godkännande av föregående mötesprotokoll/,
    /4\..*Fastställande av dagordning/,
    /5\..*Julfest/,
    /6\..*Inköp/,
    /7\..*Årsmöte/,
    /8\..*Ungdomsträning/,
    /9\..*Övrigt/,
    /10\..*Nästa möte/,
  ])

  // Moving an item moves it in the agenda too.
  await page.getByRole('button', { name: 'Alternativ för punkt 6' }).click()
  await page.getByRole('menuitem', { name: 'Flytta upp' }).click()
  await expect(agenda.getByRole('listitem').nth(4)).toContainText('Inköp')

  await page.evaluate(() => window.scrollTo(0, 0))
  await agenda.getByRole('button', { name: 'Julfest' }).click()
  await expect(agenda).toBeInViewport({ ratio: 1 })
  await expect(page.getByPlaceholder('Rubrik').nth(1)).toBeInViewport()
  await page.waitForTimeout(1000) // Let the smooth scrolling finish.
  expect(await page.evaluate(() => window.scrollY)).toBeGreaterThan(200)
  await expect(agenda).toBeInViewport({ ratio: 1 })
  await expect(agenda.locator('[aria-current]')).toContainText('Julfest')
  await page.screenshot({ path: 'test-results/minutes-agenda.png' })

  await page.getByLabel('Dölj dagordningen').click()
  await expect(agenda).toBeHidden()
  await page.setViewportSize({ width: 390, height: 844 })
  await page.getByText('Visa dagordningen').click()
  await page.evaluate(() => window.scrollTo(0, 0))
  await page.screenshot({ path: 'test-results/minutes-agenda-mobile.png' })
})

test('A long agenda scrolls along to the current item', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 700 })
  await login(page, { role: 'admin' })
  await page.goto('/admin/minutes/new')
  for (let index = 0; index < 14; index++) {
    if (index > 0) {
      await page.getByRole('button', { name: 'Lägg till punkt' }).click()
    }
    await page
      .getByPlaceholder('Rubrik')
      .nth(index)
      .fill(`En punkt med en ganska lång rubrik ${index + 1}`)
  }

  const agenda = page.getByRole('navigation', { name: 'Dagordning' })
  const first = agenda.getByRole('button', { name: 'Mötets öppnande' })
  const last = agenda.getByRole('button', { name: 'Nästa möte' })

  await page.evaluate(() => window.scrollTo(0, 0))
  await expect(first).toBeInViewport({ ratio: 1 })
  await expect(last).not.toBeInViewport()

  await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight))
  await expect(last).toHaveAttribute('aria-current', 'true')
  await expect(last).toBeInViewport({ ratio: 1 })
  await page.waitForTimeout(600) // Let the smooth scrolling finish.
  await page.screenshot({ path: 'test-results/minutes-agenda-long.png' })

  await page.evaluate(() => window.scrollTo(0, 0))
  await expect(first).toBeInViewport({ ratio: 1 })
})

test('Minutes are saved by themselves, and never over what someone else has saved', async ({ page, browser }) => {
  await login(page, { role: 'admin', first_name: 'Anna', last_name: 'Admin' })
  await page.goto('/admin/minutes/new')
  const place = (on) => on.getByPlaceholder('t.ex. Discord (distans)')
  await page.getByPlaceholder('Rubrik').fill('Julfest')
  await expect(page).toHaveURL(/\/admin\/minutes\/\d+$/)
  await expect(page.getByText('Alla ändringar är sparade')).toBeVisible()

  // Someone else opens the same minutes, and Anna saves a change.
  const other = await (await browser.newContext()).newPage()
  await login(other, { role: 'admin', first_name: 'Bo', last_name: 'Admin' })
  await other.goto(page.url())
  await other.getByText('Mötesinformation').click()
  await place(page).fill('Annas plats')
  await expect(page.getByText('Ändringar sparas strax')).toBeVisible()
  await expect(page.getByText('Alla ändringar är sparade')).toBeVisible()

  // The other's change is stopped but still on the page, and can be saved by choice.
  await place(other).fill('Bos plats')
  await expect(other.getByText('Anna Admin har sparat protokollet medan du hade det öppet')).toBeVisible()
  await expect(place(other)).toHaveValue('Bos plats')
  await other.screenshot({ path: 'test-results/minutes-conflict.png' })
  await page.reload()
  await expect(place(page)).toHaveValue('Annas plats')

  await other.getByRole('button', { name: 'Spara min version ändå' }).click()
  await expect(other.getByText('Alla ändringar är sparade')).toBeVisible()
  await page.reload()
  await expect(place(page)).toHaveValue('Bos plats')
})

test('Items are dragged to a new place in the agenda, and actions are listed', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 })
  await login(page, { role: 'admin' })
  await page.goto('/admin/minutes/new')
  for (const [index, title] of ['Första', 'Andra', 'Tredje'].entries()) {
    if (index > 0) {
      await page.getByRole('button', { name: 'Lägg till punkt' }).click()
    }
    await page.getByPlaceholder('Rubrik').nth(index).fill(title)
  }
  await page.getByRole('button', { name: 'Lägg till åtgärd' }).click()
  await page.getByLabel('Åtgärd', { exact: true }).fill('Synka om medlemsavgifter')
  await page.getByLabel('Ansvarig').fill('Kassören')
  await page.getByLabel('Klart senast').fill('2027-01-10')

  await page.evaluate(() => window.scrollTo(0, 0))
  const agenda = page.getByRole('navigation', { name: 'Dagordning' })
  const from = await agenda.getByRole('button', { name: 'Tredje' }).boundingBox()
  const to = await agenda.getByRole('button', { name: 'Första' }).boundingBox()
  await page.mouse.move(from.x + 60, from.y + from.height / 2)
  await page.mouse.down()
  await page.mouse.move(from.x + 60, from.y - 10, { steps: 5 })
  await page.mouse.move(to.x + 60, to.y + 4, { steps: 10 })
  await page.mouse.up()

  await expect(page.getByPlaceholder('Rubrik').nth(0)).toHaveValue('Tredje')
  await expect(page.getByPlaceholder('Rubrik').nth(1)).toHaveValue('Första')
  await expect(page.getByPlaceholder('Rubrik').nth(2)).toHaveValue('Andra')
  await expect(agenda.getByRole('listitem').nth(4)).toContainText('Tredje')

  await page.waitForTimeout(400)
  await page.screenshot({ path: 'test-results/minutes-actions.png', fullPage: true })
  await page.getByRole('button', { name: 'Protokollalternativ' }).click()
  await page.getByRole('menuitem', { name: 'Spara' }).click()
  await expect(page.getByText('Protokollet är sparat.')).toBeVisible()
  await page.reload()
  await expect(page.getByLabel('Åtgärd', { exact: true })).toHaveValue('Synka om medlemsavgifter')
})

test('Focus mode keeps the minutes editable on a narrow screen', async ({ page }) => {
  await login(page, { role: 'admin' })
  await page.goto('/admin/minutes/new')
  const navbar = page.locator('[data-cy="navbar"]')
  await expect(navbar).toBeVisible()
  await page.getByRole('button', { name: 'Fokusläge' }).click()
  await expect(navbar).toBeHidden()
  await page.setViewportSize({ width: 390, height: 844 })
  const title = page.getByPlaceholder('Rubrik')
  await title.fill('Ekonomiskt stöd vid internationella tävlingar och nya möjligheter för juniorer')
  expect(await title.evaluate((el) => el.scrollHeight <= el.clientHeight + 1)).toBe(true)
  const body = page.locator('.rich-text-editor .tiptap').first()
  await body.fill('En budget godkändes')
  await body.press('Shift+ArrowLeft')
  await expect(page.getByTitle('Fetstil (⌘B)')).toBeVisible()
  await page.getByRole('button', { name: 'Avsluta fokusläge' }).click()
  await expect(page.getByRole('button', { name: 'Fokusläge' })).toBeVisible()
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(390)
  await expect(page.getByText('Alla ändringar är sparade')).toBeVisible()
  await page.reload()
  await expect(page.getByPlaceholder('t.ex. Discord (distans)')).toBeHidden()
  await page.getByText('Mötesinformation').click()
  await expect(page.getByPlaceholder('t.ex. Discord (distans)')).toBeVisible()
})

test('the buttons in the list of minutes do not cover the titles on a phone', async ({ page }) => {
  await login(page, { role: 'admin' })
  await page.setViewportSize({ width: 390, height: 844 })
  await page.goto('/admin/minutes')
  await page.evaluate(() =>
    window.axios.post('/admin/minutes', {
      meeting_type: 'Telefonmöte',
      number: 10,
      year: 2026,
      date: '2026-12-13',
      attendees: [],
      items: [],
    }),
  )
  await page.reload()

  const row = page.locator('div:has(> a)', { hasText: 'Telefonmöte 10, 2026' })
  const title = await row.getByText('Telefonmöte 10, 2026').boundingBox()
  for (const name of ['Skriv ut', 'Kopiera', 'Redigera']) {
    const button = await row.getByRole('button', { name }).boundingBox()
    expect(button.y).toBeGreaterThanOrEqual(title.y + title.height)
    expect(button.x + button.width).toBeLessThanOrEqual(390)
  }
})
