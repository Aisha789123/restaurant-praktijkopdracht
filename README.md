# Bakkie Pasta

Bakkie Pasta is een webapplicatie voor een klein pastarestaurant dat ook bezorgt. Klanten kunnen het menu bekijken, bestellen en volgen waar hun bestelling is. Het restaurant kan het menu en de medewerkers zelf beheren, en de keuken en bezorgers zien welke bestellingen er zijn. Ik maak dit project als praktijkopdracht voor een stage, in 5 stappen.

## Wie kan wat?

**Klant**
Iedereen kan het menu bekijken, ook zonder in te loggen. Je ziet de gerechten per groep, met naam, prijs en foto. Wie zich registreert, is automatisch klant.

Sinds stap 2 kan een klant ook bestellen:
- Gerechten in de **winkelmand** leggen, het aantal aanpassen met de knoppen min en plus, en gerechten weghalen. Dit kan ook als gast. Na het inloggen blijft de winkelmand bewaard.
- **Afrekenen:** postcode en huisnummer invullen. De site zoekt zelf de straat en plaats op, rekent de fietsafstand uit en laat de bezorgkosten en het totaal zien.
- **Bestellen.** Je betaalt bij de bezorger.
- Daarna een **statuspagina** met een balk die laat zien waar de bestelling is. De pagina ververst zichzelf. Onder **Mijn bestellingen** staan al je bestellingen.

**Eigenaar**
De eigenaar heeft een eigen scherm met twee knoppen:
- **Gerechten:** gerechten toevoegen en aanpassen (groep, naam, prijs en foto), en met één knop aan- of uitzetten.
- **Medewerkers:** accounts maken voor de keuken en de bezorgers.

**Keuken**
De keuken ziet de nieuwe bestellingen, de oudste eerst, met de gerechten en de aantallen. Het adres staat er niet bij, want dat heeft de keuken niet nodig. Met grote knoppen zet een kok een bestelling op **Begin met koken** en daarna op **Klaar**. Het scherm ververst zichzelf.

**Bezorger**
De bezorger ziet de bestellingen die klaar zijn, met de naam en het adres van de klant, de gerechten en het bedrag dat de klant aan de deur betaalt. Met **Neem mee** wordt de bestelling van die bezorger, en met **Bezorgd** is hij afgerond. Alleen de bezorger die de bestelling meenam, kan hem op bezorgd zetten. Ook dit scherm ververst zichzelf.

Na het inloggen stuurt de site iedereen naar het juiste scherm. Wilde je eerst een bepaalde pagina openen, dan kom je daar terug, maar alleen als jouw rol daar mag komen.

## Wat is er in stap 1 gemaakt?

- Inloggen, registreren, wachtwoord vergeten en een profielpagina, allemaal in het Nederlands
- Vier rollen (klant, eigenaar, keuken en bezorger) die elk alleen hun eigen pagina's kunnen openen
- Een openbaar menu met tien gerechten in vier groepen, met foto's
- Menubeheer en medewerkersbeheer voor de eigenaar
- Eén stijl voor de hele site: geel, zwart en groen, ook voor op een telefoon
- Automatische tests die de belangrijkste onderdelen en de toegang per rol controleren

## Wat is er in stap 2 gemaakt?

- Een winkelmand voor gasten en klanten
- Afrekenen met het opzoeken van het adres, de fietsafstand en de bezorgkosten
- Bestellen, met betalen bij de bezorger
- De status van een bestelling volgen: ontvangen, in de keuken, klaar, onderweg en bezorgd
- Schermen voor de keuken en de bezorger
- Eigen foutpagina's in de stijl van de site, voor "geen toegang" en "niet gevonden"
- Tests voor alle stappen van het bestellen en voor elke statusovergang, zonder echt internet

## Keuzes en waarom

### Stap 1

- **Laravel met Breeze.** Met Laravel heb ik op school al gewerkt. Laravel Breeze is de basis voor het inloggen, registreren en wachtwoord vergeten. Zo bleef er meer tijd over voor de rest. De schermen zijn vertaald en hebben de stijl van Bakkie Pasta.
- **SQLite als database.** Dat is één bestand en je hoeft geen databaseserver te installeren. Daardoor is het project makkelijk te starten.
- **De rol is een kolom bij de gebruiker.** Met vier vaste rollen is dat het simpelst. Een stukje code (middleware) controleert bij elke beveiligde pagina of je de juiste rol hebt.
- **Niemand kan zichzelf eigenaar maken.** Wie zich registreert, wordt altijd klant. De eigenaar kan alleen accounts voor de keuken of bezorgers maken, en de server controleert dat ook.
- **Prijzen in centen.** Een prijs van € 12,50 wordt opgeslagen als 1250. Met hele getallen krijg je geen afrondfouten.
- **Gerechten aan- en uitzetten in plaats van verwijderen.** Zo raak je niets kwijt, bijvoorbeeld als een gerecht even op is.
- **Alles wordt op de server gecontroleerd.** Wat iemand in een formulier invult, controleert de server altijd opnieuw, met foutmeldingen in het Nederlands.
- **Kleine foto's.** De foto's zijn maximaal 800 pixels breed. Zo laadt het menu snel, ook op een telefoon.

### Stap 2

- **Adressen van de overheid (PDOK).** De Locatieserver van PDOK kent alle adressen in Nederland. Hebben meerdere adressen hetzelfde huisnummer, bijvoorbeeld 1-H en 1-2, dan vraagt de site om de toevoeging. Hij kiest nooit zelf een ander adres.
- **Fietsafstand met de fietsserver (routed-bike).** De bezorgers fietsen. De gewone, bekende OSRM-server rekent alleen met de auto. Een auto moet om eenrichtingsstraten en autovrije gebieden heen, waardoor de afstand in de stad vaak niet klopt voor een fiets. Daarom gebruiken we de OSRM-server met het fietsprofiel.
- **Bezorgkosten met de echte meters.** Tot en met 3 km betaal je € 2,50 en tot en met 6 km € 3,50. Verder weg bezorgen we niet. We rekenen met de echte meters, zodat 3001 meter niet wordt afgerond naar 3 km.
- **Een storing geeft nooit een foutpagina.** Werkt het opzoeken van het adres of de afstand even niet, dan ziet de klant een nette melding. Na 5 seconden geven we het op. In het logbestand staat wel dat er iets misging, maar niet het adres van de klant.
- **Een oud adres wordt nooit gebruikt.** De server bewaart het adres dat hij zelf heeft gecontroleerd. Verandert de klant daarna de postcode, het huisnummer of de toevoeging, dan verdwijnen de oude afstand en bezorgkosten meteen van het scherm. Bij het bestellen controleert de server opnieuw of het adres in het formulier hetzelfde is als het gecontroleerde adres. Zo kan niemand bestellen met de bezorgkosten van een ander adres.
- **Bedragen komen altijd van de server.** Prijzen, afstand en bezorgkosten rekent de server zelf uit. Is het totaal veranderd sinds de klant de pagina zag, bijvoorbeeld omdat de eigenaar net een prijs aanpaste, dan wordt er niet besteld en ziet de klant het nieuwe totaal.
- **Naam en prijs worden bij de bestelling bewaard.** Verandert de eigenaar later de prijs of de naam van een gerecht, dan klopt een oude bestelling nog steeds. De klant betaalt wat hij zag toen hij bestelde, en het overzicht van vroeger blijft juist.
- **Een extra status "Klaar".** Tussen de keuken en de bezorger zit een moment waarop het eten klaarstaat, maar nog niemand het heeft meegenomen. Met de status Klaar weet de bezorger wat er klaarstaat, ziet de klant dat zijn eten bijna onderweg is, en kunnen we later meten hoe lang eten blijft wachten.
- **De status gaat altijd één stap vooruit.** Overslaan of terugzetten kan niet. Klikken twee medewerkers tegelijk, dan lukt het bij één en krijgt de ander een nette melding. Bij elke stap bewaren we de tijd en wie het deed. Dat is nodig voor het rooster in stap 5.
- **Twee keer klikken geeft één bestelling.** Elke afrekenpagina krijgt een eigen uniek nummer. Komt hetzelfde nummer twee keer binnen, dan wordt er maar één bestelling gemaakt.
- **Vanzelf verversen zonder JavaScript.** De schermen van de keuken en de bezorger en de statuspagina laden zichzelf elke 15 seconden opnieuw. Dat is simpel en werkt in elke browser.

## Meer lezen

- [Het project starten](docs/starten.md): de commando's, de demo-accounts, de testadressen, wat je doet als het opzoeken van adressen niet werkt, en hoe je "wachtwoord vergeten" test
- [Datamodel](docs/datamodel.md): de tabellen en hoe ze met elkaar verbonden zijn

## Verantwoording

- De basis voor het inloggen is **Laravel Breeze**.
- Ik heb **AI als hulpmiddel** gebruikt, voor uitleg en bij het schrijven van code. Ik heb het project stap voor stap opgebouwd, keuzes gemaakt en het resultaat getest.
- De **foto's van de gerechten zijn met AI gemaakt**. Het zijn geen foto's van een bestaand restaurant.
- Adressen komen van de **PDOK Locatieserver** (open data van de overheid). Fietsafstanden komen van **OSRM met het fietsprofiel**, gemaakt met kaartdata van **OpenStreetMap**.
