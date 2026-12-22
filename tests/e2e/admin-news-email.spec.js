import { expect } from '@playwright/test'
import { test, login, create } from './helpers.ts'

const recipient = (id, name, sentAt = null) => ({ id, name, email: `${id}@example.com`, sent_at: sentAt })

// Opens the page with a mocked list of recipients. No emails are sent, since the tests also mock the sending.
const openRecipients = async (page, recipients) => {
  await login(page, { role: 'admin' })
  const item = await create(page, 'NewsItem', { title: 'Julfest', body: 'Välkommen!' })

  await page.route('**/admin/news/email/*/recipients', (route) => {
    return route.fulfill({ json: { recipients, sent_count: recipients.filter((r) => r.sent_at).length } })
  })
  page.on('dialog', (dialog) => dialog.accept())

  await page.goto(`/admin/news/email/${item.id}`)
  await page.getByRole('button', { name: 'Skicka som mail' }).click()
  await expect(page.getByLabel('Anna Andersson')).toBeChecked()
}

test('a news email that fails for some members can be sent to them again', async ({ page }) => {
  const recipients = [
    recipient(1, 'Anna Andersson'),
    recipient(2, 'Bertil Bengtsson'),
    recipient(3, 'Cecilia Carlsson'),
  ]
  const responses = [
    { count: 1, failed: [{ id: 2, name: 'Bertil Bengtsson' }], message: '1 mail skickade, 1 misslyckades.' },
    { count: 1, failed: [], message: '1 mail skickade.' },
  ]
  const sentTo = []
  await page.route('**/admin/news/email/*/send', (route) => {
    const ids = route.request().postDataJSON().user_ids
    const response = responses[sentTo.length]
    const failedIds = response.failed.map((r) => r.id)
    recipients
      .filter((r) => ids.includes(r.id) && !failedIds.includes(r.id))
      .forEach((r) => (r.sent_at = '2026-12-01T12:00:00+00:00'))
    sentTo.push(ids)

    return route.fulfill({ json: response })
  })

  await openRecipients(page, recipients)
  await page.getByLabel('Cecilia Carlsson').uncheck()
  await page.getByRole('button', { name: 'Skicka till 2 mottagare' }).click()

  await expect(page.getByText('1 mail skickade, 1 misslyckades.')).toBeVisible()
  await expect(page.getByText('Bertil Bengtsson', { exact: true })).toHaveCount(2)
  await expect(page.getByLabel('Anna Andersson')).not.toBeChecked()
  await expect(page.getByLabel('Bertil Bengtsson')).toBeChecked()
  await expect(page.getByLabel('Cecilia Carlsson')).not.toBeChecked()

  await page.getByRole('button', { name: 'Skicka till 1 mottagare' }).click()

  await expect(page.getByText('1 mail skickade.')).toBeVisible()
  await expect(page.getByText('misslyckades')).toHaveCount(0)
  await expect(page.getByRole('button', { name: 'Skicka till 0 mottagare' })).toBeDisabled()
  expect(sentTo).toEqual([[1, 2], [2]])
})

test('a news email that is cut off shows who has got it and selects the rest', async ({ page }) => {
  const recipients = [
    recipient(1, 'Anna Andersson'),
    recipient(2, 'Bertil Bengtsson'),
    recipient(3, 'Cecilia Carlsson'),
    recipient(4, 'David Danielsson', '2026-11-01T12:00:00+00:00'),
  ]
  await page.route('**/admin/news/email/*/send', (route) => {
    recipients[0].sent_at = '2026-12-01T12:00:00+00:00'

    return route.fulfill({ status: 504, body: 'Gateway Timeout' })
  })

  await openRecipients(page, recipients)
  await page.getByLabel('Cecilia Carlsson').uncheck()
  // Got an earlier version of the email, and is chosen to get this one too
  await page.getByLabel('David Danielsson').check()
  await page.getByRole('button', { name: 'Skicka till 3 mottagare' }).click()

  await expect(page.getByText('Utskicket avbröts.')).toBeVisible()
  await expect(page.getByLabel('Anna Andersson')).not.toBeChecked()
  await expect(page.getByLabel('Anna Andersson')).toHaveAccessibleName(/Skickat 2026-12-01/)
  await expect(page.getByLabel('Bertil Bengtsson')).toBeChecked()
  await expect(page.getByLabel('Cecilia Carlsson')).not.toBeChecked()
  await expect(page.getByLabel('David Danielsson')).toBeChecked()

  // The sending went on in the background
  recipients[1].sent_at = '2026-12-01T12:01:00+00:00'
  await page.getByRole('button', { name: 'Uppdatera lista' }).click()

  await expect(page.getByLabel('Bertil Bengtsson')).not.toBeChecked()
  await expect(page.getByRole('button', { name: 'Skicka till 1 mottagare' })).toBeEnabled()
})

test('the list of recipients is hidden when it could not be updated after a failed news email', async ({ page }) => {
  await openRecipients(page, [recipient(1, 'Anna Andersson')])

  await page.route('**/admin/news/email/*/send', (route) => route.abort())
  await page.route('**/admin/news/email/*/recipients', (route) => route.abort())
  await page.getByRole('button', { name: 'Skicka till 1 mottagare' }).click()

  await expect(page.getByText('Utskicket avbröts.')).toBeVisible()
  await expect(page.getByText('Mottagarna kunde inte hämtas.')).toBeVisible()
  await expect(page.getByRole('button', { name: /Skicka till/ })).toHaveCount(0)
})
