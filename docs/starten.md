# Het project starten

## Wat heb je nodig?

- PHP 8.4 of nieuwer
- Composer
- Node.js en npm

## De eerste keer

Voer deze commando's uit in de map van het project:

```sh
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
npm run build
```

Wat doen ze?

| Commando                   | Wat het doet                                                     |
|----------------------------|------------------------------------------------------------------|
| `composer install`         | Haalt de PHP-pakketten op (Laravel, Breeze).                     |
| `npm install`              | Haalt de pakketten voor de opmaak op (Tailwind, Vite).           |
| `cp .env.example .env`     | Maakt je eigen instellingenbestand.                              |
| `php artisan key:generate` | Maakt een geheime sleutel voor de app.                           |
| `php artisan migrate`      | Maakt de tabellen in de database (SQLite). Zegt Laravel dat het databasebestand nog niet bestaat, kies dan "yes". |
| `php artisan db:seed`      | Zet het menu, de foto's en de demo-accounts in de database.      |
| `php artisan storage:link` | Zorgt dat foto's die de eigenaar uploadt op de site te zien zijn.|
| `npm run build`            | Maakt de CSS en JavaScript klaar.                                |

Op Windows in PowerShell gebruik je `copy .env.example .env` in plaats van `cp`.

## Elke keer dat je gaat werken

```sh
composer run dev
```

Dit start in één keer de webserver, Vite (de opmaak wordt meteen bijgewerkt als je iets verandert) en de queue. Open daarna <http://localhost:8000>.

Stoppen doe je met `Ctrl + C`.

## Testen

```sh
php artisan test
```

## Demo-accounts

Deze accounts maakt `php artisan db:seed` aan:

| Rol      | E-mailadres                | Wachtwoord      |
|----------|----------------------------|-----------------|
| Eigenaar | eigenaar@restaurant.test   | demo-eigenaar   |
| Keuken   | keuken@restaurant.test     | demo-keuken     |
| Bezorger | bezorger@restaurant.test   | demo-bezorger   |

Een klantaccount maak je zelf via **Registreren**.

Let op: als je opnieuw seedt, worden de wachtwoorden van deze demo-accounts teruggezet naar de wachtwoorden hierboven. Gebruik deze accounts alleen om te oefenen, niet op een echte website.

## Wachtwoord vergeten? De mail staat in een logbestand

Lokaal verstuurt de app geen echte e-mails. In `.env` staat `MAIL_MAILER=log`. Daardoor schrijft Laravel elke e-mail in het bestand:

```
storage/logs/laravel.log
```

Zo test je "Wachtwoord vergeten":

1. Ga naar Inloggen en klik op **Wachtwoord vergeten?**
2. Vul het e-mailadres in en klik op **Stuur de link**.
3. Open `storage/logs/laravel.log` en scrol naar beneden. Daar staat de mail met een link naar `/reset-password/...`.
4. Kopieer die link naar je browser en kies een nieuw wachtwoord.
