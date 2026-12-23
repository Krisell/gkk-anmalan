import { expect } from '@playwright/test'
import { test, login, create, php } from './helpers.ts'

const notify = (page, user, title, url) =>
  php(
    page,
    `App\\Services\\PushNotifications::send(App\\Models\\User::find(${user.id}), new App\\Notifications\\PushMessage('${title}', 'Anmäl dig.', '${url}'))`,
  )

test('a member sees new notifications under the bell', async ({ page }) => {
  const member = await login(page)
  const competition = await create(page, 'Competition', { name: 'Serie 1', date: '2027-02-06' })
  await notify(page, member, 'Ny tävling: Serie 1', `/competitions/${competition.id}`)
  await notify(page, member, 'Ny funktionärsanmälan öppen', '/events')
  await page.goto('/insidan')

  await page.getByRole('link', { name: 'Notiser, 2 nya' }).click()

  await expect(page.getByRole('heading', { name: 'Notiser', level: 1 })).toBeVisible()
  await expect(page.getByRole('main').getByRole('listitem').filter({ hasText: 'Anmäl dig.' })).toHaveCount(2)
  await expect(page.getByRole('img', { name: 'Ny' })).toHaveCount(2)
  await expect(page.getByRole('link', { name: 'Notiser', exact: true })).toBeVisible()

  await page.getByRole('link', { name: 'Ny tävling: Serie 1' }).click()
  await expect(page).toHaveURL(`/competitions/${competition.id}`)
})

test('the bell has room on a small phone', async ({ page }) => {
  await page.setViewportSize({ width: 360, height: 640 })
  const member = await login(page)
  await notify(page, member, 'Ny tävling', '/competitions')

  for (const url of ['/', '/insidan']) {
    await page.goto(url)
    await expect(page.getByRole('link', { name: 'Notiser, 1 ny' })).toBeInViewport({ ratio: 1 })
    await expect(page.getByRole('button', { name: 'Meny' })).toBeInViewport({ ratio: 1 })
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(360)
  }
})

test('visitors have no bell', async ({ page }) => {
  await page.goto('/')

  await expect(page.getByRole('navigation').getByRole('link', { name: 'Insidan' })).toBeVisible()
  await expect(page.getByRole('link', { name: /Notiser/ })).toHaveCount(0)
})

test('an admin sends a notification to a member from Konton, and sees it in the list', async ({ page }) => {
  await login(page, { role: 'admin' })
  const member = await create(page, 'User', { first_name: 'Anna', last_name: 'Notis' })
  await page.goto('/admin/accounts')
  await page.getByTestId(`settings-${member.id}`).click()
  await expect(page.getByText('Inte påslagna på någon enhet')).toBeVisible()
  await page.getByRole('link', { name: 'Skicka en notis' }).click()

  await expect(page.getByLabel('Medlem')).toHaveValue(String(member.id))
  await page.getByLabel('Rubrik').fill('Hej Anna!')
  await page.getByLabel('Öppnar sidan').selectOption('Funktionärsanmälan')
  await page.getByRole('button', { name: 'Skicka' }).click()

  await expect(page.getByRole('status')).toHaveText(
    'Anna får den inte på mobilen, men ser den under klockan på Insidan.',
  )
  const sent = page.getByTestId('sent').getByRole('listitem').filter({ hasText: 'Hej Anna!' })
  await expect(sent).toContainText('Anna Notis')
  await expect(sent).toContainText('Inte läst')
})
