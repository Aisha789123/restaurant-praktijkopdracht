# Datamodel

Dit zijn de tabellen van Bakkie Pasta na stap 2.

```mermaid
erDiagram
    CATEGORIES ||--o{ DISHES : "heeft"
    USERS |o--o{ ORDERS : "bestelt (user_id)"
    USERS |o--o{ ORDERS : "kookt (cook_id)"
    USERS |o--o{ ORDERS : "zet op klaar (ready_by_id)"
    USERS |o--o{ ORDERS : "bezorgt (courier_id)"
    ORDERS ||--|{ ORDER_ITEMS : "bevat"
    DISHES |o--o{ ORDER_ITEMS : "kopie van"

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
        timestamps created_at_updated_at "created_at = besteltijd"
    }

    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint dish_id FK "mag leeg worden"
        string dish_name "kopie van de naam"
        integer price_cents "kopie van de prijs"
        integer quantity "aantal"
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
- **Wie deed wat.** Een bestelling verwijst ook drie keer naar een medewerker: wie begon met koken (`cook_id`), wie hem op klaar zette (`ready_by_id`) en wie hem bezorgde (`courier_id`). Bij elke stap staat ook de tijd. `created_at` is de besteltijd. Dit hebben we nodig voor het rooster in stap 5.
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

De tabellen van Laravel zelf (zoals `sessions`, `cache`, `jobs` en `password_reset_tokens`) staan niet in het diagram, omdat ze niet over het restaurant gaan.
