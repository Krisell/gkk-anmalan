import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

test('an email about an event is prefilled, chooses those who have not answered, and is sent once confirmed', async ({
  page,
}) => {
  const answered = await create(page, 'User', { first_name: 'Anna', last_name: 'Harsvarat' })
  const silent = await create(page, 'User', { first_name: 'Bertil', last_name: 'Tyst' })
  const event = await create(page, 'App\\Models\\Event', {
    name: 'Serie 2',
    date: '2027-01-16',
    location: 'Friskis Majorna',
    show_status: 'default',
  })
  await create(page, 'EventRegistration', { event_id: event.id, user_id: answered.id })
  await login(page, { role: 'admin' })

  await page.goto(`/admin/events/${event.id}`)
  await page.getByRole('link', { name: 'Skicka mail till medlemmar' }).click()

  await expect(page.getByPlaceholder('Mailets titel')).toHaveValue('Funktionärsanmälan: Serie 2')
  await expect(page.locator('trix-editor')).toContainText('lördag 16 januari 2027')
  await expect(page.locator('trix-editor')).toContainText('Friskis Majorna')

  await page.getByRole('button', { name: 'Skicka som mail' }).click()
  await expect(page.getByLabel('Bertil Tyst')).toBeChecked()
  await expect(page.getByLabel('Anna Harsvarat')).not.toBeChecked()
  await expect(page.getByLabel('Anna Harsvarat')).toHaveAccessibleName(/Har svarat/)

  // Nothing is sent until the admin has confirmed it.
  const sent = []
  await page.route('**/email/send', (route) => {
    sent.push(route.request().postDataJSON())
    return route.fulfill({ json: { count: 1, failed: [], message: '1 mail skickade.' } })
  })
  await page.getByRole('button', { name: 'Avmarkera alla' }).click()
  await page.getByLabel('Bertil Tyst').check()
  const send = page.getByRole('button', { name: 'Skicka till 1 mottagare' })

  page.once('dialog', (dialog) => dialog.dismiss())
  await send.click()
  await expect(send).toBeEnabled()
  expect(sent).toEqual([])

  page.once('dialog', (dialog) => {
    expect(dialog.message()).toBe('Vill du skicka mailet till 1 mottagare?')
    return dialog.accept()
  })
  await send.click()
  await expect(page.getByText('1 mail skickade.')).toBeVisible()
  expect(sent).toEqual([
    { title: 'Funktionärsanmälan: Serie 2', body: expect.stringContaining('Friskis Majorna'), user_ids: [silent.id] },
  ])
})

test('those who do not get notifications can be chosen for an email about a competition', async ({ page }) => {
  await login(page, { role: 'admin' })
  const recipient = (id, name, values) => ({
    id,
    name,
    email: `${id}@example.com`,
    sent_at: null,
    answered: false,
    ...values,
  })
  await page.route('**/email/recipients', (route) =>
    route.fulfill({
      json: {
        recipients: [
          recipient(1, 'Anna Notis', { gets_notifications: true }),
          recipient(2, 'Bertil Utan', { gets_notifications: false }),
          recipient(3, 'Cecilia Svarat', { gets_notifications: false, answered: true }),
        ],
      },
    }),
  )
  const competition = await create(page, 'Competition', { name: 'Serie 1', date: '2027-02-06' })

  await page.goto(`/admin/competitions/${competition.id}/email`)
  await page.getByRole('button', { name: 'Skicka som mail' }).click()
  await expect(page.getByLabel('Anna Notis')).toBeChecked()
  await expect(page.getByLabel('Anna Notis')).toHaveAccessibleName(/Får notiser/)
  await page.getByRole('button', { name: 'eller får notiser' }).click()

  await expect(page.getByLabel('Anna Notis')).not.toBeChecked()
  await expect(page.getByLabel('Bertil Utan')).toBeChecked()
  await expect(page.getByLabel('Cecilia Svarat')).not.toBeChecked()
})
