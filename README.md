# Bakkie Pasta

Bakkie Pasta is een webapplicatie voor een klein pastarestaurant dat ook bezorgt. Klanten kunnen het menu bekijken. Het restaurant kan het menu en de medewerkers zelf beheren. Ik maak dit project als praktijkopdracht voor een stage, in 5 stappen.

## Wie kan wat?

**Klant**
Iedereen kan het menu bekijken, ook zonder in te loggen. Je ziet de gerechten per groep, met naam, prijs en foto. Wie zich registreert, is automatisch klant.

**Eigenaar**
De eigenaar heeft een eigen scherm met twee knoppen:
- **Gerechten:** gerechten toevoegen en aanpassen (groep, naam, prijs en foto), en met één knop aan- of uitzetten.
- **Medewerkers:** accounts maken voor de keuken en de bezorgers.

**Keuken en bezorger**
Medewerkers hebben elk een eigen scherm. In deze stap staat daar nog alleen een welkomsttekst. In een volgende stap komen daar de bestellingen.

Na het inloggen stuurt de site iedereen automatisch naar het juiste scherm.

## Wat is er in stap 1 gemaakt?

- Inloggen, registreren, wachtwoord vergeten en een profielpagina, allemaal in het Nederlands
- Vier rollen (klant, eigenaar, keuken en bezorger) die elk alleen hun eigen pagina's kunnen openen
- Een openbaar menu met tien gerechten in vier groepen, met foto's
- Menubeheer en medewerkersbeheer voor de eigenaar
- Eén stijl voor de hele site: geel, zwart en groen, ook voor op een telefoon
- Automatische tests die de belangrijkste onderdelen en de toegang per rol controleren

## Keuzes en waarom

- **Laravel met Breeze.** Met Laravel heb ik op school al gewerkt. Laravel Breeze is de basis voor het inloggen, registreren en wachtwoord vergeten. Zo bleef er meer tijd over voor de rest. De schermen zijn vertaald en hebben de stijl van Bakkie Pasta.
- **SQLite als database.** Dat is één bestand en je hoeft geen databaseserver te installeren. Daardoor is het project makkelijk te starten.
- **De rol is een kolom bij de gebruiker.** Met vier vaste rollen is dat het simpelst. Een stukje code (middleware) controleert bij elke beveiligde pagina of je de juiste rol hebt.
- **Niemand kan zichzelf eigenaar maken.** Wie zich registreert, wordt altijd klant. De eigenaar kan alleen accounts voor de keuken of bezorgers maken, en de server controleert dat ook.
- **Prijzen in centen.** Een prijs van € 12,50 wordt opgeslagen als 1250. Met hele getallen krijg je geen afrondfouten.
- **Gerechten aan- en uitzetten in plaats van verwijderen.** Zo raak je niets kwijt, bijvoorbeeld als een gerecht even op is.
- **Alles wordt op de server gecontroleerd.** Wat iemand in een formulier invult, controleert de server altijd opnieuw, met foutmeldingen in het Nederlands.
- **Kleine foto's.** De foto's zijn maximaal 800 pixels breed. Zo laadt het menu snel, ook op een telefoon.

## Meer lezen

- [Het project starten](docs/starten.md): de commando's, de demo-accounts en hoe je "wachtwoord vergeten" test
- [Datamodel](docs/datamodel.md): de tabellen en hoe ze met elkaar verbonden zijn

## Verantwoording

- De basis voor het inloggen is **Laravel Breeze**.
- Ik heb **AI als hulpmiddel** gebruikt, voor uitleg en bij het schrijven van code. Ik heb het project stap voor stap opgebouwd, keuzes gemaakt en het resultaat getest.
- De **foto's van de gerechten zijn met AI gemaakt**. Het zijn geen foto's van een bestaand restaurant.