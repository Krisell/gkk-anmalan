// Makes the images that an iPhone shows while the installed app starts, one for each screen size: node bin/app-splash.mjs
// When there is an iPhone with a new size, add it to the list, which resources/views/components/app-splash.blade.php reads.
import fs from 'node:fs'
import { chromium } from '@playwright/test'

const folder = 'public/img/app/splash'
const sizes = JSON.parse(fs.readFileSync(`${folder}/sizes.json`, 'utf8'))
const icon = `data:image/png;base64,${fs.readFileSync('public/img/app/icon-512.png').toString('base64')}`

const browser = await chromium.launch()
for (const [width, height, scale] of sizes) {
  const page = await browser.newPage({ viewport: { width, height }, deviceScaleFactor: scale })
  await page.setContent(
    `<body style="margin:0;height:100vh;display:grid;place-items:center;background:#223566"><img src="${icon}" width="170"></body>`,
  )
  await page.screenshot({ path: `${folder}/${width}x${height}-${scale}.png` })
  await page.close()
}
await browser.close()
