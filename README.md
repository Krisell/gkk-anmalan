# GKK Anmälningssidor

<img src="https://user-images.githubusercontent.com/25909128/118098777-9b9b0a80-b3d4-11eb-8e96-8e4484b41c25.png" width="100">

Detta projekt hanterar både hemida och den interna "anmälningssidan" för Göteborg Kraftsportklubb (GKK). Projektet startades 2020 för att förenkla hanteringen vid anmälan till tävlingar (från medlem till styrelse) men har med tiden utökas till att idag omfatta både publik hemsida och medlemssidor med följande funktioner:

- Tävlingsanmälan
- Funktionärsanmälan
- Nyheter
- Epost-utskick
- Dokumenthantering (ex. protokoll eller länkar som publiceras för medlemmarna, eller interna dokument för styrelsen)
- Klubbrekord
- Medlemshantering med register, avtal, bokföring av funkionärshjälp mm
- Grafik (overlay) för livesändningar av tävlingar i OBS, se [resources/js/live/README.md](resources/js/live/README.md)

Systemet uppdateras löpande med nya funktioner efter behov.

## Teknisk översikt

Applikationen är helt webbaserad och bygger på ramverken Vue.js och Laravel (PHP). Data sparas i en Postgres-databas på Laravel Cloud.

[Inertia](https://inertiajs.com) kopplar ihop dem. En controller svarar med `Inertia::render('Member/Events', [...])`, och
då visas `resources/js/pages/Member/Events.vue` med det som skickades med som props. Länkar inom sidan (`<Link>`) hämtar
bara nästa sidas data, utan att ladda om hela sidan. Ett formulär skickas med `router.post()` eller `useForm()`, och
servern svarar med en redirect.

- `app/Http/Middleware/HandleInertiaRequests.php`: det som alla sidor får, och versionen av frontenden. Efter en deploy
  med ändrad frontend laddar öppna flikar om vid nästa navigering och får då den nya versionen.
- `app/Support/PageHead.php`: sidans titel och meta-taggar, som skrivs av servern så att sökmotorer och länkförhandsvisningar ser dem.
- `resources/js/layouts/`: ramen runt sidorna, som `layoutFor.js` väljer utifrån sidans namn.
- Startsidan (`resources/views/landing.blade.php`) är en Blade-vy, så att sökmotorer ser texten utan JavaScript. Den har en
  egen kopia av sidhuvud och sidfot, så ändra även där när de ändras. Menyns länkar är gemensamma.
- E-post, utskrifter, protokollsidorna och livesändningens sidor är fortfarande vanliga Blade-vyer.

## Uppdatera live-versionen

Sajten körs på Laravel Cloud, som bygger och deployar automatiskt vid push till `master`. Mer om upplägget (domäner, DNS, scale to
zero) finns i [docs/hosting.md](docs/hosting.md).

## Utveckla lokalt

Se till att PHP och composer finns installerat på din enhet (eller ex. i din docker-kontainer).

Följande kommandon kan sedan användas för att sätta upp en utvecklingsmiljö:

- `git clone https://github.com/Krisell/gkk-anmalan.git`
- `cp .env.example .env` för att skapa en lokal .env-fil (lagrar hemlig data såsom API-nycklar och app-nyckel utanför ordinarie kodhantering)
- `composer install` för att installera beroenden baserat på `composer.lock`
- `php artisan key:generate` för att skapa en unik app-nyckel
- `php artisan serve` för att starta en lokal server

Om du vill göra ändringar i frontend krävs att `Node.js` är installerat, att du installerar beroenden med `npm install` samt att du bygger för utveckling (`npm run dev`) eller för produktion (`npm run build`).

E2e-testerna i `tests/e2e` (Playwright) startar en egen server med Laravel Octane och FrankenPHP, och en egen databas. Inför första körningen behövs:

- `php artisan octane:install --server=frankenphp`, som hämtar FrankenPHP och lägger till `OCTANE_SERVER=frankenphp` i `.env`
- `npx playwright install chromium`, som hämtar webbläsaren
- en RSA-nyckel i `FIREBASE_PRIVATE_KEY` i `.env`, för sidorna där man kan ladda upp filer. Har du inte den riktiga räcker det med en påhittad: `echo "FIREBASE_PRIVATE_KEY=\"$(openssl genrsa 2048)\"" >> .env`

Automatiska tester och granskning av kodstil kan köras genom `bin/alltest.sh`, som kör följande kommandon

```bash
composer lint
composer static
composer test
npm run test:unit
npm run test:e2e
```

För varje PR, och vid push till `master`, kör GitHub Actions samma granskningar och tester samt `npx vp check` (formatering, lint och typer i frontend) och produktionsbygget, se [.github/workflows/tests.yml](.github/workflows/tests.yml). Undantaget är e2e-testerna (Playwright), som bara körs lokalt.

## Konton

Registreringen är öppen så medlemmar sjävla kan skapa ett konto, men före användning krävs dels att våra medlemsavtal och antidopingavtal godkänns, dels att någon administratör (styrelsemedlem) godkänner det nya kontot. Det senare sker genom att en epostnotis skickas till styrelsen, och medlemmen får ett epost när godkännandet är genomfört. Observera att det i nuläget inte sker någon verifiering av angiven epostadress men det kan vi koppla på om det blir aktuellt, alternativt stänga anmälan och låta nya konton skapas av styrelsen.

## Inloggning via Google

Efter skapat konto kan inloggning ske enkelt via Google-knappen, så att lösenord inte behöver avges. Det krävs dock att ett konto skapas först, och att lösenord då sätts till något. En framtida förbättring är att tillåta även kontoskapande via knappen.

## Bidrag

Idéer och hjälp mottages tacksamt. Du kan antingen skapa en Issue/PR direkt här, eller kontakta mig via epost.
