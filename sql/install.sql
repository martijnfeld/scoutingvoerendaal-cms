-- ============================================================
-- Scouting Voerendaal - CMS database schema + startgegevens
--
-- Importeer dit bestand eenmalig via phpMyAdmin (of vergelijkbaar)
-- in de MySQL-database die je bij je hostingprovider hebt
-- aangemaakt. Vul daarna config.php in met de databasegegevens en
-- open /install.php in de browser om je eerste beheerdersaccount
-- aan te maken.
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- Instellingen: alle losse teksten en gegevens van de site
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value MEDIUMTEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Speltakken
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS speltakken (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    naam         VARCHAR(100) NOT NULL,
    slug         VARCHAR(100) NOT NULL,
    kleur        VARCHAR(20)  NOT NULL DEFAULT '#00A551',
    leeftijd     VARCHAR(100) NULL,
    dag_tijd     VARCHAR(190) NULL,
    toelichting  TEXT NULL,
    feed_url     VARCHAR(500) NULL,
    afmeld_url   VARCHAR(500) NULL,
    logo         VARCHAR(255) NULL,
    inhoud       LONGTEXT NULL,
    meta_omschrijving VARCHAR(255) NULL,
    actief       TINYINT(1) NOT NULL DEFAULT 1,
    volgorde     INT NOT NULL DEFAULT 0,
    bijgewerkt   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    toon_leiding TINYINT(1) NOT NULL DEFAULT 1,
    leiding_titel VARCHAR(100) NOT NULL DEFAULT 'Leiding',
    PRIMARY KEY (id),
    UNIQUE KEY uniq_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Vrijwilligers (smoelenboek): personen, vrije groepen (bv. Bestuur)
-- en rollen (persoon + groep of speltak + functie + volgorde).
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS vrijwilliger_groepen (
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    naam     VARCHAR(100) NOT NULL,
    slug     VARCHAR(100) NOT NULL,
    kleur    VARCHAR(20)  NOT NULL DEFAULT '#00A551',
    logo     VARCHAR(255) NULL,
    toelichting MEDIUMTEXT NULL,
    actief   TINYINT(1) NOT NULL DEFAULT 1,
    volgorde INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_vrijwilliger_groep_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vrijwilligers (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    naam       VARCHAR(150) NOT NULL,
    foto       VARCHAR(255) NULL,
    email      VARCHAR(190) NULL,
    actief     TINYINT(1) NOT NULL DEFAULT 1,
    bijgewerkt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vrijwilliger_rollen (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    vrijwilliger_id INT UNSIGNED NOT NULL,
    speltak_id      INT UNSIGNED NULL,
    groep_id        INT UNSIGNED NULL,
    functie         VARCHAR(120) NOT NULL DEFAULT '',
    volgorde        INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_rol_vrijwilliger (vrijwilliger_id),
    KEY idx_rol_speltak (speltak_id),
    KEY idx_rol_groep (groep_id),
    CONSTRAINT fk_rol_vrijwilliger FOREIGN KEY (vrijwilliger_id) REFERENCES vrijwilligers (id) ON DELETE CASCADE,
    CONSTRAINT fk_rol_speltak FOREIGN KEY (speltak_id) REFERENCES speltakken (id) ON DELETE CASCADE,
    CONSTRAINT fk_rol_groep FOREIGN KEY (groep_id) REFERENCES vrijwilliger_groepen (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Documenten (PDF's zoals inschrijfformulier, uitschrijfformulier, ...)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS documents (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    naam        VARCHAR(150) NOT NULL,
    bestand     VARCHAR(255) NOT NULL,
    bijgewerkt  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Info-vakjes (bv. de kaarten bij "Doe mee!" / "Gratis kennismaken")
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS info_cards (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sectie       VARCHAR(50)  NOT NULL DEFAULT 'lidworden',
    titel        VARCHAR(150) NOT NULL,
    tekst        MEDIUMTEXT NULL,
    afbeelding   VARCHAR(255) NULL,
    document_id  INT UNSIGNED NULL,
    knop_tekst   VARCHAR(150) NULL,
    anchor       VARCHAR(100) NULL,
    volgorde     INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_sectie (sectie),
    CONSTRAINT fk_info_cards_document FOREIGN KEY (document_id)
        REFERENCES documents(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Losse pagina's (informatieve pagina's naast de hoofdpagina, bv. voor
-- leden), inhoud bewerkbaar via een uitgebreide CKEditor (met
-- afbeeldingen en YouTube-video's).
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pages (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titel              VARCHAR(150) NOT NULL,
    slug               VARCHAR(150) NOT NULL,
    inhoud             LONGTEXT NULL,
    meta_omschrijving  VARCHAR(255) NULL,
    og_afbeelding      VARCHAR(255) NULL,
    in_menu            TINYINT(1) NOT NULL DEFAULT 0,
    actief             TINYINT(1) NOT NULL DEFAULT 1,
    volgorde           INT NOT NULL DEFAULT 0,
    bijgewerkt         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS verhuur_fotos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    afbeelding VARCHAR(255) NOT NULL,
    alt_tekst VARCHAR(255) NOT NULL DEFAULT '',
    onderschrift VARCHAR(255) NOT NULL DEFAULT '',
    volgorde INT NOT NULL DEFAULT 0,
    actief TINYINT(1) NOT NULL DEFAULT 1,
    aangemaakt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    bijgewerkt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_verhuur_order (volgorde, id),
    KEY idx_verhuur_afbeelding (afbeelding)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Centrale headernavigatie; paginakoppelingen blokkeren het verwijderen van pagina's.
CREATE TABLE IF NOT EXISTS header_menu_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id INT UNSIGNED NULL,
    label VARCHAR(150) NOT NULL,
    link_type VARCHAR(30) NOT NULL,
    page_id INT UNSIGNED NULL,
    link_value VARCHAR(2048) NOT NULL DEFAULT '',
    dropdown_type VARCHAR(30) NOT NULL DEFAULT 'none',
    volgorde INT NOT NULL DEFAULT 0,
    actief TINYINT(1) NOT NULL DEFAULT 1,
    seed_key VARCHAR(100) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_header_seed (seed_key),
    KEY idx_header_order (parent_id, volgorde, id),
    KEY idx_header_page (page_id),
    CONSTRAINT fk_header_parent FOREIGN KEY (parent_id) REFERENCES header_menu_items (id) ON DELETE RESTRICT,
    CONSTRAINT fk_header_page FOREIGN KEY (page_id) REFERENCES pages (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO header_menu_items (label, link_type, link_value, dropdown_type, volgorde, seed_key) VALUES
('Home', 'section', 'top', 'none', 1, 'home'),
('Programma', 'programma', '', 'programme', 2, 'programma'),
('Speltakken', 'speltakken', '', 'speltakken', 3, 'speltakken'),
('Lid worden', 'section', 'lidworden', 'none', 4, 'lidworden'),
('Contact', 'contact', '', 'manual', 6, 'contact');
INSERT IGNORE INTO header_menu_items (parent_id, label, link_type, link_value, dropdown_type, volgorde, seed_key)
SELECT id, 'Verhuur', 'verhuur', '', 'none', 5, 'verhuur' FROM header_menu_items WHERE seed_key = 'contact';
INSERT IGNORE INTO header_menu_items (parent_id, label, link_type, volgorde, seed_key)
SELECT id, 'Contact', 'contact', 1, 'contact_submenu' FROM header_menu_items WHERE seed_key = 'contact'
UNION ALL
SELECT id, 'Declareren', 'declaratie', 10, 'declaratie_submenu' FROM header_menu_items WHERE seed_key = 'contact';
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('header_menu_initialized', '1');

-- Zelfstandige footernavigatie.
CREATE TABLE IF NOT EXISTS footer_menu_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id INT UNSIGNED NULL,
    label VARCHAR(150) NOT NULL,
    link_type VARCHAR(30) NOT NULL,
    page_id INT UNSIGNED NULL,
    link_value VARCHAR(2048) NOT NULL DEFAULT '',
    dropdown_type VARCHAR(30) NOT NULL DEFAULT 'none',
    volgorde INT NOT NULL DEFAULT 0,
    actief TINYINT(1) NOT NULL DEFAULT 1,
    seed_key VARCHAR(100) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_footer_seed (seed_key),
    KEY idx_footer_order (parent_id, volgorde, id),
    KEY idx_footer_page (page_id),
    CONSTRAINT fk_footer_parent FOREIGN KEY (parent_id) REFERENCES footer_menu_items (id) ON DELETE RESTRICT,
    CONSTRAINT fk_footer_page FOREIGN KEY (page_id) REFERENCES pages (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

START TRANSACTION;
INSERT IGNORE INTO footer_menu_items (label, link_type, dropdown_type, volgorde, seed_key)
SELECT groepen.label, 'heading', groepen.dropdown_type, groepen.positie, groepen.sleutel
FROM (
    SELECT 'Snel naar' AS label, 'manual' AS dropdown_type, 1 AS positie, 'website' AS sleutel
    UNION ALL SELECT 'Onze speltakken', 'speltakken', 2, 'speltakken'
    UNION ALL SELECT 'Contact en regelen', 'manual', 3, 'praktisch'
) AS groepen
WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'footer_menu_initialized');
INSERT IGNORE INTO footer_menu_items (parent_id, label, link_type, page_id, link_value, volgorde, seed_key)
SELECT footer.id, item.label, item.link_type, item.page_id, item.link_value,
    CASE item.seed_key WHEN 'verhuur' THEN 2 WHEN 'declaratie_submenu' THEN 3 ELSE item.volgorde END,
    CASE item.seed_key WHEN 'contact_submenu' THEN 'contact' WHEN 'declaratie_submenu' THEN 'declaratie' ELSE item.seed_key END
FROM footer_menu_items footer
JOIN header_menu_items item ON (
    (footer.seed_key = 'website' AND item.seed_key IN ('home', 'programma', 'speltakken', 'lidworden'))
    OR (footer.seed_key = 'praktisch' AND item.seed_key IN ('contact_submenu', 'verhuur', 'declaratie_submenu'))
)
WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'footer_menu_initialized');
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('footer_menu_initialized', '1');
COMMIT;

-- ------------------------------------------------------------
-- Beheerders (admin-login voor het CMS)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_users (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username       VARCHAR(100) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    aangemaakt     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Geslaagde logins op het beheerpaneel (inloggeschiedenis, getoond op
-- Beheerpaneel → Accounts). Gebruikersnaam wordt mee opgeslagen zodat
-- de geschiedenis leesbaar blijft als een account verwijderd is.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_logins (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    username     VARCHAR(100) NOT NULL,
    ip_address   VARCHAR(45)  NOT NULL,
    user_agent   VARCHAR(255) NOT NULL DEFAULT '',
    ingelogd_op  DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_user_tijd (user_id, ingelogd_op),
    KEY idx_tijd (ingelogd_op)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Auditlog: wie heeft wanneer welke wijziging gedaan in het beheerpaneel
-- (Beheerpaneel → Logs). Gebruikersnaam wordt mee opgeslagen zodat de
-- log leesbaar blijft als een account verwijderd is.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_log (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    aangemaakt_op DATETIME NOT NULL,
    user_id       INT UNSIGNED NULL,
    username      VARCHAR(100) NOT NULL,
    actie         VARCHAR(50)  NOT NULL,
    entiteit      VARCHAR(50)  NOT NULL,
    entiteit_id   INT UNSIGNED NULL,
    omschrijving  VARCHAR(255) NOT NULL DEFAULT '',
    ip_address    VARCHAR(45)  NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    KEY idx_tijd (aangemaakt_op),
    KEY idx_entiteit_actie (entiteit, actie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Mislukte inlogpogingen (brute-force bescherming admin-login)
-- LET OP: op een bestaande installatie voer je deze CREATE TABLE
-- handmatig uit via phpMyAdmin, want dit bestand wordt alleen bij
-- de allereerste installatie automatisch geïmporteerd.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(100) NOT NULL,
    ip_address    VARCHAR(45)  NOT NULL,
    attempted_at  DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_username_tijd (username, attempted_at),
    KEY idx_ip_tijd (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Toegepaste migraties (Beheerpaneel → Updates, zie sql/migrations/ en
-- includes/updater.php). Een verse installatie via install.php krijgt het
-- schema hierboven al compleet, dus alle migratiebestanden die op het
-- moment van deze install.sql al bestaan worden direct als "toegepast"
-- gemarkeerd door install.php — alleen migraties uit latere updates
-- moeten dan nog echt uitgevoerd worden.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS schema_migrations (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    filename     VARCHAR(190) NOT NULL,
    applied_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_filename (filename)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Startgegevens (voorbeeldinhoud — pas alles aan via het beheerpaneel)
-- ============================================================

INSERT INTO documents (id, naam, bestand) VALUES
    (1, '4x kijken formulier', '4x-kijken-formulier.pdf'),
    (2, 'Inschrijfformulier', 'inschrijfformulier.pdf'),
    (3, 'Uitschrijfformulier', 'uitschrijfformulier.pdf')
ON DUPLICATE KEY UPDATE naam = VALUES(naam);

INSERT INTO speltakken (id, naam, slug, kleur, leeftijd, dag_tijd, toelichting, feed_url, afmeld_url, actief, volgorde) VALUES
    (1, 'Bevers', 'bevers', '#E1071A', '5–7 jaar', NULL,
        'Op dit moment hebben wij geen actieve beverspeltak. Zodra dit verandert, maken we dit bekend via onze social media. Lijkt het je leuk om leiding te worden bij de bevers (of een andere speltak)? Mail naar <a href="mailto:info@example.org">info@example.org</a>.',
        NULL, NULL, 1, 1),
    (2, 'Welpen', 'welpen', '#019340', '7–11 jaar', 'Zaterdag 10:00 – 12:00 uur',
        '<p>Voorbeeldtekst. Vul in het beheerpaneel een Scoutdash-feed-URL in om hier automatisch het programma te tonen.</p>',
        NULL, NULL, 1, 2),
    (3, 'Scouts', 'scouts', '#f29102', '11–15 jaar', 'Vrijdag 19:30 – 21:30 uur',
        '<p>Voorbeeldtekst. Vul in het beheerpaneel een Scoutdash-feed-URL in om hier automatisch het programma te tonen.</p>',
        NULL, NULL, 1, 3),
    (4, 'Explorers', 'explorers', '#9e365b', '15–18 jaar', 'Zaterdag 20:00 – 22:00 uur',
        '<p>Voorbeeldtekst. Vul in het beheerpaneel een Scoutdash-feed-URL in om hier automatisch het programma te tonen.</p>',
        NULL, NULL, 1, 4),
    (5, 'Roverscouts', 'roverscouts', '#0066B2', '18–21 jaar', 'Zaterdag 18:00 – 20:00 uur',
        '<p>Voorbeeldtekst. Vul in het beheerpaneel een Scoutdash-feed-URL in om hier automatisch het programma te tonen.</p>',
        NULL, NULL, 1, 5),
    (6, 'Stam', 'stam', '#6c757d', '18+ (vrijwilligers/leden)', 'Voor vrijwilligers en leden boven de 21 jaar · ongeveer iedere 2 maanden',
        '<p>Voorbeeldtekst. Vul in het beheerpaneel een Scoutdash-feed-URL in om hier automatisch het programma te tonen.</p>',
        NULL, NULL, 1, 6)
ON DUPLICATE KEY UPDATE naam = VALUES(naam);

INSERT INTO info_cards (id, sectie, titel, tekst, afbeelding, document_id, knop_tekst, anchor, volgorde) VALUES
    (1, 'lidworden', 'Gratis kennismaken',
        '<p>Twijfel je nog? Je mag vier keer gratis en vrijblijvend meedoen voordat je je aanmeldt als lid. We hebben voor elke leeftijd een eigen groep – kijk bij <a href="programma">Programma</a> wanneer je welkom bent.</p><p>Vul het 4x kijken formulier in, dan nemen we contact met je op om een startdatum af te spreken. Let op: tijdens deze periode sta je nog niet in de maillijst, houd dus zelf het programma in de gaten.</p>',
        NULL, 1, '4x kijken formulier (PDF)', NULL, 1),
    (2, 'lidworden', 'Inschrijven &amp; contributie',
        '<p>De contributie bedraagt &euro;9,50 per maand (automatische incasso). Lukt betalen niet? Kijk op <a href="https://www.leergeld.nl/parkstad" target="_blank" rel="noopener">leergeld.nl/parkstad</a> of <a href="https://www.samenvoorallekinderen.nl" target="_blank" rel="noopener">samenvoorallekinderen.nl</a>.</p><p>Download het inschrijfformulier, vul het in en mail het naar <a href="mailto:info@example.org">info@example.org</a>.</p>',
        NULL, 2, 'Inschrijfformulier (PDF)', 'inschrijven', 2),
    (3, 'lidworden', 'Vrijwilliger worden',
        '<p>Met jouw interesse en talenten als uitgangspunt bekijken we graag welke rol bij je past – er is voor elk wat wils. Mail naar <a href="mailto:info@example.org">info@example.org</a>.</p>',
        NULL, NULL, NULL, NULL, 3),
    (4, 'lidworden', 'Uitschrijven',
        '<p>Opzeggen kan per begin van de eerstvolgende kalendermaand; we hanteren een opzegtermijn van een maand. Na verwerking ontvang je een bevestiging per mail.</p><p>Vul het digitale uitschrijfformulier in, onderteken het en verzend het. Let op: lopende aanmeldingen voor activiteiten vervallen hiermee niet automatisch – neem daarvoor contact op met de leiding.</p>',
        NULL, 3, 'Uitschrijfformulier (PDF)', NULL, 4)
ON DUPLICATE KEY UPDATE titel = VALUES(titel);

INSERT INTO settings (setting_key, setting_value) VALUES
    ('site_title', 'Scouting Voorbeeld | Een wereld vol avontuur'),
    ('meta_description', 'Scouting Voorbeeld biedt kinderen en jongeren van 5 tot 21 jaar wekelijks een avontuurlijk programma. Bekijk het programma per speltak, word lid of huur ons clubgebouw.'),
    ('site_url', 'https://www.example.org/'),
    ('og_image', ''),
    ('google_site_verification', ''),
    ('ga_measurement_id', ''),
    ('cookie_banner_title', 'Wij gebruiken cookies'),
    ('cookie_banner_text', 'Met jouw toestemming gebruiken we Google Analytics om anoniem bij te houden hoe onze website wordt gebruikt. Zonder toestemming plaatsen we geen analytische cookies.'),
    ('cookie_banner_accept', 'Accepteren'),
    ('cookie_banner_reject', 'Weigeren'),
    ('cookie_banner_settings', 'Instellingen'),
    ('cookie_privacy_link', ''),
    ('notice_bar_enabled', '0'),
    ('notice_bar_text', '<strong>Let op:</strong> dit is een voorbeeldmelding.'),

    ('logo_image', ''),
    ('org_naam', 'Scouting Voorbeeld'),
    ('org_straat', 'Voorbeeldstraat 1'),
    ('org_postcode', '1234 AB'),
    ('org_plaats', 'Voorbeeldstad'),
    ('org_land', 'NL'),
    ('org_email', 'info@example.org'),
    ('org_telefoon', '+31201234567'),
    ('org_telefoon_display', '020 - 123 45 67'),
    ('org_telefoon_note', '(alleen bereikbaar tijdens opkomsttijden)'),
    ('org_maps_link', 'https://www.google.com/maps'),
    ('org_gebouw_extra', '(Bereikbaar via de poort aan de achterzijde)'),
    ('correspondentie_adres', 'Postbus 1<br>1234 AB Voorbeeldstad'),
    ('declaratie_link', 'https://www.example.org/declareren'),
    ('social_facebook', 'https://facebook.com/'),
    ('social_instagram', 'https://instagram.com/'),
    ('social_youtube', 'https://www.youtube.com/'),

    ('hero_title', 'Een wereld vol avontuur'),
    ('hero_text', 'Scouting Voorbeeld biedt kinderen en jongeren van 5 tot 21 jaar elke week een avontuurlijk programma vol spel, vriendschap en uitdaging.'),
    ('hero_btn1_text', 'Doe mee!'),
    ('hero_btn1_link', '#lidworden'),
    ('hero_btn2_text', 'Bekijk het programma'),
    ('hero_btn2_link', 'programma'),

    ('feature1_image', ''),
    ('feature1_alt', 'Bever met microscoop'),
    ('feature1_title', 'Wat is Scouting?'),
    ('feature1_text', 'Scouting biedt leuke en spannende activiteiten voor meiden en jongens vanaf 5 jaar waarmee ze worden uitgedaagd zich persoonlijk te ontwikkelen.<br><a href="#lidworden">Verder lezen &rarr;</a>'),

    ('feature2_image', ''),
    ('feature2_alt', 'Scouts activiteit'),
    ('feature2_title', 'Kom kijken!'),
    ('feature2_text', 'Bij Scouting Voorbeeld ben je altijd welkom om vier keer gratis te komen kijken. Stuur wel vooraf even een mailtje.<br><a href="#lidworden">Meer info &rarr;</a>'),

    ('feature3_image', ''),
    ('feature3_alt', 'Bevers buiten'),
    ('feature3_title', 'Snel naar'),
    ('feature3_text', 'Direct naar het programma, contactgegevens of informatie over verhuur van ons clubgebouw.<br><a href="programma">Programma</a> &middot; <a href="contact">Contact</a> &middot; <a href="verhuur">Verhuur</a>'),

    ('programma_intro', 'Bekijk het actuele programma per speltak.'),
    ('programma_footer_note', 'Het programma is ook te zien in de Scouting-app.'),
    ('speltakken_page_active', '1'),
    ('speltakken_intro', 'Bij scouting worden de leden ingedeeld in speltakken: groepen op basis van leeftijd. Bekijk per speltak wat we doen, wanneer we opkomst hebben en wat er op het programma staat.'),

    ('lidworden_intro', 'Nieuwsgierig naar Scouting? Je bent van harte welkom.'),
    ('lidworden_tekst_1', 'Scouting staat voor uitdaging! Scouting biedt leuke en spannende activiteiten waarmee meiden en jongens worden uitgedaagd zich persoonlijk te ontwikkelen. Al vanaf 5 jaar ben je welkom bij Scouting, waar je iedere week weer uitdagende activiteiten doet. Bij Scouting Voorbeeld willen we kinderen en jongeren iedere week een uitdagend spelaanbod bieden. Lid worden? <a href="#inschrijven">Klik hier</a> voor meer informatie!'),
    ('lidworden_tekst_2', 'Bij scouting worden de leden onderverdeeld in speltakken. Dit zijn groepen gebaseerd op de leeftijd van de kinderen. De jongste groep heet de bevers, daarna komen de welpen, vervolgens de scouts, de explorers en de roverscouts. Afhankelijk van je speltak ben je bezig met andere activiteiten. De leeftijden per speltak zie je hier onder. Bekijk ook eens het <a href="programma">programma</a> van de verschillende speltakken.'),

    ('verhuur_page_active', '1'),
    ('verhuur_map_active', '1'),
    ('verhuur_map_url', ''),
    ('verhuur_meta_omschrijving', ''),
    ('verhuur_bereikbaarheid', '<p>Ca. 10 minuten lopen vanaf het station.</p>'),
    ('verhuur_migrated', '1'),
    ('verhuur_intro', 'Ons clubgebouw in Voorbeeldstad is te huur voor scoutingverenigingen en andere jeugdgroepen.'),
    ('verhuur_photo', ''),
    ('verhuur_voorzieningen', '<ul><li>Grote zaal voor max. 25 personen</li><li>Slaap-/activiteitenzaal (15 x 6,5 meter)</li><li>Keuken/stafkamer met complete kookapparatuur</li><li>2 reguliere toiletten + 1 rolstoeltoegankelijk toilet</li><li>Douche en wasgelegenheid (4 kranen)</li><li>Verlichte overkapping en grasveld (tenten toegestaan)</li><li>WiFi en parkeergelegenheid</li></ul>'),
    ('verhuur_voorwaarden', '<ul><li>Verhuur vanaf 2 nachten, uitsluitend in de zomervakantie</li><li>Alleen aan scoutingverenigingen en andere jeugdgroepen</li><li>Niet beschikbaar voor feesten; alcoholgebruik niet toegestaan</li><li>Incidentele verhuur (dagdeel) op aanvraag mogelijk</li></ul>'),
    ('verhuur_contact_tekst', 'Interesse of vragen over beschikbaarheid?'),
    ('verhuur_email', 'verhuur@example.org'),

    ('contact_page_active', '1'),
    ('contact_meta_omschrijving', ''),
    ('contact_menu_migrated', '1'),
    ('contact_submenu_migrated', '1'),
    ('contact_intro', 'We horen graag van je.'),

    ('footer_copyright', 'Copyright &copy; {jaar} Scouting Voorbeeld')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
