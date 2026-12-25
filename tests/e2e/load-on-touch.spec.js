import { randomUUID } from 'node:crypto'
import { devices, expect } from '@playwright/test'
import { test, login, create, php } from './helpers.ts'

const { viewport, userAgent, deviceScaleFactor, isMobile, hasTouch } = devices['Pixel 7']
test.use({ viewport, userAgent, deviceScaleFactor, isMobile, hasTouch })

/** A finger on the middle of the element. With scroll, it moves the page before it is lifted. */
async function touch(page, element, { scroll = false } = {}) {
  // Not under the navbar
  await element.evaluate((node) => node.scrollIntoView({ block: 'center' }))
  const box = await element.boundingBox()
  const point = { x: box.x + box.width / 2, y: box.y + box.height / 2 }
  const client = await page.context().newCDPSession(page)
  const send = (type, touchPoints) => client.send('Input.dispatchTouchEvent', { type, touchPoints })

  await send('touchStart', [point])
  await page.waitForTimeout(150)
  for (let moved = 20; scroll && moved <= 200; moved += 20) {
    await send('touchMove', [{ x: point.x, y: point.y - moved }])
  }
  await send('touchEnd', [])
}

/** Collects how the page is fetched each time: 'early' or 'late'. */
function watchRequests(page, path) {
  const requests = []
  page.on('request', (request) => {
    if (new URL(request.url()).pathname === path) {
      requests.push(request.headers().purpose === 'prefetch' ? 'early' : 'late')
    }
  })

  return requests
}

test('a page is fetched when its link is touched, and is up to date when it is shown', async ({ page }) => {
  await login(page, { email: `touch-${randomUUID()}@example.com` })
  const event = await create(page, '\\App\\Models\\Event', {
    name: 'Före',
    date: '2030-01-01',
    description: 'Text\n'.repeat(40),
  })
  await page.goto('/events')
  const card = page.locator(`a[href="/events/${event.id}"]`)
  const requests = watchRequests(page, `/events/${event.id}`)

  // It is fetched, but the member scrolls. Then it is changed.
  const fetched = page.waitForRequest((request) => request.url().endsWith(`/events/${event.id}`)).catch(() => null)
  await touch(page, card, { scroll: true })
  await Promise.race([fetched, page.waitForTimeout(500)])
  await expect(page).toHaveURL('/events')
  await php(page, `App\\Models\\Event::find(${event.id})->update(['name' => 'Efter'])`)
  requests.length = 0

  await touch(page, card)
  await expect(page).toHaveURL(`/events/${event.id}`)
  await expect(page.getByRole('heading', { name: 'Efter' }).first()).toBeVisible()
  expect(requests).toEqual(['early'])
})

test('a notification is read when its page is shown, and not when its link is touched', async ({ page }) => {
  const member = await login(page, { email: `touch-${randomUUID()}@example.com` })
  const event = await create(page, '\\App\\Models\\Event', {
    name: 'Serie',
    date: '2030-01-01',
    description: 'Text\n'.repeat(40),
  })
  await php(
    page,
    `App\\Services\\PushNotifications::send(App\\Models\\User::find(${member.id}), new App\\Notifications\\PushMessage('Ny', 'Text', '/events/${event.id}'))`,
  )
  const unread = () => php(page, `App\\Models\\User::find(${member.id})->unreadNotifications()->count()`)
  await page.goto('/events')
  const card = page.locator(`a[href="/events/${event.id}"]`)

  const requests = watchRequests(page, `/events/${event.id}`)

  await touch(page, card, { scroll: true })
  await page.waitForTimeout(500)
  expect((await unread()).result).toBe(1)

  await touch(page, card)
  await expect(page).toHaveURL(`/events/${event.id}`)
  await expect(page.getByRole('link', { name: 'Notiser', exact: true })).toBeVisible()
  expect(requests.at(-1)).toBe('early')
  expect((await unread()).result).toBe(0)
})

test('pages are fetched early to and from the landing page too', async ({ page }) => {
  // Chromium doesn't fetch pages early when the requests are intercepted.
  await page.unroute('**/*')
  const loadedEarly = () =>
    page.evaluate(() => performance.getEntriesByType('navigation')[0].deliveryType === 'navigational-prefetch')

  await page.goto('/')
  await page.getByRole('button', { name: 'Meny' }).click()
  // It rolls down first.
  await page.locator('#menu').evaluate((menu) => Promise.all(menu.getAnimations().map(({ finished }) => finished)))
  await touch(page, page.locator('#menu a[href="/klubbrekord"]'))
  await page.waitForURL('/klubbrekord')
  expect(await loadedEarly()).toBe(true)
  await expect(page.getByRole('heading', { name: 'Klubbrekord' }).first()).toBeVisible()
  // A touch does nothing while the page fades in.
  await page.waitForTimeout(500)

  await touch(page, page.locator('nav a[href="/"]').first())
  await page.waitForURL('/')
  expect(await loadedEarly()).toBe(true)
})
