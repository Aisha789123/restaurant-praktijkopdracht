# Bakkie Pasta

Bakkie Pasta is een website voor een klein pastarestaurant dat ook bezorgt. Klanten bekijken het menu, bestellen en volgen hun bestelling, en de eigenaar, de keuken en de bezorgers hebben elk hun eigen scherm. Ik heb dit gemaakt als praktijkopdracht voor een stage, in 5 stappen.

## Branches

| Branch | Wat erin zit |
|--------|--------------|
| stap-1 | Inloggen met vier rollen, het openbare menu en beheer van gerechten en medewerkers. |
| stap-2 | Winkelmand, afrekenen met adres en fietsafstand, bestellen en de status volgen, met schermen voor de keuken en de bezorger. |
| stap-3 | Openingstijden, één dag anders en feestdagen, en bestellen alleen als de zaak open is. |
| stap-4 | Voorraad, recepten, streepjescodes, "uitverkocht" en bestellingen annuleren. |
| stap-5 | Het rooster met beschikbaarheid, nooit-dagen, een voorstel en vaststellen, plus de laatste verbeteringen aan de weergave. |

**main = de eindversie (gelijk aan stap-5).**

## Snel starten

Je hebt PHP 8.4, Composer en Node.js nodig. Voer in de map van het project deze commando's uit:

1. `composer install`
2. `npm install`
3. `copy .env.example .env` (op Mac of Linux: `cp .env.example .env`)
4. `php artisan key:generate`
5. `php artisan migrate`
6. `php artisan db:seed`
7. `php artisan storage:link`
8. `npm run build`
9. `php artisan serve` en open daarna http://localhost:8000

De tests start je met `php artisan test`. In [Het project starten](docs/starten.md) staat bij elk commando wat het doet, en hoe je alles test.

## Demo-accounts en testadressen

| Rol | E-mailadres | Wachtwoord |
|-----|-------------|------------|
| Eigenaar | eigenaar@restaurant.test | demo-eigenaar |
| Keuken | keuken@restaurant.test | demo-keuken |
| Bezorger | bezorger@restaurant.test | demo-bezorger |
| Klant | maak je zelf via **Registreren** | zelf gekozen |

Voor het rooster maakt de seeder nog 7 extra koks en bezorgers. Die staan in [Het project starten](docs/starten.md).

Om te bestellen moet de zaak open zijn (standaard elke dag van 16:00 tot 22:00). Probeer bij afrekenen deze adressen:

| Postcode | Huisnummer | Wat je ziet |
|----------|------------|-------------|
| 1071DJ | 6 | Bezorgkosten € 2,50 |
| 1078GZ | 24 | Bezorgkosten € 3,50 |
| 1101AX | 1 | Te ver: hier bezorgen we niet |

## Screenshots

![Het menu](docs/screenshots/menu.png)
Het menu: de gerechten per groep, met foto en prijs, en of de zaak open is.

![De winkelmand](docs/screenshots/winkelmand.png)
De winkelmand: aantallen aanpassen met min en plus, of een gerecht weghalen.

![Afrekenen](docs/screenshots/afrekenen.png)
Afrekenen: de site zoekt het adres op en rekent de fietsafstand en de bezorgkosten uit.

![De status van een bestelling](docs/screenshots/status.png)
De statuspagina: een balk laat zien waar de bestelling is.

![Het scherm van de keuken](docs/screenshots/keuken.png)
De keuken: nieuwe bestellingen, de oudste eerst, met knoppen voor koken en klaar.

![Het scherm van de bezorger](docs/screenshots/bezorger.png)
De bezorger: bestellingen die klaar zijn, met adres en het bedrag dat de klant aan de deur betaalt.

![Het scherm van de eigenaar](docs/screenshots/eigenaar.png)
Het eigenaarsscherm: een kaart voor elk onderdeel, met getallen zoals open bestellingen, wat bijna op is en of het rooster van volgende week vaststaat.

![De voorraad](docs/screenshots/voorraad.png)
De voorraad: wat op of bijna op is, staat bovenaan in een opvallende kleur.

![Het recept van een gerecht](docs/screenshots/recept.png)
Het recept: welke ingrediënten in een gerecht zitten en wat er gebeurt als er een op is.

![De openingstijden](docs/screenshots/openingstijden.png)
De openingstijden: tijden per weekdag, één dag anders en feestdagen.

![Het rooster](docs/screenshots/rooster.png)
Het rooster: per dag hoeveel mensen er nodig zijn en wie er werkt.

![Mijn beschikbaarheid](docs/screenshots/beschikbaarheid.png)
Mijn beschikbaarheid: een medewerker kiest per dag "kan" of "kan niet", en vaste nooit-dagen.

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
De eigenaar heeft een eigen scherm met zes knoppen:
- **Gerechten:** gerechten toevoegen en aanpassen (groep, naam, prijs en foto), en met één knop aan- of uitzetten.
- **Medewerkers:** accounts maken voor de keuken en de bezorgers.
- **Openingstijden:** per weekdag een open- en sluittijd, of dicht. Met **Eén dag anders** kies je voor één datum andere tijden of dicht, met een reden. Bij elke **feestdag** kies je open of dicht.
- **Voorraad:** alle ingrediënten met hoeveel er nog is. Wat op of bijna op is, staat bovenaan in een opvallende kleur. Met **Levering** tel je er iets bij op. Een nieuw ingrediënt voeg je toe met de streepjescode: typ het nummer of scan het met de camera, dan vult de site de naam zelf in.
- **Bestellingen:** de bestellingen die nog bezig zijn, met een knop om te annuleren.
- **Rooster:** per week wie er in de keuken en op de fiets werkt. De site rekent uit hoeveel mensen er nodig zijn en doet een voorstel, de eigenaar past het aan en stelt het vast. Zie [Het rooster](#het-rooster).

Bij elk gerecht stelt de eigenaar het **recept** in: welke ingrediënten erin zitten en hoeveel per portie. Per ingrediënt kiest hij wat er gebeurt als het op is: is het hele gerecht uitverkocht, of gaat alleen dat ingrediënt eruit?

Heeft de eigenaar bij een feestdag in de komende 30 dagen nog niets gekozen, dan staat er een opvallende waarschuwing op zijn scherm.

**Keuken**
De keuken ziet de nieuwe bestellingen, de oudste eerst, met de gerechten en de aantallen. Het adres staat er niet bij, want dat heeft de keuken niet nodig. Met grote knoppen zet een kok een bestelling op **Begin met koken** en daarna op **Klaar**. Het scherm ververst zichzelf. Ook na sluitingstijd kan de keuken de laatste bestellingen gewoon afmaken. Ontbreekt er een ingrediënt, dan staat er bijvoorbeeld "zonder room". Annuleert de eigenaar een bestelling, dan zien de keuken en de bezorger dat meteen.

**Keuken en bezorger: rooster**
Sinds stap 5 hebben keuken en bezorgers twee extra pagina's. Bij **Mijn beschikbaarheid** kiezen ze per dag van de komende 2 weken "kan" of "kan niet". Ook kiezen ze daar vaste **nooit-dagen**, bijvoorbeeld elke zondag, met een reden van minstens 5 tekens. Op een nooit-dag kun je niet op "kan" zetten. Bij **Mijn rooster** staan hun diensten, maar pas als de eigenaar het rooster heeft vastgesteld.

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

## Wat is er in stap 5 gemaakt?

- Keuken en bezorgers vullen per dag in of ze kunnen, en kiezen vaste nooit-dagen met een reden
- De site rekent per dag uit hoeveel bezorgers en koks er nodig zijn
- Een voorstel voor het rooster met de snelste mensen, eerlijk verdeeld
- De eigenaar past het rooster aan en stelt het vast; pas dan zien de medewerkers hun diensten
- Demo-medewerkers en oude bestellingen, zodat de getallen echt uitkomen
- Tests voor de berekening, het voorstel, de regels en de rollen

## Het rooster

### Hoeveel mensen zijn er nodig?

De regel is voor elke dag hetzelfde:

1. Kijk naar **dezelfde weekdag in de afgelopen 4 weken**. Voor een vrijdag zijn dat de vier vrijdagen ervoor.
2. Tel op elk van die dagen alleen de **bezorgde** bestellingen. Bestellingen die geannuleerd zijn of nog bezig zijn, tellen niet mee.
3. Neem het **gemiddelde** van die vier dagen.
4. **Bezorgers nodig** = het gemiddelde gedeeld door 8, naar boven afgerond. **Koks nodig** = het gemiddelde gedeeld door 12, naar boven afgerond.
5. Op een open dag is er altijd **minstens 1** van elk nodig.
6. Is de zaak die dag **dicht** (de openingstijden uit stap 3, ook bij een feestdag of "Eén dag anders"), dan zijn er **0** nodig.

De getallen 4, 8, 12 en 1 staan in het instellingenbestand voor het rooster (config/rooster.php). Daar kun je ze makkelijk veranderen.

**Rekenvoorbeeld.** We maken het rooster voor vrijdag 25 juni. De vier vrijdagen ervoor hadden 10, 20, 15 en 23 bezorgde bestellingen. Samen is dat 68, en gemiddeld 68 / 4 = 17.
- Bezorgers: 17 / 8 = 2,1. Naar boven afgerond zijn dat **3 bezorgers**.
- Koks: 17 / 12 = 1,4. Naar boven afgerond zijn dat **2 koks**.

Weet de eigenaar dat het drukker wordt, bijvoorbeeld door mooi weer of een voetbalwedstrijd? Dan past hij het aantal voor die dag met de hand aan. Laat hij het vak leeg, dan geldt weer de berekening.

### Hoe werkt het voorstel?

Met de knop **Maak voorstel** plant de site de hele week in:

- **Bezorgers** worden gesorteerd op hoe snel ze gemiddeld bezorgen: van het moment dat ze de bestelling meenemen tot hij bezorgd is, over de laatste 30 dagen.
- **Koks** worden gesorteerd op hoe snel ze gemiddeld koken: van "Begin met koken" tot "Klaar", ook over de laatste 30 dagen.
- Per dag kiest de site de snelste mensen, tot er genoeg zijn.
- Alleen wie die dag **"kan"** heeft gekozen, komt in aanmerking. Niets ingevuld is "kan niet", en op een vaste nooit-dag kan iemand nooit.
- Zijn er te weinig mensen, dan staat er bij die dag in het rood bijvoorbeeld **"1 bezorger te weinig"**.

### Hoe blijft het eerlijk?

Niemand krijgt meer dan **4 diensten per week** (dit getal staat ook in dat instellingenbestand). De site gaat de week door van maandag tot zondag. Zit de snelste bezorger op 4 diensten, dan is de volgende aan de beurt. Zo werken de snelste mensen niet elke dag, en krijgt iedereen die kan ook diensten.

Het voorstel houdt zich altijd aan het maximum. De eigenaar mag met de hand wel iemand toevoegen die er al op zit, want de eigenaar beslist. Dan ziet hij wel een duidelijke oranje waarschuwing, bijvoorbeeld **"Ali: 5 van max 4 diensten"**. In de keuzelijst bij Toevoegen staat zo iemand gewoon, maar met **"(max bereikt)"** erachter. En staan er op een dag meer mensen dan nodig, dan staat bij die dag bijvoorbeeld **"1 bezorger meer dan nodig"**.

### En een nieuwe medewerker?

Iemand die nog nooit heeft bezorgd of gekookt, heeft geen snelheid. Zou je die op 0 of op heel langzaam zetten, dan komt hij altijd bovenaan of altijd onderaan. Daarom krijgt een nieuwe medewerker het **gemiddelde van iedereen**. Zo staat hij in het midden en krijgt hij een eerlijke kans. Bij die persoon staat het woord **"nieuw"**, zodat de eigenaar weet dat zijn snelheid nog geschat is.

### De eigenaar beslist

Het voorstel is alleen een hulp. De eigenaar kan per dag mensen toevoegen of weghalen. Toevoegen kan alleen met mensen die die dag kunnen. Bij elke naam ziet hij hoeveel diensten die persoon die week al heeft, bijvoorbeeld 3/4. Daarna klikt hij op **Rooster vaststellen**. Pas dan zien de medewerkers hun diensten bij **Mijn rooster**.

Na het vaststellen mag de eigenaar het rooster nog aanpassen. De medewerkers zien dat meteen. Klikt hij opnieuw op **Maak voorstel**, dan wordt het rooster van die week vervangen en weer een concept, tot hij het opnieuw vaststelt. Zo zien medewerkers nooit een half aangepast voorstel.

Op het scherm ziet de eigenaar ook per persoon op welke dagen hij kan, zijn vaste nooit-dagen met de reden, en zijn gemiddelde snelheid.

### Wat niet af is

**Diensten ruilen (bonus) is niet gemaakt.** Ik zou het zo doen: een medewerker kiest bij Mijn rooster een dienst en een collega met dezelfde rol die op die dag "kan" en nog niet op het maximum zit. De collega krijgt een verzoek en kan het accepteren, en daarna keurt de eigenaar het goed. Pas dan wordt de dienst in één keer van de een naar de ander gezet, zodat er nooit een dag zonder die dienst is.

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

### Stap 5

- **Eén plek voor de regels.** Hoeveel mensen er nodig zijn, wie kan en het voorstel staan allemaal in één klasse. De getallen staan in een configbestand, zodat je ze kunt veranderen zonder de code aan te passen.
- **Alleen bezorgde bestellingen tellen.** Een geannuleerde bestelling kost geen bezorger. Zo tellen we alleen het echte werk.
- **Altijd minstens 1 op een open dag.** Ook als het een rustige dag was, moet er iemand koken en bezorgen.
- **Niet ingevuld is "kan niet".** Het is veiliger om iemand niet in te plannen dan iemand in te plannen die niet komt.
- **Een nooit-dag wint altijd.** Kiest iemand een nooit-dag, dan wordt "kan" op die weekdag meteen "kan niet". Ook het voorstel en de knop Toevoegen kijken nog een keer naar de nooit-dagen.
- **De rol volgt uit het account.** Een dienst weet alleen wie en welke dag. Of het een bezorger of kok is, staat al bij de medewerker. Zo kan het nooit door elkaar lopen.
- **Oude demo-bestellingen raken de voorraad niet.** Ze hebben geen kopie van het recept en gaan niet via de knop Bezorgd. Daardoor gaat er nooit iets van de voorraad af.
- **Vaststellen per week.** Medewerkers zien alleen weken die de eigenaar heeft vastgesteld. Een concept blijft geheim.

## Meer lezen

- [Het project starten](docs/starten.md): de commando's, de demo-accounts, het rooster testen, de testadressen, buiten de openingstijden testen, streepjescodes testen, wat je doet als het opzoeken van adressen niet werkt, en hoe je "wachtwoord vergeten" test
- [Datamodel](docs/datamodel.md): de tabellen en hoe ze met elkaar verbonden zijn

## Verantwoording

- De basis voor het inloggen is **Laravel Breeze**.
- Ik heb **AI als hulpmiddel** gebruikt, voor uitleg en bij het schrijven van code. Ik heb het project stap voor stap opgebouwd, de keuzes gemaakt, alles zelf getest in de browser en gecontroleerd, en ik kan elk onderdeel uitleggen.
- De **foto's van de gerechten zijn met AI gemaakt**. Het zijn geen foto's van een bestaand restaurant.
- Adressen komen van de **PDOK Locatieserver** (open data van de overheid). Fietsafstanden komen van **OSRM met het fietsprofiel**, gemaakt met kaartdata van **OpenStreetMap**.
- Feestdagen komen van **Nager.Date**.
- Productnamen bij streepjescodes komen van **Open Food Facts** (open data, gemaakt door vrijwilligers).

## Wat niet af is en wat ik anders zou doen

- **Diensten ruilen (bonus stap 5) is niet gemaakt.** Hoe ik het zou doen, staat bij [Het rooster](#wat-niet-af-is).
- **Ingrediënten kun je alleen toevoegen.** Naam, eenheid en de grens voor "bijna op" kun je daarna niet aanpassen, en een ingrediënt verwijderen kan niet. De voorraad kan ook alleen omhoog met een levering. Is er iets bedorven of heb je verkeerd geteld, dan kun je het niet omlaag zetten. Ik zou een pagina maken om een ingrediënt aan te passen en de voorraad te corrigeren met een reden.
- **Medewerkers kun je alleen aanmaken.** Aanpassen of uit dienst zetten kan niet. Ik zou een account uitzetten in plaats van verwijderen, zodat oude bestellingen en diensten blijven kloppen.
- **Een dienst is een hele dag.** Er is geen begin- en eindtijd, en de beschikbaarheid gaat maar 2 weken vooruit.
- **Een klant kan zelf niet annuleren.** Dat kan alleen de eigenaar.
- **Alleen betalen bij de bezorger.** Online betalen zit er niet in.
- **De schermen verversen elke 15 tot 30 seconden.** Een nieuwe bestelling verschijnt dus niet meteen. Voor een echt restaurant zou ik de schermen meteen laten bijwerken.
