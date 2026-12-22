import { expect } from '@playwright/test'
import { PDFDocument } from 'pdf-lib'
import { test, login, create } from './helpers.ts'

test('Payments only show status before being synced to Fortnox', async ({ page }) => {
  const user = await login(page)

  await create(page, 'Payment', {
    user_id: user.id,
    type: 'MEMBERSHIP',
    year: 2025,
    sek_amount: 123,
  })

  await create(page, 'Payment', {
    user_id: user.id,
    type: 'SSFLICENSE',
    year: 2025,
    sek_amount: 456,
  })

  await page.goto('/profile')

  await expect(page.getByText('Medlemsavgift 2025')).toBeVisible()
  await expect(page.getByText('123 kr')).toBeVisible()
  await expect(page.getByText('Tävlingslicens 2025')).toBeVisible()
  await expect(page.getByText('456 kr')).toBeVisible()
  await expect(page.getByText(/Inväntar fakturering/i).first()).toBeVisible()
})

test('The receipt of a paid payment opens in a new tab', async ({ page }) => {
  const user = await login(page)

  await create(page, 'Payment', {
    user_id: user.id,
    type: 'MEMBERSHIP',
    year: 2025,
    fortnox_invoice_document_number: 123,
    sek_amount: 123,
    state: 'PAID',
  })

  const invoice = await PDFDocument.create()
  invoice.addPage()
  const body = Buffer.from(await invoice.save())
  await page.route('**/invoices/*', (route) => route.fulfill({ contentType: 'application/pdf', body }))

  await page.goto('/profile')

  // The browser that runs the tests has no PDF viewer, so it downloads what the tab opens
  const receipt = page.waitForEvent('popup').then((tab) => tab.waitForEvent('download'))
  await page.getByText('Visa kvitto').click()
  expect((await receipt).url()).toMatch(/^blob:/)
})

test('Payments show status and invoice link after being synced to Fortnox', async ({ page }) => {
  const user = await login(page)

  await create(page, 'Payment', {
    user_id: user.id,
    type: 'MEMBERSHIP',
    year: 2025,
    fortnox_invoice_document_number: 123,
    sek_amount: 123,
  })

  await create(page, 'Payment', {
    user_id: user.id,
    type: 'SSFLICENSE',
    year: 2025,
    fortnox_invoice_document_number: 456,
    sek_amount: 456,
  })

  await page.goto('/profile')

  await expect(page.getByText('Medlemsavgift 2025')).toBeVisible()
  await expect(page.getByText('123 kr')).toBeVisible()
  await expect(page.getByText('Tävlingslicens 2025')).toBeVisible()
  await expect(page.getByText('456 kr')).toBeVisible()
  await expect(page.getByText(/Inväntar betalning/i).first()).toBeVisible()
  await expect(page.getByText('Visa faktura').first()).toBeVisible()
  await expect(page.getByText('Faktura har även skickats till din epost.').first()).toBeVisible()
  await expect(
    page.getByText('Efter betalning kan det ta några bankdagar innan status uppdateras här.').first(),
  ).toBeVisible()
})
