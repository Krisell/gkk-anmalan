import { expect } from '@playwright/test'
import { test, login, create, php } from './helpers.ts'

test('The list of users can be seen', async ({ page }) => {
  const user = await login(page, { role: 'admin' })

  const otherUser = await create(page, 'User', { licence_number: 'SOME-LICENSE-NUMBER-123' })

  await page.goto('/insidan')
  await page
    .locator('div')
    .filter({ hasText: /^Konton$/ })
    .first()
    .click()

  await expect(page.getByText(`${user.first_name} ${user.last_name}`)).toBeVisible()
  await expect(page.getByText(`${otherUser.first_name} ${otherUser.last_name}`)).toBeVisible()
  await expect(page.getByText('SOME-LICENSE-NUMBER-123')).toBeVisible()
})

test('The list of users can be seen when a member has helped at a deleted event', async ({ page }) => {
  await login(page, { role: 'admin' })

  const user = await create(page, 'User')
  const event = await create(page, '\\App\\Models\\Event', { date: '2026-01-01', deleted_at: '2026-02-01' })
  await create(page, 'EventRegistration', { user_id: user.id, event_id: event.id, presence_confirmed: true })

  await page.goto('/admin/accounts')

  await expect(page.getByText(`${user.first_name} ${user.last_name}`)).toBeVisible()
})

test('The admin can mark and unmark payments', async ({ page }) => {
  await login(page, { role: 'admin' })

  const otherUser = await create(page, 'User', { licence_number: '1234567890' })
  await create(page, 'Payment', {
    user_id: otherUser.id,
    type: 'MEMBERSHIP',
    year: new Date().getFullYear(),
  })

  await page.goto('/admin/accounts')

  const name = `${otherUser.first_name} ${otherUser.last_name}`

  await page
    .getByRole('row', { name: name })
    .getByTestId(`membership-${new Date().getFullYear()}`)
    .locator('label div')
    .click()

  await expect(page.getByText(`Medlemsavgiften för ${name} har markerats som betald`)).toBeVisible()

  await page.reload()
  await page
    .getByRole('row', { name: name })
    .getByTestId(`membership-${new Date().getFullYear()}`)
    .locator('label div')
    .click()
  await expect(page.getByText(`Medlemsavgiften för ${name} har markerats som obetald`)).toBeVisible()
})

test('The fees for both years are shown around New Year', async ({ page }) => {
  await page.clock.setFixedTime(new Date('2026-12-28T12:00:00'))
  await login(page, { role: 'admin' })
  const user = await create(page, 'User')
  await create(page, 'Payment', { user_id: user.id, type: 'SSFLICENSE', year: 2026, state: 'PAID' })
  await create(page, 'Payment', { user_id: user.id, type: 'MEMBERSHIP', year: 2026, state: 'PAID' })
  await create(page, 'Payment', { user_id: user.id, type: 'MEMBERSHIP', year: 2027 })

  await page.goto('/admin/accounts')
  for (const header of ['Licens.avg. 2026', 'Licens.avg. 2027', 'Medl.avg. 2026', 'Medl.avg. 2027']) {
    await expect(page.getByRole('columnheader', { name: header })).toBeVisible()
  }

  const row = page.getByTestId(`account-${user.id}`)
  await expect(row.getByTestId('license-2026').locator('input')).toBeChecked()
  await expect(row.getByTestId('membership-2026').locator('input')).toBeChecked()
  await expect(row.getByTestId('membership-2027').locator('input')).not.toBeChecked()

  await row.getByTestId('license-2027').locator('.fa-plus-circle').click()
  await expect(page.getByText(`skapa licensavgift 2027 för ${user.email}`)).toBeVisible()

  const request = page.waitForRequest((request) => request.method() === 'POST')
  await page.getByRole('button', { name: 'Ja, skapa licensavgift' }).click()
  expect((await request).url()).toContain(`/admin/licenses/${user.id}/2027`)

  await expect(row.getByTestId('license-2027').locator('input')).not.toBeChecked()
})

test('Only the fees for the current year are shown when the old year is closed', async ({ page }) => {
  await page.clock.setFixedTime(new Date('2027-03-01T12:00:00'))
  await login(page, { role: 'admin' })

  await page.goto('/admin/accounts')
  await expect(page.getByRole('columnheader', { name: /avg\. \d{4}/ })).toHaveText([
    'Licens.avg. 2027',
    'Medl.avg. 2027',
  ])
})

test('The admin can see when and how a member signed in', async ({ page }) => {
  await login(page, { role: 'admin' })
  const user = await create(page, 'User')
  const other = await create(page, 'User')
  await create(page, 'Login', { user_id: user.id, created_at: '2026-12-01 12:00:00' })
  await create(page, 'Login', { user_id: user.id, method: 'GOOGLE', created_at: '2026-12-02 12:00:00' })

  await page.goto('/admin/accounts')
  await page.getByTestId(`settings-${user.id}`).click()
  await expect(page.getByTestId('logins').getByRole('listitem')).toHaveText([
    /2 dec.* 2026.*Google/,
    /1 dec.* 2026.*Lösenord/,
  ])

  await page.getByRole('button', { name: 'Stäng' }).click()
  await page.getByTestId(`settings-${other.id}`).click()
  await expect(page.getByTestId('logins')).toContainText('Inga sparade')
})

test('The admin can inactivate a member', async ({ page }) => {
  await login(page, { role: 'admin' })
  const user = await create(page, 'User')

  await page.goto('/admin/accounts')

  await page.getByTestId(`settings-${user.id}`).click()

  await page.getByRole('button', { name: 'Inaktivera konto' }).click()
  await page.getByRole('button', { name: 'Inaktivera utan enkät' }).click()
  await page.getByTestId('inactive-accounts-table').getByText(`${user.first_name} ${user.last_name}`).click()
})

test('The admin can inactivate a member with survey email', async ({ page }) => {
  await login(page, { role: 'admin' })
  const user = await create(page, 'User')

  await page.goto('/admin/accounts')

  const requestPromise = page.waitForRequest((request) => {
    return request.url().includes(`/admin/accounts/inactivate/${user.id}`) && request.method() === 'POST'
  })

  await page.getByTestId(`settings-${user.id}`).click()
  await page.getByRole('button', { name: 'Inaktivera konto' }).click()
  await page.getByRole('button', { name: 'Inaktivera och skicka enkät' }).click()

  const request = await requestPromise
  const postData = JSON.parse(request.postData())
  expect(postData).toEqual({ sendSurveyEmail: true })

  await page.getByTestId('inactive-accounts-table').getByText(`${user.first_name} ${user.last_name}`).click()
})

test('The admin can inactivate a member without survey email', async ({ page }) => {
  await login(page, { role: 'admin' })
  const user = await create(page, 'User')

  await page.goto('/admin/accounts')

  const requestPromise = page.waitForRequest(
    (request) => request.url().includes(`/admin/accounts/inactivate/${user.id}`) && request.method() === 'POST',
  )

  await page.getByTestId(`settings-${user.id}`).click()
  await page.getByRole('button', { name: 'Inaktivera konto' }).click()
  await page.getByRole('button', { name: 'Inaktivera utan enkät' }).click()

  const request = await requestPromise
  const postData = JSON.parse(request.postData())
  expect(postData).toEqual({ sendSurveyEmail: false })

  await page.getByTestId('inactive-accounts-table').getByText(`${user.first_name} ${user.last_name}`).click()
})

test('Inactivating an administrator tells that the role is removed', async ({ page }) => {
  await login(page, { role: 'admin' })
  const member = await create(page, 'User')
  const admin = await create(page, 'User', { role: 'admin' })

  await page.goto('/admin/accounts')

  await page.getByTestId(`settings-${member.id}`).click()
  await page.getByRole('button', { name: 'Inaktivera konto' }).click()
  await expect(page.getByRole('button', { name: 'Inaktivera utan enkät' })).toBeVisible()
  await expect(page.getByText('Administratörsrollen tas också bort.')).toHaveCount(0)

  await page.reload()
  await page.getByTestId(`settings-${admin.id}`).click()
  await page.getByRole('button', { name: 'Inaktivera konto' }).click()
  await expect(page.getByText('Administratörsrollen tas också bort.')).toBeVisible()
})

test('The admin can mark and unmark Ren Vinnare education completion', async ({ page }) => {
  await login(page, { role: 'admin' })
  const user = await create(page, 'User')

  await page.goto('/admin/accounts')

  const name = `${user.first_name} ${user.last_name}`

  await page.getByTestId(`settings-${user.id}`).click()
  await page.getByTestId('ren-vinnare-education-toggle').click()
  await expect(page.getByText(`${name} har markerats som genomfört Ren Vinnare-utbildningen`)).toBeVisible()

  await page.getByRole('button', { name: 'Stäng' }).click()

  await expect(page.getByRole('row', { name: name }).locator('div.text-green-600')).toBeVisible()

  await page.getByTestId(`settings-${user.id}`).click()

  await page.getByTestId('ren-vinnare-education-toggle').click()

  await expect(page.getByText(`${name}s Ren Vinnare-markering har tagits bort`)).toBeVisible()

  await page.getByRole('button', { name: 'Stäng' }).click()

  await expect(page.getByRole('row', { name: name }).locator('div.text-green-600')).not.toBeVisible()
})

test('The admin can set and clear background check date', async ({ page }) => {
  await login(page, { role: 'admin' })
  const user = await create(page, 'User')

  await page.goto('/admin/accounts')

  const name = `${user.first_name} ${user.last_name}`

  // Open settings modal and set a date
  await page.getByTestId(`settings-${user.id}`).click()
  await page.getByTestId('background-check-date').fill('2025-06-15')
  await expect(page.getByText(`${name} har registrerats med belastningsregisterutdrag från 2025-06-15`)).toBeVisible()

  await page.getByRole('button', { name: 'Stäng' }).click()

  // Verify the shield icon is visible
  await expect(page.getByRole('row', { name: name }).locator('i.fa-shield')).toBeVisible()

  // Open settings and clear the date
  await page.getByTestId(`settings-${user.id}`).click()
  await page
    .locator('[data-testid="background-check-date"]')
    .evaluate((el) => el.closest('.flex').querySelector('button').click())
  await expect(page.getByText(`${name}s belastningsregisterutdrag har tagits bort`)).toBeVisible()

  await page.getByRole('button', { name: 'Stäng' }).click()

  // Verify the shield icon is no longer visible
  await expect(page.getByRole('row', { name: name }).locator('i.fa-shield')).not.toBeVisible()
})

test('The admin can see who has turned on notifications', async ({ page }) => {
  await login(page, { role: 'admin' })
  const [anna, bertil] = [
    await create(page, 'User', { first_name: 'Anna', last_name: 'Notis' }),
    await create(page, 'User', { first_name: 'Bertil', last_name: 'Utan' }),
  ]
  await php(
    page,
    `App\\Models\\User::find(${anna.id})->updatePushSubscription('https://web.push.apple.com/${anna.id}', 'key', 'token')`,
  )

  await page.goto('/admin/accounts')
  await expect(page.getByTestId(`account-${anna.id}`).getByLabel('Har slagit på notiser')).toBeVisible()
  await expect(page.getByTestId(`account-${bertil.id}`).getByLabel('Har slagit på notiser')).toHaveCount(0)

  await page.getByRole('button', { name: 'Filter' }).click()
  await page.getByText('Endast med notiser').click()
  await expect(page.getByTestId(`account-${anna.id}`)).toBeVisible()
  await expect(page.getByTestId(`account-${bertil.id}`)).toHaveCount(0)
})

test('The filters stay open until the page is scrolled', async ({ page }) => {
  await login(page, { role: 'admin' })
  await create(page, 'User', {}, 10)
  await page.goto('/admin/accounts')
  await page.getByRole('button', { name: 'Filter' }).click()
  const filters = page.getByText('Endast med notiser')

  // A scroll that doesn't move the button, such as one that is reported after the click.
  await page.evaluate(() => document.dispatchEvent(new Event('scroll')))
  await page.waitForTimeout(100)
  await expect(filters).toBeVisible()

  await page.mouse.move(640, 500)
  await page.mouse.wheel(0, 200)
  await expect(filters).toHaveCount(0)
})
