// Makes the icons of the installed app, and the images that an iPhone shows while it starts: node bin/app-images.mjs
// When there is an iPhone with a new screen size, add it to sizes.json, which app-splash.blade.php also reads.
// When an icon changes, also change ?v= where it is used, since phones and Cloudflare keep the old one for hours.
import fs from 'node:fs'
import { chromium } from '@playwright/test'

const folder = 'public/img/app'
const logo = `data:image/png;base64,${fs.readFileSync('public/img/gkk-logo.png').toString('base64')}`
const browser = await chromium.launch()

// The file has a thin empty margin around the logo.
const logoShare = 0.972

async function draw(file, width, height, logoWidth, scale = 1) {
  const page = await browser.newPage({ viewport: { width, height }, deviceScaleFactor: scale })
  await page.setContent(
    `<body style="margin:0;height:100vh;display:grid;place-items:center;background:#223566"><img src="${logo}" width="${logoWidth / logoShare}"></body>`,
  )
  await page.screenshot({ path: `${folder}/${file}.png` })
  await page.close()
}

await draw('apple-touch-icon', 180, 180, 180 * 0.8)
await draw('icon-192', 192, 192, 192 * 0.8)
await draw('icon-512', 512, 512, 512 * 0.8)
// Android may cut off everything outside a circle that is 80 % as wide.
await draw('icon-maskable-512', 512, 512, 512 * 0.77)

for (const [width, height, scale] of JSON.parse(fs.readFileSync(`${folder}/splash/sizes.json`, 'utf8'))) {
  await draw(`splash/${width}x${height}-${scale}`, width, height, 156, scale)
}

await browser.close()
