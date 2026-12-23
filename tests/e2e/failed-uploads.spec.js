import { expect } from '@playwright/test'
import { test, login } from './helpers.ts'

const NOT_UPLOADED = 'Filen kunde inte laddas upp. Försök igen.'
const PDF = { name: 'Protokoll.pdf', mimeType: 'application/pdf', buffer: Buffer.from('x') }

const toasts = (page) => page.locator('.v-toast__item')

// Stands in for Firebase, so that nothing is uploaded for real. Each upload waits for finishUpload or failUpload.
const fakeFirebase = (page) =>
  page.evaluate(() => {
    const ref = { getDownloadURL: async () => 'https://example.com/fil.pdf' }
    const put = () => new Promise((resolve, reject) => (window.upload = { resolve: () => resolve({ ref }), reject }))
    window.firebase.auth = () => ({ signInWithCustomToken: async () => {} })
    window.firebase.storage = () => ({
      setMaxUploadRetryTime: () => {},
      ref: () => ({ child: () => ({ put }) }),
    })
  })
const finishUpload = (page) => page.evaluate(() => window.upload.resolve())
const failUpload = (page) => page.evaluate(() => window.upload.reject(new Error('Some error')))

test('A competition PDF that could not be uploaded can be chosen again', async ({ page }) => {
  await login(page, { role: 'admin' })
  await page.goto('/admin/competitions')
  await fakeFirebase(page)
  await page.getByText('Ny tävling').click()
  const input = page.locator('input[type="file"]')

  await input.setInputFiles(PDF)
  await expect(page.getByText('Laddar upp...')).toBeVisible()
  await expect(page.getByRole('button', { name: 'Skapa tävling' })).toBeDisabled()
  await failUpload(page)

  await expect(toasts(page)).toHaveText(NOT_UPLOADED)
  await expect(page.getByText('Laddar upp...')).toBeHidden()
  await expect(page.getByText('PDF bifogad')).toBeHidden()
  // A browser says nothing when the file that is already in the field is chosen again.
  await expect(input).toHaveValue('')

  await input.setInputFiles(PDF)
  await finishUpload(page)
  await expect(page.getByText('PDF bifogad')).toBeVisible()
  await expect(page.getByRole('button', { name: 'Skapa tävling' })).toBeEnabled()
})

test('A PDF to sign that could not be uploaded can be chosen again', async ({ page }) => {
  await login(page, { role: 'admin' })
  await page.goto('/admin/signature-requests')
  await fakeFirebase(page)
  await page.getByRole('button', { name: 'Ny signaturförfrågan' }).click()
  const input = page.locator('input[type="file"]')

  await input.setInputFiles(PDF)
  await expect(page.getByText('Laddar upp ...')).toBeVisible()
  await failUpload(page)

  await expect(toasts(page)).toHaveText(NOT_UPLOADED)
  await expect(page.getByText('Ladda upp PDF')).toBeVisible()
  await expect(input).toHaveValue('')

  await input.setInputFiles(PDF)
  await finishUpload(page)
  await expect(page.getByText('Välj annan PDF')).toBeVisible()
  await expect(page.getByPlaceholder('Namn, t.ex. Årsmötesprotokoll 2026')).toHaveValue('Protokoll')

  // The first file must not be used in place of another one that fails.
  await input.setInputFiles({ ...PDF, name: 'Annat protokoll.pdf' })
  await failUpload(page)
  await expect(page.getByText('Ladda upp PDF')).toBeVisible()
})
