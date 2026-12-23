import { expect } from '@playwright/test'
import { test, login } from './helpers.ts'

const FAILED = 'Det gick inte att logga in med Google.'

const google = (page) => page.getByRole('button', { name: 'Logga in med Google' })

test('The site works when the scripts from Google are blocked', async ({ page }) => {
  await page.route('https://www.gstatic.com/**', (route) => route.abort())

  await page.goto('/login')
  await expect(page.getByLabel('Lösenord', { exact: true })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Klubbrekord' }).first()).toBeVisible()
  await google(page).click()
  await expect(page.getByRole('alert')).toContainText(FAILED)

  await login(page)
  await page.goto('/events')
  await expect(page.getByText('Anmäl dig som funktionär till tävlingar och event.')).toBeVisible()
})

test('A failed sign-in with Google is shown, but not when the visitor closes the window', async ({ page }) => {
  await page.goto('/login')
  await page.evaluate(() => {
    const code = () => window.failWith
    window.firebase.auth = Object.assign(
      () => ({ signInWithPopup: async () => Promise.reject(Object.assign(new Error('Some error'), { code: code() })) }),
      {
        GoogleAuthProvider: class {
          addScope() {}
        },
      },
    )
  })

  await page.evaluate(() => (window.failWith = 'auth/popup-blocked'))
  await google(page).click()
  await expect(page.getByRole('alert')).toContainText(FAILED)

  await page.evaluate(() => (window.failWith = 'auth/popup-closed-by-user'))
  await google(page).click()
  await expect(page.getByRole('alert')).toBeHidden()
})

test('Signing in with Google sends the visitor on to where they were going', async ({ page }) => {
  await page.goto('/events')
  await expect(page).toHaveURL(/login/)
  await page.evaluate(() => {
    window.firebase.auth = Object.assign(
      () => ({ signInWithPopup: async () => ({ credential: { idToken: 'made-up' } }) }),
      {
        GoogleAuthProvider: class {
          addScope() {}
        },
      },
    )
  })
  await page.route('**/auth/google', (route) => route.fulfill({ body: route.request().postData() }))
  await google(page).click()

  await expect(page.locator('body')).toContainText('made-up')
  await expect(page.locator('body')).toContainText('events')
})
