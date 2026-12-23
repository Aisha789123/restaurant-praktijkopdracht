# Datamodel

Dit zijn de tabellen van Bakkie Pasta na stap 5.

```mermaid
erDiagram
    CATEGORIES ||--o{ DISHES : "heeft"
    USERS |o--o{ ORDERS : "bestelt (user_id)"
    USERS |o--o{ ORDERS : "kookt (cook_id)"
    USERS |o--o{ ORDERS : "zet op klaar (ready_by_id)"
    USERS |o--o{ ORDERS : "bezorgt (courier_id)"
    ORDERS ||--|{ ORDER_ITEMS : "bevat"
    DISHES |o--o{ ORDER_ITEMS : "kopie van"
    DISHES ||--o{ DISH_INGREDIENT : "recept"
    INGREDIENTS ||--o{ DISH_INGREDIENT : "zit in"
    USERS |o--o{ ORDERS : "annuleert (cancelled_by_id)"
    USERS ||--o{ AVAILABILITIES : "kan of kan niet"
    USERS ||--o{ FIXED_DAYS_OFF : "vaste nooit-dag"
    USERS ||--o{ SHIFTS : "werkt (dienst)"

    USERS {
        bigint id PK
        string name
        string email UK "uniek"
        string password "gehasht"
        string role "klant, eigenaar, keuken of bezorger"
        timestamp email_verified_at "mag leeg zijn"
        timestamps created_at_updated_at
    }

    CATEGORIES {
        bigint id PK
        string name UK "uniek, bv. Pasta"
        timestamps created_at_updated_at
    }

    DISHES {
        bigint id PK
        bigint category_id FK "verwijst naar categories.id"
        string name "uniek binnen de groep"
        integer price_cents "prijs in centen, 1250 = 12,50 euro"
        string image "mag leeg zijn"
        boolean is_available "standaard true"
        timestamps created_at_updated_at
    }

    ORDERS {
        bigint id PK
        bigint user_id FK "klant, mag leeg worden"
        string customer_name "kopie van de naam"
        string status "ontvangen, in_de_keuken, klaar, onderweg, bezorgd"
        string postcode "bv. 1071DJ"
        integer huisnummer
        string toevoeging "mag leeg zijn"
        string address "volledig adres van PDOK"
        integer distance_meters "fietsafstand in meters"
        integer subtotal_cents
        integer delivery_fee_cents
        integer total_cents
        bigint cook_id FK "wie begon met koken"
        bigint ready_by_id FK "wie zette hem op klaar"
        bigint courier_id FK "wie bezorgde"
        string checkout_token UK "uniek per afrekenpagina"
        timestamp kitchen_started_at
        timestamp ready_at
        timestamp picked_up_at
        timestamp delivered_at
        timestamp stock_deducted_at "wanneer de voorraad eraf ging"
        timestamp cancelled_at "wanneer geannuleerd"
        bigint cancelled_by_id FK "wie annuleerde"
        timestamps created_at_updated_at "created_at = besteltijd"
    }

    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint dish_id FK "mag leeg worden"
        string dish_name "kopie van de naam"
        integer price_cents "kopie van de prijs"
        integer quantity "aantal"
        json ingredients "kopie van het recept, met wat ontbrak"
        timestamps created_at_updated_at
    }

    INGREDIENTS {
        bigint id PK
        string name
        string barcode UK "streepjescode, mag leeg"
        string unit "stuks, gram of ml"
        integer stock "voorraad, nooit onder 0"
        integer low_stock_threshold "bijna op bij"
        timestamps created_at_updated_at
    }

    DISH_INGREDIENT {
        bigint id PK
        bigint dish_id FK
        bigint ingredient_id FK
        integer quantity "per portie"
        string when_out "gerecht of ingredient, standaard gerecht"
        timestamps created_at_updated_at
    }

    OPENING_HOURS {
        bigint id PK
        integer weekday UK "1 = maandag ... 7 = zondag"
        string opens_at "bv. 16:00, leeg = dicht"
        string closes_at "bv. 22:00 of 01:00, leeg = dicht"
        timestamps created_at_updated_at
    }

    SPECIAL_DAYS {
        bigint id PK
        string date UK "bv. 2026-12-24"
        string opens_at "leeg = dicht"
        string closes_at "leeg = dicht"
        string reason "verplicht"
        timestamps created_at_updated_at
    }

    HOLIDAYS {
        bigint id PK
        string date UK "bv. 2026-12-25"
        string name "bv. Eerste Kerstdag"
        boolean is_open "true = open, false = dicht, leeg = niet gekozen"
        timestamps created_at_updated_at
    }

    AVAILABILITIES {
        bigint id PK
        bigint user_id FK "medewerker"
        string date "bv. 2026-12-24"
        boolean available "true = kan, false = kan niet"
        timestamps created_at_updated_at
    }

    FIXED_DAYS_OFF {
        bigint id PK
        bigint user_id FK "medewerker"
        integer weekday "1 = maandag ... 7 = zondag"
        string reason "verplicht, minstens 5 tekens"
        timestamps created_at_updated_at
    }

    SHIFTS {
        bigint id PK
        bigint user_id FK "medewerker"
        string date "bv. 2026-12-24"
        timestamps created_at_updated_at
    }

    ROSTER_WEEKS {
        bigint id PK
        string week_start UK "maandag van de week"
        timestamp published_at "leeg = concept"
        timestamps created_at_updated_at
    }

    ROSTER_DAYS {
        bigint id PK
        string date UK "bv. 2026-12-24"
        integer couriers_needed "met de hand, leeg = berekening"
        integer cooks_needed "met de hand, leeg = berekening"
        timestamps created_at_updated_at
    }
```

## Uitleg in gewone taal

### Categories (groepen)
Een groep is een kopje op het menu, zoals Pasta, Stokbrood, Desserts of Drinken. Elke groepsnaam bestaat maar één keer.

### Dishes (gerechten)
Een gerecht is iets wat je kunt bestellen, zoals Pasta Carbonara.

- **Eén groep heeft veel gerechten, en elk gerecht hoort bij precies één groep.** Daarom heeft elk gerecht een `category_id`: daarin staat het nummer van de groep. In het diagram zie je dat aan de lijn tussen de twee tabellen (één aan de ene kant, nul of meer aan de andere kant). In Laravel heet dat `hasMany` (in het model Category) en `belongsTo` (in het model Dish).
- Wordt een groep verwijderd, dan worden de gerechten van die groep ook verwijderd.
- Binnen één groep mag een naam maar één keer voorkomen. In een andere groep mag dezelfde naam wel.
- **De prijs staat in centen** (`price_cents`). € 12,50 wordt opgeslagen als 1250. Met hele getallen krijg je geen afrondfouten, die je met kommagetallen wel kunt krijgen.
- **`image`** is de foto. Begint het met `images/`, dan is het een vaste foto uit `public/images/gerechten`. Anders is het een foto die de eigenaar heeft geüpload. Is het leeg, dan toont het menu een placeholder.
- **`is_available`** zegt of het gerecht op het menu staat. De eigenaar kan het met één knop aan- of uitzetten. Uitgezette gerechten zie je niet op het menu, maar ze blijven wel bewaard.

### Users (gebruikers)
Iedereen die kan inloggen staat in deze tabel. De kolom `role` bepaalt wat iemand mag:

| Rol        | Wat kan deze persoon?                                      |
|------------|------------------------------------------------------------|
| `klant`    | Het menu bekijken en bestellen. Iedereen die zich registreert is klant. |
| `eigenaar` | Gerechten beheren en accounts voor medewerkers maken.      |
| `keuken`   | Bestellingen koken en op klaar zetten.                     |
| `bezorger` | Bestellingen meenemen en op bezorgd zetten.                |

### Orders (bestellingen)
Eén rij per bestelling.

- **Eén klant heeft veel bestellingen, en een bestelling hoort bij één klant** (`user_id`). Verwijdert een klant zijn account, dan wordt `user_id` leeg, maar de bestelling blijft bestaan. Daarom staat de naam ook als kopie in `customer_name`.
- **Wie deed wat.** Een bestelling verwijst ook drie keer naar een medewerker: wie begon met koken (`cook_id`), wie hem op klaar zette (`ready_by_id`) en wie hem bezorgde (`courier_id`). Bij elke stap staat ook de tijd. `created_at` is de besteltijd. Dit gebruikt het rooster van stap 5.
- **De status** gaat altijd in deze volgorde, één stap tegelijk:

  | Status         | Wie zet hem zo?                | Tijd                  |
  |----------------|--------------------------------|-----------------------|
  | `ontvangen`    | de klant, door te bestellen    | `created_at`          |
  | `in_de_keuken` | keuken: Begin met koken        | `kitchen_started_at`  |
  | `klaar`        | keuken: Klaar                  | `ready_at`            |
  | `onderweg`     | bezorger: Neem mee             | `picked_up_at`        |
  | `bezorgd`      | dezelfde bezorger: Bezorgd     | `delivered_at`        |

- **Het adres en de bedragen** zijn wat de server heeft gecontroleerd en berekend op het moment van bestellen, allemaal in centen en meters.
- **`checkout_token`** is uniek. Klikt een klant twee keer op Bestellen, dan komt hetzelfde nummer twee keer binnen en wordt er maar één bestelling gemaakt.

### Order_items (gerechten in een bestelling)
Eén rij per gerecht in een bestelling, met het aantal.

- **Eén bestelling heeft één of meer regels.** Wordt een bestelling verwijderd, dan gaan de regels mee.
- **Naam en prijs zijn een kopie** van het moment van bestellen (`dish_name` en `price_cents`). Verandert de eigenaar later de prijs, dan blijft de oude bestelling kloppen.
- **`dish_id`** wijst nog naar het gerecht. Wordt het gerecht verwijderd, dan wordt `dish_id` leeg, maar dankzij de kopie weet je nog wat er besteld is.

### Ingredients (ingrediënten)
Alles wat in de gerechten gaat, met de voorraad in hele getallen: stuks, gram of ml.

- **`stock`** is wat er in de keuken staat. Dit getal gaat nooit onder 0.
- **`low_stock_threshold`** is de grens voor "bijna op". Is `stock` gelijk aan of lager dan deze grens, dan kleurt het ingrediënt geel op de pagina Voorraad. Bij 0 is het rood.
- **`barcode`** is de streepjescode. Die mag leeg zijn, maar elke code mag maar één keer voorkomen.

### Dish_ingredient (het recept)
Dit is een **koppeltabel** tussen gerechten en ingrediënten. Een gerecht heeft veel ingrediënten, en een ingrediënt zit in veel gerechten. In Laravel heet dat `belongsToMany`.

- **`quantity`** is hoeveel er per portie in gaat, in de eenheid van het ingrediënt.
- **`when_out`** zegt wat er gebeurt als er minder is dan één portie:
  - `gerecht` (standaard): het hele gerecht is uitverkocht.
  - `ingredient`: alleen dit ingrediënt gaat eruit, en de klant kan het gerecht toch bestellen.
- Elk ingrediënt komt maar één keer voor per gerecht.

### Voorraad en bestellingen
- **Wat is er vrij?** De voorraad gaat er pas af als een bestelling bezorgd is. Daarom rekent de klasse `Stock` zo: beschikbaar = `stock` min wat de open bestellingen nog nodig hebben. Open bestellingen zijn ontvangen, in de keuken, klaar en onderweg.
- **`order_items.ingredients`** is een kopie van het recept op het moment van bestellen. Daarin staat per ingrediënt het id, de naam, de hoeveelheid per portie en `missing` (ontbrak het?). Bij bezorgen gaat alles eraf wat niet ontbrak, keer het aantal.
- **`orders.stock_deducted_at`** zorgt dat de voorraad er maar één keer af gaat.
- **De status `geannuleerd`** staat buiten de vaste volgorde. Alleen een open bestelling kan geannuleerd worden. De voorraad verandert dan niet, en de bestelling telt niet meer mee als "bezet".

### Openingstijden: opening_hours, special_days en holidays
Deze drie tabellen hebben geen relatie met de andere tabellen. Ze staan los, en alleen de klasse `OpeningHours` leest ze. Die kijkt per datum in deze volgorde:

1. **special_days (Eén dag anders):** staat de datum hierin, dan gelden die tijden, of dicht. De reden is verplicht en de klant ziet hem.
2. **holidays (feestdagen):** staat de datum hierin, dan telt de keuze van de eigenaar. `is_open = true` betekent open met de gewone tijden van die weekdag. `false` of leeg betekent dicht.
3. **opening_hours (gewone tijden):** de tijden van die weekdag. Geen rij of lege tijden betekent dicht.

Nog een paar regels:

- **Tijden staan als tekst**, zoals `16:00`, en datums als `2026-12-24`. Daarmee rekent de klasse altijd in Nederlandse tijd.
- **Is `closes_at` vroeger dan `opens_at`**, bijvoorbeeld 16:00 tot 01:00, dan sluit de zaak de volgende nacht.
- **Elke datum en elke weekdag komt maar één keer voor** (`UK` in het diagram).
- **Feestdagen worden opgehaald bij Nager.Date.** Bij opnieuw ophalen wordt alleen `name` bijgewerkt. `is_open` is de keuze van de eigenaar en blijft altijd staan.

### Het rooster: availabilities, fixed_days_off, shifts, roster_weeks en roster_days
Deze tabellen horen bij stap 5. Alleen de klasse `Roster` rekent ermee.

- **availabilities (beschikbaarheid):** per medewerker per dag één regel met `available`: kan (true) of kan niet (false). Staat er geen regel, dan telt dat als "kan niet". Elke combinatie van medewerker en datum komt maar één keer voor.
- **fixed_days_off (vaste nooit-dagen):** een medewerker kan op een weekdag nooit, bijvoorbeeld elke zondag (`weekday` = 7). De reden is verplicht. Elke weekdag komt per medewerker maar één keer voor. Een nooit-dag wint altijd van "kan".
- **shifts (diensten):** medewerker X werkt op datum Y. Of het een bezorger of kok is, volgt uit `users.role`. Iemand staat maar één keer per dag op het rooster.
- **roster_weeks (weken):** per week (de maandag) of het rooster is vastgesteld. Is `published_at` leeg of staat de week er niet in, dan is het een concept en zien de medewerkers niets.
- **roster_days (aantal per dag):** alleen als de eigenaar het aantal nodig met de hand heeft aangepast. Een leeg vak betekent: gebruik de berekening. Op een dichte dag is er altijd 0 nodig, wat hier ook staat.
- **Wordt een medewerker verwijderd**, dan gaan zijn beschikbaarheid, nooit-dagen en diensten mee.

Voor de berekening en het voorstel gebruikt het rooster ook de tabel orders: het aantal bezorgde bestellingen per dag (`status` en `created_at`), en de tijden per medewerker (`courier_id` met `picked_up_at` en `delivered_at`, `cook_id` met `kitchen_started_at` en `ready_at`).

De tabellen van Laravel zelf (zoals `sessions`, `cache`, `jobs` en `password_reset_tokens`) staan niet in het diagram, omdat ze niet over het restaurant gaan.
