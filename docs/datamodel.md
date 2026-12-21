# Datamodel

Dit zijn de tabellen van Bakkie Pasta na stap 1.

```mermaid
erDiagram
    CATEGORIES ||--o{ DISHES : "heeft"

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
| `klant`    | Het menu bekijken. Iedereen die zich registreert is klant. |
| `eigenaar` | Gerechten beheren en accounts voor medewerkers maken.      |
| `keuken`   | Het keukenscherm zien.                                     |
| `bezorger` | Het bezorgerscherm zien.                                   |

Users heeft nog geen relatie met de andere tabellen. Dat komt later, bijvoorbeeld als klanten gaan bestellen.

De tabellen van Laravel zelf (zoals `sessions`, `cache`, `jobs` en `password_reset_tokens`) staan niet in het diagram, omdat ze niet over het restaurant gaan.
