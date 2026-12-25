import { expect } from '@playwright/test'
import { test } from './helpers.ts'

// Stands in for Google, and sends the visitor straight back with the answer after the # in the address.
const answerFromGoogle = (page, answer) =>
  page.route('**/auth/google', async (route) => {
    if (route.request().method() !== 'GET') {
      return route.fallback()
    }

    // Playwright can't catch the request to Google itself, since it comes from a redirect.
    const { location } = (await route.fetch({ maxRedirects: 0 })).headers()
    const callback = new URL(location).searchParams.get('redirect_uri')

    return route.fulfill({
      contentType: 'text/html',
      body: `<script>location.href = ${JSON.stringify(`${callback}#${answer}`)}</script>`,
    })
  })

test('signing in with Google happens in the same window', async ({ page, context }) => {
  let answer
  await page.route('**/auth/google', (route) => {
    answer = new URLSearchParams(route.request().postData())

    return route.fulfill({ body: 'Signed in' })
  })
  await answerFromGoogle(page, 'id_token=made-up&authuser=0')

  await page.goto('/login')
  await page.getByRole('link', { name: 'Logga in med Google' }).click()

  await expect(page.getByText('Signed in')).toBeVisible()
  expect(answer.get('idToken')).toBe('made-up')
  expect(answer.get('_token')).toBeTruthy()
  expect(context.pages()).toHaveLength(1)
})

test('a visitor who cancels at Google can sign in in another way', async ({ page }) => {
  await answerFromGoogle(page, 'error=access_denied')

  await page.goto('/login')
  await page.getByRole('link', { name: 'Logga in med Google' }).click()

  await expect(page).toHaveURL('/login')
  await expect(page.getByLabel('Lösenord', { exact: true })).toBeVisible()
})
