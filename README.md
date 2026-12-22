# Bakkie Pasta

Bakkie Pasta is een webapplicatie voor een klein pastarestaurant dat ook bezorgt. Klanten kunnen het menu bekijken, bestellen en volgen waar hun bestelling is. Het restaurant kan het menu en de medewerkers zelf beheren, en de keuken en bezorgers zien welke bestellingen er zijn. Ik maak dit project als praktijkopdracht voor een stage, in 5 stappen.

## Wie kan wat?

**Klant**
Iedereen kan het menu bekijken, ook zonder in te loggen. Je ziet de gerechten per groep, met naam, prijs en foto. Wie zich registreert, is automatisch klant.

Sinds stap 2 kan een klant ook bestellen:
- Gerechten in de **winkelmand** leggen, het aantal aanpassen met de knoppen min en plus, en gerechten weghalen. Dit kan ook als gast. Na het inloggen blijft de winkelmand bewaard.
- **Afrekenen:** postcode en huisnummer invullen. De site zoekt zelf de straat en plaats op, rekent de fietsafstand uit en laat de bezorgkosten en het totaal zien.
- **Bestellen.** Je betaalt bij de bezorger. Bestellen kan alleen als de zaak open is.
- Daarna een **statuspagina** met een balk die laat zien waar de bestelling is. De pagina ververst zichzelf. Onder **Mijn bestellingen** staan al je bestellingen.

Sinds stap 3 ziet iedereen op het menu, in de winkelmand en bij afrekenen of de zaak open is, bijvoorbeeld "Nu open tot 22:00" of "Gesloten, morgen open om 16:00". Onderaan het menu staan de tijden van deze week. Is de zaak dicht, dan kun je wel alvast iets in je winkelmand leggen, maar nog niet bestellen.

Sinds stap 4 ziet de klant ook wat er op is. Staat er bij een gerecht **Uitverkocht**, dan kun je het niet bestellen. Is alleen een los ingrediënt op, bijvoorbeeld de room, dan staat er "Pasta Carbonara, Room uitverkocht". Je kunt het gerecht dan wel bestellen, maar zonder room. Annuleert het restaurant een bestelling, dan zie je dat op je statuspagina.

**Eigenaar**
De eigenaar heeft een eigen scherm met vijf knoppen:
- **Gerechten:** gerechten toevoegen en aanpassen (groep, naam, prijs en foto), en met één knop aan- of uitzetten.
- **Medewerkers:** accounts maken voor de keuken en de bezorgers.
- **Openingstijden:** per weekdag een open- en sluittijd, of dicht. Met **Eén dag anders** kies je voor één datum andere tijden of dicht, met een reden. Bij elke **feestdag** kies je open of dicht.
- **Voorraad:** alle ingrediënten met hoeveel er nog is. Wat op of bijna op is, staat bovenaan in een opvallende kleur. Met **Levering** tel je er iets bij op. Een nieuw ingrediënt voeg je toe met de streepjescode: typ het nummer of scan het met de camera, dan vult de site de naam zelf in.
- **Bestellingen:** de bestellingen die nog bezig zijn, met een knop om te annuleren.

Bij elk gerecht stelt de eigenaar het **recept** in: welke ingrediënten erin zitten en hoeveel per portie. Per ingrediënt kiest hij wat er gebeurt als het op is: is het hele gerecht uitverkocht, of gaat alleen dat ingrediënt eruit?

Heeft de eigenaar bij een feestdag in de komende 30 dagen nog niets gekozen, dan staat er een opvallende waarschuwing op zijn scherm.

**Keuken**
De keuken ziet de nieuwe bestellingen, de oudste eerst, met de gerechten en de aantallen. Het adres staat er niet bij, want dat heeft de keuken niet nodig. Met grote knoppen zet een kok een bestelling op **Begin met koken** en daarna op **Klaar**. Het scherm ververst zichzelf. Ook na sluitingstijd kan de keuken de laatste bestellingen gewoon afmaken. Ontbreekt er een ingrediënt, dan staat er bijvoorbeeld "zonder room". Annuleert de eigenaar een bestelling, dan zien de keuken en de bezorger dat meteen.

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

## Wat is er in stap 3 gemaakt?

- Openingstijden per weekdag, ook tot na middernacht
- "Eén dag anders" voor één datum met andere tijden of dicht, met een reden
- Feestdagen die vanzelf worden opgehaald, met per feestdag de keuze open of dicht
- Op het menu, in de winkelmand en bij afrekenen zie je of de zaak open is, en wanneer hij weer opengaat
- Bestellen kan alleen als de zaak open is, ook als iemand een oude pagina gebruikt
- Tests met een vaste tijd, zodat ze altijd hetzelfde uitkomen, ook om 3 uur 's nachts

## Wat is er in stap 4 gemaakt?

- Ingrediënten met voorraad, een grens voor "bijna op" en leveringen
- Een recept per gerecht, met per ingrediënt de keuze wat er gebeurt als het op is
- Een nieuw ingrediënt toevoegen met de streepjescode, getypt of gescand met de camera
- "Uitverkocht" en "zonder ..." voor de klant, de keuken en de bezorger
- De voorraad gaat er vanzelf af als een bestelling bezorgd is
- De eigenaar kan een bestelling annuleren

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

### Stap 3

- **Alle regels op één plek.** Of de zaak open is, staat in één klasse. Zo zijn de regels overal hetzelfde: op het menu, bij afrekenen en bij het bestellen.
- **Een vaste volgorde.** Eerst kijken we naar "Eén dag anders", dan naar een feestdag en pas dan naar de gewone tijden. Zo kan de eigenaar altijd één dag anders maken, ook op een feestdag.
- **Altijd in Nederlandse tijd.** De server rekent met de tijd in Amsterdam. Zo klopt het ook als de server ergens anders staat, en ook als de klok naar zomertijd of wintertijd gaat.
- **Open tot na middernacht.** Is de sluittijd vroeger dan de opentijd, bijvoorbeeld 16:00 tot 01:00, dan sluit de zaak de volgende nacht. Daarom kijken we ook altijd naar de dienst van gisteren: om half één 's nachts hoort die nog bij de avond ervoor. Precies op de sluittijd is de zaak dicht.
- **Feestdagen in de eigen database.** We halen de feestdagen op bij Nager.Date en bewaren ze zelf. Is Nager.Date even onbereikbaar, dan werkt de site gewoon door. Een klant wacht nooit op deze koppeling: we halen alleen op als de eigenaar zijn scherm opent, of 's nachts automatisch.
- **De keuze van de eigenaar blijft staan.** Halen we de feestdagen opnieuw op, dan komen er nieuwe bij en kan een naam worden bijgewerkt. Of de zaak open of dicht is, verandert nooit.
- **Geen keuze is dicht.** Vergeet de eigenaar een feestdag, dan is het veiliger om dicht te zijn dan dat er bestellingen binnenkomen terwijl niemand werkt. Daarom staat er een waarschuwing op zijn scherm.
- **Bij het bestellen nog een keer controleren.** Iemand kan de afrekenpagina om 21:58 openen en pas om 22:01 klikken. De server controleert daarom bij het bestellen opnieuw of de zaak open is. De winkelmand blijft dan bewaard.
- **Bestellingen afmaken na sluitingstijd.** Alleen nieuwe bestellingen hangen af van de openingstijden. Wat al besteld is, kunnen de keuken en de bezorger gewoon afmaken.

### Stap 4

- **De voorraad gaat er pas af bij bezorgen.** Pas als het eten bij de klant is, is het echt gebruikt. Dat gebeurt in één keer samen met de status "Bezorgd": lukt het een niet, dan gebeurt het ander ook niet. Bij elke bestelling bewaren we wanneer de voorraad eraf ging, zodat het nooit twee keer gebeurt.
- **Open bestellingen tellen mee.** Wat de keuken nog moet koken of de bezorger nog onderweg heeft, staat nog in de voorraad, maar is al "bezet". Daarom rekenen we met wat er écht vrij is. Zo bestellen twee klanten nooit samen de laatste portie.
- **Bij het bestellen nog een keer controleren.** De server rekent bij het bestellen opnieuw uit of er genoeg is voor alle aantallen samen. Twee gerechten kunnen hetzelfde ingrediënt gebruiken, zoals spaghetti in drie pastagerechten.
- **Kiezen wat er gebeurt als iets op is.** Zonder spaghetti geen pasta, maar zonder een beetje kaas kan het gerecht nog prima. Daarom kiest de eigenaar per ingrediënt: hele gerecht uitverkocht, of alleen dit ingrediënt eruit. Kiest hij niets, dan is het hele gerecht uitverkocht. Dat is het veiligst.
- **Het recept wordt bij de bestelling bewaard.** Net als naam en prijs bewaren we ook welke ingrediënten erin zitten en welke ontbreken. Zo ziet de keuken "zonder room", en gaat een ontbrekend ingrediënt er bij bezorgen niet af. Ook als de eigenaar het recept later aanpast.
- **Annuleren verandert de voorraad niet.** De voorraad gaat er pas bij bezorgen af. Een geannuleerde bestelling is nooit bezorgd, dus er gaat niets af en er hoeft ook niets terug.
- **De streepjescode eerst zelf controleren.** Het laatste cijfer van een streepjescode is een controlecijfer. Klopt het niet, dan is er een cijfer verkeerd getypt of gescand. Dat zien we meteen, zonder Open Food Facts iets te vragen.
- **Scannen met de browser zelf.** Sommige browsers kunnen zelf streepjescodes lezen (de BarcodeDetector). Daar is geen extra pakket voor nodig. Kan de browser het niet, dan zie je de scanknop niet en typ je het nummer.
- **Open Food Facts netjes gebruiken.** Open Food Facts is gratis en wordt door vrijwilligers gemaakt. Ze vragen elke app om zich voor te stellen met een eigen naam (User-Agent). Dat doen we, en we vragen alleen de velden die we nodig hebben.

## Meer lezen

- [Het project starten](docs/starten.md): de commando's, de demo-accounts, de testadressen, buiten de openingstijden testen, streepjescodes testen, wat je doet als het opzoeken van adressen niet werkt, en hoe je "wachtwoord vergeten" test
- [Datamodel](docs/datamodel.md): de tabellen en hoe ze met elkaar verbonden zijn

## Verantwoording

- De basis voor het inloggen is **Laravel Breeze**.
- Ik heb **AI als hulpmiddel** gebruikt, voor uitleg en bij het schrijven van code. Ik heb het project stap voor stap opgebouwd, keuzes gemaakt en het resultaat getest.
- De **foto's van de gerechten zijn met AI gemaakt**. Het zijn geen foto's van een bestaand restaurant.
- Adressen komen van de **PDOK Locatieserver** (open data van de overheid). Fietsafstanden komen van **OSRM met het fietsprofiel**, gemaakt met kaartdata van **OpenStreetMap**.
- Feestdagen komen van **Nager.Date**.
- Productnamen bij streepjescodes komen van **Open Food Facts** (open data, gemaakt door vrijwilligers).
