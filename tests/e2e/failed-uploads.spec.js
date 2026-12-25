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
// The upload starts once the page has fetched its sign-in.
const endUpload = async (page, outcome) => {
  await page.waitForFunction(() => window.upload)
  await page.evaluate((outcome) => {
    window.upload[outcome](new Error('Some error'))
    window.upload = null
  }, outcome)
}
const finishUpload = (page) => endUpload(page, 'resolve')
const failUpload = (page) => endUpload(page, 'reject')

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

test('A signature request says what is missing', async ({ page }) => {
  await login(page, { role: 'admin' })
  await page.goto('/admin/signature-requests')
  await fakeFirebase(page)
  await page.getByRole('button', { name: 'Ny signaturförfrågan' }).click()
  const create = page.getByRole('button', { name: 'Skapa', exact: true })

  await create.click()
  await expect(toasts(page)).toHaveText('Ladda upp en PDF.')

  await page.locator('input[type="file"]').setInputFiles(PDF)
  await expect(create).toBeDisabled()
  await finishUpload(page)
  await page.getByPlaceholder('Namn, t.ex. Årsmötesprotokoll 2026').fill(' ')
  await create.click()
  await expect(toasts(page).filter({ hasText: 'Skriv ett namn.' })).toBeVisible()
})

// Adds an image to the news in the same way as when it is pasted.
const pasteImage = (page) =>
  page.locator('trix-editor').evaluate((element) => {
    element.editor.insertFile(new File(['x'], 'bild.png', { type: 'image/png' }))
  })

test('A news item cannot be saved until its image is uploaded', async ({ page }) => {
  await login(page, { role: 'admin' })
  await page.goto('/admin/news')
  await fakeFirebase(page)
  await page.getByPlaceholder('Nyhetens titel').fill('Some title')
  await pasteImage(page)
  await expect(page.getByRole('button', { name: 'Laddar upp …' })).toBeDisabled()
  await finishUpload(page)

  const saved = page.waitForRequest((request) => request.method() === 'POST' && request.url().endsWith('/admin/news'))
  await page.getByRole('button', { name: 'Skapa nyhet' }).click()
  expect((await saved).postDataJSON().body).toContain('src="https://example.com/fil.pdf"')
})

test('The text of a news item is kept when the login has expired', async ({ page }) => {
  await login(page, { role: 'admin' })
  await page.goto('/admin/news')
  await fakeFirebase(page)
  await page.locator('trix-editor').click()
  await page.keyboard.type('Some text')
  await page.context().clearCookies()
  await pasteImage(page)

  await expect(toasts(page)).toContainText('Ladda om den')
  await expect(page.locator('trix-editor')).toHaveText('Some text')
  await expect(page.getByRole('button', { name: 'Skapa nyhet' })).toBeEnabled()
})
