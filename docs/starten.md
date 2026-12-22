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
| `php artisan db:seed`      | Zet het menu, de foto's, de demo-accounts, de openingstijden (elke dag 16:00 tot 22:00), de ingrediënten met voorraad en de recepten in de database. Wat de eigenaar al heeft ingesteld, blijft staan. |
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

## Feestdagen ophalen

De feestdagen van dit en volgend jaar worden opgehaald bij Nager.Date. Dat gebeurt vanzelf als de eigenaar het scherm **Openingstijden** opent en ze ontbreken. Je kunt het ook zelf doen:

```sh
php artisan feestdagen:ophalen
```

Op een echte server staat dit elke nacht om 03:00 in de scheduler. Lokaal kun je de scheduler laten lopen met:

```sh
php artisan schedule:work
```

Opnieuw ophalen verandert nooit de keuze open of dicht van de eigenaar.

## Streepjescodes testen

Log in als eigenaar, klik op **Voorraad** en dan op **+ Nieuw ingrediënt**. Typ een van deze nummers en klik op **Zoek**:

| Streepjescode   | Wat je ziet                                                              |
|-----------------|--------------------------------------------------------------------------|
| 8715700110622   | Gevonden: Heinz ketchup. De naam staat al in het formulier.              |
| 8710605022018   | "Dit product kennen we niet. Typ de naam zelf."                          |
| 1234567890123   | "Deze streepjescode klopt niet." Het controlecijfer klopt niet.          |

Let op: de code **8710605022017** werkt niet als voorbeeld van een onbekend product. Het laatste cijfer klopt niet (het moet een 8 zijn), dus de site zegt al "klopt niet" voordat Open Food Facts iets wordt gevraagd. Gebruik daarom **8710605022018**.

**Scannen met de camera** werkt alleen in een browser die zelf streepjescodes kan lezen, zoals Chrome op Android. Bij andere browsers zie je de scanknop niet. De camera werkt alleen op `http://localhost` of op een site met `https`.

Open Food Facts wil weten welke app iets vraagt. Zet daarom je eigen naam en contactadres in `.env`:

```
OPENFOODFACTS_USER_AGENT="BakkiePasta/1.0 (jouw@email.nl)"
```

Zonder deze regel gebruikt de site `BakkiePasta/1.0 (stageproject)`.

## Voorraad testen

- **Uitverkocht:** zet bij Voorraad de spekjes op weinig, of maak een nieuw ingrediënt met voorraad 0 en zet het in een recept. Op het menu staat het gerecht dan op **Uitverkocht**.
- **Alleen een ingrediënt weg:** in Pasta Carbonara staat bij de room "Alleen dit ingrediënt eruit". Is de room op, dan staat er "Pasta Carbonara, Room uitverkocht" en kun je toch bestellen. De keuken ziet "zonder Room".
- **Voorraad eraf:** bestel iets, klik de bestelling door tot **Bezorgd** en kijk dan bij Voorraad. Pas bij bezorgd gaat de voorraad eraf.

## Testen buiten de openingstijden

Bestellen kan alleen als de zaak open is. Standaard is dat elke dag van 16:00 tot 22:00. Wil je op een ander moment testen?

1. Log in als eigenaar (`eigenaar@restaurant.test` / `demo-eigenaar`).
2. Klik op **Openingstijden**.
3. Kies bij **Eén dag anders** de datum van vandaag, vul 00:00 tot 23:59 in en geef een reden, bijvoorbeeld "Testen".
4. Klik op **Dag toevoegen**. De zaak is nu de hele dag open.
5. Klaar met testen? Klik bij die dag op **Weghalen**.

Let op: is vandaag een feestdag zonder keuze, dan was de zaak dicht. Met "Eén dag anders" is hij dan toch open, want die gaat voor een feestdag.

De automatische tests (`php artisan test`) hebben dit niet nodig: die zetten de tijd zelf vast op woensdag 16 december 2026, 18:00.

## Bestellen testen: vier adressen

Zorg dat de zaak open is (zie hierboven). Log in als klant, leg iets in de winkelmand en klik op **Afrekenen**. Probeer dan deze adressen:

| Postcode | Huisnummer | Wat je ziet                                                    |
|----------|------------|----------------------------------------------------------------|
| 1071DJ   | 6          | Museumplein 6, ongeveer 2,4 km fietsen: bezorgkosten € 2,50    |
| 1078GZ   | 24         | Europaplein 24, ongeveer 3,9 km fietsen: bezorgkosten € 3,50   |
| 1101AX   | 1          | Johan Cruijff Boulevard 1, ongeveer 8,8 km: "Wij bezorgen hier niet" |
| 9999ZZ   | 1          | "We kunnen dit adres niet vinden."                             |

Voor deze adressen heb je internet nodig: de site vraagt ze op bij PDOK en OSRM. De automatische tests (`php artisan test`) gebruiken nep-antwoorden en werken ook zonder internet.

Daarna kun je de bestelling volgen. Log in een ander venster (bijvoorbeeld een privévenster) in als keuken en daarna als bezorger, en klik de bestelling door tot "Bezorgd".

## Adres zoeken werkt niet? De CA-bundel instellen (Windows)

Zie je bij elk adres "Het opzoeken van je adres lukt nu even niet"? Kijk dan in `storage/logs/laravel.log`. Staat daar `PDOK: geen verbinding of timeout` of `OSRM: geen verbinding of timeout`, terwijl je wel internet hebt? Dan kan PHP waarschijnlijk het SSL-certificaat van PDOK of OSRM niet controleren (cURL-fout 60). PHP heeft dan geen lijst met vertrouwde certificaten, een **CA-bundel**.

Zet de controle van het certificaat nooit uit. Wijs PHP in plaats daarvan naar een CA-bundel:

1. Zoek een CA-bundel op je computer. Heb je Git voor Windows, dan staat er al een:
   `C:\Program Files\Git\mingw64\etc\ssl\certs\ca-bundle.crt`
   Heb je geen Git? Download dan `cacert.pem` van <https://curl.se/docs/caextract.html> en zet het bijvoorbeeld in `C:\php\cacert.pem`.
2. Zoek welk `php.ini`-bestand PHP gebruikt:

   ```sh
   php --ini
   ```

   Kijk bij "Loaded Configuration File". Bij Herd Lite is dat bijvoorbeeld `C:\Users\<jouw naam>\.config\herd-lite\bin\php.ini`.
3. Open dat bestand en zet onderaan deze twee regels, met het pad van stap 1:

   ```ini
   curl.cainfo="C:\Program Files\Git\mingw64\etc\ssl\certs\ca-bundle.crt"
   openssl.cafile="C:\Program Files\Git\mingw64\etc\ssl\certs\ca-bundle.crt"
   ```

4. Stop `composer run dev` met `Ctrl + C` en start het opnieuw.
5. Controleer het. Hier moet een pad staan, niet leeg:

   ```sh
   php -r "echo ini_get('curl.cainfo');"
   ```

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
