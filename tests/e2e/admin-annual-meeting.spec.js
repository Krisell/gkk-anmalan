import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

test('An admin can plan the annual meeting', async ({ page }) => {
  await page.clock.setFixedTime(new Date('2026-12-28T12:00:00'))
  await login(page, { role: 'admin' })
  await page.goto('/admin/annual-meeting')

  // Next year's meeting is chosen, and the deadlines follow the picked date right away.
  await expect(page.getByRole('combobox', { name: 'År' })).toHaveValue('2027')
  await page.getByRole('button', { name: '20 februari' }).click()
  await expect(page.getByRole('heading', { name: 'Senast lördag, 30 januari 2027' })).toBeVisible()
  await page.getByLabel('Mötesdatum').fill('2027-03-06')
  await expect(page.getByRole('alert')).toContainText('senast 28 februari')
  await page.getByRole('button', { name: '27 februari' }).click()
  await expect(page.getByRole('alert')).toBeHidden()
  await expect(page.getByText('3 uppgifter har passerat sin frist.')).toBeVisible()

  await page.getByRole('button', { name: 'Spara datum' }).click()
  await expect(page.getByText('Datumet är sparat')).toBeVisible()
  await page.getByRole('checkbox', { name: 'Bestäm datum och boka lokal' }).check()
  await expect(page.getByText('av 19 klara')).toBeVisible()
  await expect(page.getByText(/Klart \d+ \p{L}+ av /u)).toBeVisible()

  await page.screenshot({ path: 'test-results/admin-annual-meeting.png', fullPage: true })

  // The overview has only short points, and is remembered.
  await page.getByText('Visa som översikt').click()
  const overview = page.getByRole('list', { name: 'Översikt' })
  await expect(overview.getByText('Datum och lokal (klart)')).toBeVisible()
  await expect(overview.getByText('Motionsstopp')).toBeVisible()
  await expect(page.getByRole('checkbox', { name: 'Bestäm datum och boka lokal' })).toBeHidden()
  await page.reload()
  await expect(overview).toBeVisible()
  await page.waitForTimeout(400) // The page fades in.
  await page.screenshot({ path: 'test-results/admin-annual-meeting-overview.png' })
  await page.getByText('Visa som översikt').click()
  await expect(overview).toBeHidden()

  // Both the date and the task are still there after a reload, but not for another year.
  await page.reload()
  await expect(page.getByLabel('Mötesdatum')).toHaveValue('2027-02-27')
  await expect(page.getByRole('checkbox', { name: 'Bestäm datum och boka lokal' })).toBeChecked()
  await page.getByRole('combobox', { name: 'År' }).selectOption('2028')
  await expect(page.getByRole('checkbox', { name: 'Bestäm datum och boka lokal' })).not.toBeChecked()

  await page.setViewportSize({ width: 390, height: 844 })
  await page.reload()
  await expect(page.getByText('Datumet är sparat')).toBeVisible()
  await page.screenshot({ path: 'test-results/admin-annual-meeting-mobile.png', fullPage: true })
})

test('An admin can create and publish the notice to the annual meeting', async ({ page, browser }) => {
  await login(page, { role: 'admin' })
  // Last, as only the first folder starts open and the other tests count on theirs.
  await create(page, 'DocumentFolder', { name: 'Årsmöteshandlingar', order: 99, only_administrators: false })
  // A year of its own, as the tests share a database.
  await page.clock.setFixedTime(new Date('2030-12-01T12:00:00'))
  await page.goto('/admin/annual-meeting')

  await expect(page.getByRole('button', { name: 'Skapa kallelse' })).toBeDisabled()
  await page.getByRole('button', { name: 'Spara datum' }).click()
  await page.getByRole('button', { name: 'Skapa kallelse' }).click()
  await page.getByLabel('Plats').fill('Konferensrummet på Friskis och Svettis i Majorna')
  await page.getByLabel('Frågor av väsentlig betydelse').fill('Förslag om ändring av stadgarna, 3 kap 1 §')
  await page.waitForTimeout(400) // The page fades in.
  await page.screenshot({ path: 'test-results/notice-form.png', fullPage: true })

  const popup = page.waitForEvent('popup')
  await page.getByRole('button', { name: 'Spara och förhandsgranska' }).click()
  const draft = await popup
  await expect(draft.getByText('Utkast.')).toBeVisible()
  await draft.close()

  await page.getByRole('button', { name: 'Publicera', exact: true }).click()
  await expect(page.getByText('under Dokument i mappen ”Årsmöteshandlingar”')).toBeVisible()
  const url = await page.getByLabel('Direktlänk till kallelsen').inputValue()
  await page.screenshot({ path: 'test-results/notice-published.png' })

  // Anyone with the link can read it, without logging in.
  const visitor = await (await browser.newContext()).newPage()
  await visitor.goto(new URL(url).pathname)
  await expect(visitor.getByRole('heading', { name: 'Kallelse till årsmöte 2031' })).toBeVisible()
  await expect(visitor.getByText('lördag 22 februari 2031 kl. 10.00')).toBeVisible()
  await expect(visitor.getByText('Utkast.')).toBeHidden()
  await visitor.screenshot({ path: 'test-results/notice.png', fullPage: true })
  const pdf = await visitor.pdf({ path: 'test-results/notice.pdf', preferCSSPageSize: true })
  expect(pdf.toString('latin1').match(/\/Type\s*\/Page\b/g)).toHaveLength(1)

  await visitor.goto('/')
  await expect(visitor.getByRole('link', { name: 'Läs kallelsen' })).toBeVisible()
  await visitor.locator('article', { hasText: 'Läs kallelsen' }).screenshot({ path: 'test-results/landing-card.png' })

  await page.goto('/member-documents')
  await page.getByPlaceholder(/^Sök/).fill('Kallelse')
  await expect(page.getByRole('link', { name: /Kallelse till årsmöte 2031/ })).toBeVisible()
})

test('Documents are gathered for the annual meeting, and its minutes start from a template', async ({ page }) => {
  await login(page, { role: 'admin' })
  await create(page, 'DocumentFolder', { name: 'Årsmöteshandlingar', order: 98, only_administrators: false })
  // A year of its own, as the tests share a database.
  await page.clock.setFixedTime(new Date('2032-12-01T12:00:00'))
  await page.goto('/admin/annual-meeting')
  await page.getByRole('button', { name: 'Spara datum' }).click()
  await expect(page.getByText('Datumet är sparat')).toBeVisible()

  // Stands in for Firebase, which the tests can't reach.
  await page.evaluate(() => {
    const ref = { getDownloadURL: async () => 'https://example.com/fil.pdf' }
    window.firebase.auth = () => ({ signInWithCustomToken: async () => {} })
    window.firebase.storage = () => ({
      setMaxUploadRetryTime: () => {},
      ref: () => ({ child: () => ({ put: async () => ({ ref }) }) }),
    })
  })
  await page.getByRole('button', { name: 'Ladda upp till Lägg ut verksamhetsberättelsen' }).click()
  await expect(page.getByLabel('Namn', { exact: true })).toHaveValue('Verksamhetsberättelse 2032')
  await page.getByLabel('Fil', { exact: true }).setInputFiles({
    name: 'berattelse.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from('x'),
  })
  await page.getByRole('button', { name: 'Lägg till' }).click()
  await expect(page.getByRole('link', { name: 'Verksamhetsberättelse 2032' })).toBeVisible()
  await expect(page.getByRole('checkbox', { name: 'Lägg ut verksamhetsberättelsen' })).toBeChecked()
  await page.waitForTimeout(400) // The dialog fades out.
  await page.screenshot({ path: 'test-results/annual-meeting-documents.png', fullPage: true })

  await page.goto('/arsmote/2033')
  await expect(page.getByRole('link', { name: 'Verksamhetsberättelse 2032' })).toBeVisible()
  await page.waitForTimeout(400) // The page fades in.
  await page.screenshot({ path: 'test-results/annual-meeting-page.png' })

  await page.goto('/admin/annual-meeting')
  await page.getByRole('link', { name: 'Skapa årsmötesprotokoll' }).click()
  await expect(page.getByRole('heading', { name: 'Årsmöte 2033' })).toBeVisible()
  await expect(page.getByPlaceholder('Rubrik')).toHaveCount(11)
  await page.getByLabel('Antal röstberättigade').fill('27')
  await page.getByLabel('Protokolljusterare 1').fill('Cia C')
  await page.getByLabel('Protokolljusterare 2').fill('Dan D')
  await expect(page.getByText('Cia C och Dan D valdes till protokolljusterare')).toBeVisible()
  await expect(page.getByText('Alla ändringar är sparade')).toBeVisible()
  await page.screenshot({ path: 'test-results/annual-minutes.png', fullPage: true })

  // The decisions are not filled in, so sending it takes a confirmation.
  page.once('dialog', (dialog) => dialog.accept())
  await page.getByRole('button', { name: 'Skicka för justering' }).click()
  await expect(page.getByLabel('Länk till Cia C')).toBeVisible()
  await expect(page.getByLabel('Länk till Dan D')).toBeVisible()
})
