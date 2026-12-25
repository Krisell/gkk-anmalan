import { expect } from '@playwright/test'
import { test, login } from './helpers.ts'

test('The site works when the scripts from Google are blocked', async ({ page }) => {
  await page.route('https://www.gstatic.com/**', (route) => route.abort())

  await page.goto('/login')
  await expect(page.getByLabel('Lösenord', { exact: true })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Klubbrekord' }).first()).toBeVisible()
  await expect(page.getByRole('link', { name: 'Logga in med Google' })).toBeVisible()

  await login(page)
  await page.goto('/events')
  await expect(page.getByText('Anmäl dig som funktionär till tävlingar och event.')).toBeVisible()
})

test('The pages load no scripts from other sites', async ({ page, baseURL }) => {
  const others = []
  page.on('request', (request) => {
    if (request.resourceType() === 'script' && !request.url().startsWith(baseURL)) {
      others.push(request.url())
    }
  })

  await page.goto('/', { waitUntil: 'networkidle' })
  await page.goto('/klubbrekord', { waitUntil: 'networkidle' })
  // Firebase is not loaded until a file is uploaded.
  await login(page, { role: 'admin' })
  await page.goto('/admin/competitions', { waitUntil: 'networkidle' })
  expect(others).toEqual([])
})
