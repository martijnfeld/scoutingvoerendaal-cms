# Scouting Voerendaal — website & CMS

De website van [Scouting Voerendaal](https://scoutingvoerendaal.nl/), met een eigen, eenvoudig
beheerpaneel (CMS). Gewone PHP-bestanden plus een MySQL-database: geen framework, geen build-stap,
geen Composer of npm. Het draait op vrijwel elke gewone shared hosting.

## Wat zit erin?

**Publieke website**
- Een homepage met kennismaken, lid worden en contact, plus vaste pagina’s voor Programma, Speltakken en Verhuur.
- Losse informatiepagina's (bv. ledeninformatie) op nette adressen zoals `/ledeninfo`, eventueel in
  het centrale headermenu via Inhoud → Menu.
- Een eigen pagina per speltak (`/speltakken/welpen`) met logo, leeftijd, opkomsttijd, eigen tekst en
  het programma, plus een overzichtspagina (`/speltakken`), met kruimelpad en structured data.
- Programma per speltak automatisch uit Scoutdash (opkomsten-feed): de server haalt de feeds op,
  bewaart ze 10 minuten in een cache en schoont de inhoud op, zodat de site gewoon blijft werken als
  Scoutdash even plat ligt.
- `sitemap.xml`, `robots.txt`, gestructureerde gegevens (JSON-LD: organisatie en kruimelpad), een
  eigen deelafbeelding per pagina en verificatie voor Google Search Console, zie
  [INSTALL.md → Google Search Console](INSTALL.md#google-search-console-vindbaarheid).
- Optioneel Google Analytics 4 met een cookiebanner en Consent Mode v2: zonder toestemming geen
  analytische cookies. Aan te zetten vanuit het beheerpaneel, zie
  [INSTALL.md → Google Analytics](INSTALL.md#google-analytics-bezoekersstatistieken).

**Beheerpaneel** (`/admin/`)
- Alle teksten en gegevens van de site (contact, verhuur, footer, social media, …).
- Speltakken, "Doe mee!"-vakjes, PDF-documenten, informatiepagina's en uploads.
- Uitgebreide teksteditor (CKEditor 5) met afbeeldingen, tabellen en YouTube-video's.
- Beheerdersaccounts en wachtwoord wijzigen.
- **Back-ups** — database plus alle bestanden in één zip, handmatig of automatisch (instelbaar interval, standaard wekelijks) via een dagelijkse cronjob.
- **Updates** — nieuwe versies met één klik installeren vanaf GitHub (met automatische back-up
  vooraf en databasemigraties achteraf).
- **Systeemcontrole** — één pagina die laat zien of de server, configuratie en beveiliging in orde
  zijn.

**Beveiliging** — o.a. CSRF-bescherming, veilige sessies met time-outs, een wachtwoordbeleid,
inloggen alleen vanuit Europa (zonder externe dienst), een Content-Security-Policy, afgeschermde
mappen via `.htaccess` en back-ups buiten de webroot. Zie
[INSTALL.md → Beveiliging](INSTALL.md#beveiliging).

## Installeren

Benodigd: PHP 7.4+ (met `pdo_mysql` en `zip`) en MySQL 5.7+ of MariaDB, op Apache of LiteSpeed.

In het kort:
1. Maak een database aan in het controlepaneel van je hosting.
2. Download de [nieuwste release](https://github.com/martijnfeld/scoutingvoerendaal-cms/releases/latest)
   en upload de bestanden via FTP/SFTP.
3. Kopieer `config.local.php.example` naar `config.local.php` en vul je databasegegevens in.
4. Open `https://jouw-domein.nl/install.php`, installeer de database en maak een beheerder aan.
5. Log in op `https://jouw-domein.nl/admin/`.

De volledige handleiding — inclusief back-ups, de wekelijkse cronjob, updates, nginx en
probleemoplossing — staat in **[INSTALL.md](INSTALL.md)**.

### Ook iets voor jouw scoutinggroep?

Deze website is gemaakt voor Scouting Voerendaal, maar andere groepen mogen hem ook gebruiken. Alle
teksten, speltakken, foto's en documenten pas je aan via het beheerpaneel, dus programmeren is niet
nodig. Installeer gewoon de releases uit **deze** repository: dan krijg je nieuwe versies en
beveiligingsupdates automatisch binnen via **Beheerpaneel → Updates**.

Wil je de code zelf aanpassen? Dan kun je een fork maken en in `config.local.php` `GITHUB_REPO` op je
eigen repository zetten. Let op: je krijgt dan alleen nog updates uit je eigen fork. Daarom vragen we
je om verbeteringen die ook voor anderen nuttig zijn liever hier bij te dragen (zie
[Bijdragen](#bijdragen)), zodat iedereen ervan profiteert.

## Lokaal ontwikkelen

Voor lokaal ontwikkelen is er een Docker-omgeving (PHP 8.2 + Apache, MySQL 8, phpMyAdmin). Die is
alleen bedoeld voor ontwikkeling en wordt nooit zelf op de server gezet.

```bash
docker compose up -d --build   # starten
docker compose down            # stoppen (database blijft bewaard)
docker compose down -v         # stoppen en database wissen
```

| Wat                | Adres                                  |
|--------------------|----------------------------------------|
| Website            | http://localhost:8080/                 |
| Eerste beheerder   | http://localhost:8080/install.php      |
| Beheerpaneel       | http://localhost:8080/admin/           |
| phpMyAdmin         | http://localhost:8081/ (`root`/`root`) |

De projectmap is in de container gemount, dus wijzigingen aan PHP/CSS/JS zie je direct. Lokaal heb je
geen `config.local.php` nodig.

### Mappenstructuur

```
index.php, pagina.php   publieke website (one-pager en losse pagina's)
speltakken.php, speltak.php  speltakkenoverzicht en de pagina per speltak
admin/                  beheerpaneel, één bestand per scherm
api/opkomsten.php       opkomsten-feed voor de browser (via de server opgehaald uit Scoutdash)
includes/               gedeelde PHP-code (niet via de browser bereikbaar)
assets/                 CSS, JavaScript en geüploade bestanden (assets/uploads/)
sql/install.sql         volledig databaseschema voor een nieuwe installatie
sql/migrations/         genummerde migraties voor bestaande installaties
cron/cron.php           startpunt voor geplande taken (opruimen, back-ups); dagelijks aanroepen
tools/                  ontwikkelscripts (bv. het bijwerken van de geo-IP-data)
tests/                  automatische tests (tests/run.php), niet in de release-zip
```

### Frontendbasis: Bootstrap en iconen

**Bootstrap 5.3.8** is de stylingbasis voor nieuwe schermen en UI-componenten. Zowel de publieke
layout als de beheerlayout laden de CSS en `bootstrap.bundle.min.js` centraal via jsDelivr; de bundle
bevat Popper. Gebruik bij nieuwe werkzaamheden eerst Bootstrap voor layout,
grid/flex- en spacing-utilities, formulieren, knoppen en beschikbare componenten zoals alerts, badges,
cards, modals, navigatie en dropdowns. Voeg alleen custom CSS toe wanneer Bootstrap niet voldoende is
of de vormgeving specifiek voor dit project is. Bestaande styling hoeft niet alleen hiervoor te worden
omgebouwd.

**Font Awesome 6.5.2** is de standaard iconlibrary en wordt centraal via cdnjs geladen. Gebruik de
beschikbare Font Awesome-iconen als eerste keuze en voeg geen lokale icoonbestanden of tweede
iconlibrary toe. Gebruik geen emoji voor gewone UI-iconen.

Bootstrap is MIT-gelicentieerd en Font Awesome hanteert de licentievoorwaarden van het project. De
gebruikte versies staan vast in de gedeelde layouts, zodat elke pagina dezelfde CDN-assets laadt.

### Tests

Eigen, kleine testrunner zonder Composer of PHPUnit. Drie suites: `unit` (pure PHP), `db` (tegen
een aparte testdatabase `scouting_test`, die bij elke run gewist wordt) en `http` (tegen de draaiende
site: afscherming, headers, inloggen en alle beheerschermen).

```bash
docker compose exec -e XDEBUG_MODE=off web php tests/run.php            # alle suites
docker compose exec -e XDEBUG_MODE=off web php tests/run.php unit       # alleen unit
docker compose exec -e XDEBUG_MODE=off web php tests/run.php --filter=slug
```

De beheerdertests in de `http`-suite draaien lokaal alleen als je inloggegevens van je lokale
beheerder meegeeft (`-e TEST_ADMIN_USER=... -e TEST_ADMIN_PASS=...`); anders worden ze overgeslagen.
GitHub Actions (`.github/workflows/tests.yml`) draait bij elke push en pull request de unit- en
databasetests op PHP 7.4 t/m 8.5 tegen MySQL 5.7/8.0 en MariaDB, plus alle suites in de
Docker-omgeving.

### Goed om te weten

- **Gewone shared hosting is het uitgangspunt**: geen shell, geen Composer/npm, geen workers. Alles
  moet werken als losse PHP-bestanden plus MySQL.
- **Frontend-afhankelijkheden**: voeg geen npm, Composer-pakket, lokale distributiebestanden of
  verplichte buildstap toe voor Bootstrap, Font Awesome of nieuwe frontend-assets zonder expliciete
  opdracht.
- **Databasewijziging?** Pas `sql/install.sql` aan *én* voeg een nieuwe migratie toe in
  `sql/migrations/`. Allebei moeten op hetzelfde eindresultaat uitkomen.
- **Geen inline `<script>` of `onclick=`**: de Content-Security-Policy blokkeert die. JavaScript hoort
  in `assets/js/`.
- **Releasen**: push een tag `vX.Y.Z`. De GitHub Action zet `APP_VERSION` goed en maakt de release
  aan, en neemt daarbij verse Europese IP-ranges (`includes/geo/`) mee. Daarnaast controleert de
  workflow *Geo-data bijwerken* die ranges maandelijks; zijn ze veranderd, dan publiceert hij zelf een
  nieuwe patch-release (bv. `v0.3.2` → `v0.3.3`) met alleen de geo-data. Kijk dus vóór het taggen wat
  de laatste tag is.
- **Tests**: draai `tests/run.php` (zie [Tests](#tests)) en test je wijziging daarnaast lokaal in
  Docker.

Uitgebreide technische achtergrond (architectuur, beveiligingsregels, back-ups, updates) staat in
[CLAUDE.md](CLAUDE.md).

## Bijdragen

Bijdragen zijn van harte welkom, ook van andere scoutinggroepen die deze site gebruiken! Een bug
gevonden of een idee? [Open een issue](https://github.com/martijnfeld/scoutingvoerendaal-cms/issues).
Wil je zelf iets bouwen? Maak een fork en stuur een pull request. Houd daarbij rekening met de punten
onder [Goed om te weten](#goed-om-te-weten), en schrijf teksten, commentaar en interface in het
Nederlands.

## Beheer van pagina's en instellingen

**Inhoud → Pagina's** bevat alle websitepagina's in één overzicht en één editorstructuur.
Home, Programma, Speltakken, Verhuur en Contact zijn vaste pagina’s. Home bevat Hero,
Kennismaken-strip, Doe mee!, Info-vakjes en een verwijzing naar `/contact`. **Inhoud → Pagina’s → Verhuur**
beheert de tekst, hoofdfoto, fotogalerij en locatie van `/verhuur`. De galerij gebruikt
het centrale bestandenbeheer. Ook verborgen foto’s houden hun bestand beschermd.
De kaart van het clubgebouw opent direct met OpenStreetMap en ondersteunt zoomen en slepen.
Bij gebruik van Google Maps laadt de kaart na een klik op **Kaart laden**. Verhuur kan uit nadat de menukoppelingen zijn verwijderd.
De inhoud blijft bewerkbaar. Oude bladwijzers naar `/#verhuur` werken via Home.
Alleen info-vakjes met sectie `lidworden` verschijnen bij Doe mee! op de homepage; andere secties
blijven bewaard en beheerbaar.

**Systeem → Instellingen** bevat Algemeen, Statistieken & cookies, Organisatie & contact en Footer.
Via **Inhoud → Menu** beheer je hoofditems en handmatige submenu's: menutekst, bestemming, zichtbaarheid,
volgorde en dropdowns. Het overzicht groepeert submenu’s onder hun hoofditem en toont de actuele
automatische lijsten per item. Toevoegen en bewerken gebeurt in een afzonderlijk, stapsgewijs ingedeeld
formulier. Hoofditems voeg je toe via Menu-item toevoegen; submenu-items via Submenu-item toevoegen
bij het hoofditem. Nieuwe items komen achteraan en sorteer je met de pijlen in het overzicht.
Een zichtbaarheidsschakelaar en afwijkende kleur maken verborgen items herkenbaar. Bestemmingen zijn bestaande pagina's, homepage-secties, Programma, het speltakkenoverzicht, Verhuur
of veilige eigen URL's. Paginavolgorde en headervolgorde zijn onafhankelijk. Nieuwe pagina's verschijnen
pas in de header nadat je ze hier expliciet toevoegt.

Programma toont standaard automatisch de actieve speltakken met links naar hun programma op `/programma`;
Speltakken toont dezelfde actuele groepen met links naar hun eigen pagina. Naam, slug, activatie en
volgorde blijven onder Speltakken beheerd. Handmatige dropdowns ondersteunen één submenuniveau.
Een gekoppelde inactieve pagina wordt niet getoond; voor verwijderen van de pagina moet eerst de
menukoppeling worden gewijzigd of verwijderd.

Bestaande installaties krijgen via **Systeem → Updates** migratie `0009_header_menu.php`. Die neemt de
zes vaste links en alle oude `pages.in_menu=1`-koppelingen over, inclusief inactieve pagina's en de
bestaande relatieve volgorde. De oude vlaggen blijven intact. Tot de migratie is uitgevoerd, gebruikt
de publieke header een alleen-lezen fallback. Nieuwe installaties hebben vijf hoofditems.
Contact opent `/contact` en heeft standaard Contact, Verhuur en Declareren in zijn submenu.
De footer linkt ook naar het declaratieformulier. Bestaande headeraanpassingen worden bij herhalen niet overschreven.
Contact en Verhuur gebruiken hetzelfde adres, dezelfde kaart en dezelfde bereikbaarheidstekst.
Migratie `0019_contact_page.php` maakt de bestaande Contact-bestemming zelfstandig en verplaatst
het standaarditem Verhuur naar het Contact-submenu.
Migratie `0017_verhuur_page.php` zet bestaande verhuurkoppelingen om met behoud van hun positie.
Zie [INSTALL.md](INSTALL.md) voor het gebruik en [CLAUDE.md](CLAUDE.md) voor de technische indeling.
