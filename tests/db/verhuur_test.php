<?php
define('UPLOAD_DIR', test_backup_dir());
require_once TEST_ROOT . '/includes/functions.php';
require_once TEST_ROOT . '/admin/includes/content_order.php';

function verhuur_test_migrate(): void
{
    require TEST_ROOT . '/sql/migrations/0017_verhuur_page.php';
}

function verhuur_test_prepare_upgrade(): void
{
    db()->exec('DROP TABLE verhuur_fotos');
    db()->exec("DELETE FROM settings WHERE setting_key IN
        ('verhuur_migrated', 'verhuur_page_active', 'verhuur_map_active', 'verhuur_map_url',
         'verhuur_meta_omschrijving', 'verhuur_bereikbaarheid')");
    db()->exec("UPDATE header_menu_items SET link_type = 'section', link_value = 'verhuur' WHERE seed_key = 'verhuur'");
}

test('nieuwe installatie reserveert Verhuur en bevat een lege galerij en de nieuwe menubestemming', function () {
    assert_same([], verhuur_fotos());
    assert_same('1', db()->query("SELECT setting_value FROM settings WHERE setting_key='verhuur_page_active'")->fetchColumn());
    assert_same('verhuur', db()->query("SELECT link_type FROM header_menu_items WHERE seed_key='verhuur'")->fetchColumn());
    assert_same('verhuur-2', unique_page_slug('Verhuur'));
});

test('0017 stopt vóór DDL bij een slugconflict en herstelt na een fout in de datamutaties', function () {
    $freshTable = db()->query('SHOW CREATE TABLE verhuur_fotos')->fetch(PDO::FETCH_NUM)[1];
    verhuur_test_prepare_upgrade();
    db()->exec("INSERT INTO pages (titel, slug) VALUES ('Bestaande pagina', 'verhuur')");
    try {
        verhuur_test_migrate();
        fail('Migratie ging door met een slugconflict.');
    } catch (RuntimeException $exception) {
        assert_contains('slug "verhuur" is al in gebruik', $exception->getMessage());
    }
    assert_same(false, db()->query("SHOW TABLES LIKE 'verhuur_fotos'")->fetchColumn());
    db()->exec("UPDATE pages SET slug = 'oude-verhuur' WHERE slug = 'verhuur'");

    db()->exec("CREATE TRIGGER verhuur_test_fail BEFORE UPDATE ON header_menu_items FOR EACH ROW
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Verhuur testfout'");
    try {
        verhuur_test_migrate();
        fail('Migratie ging door ondanks een databasefout.');
    } catch (PDOException $exception) {
        assert_same('45000', $exception->getCode());
    } finally {
        db()->exec('DROP TRIGGER verhuur_test_fail');
    }
    assert_same($freshTable, db()->query('SHOW CREATE TABLE verhuur_fotos')->fetch(PDO::FETCH_NUM)[1]);
    assert_same(false, db()->query("SELECT setting_value FROM settings WHERE setting_key='verhuur_migrated'")->fetchColumn());
    verhuur_test_migrate();
    assert_same([], verhuur_fotos(), 'ontbrekende hoofdfoto geeft een lege galerij');
});

test('0017 bewaart bestaande inhoud en menuvelden, importeert de foto eenmaal en herschrijft alleen interne links', function () {
    verhuur_test_prepare_upgrade();
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0700, true);
    }
    $filename = 'clubgebouw-test.png';
    $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZsAAAAASUVORK5CYII=');
    file_put_contents(UPLOAD_DIR . '/' . $filename, $bytes);
    set_setting('site_url', 'https://example.test/vereniging');
    set_setting('verhuur_photo', verhuur_foto_url($filename));
    set_setting('verhuur_voorwaarden', '<p><a href="assets/uploads/voorwaarden.pdf">PDF</a></p>');
    set_setting('verhuur_map_active', '0');
    set_setting('hero_btn1_link', '/vereniging/#verhuur');
    $html = '<a title="href=\'#verhuur\'" HREF = \'index.php#verhuur\'>Intern</a>'
        . '<a href="https://other.test/#verhuur">Extern</a><p data-href="#verhuur">Tekst</p>'
        . '<!-- <a href="#verhuur">Commentaar</a> -->';
    db()->prepare("UPDATE pages SET inhoud = ? WHERE slug = 'oude-verhuur'")->execute([$html]);
    db()->exec("UPDATE header_menu_items SET dropdown_type='manual' WHERE seed_key='home'");
    $parent = (int) db()->query("SELECT id FROM header_menu_items WHERE seed_key='home'")->fetchColumn();
    db()->prepare("INSERT INTO header_menu_items (parent_id,label,link_type,link_value,volgorde,actief)
        VALUES (?, 'Verborgen verhuur', 'url', '/#verhuur', 8, 0)")->execute([$parent]);
    $menuBefore = db()->query('SELECT * FROM header_menu_items ORDER BY id')->fetchAll();

    verhuur_test_migrate();
    $menuAfter = db()->query('SELECT * FROM header_menu_items ORDER BY id')->fetchAll();
    foreach ($menuBefore as &$item) {
        if ($item['seed_key'] === 'verhuur' || $item['label'] === 'Verborgen verhuur') {
            $item['link_type'] = 'verhuur';
            $item['link_value'] = '';
        }
    }
    unset($item);
    assert_same($menuBefore, $menuAfter);
    assert_same($filename, verhuur_fotos()[0]['afbeelding']);
    assert_same($bytes, file_get_contents(UPLOAD_DIR . '/' . $filename));
    $values = db()->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'verhuur_%'
        OR setting_key='hero_btn1_link'")->fetchAll(PDO::FETCH_KEY_PAIR);
    assert_same(verhuur_foto_url($filename), $values['verhuur_photo']);
    assert_same('0', $values['verhuur_map_active']);
    assert_same('verhuur', $values['hero_btn1_link']);
    assert_contains('voorwaarden.pdf', $values['verhuur_voorwaarden']);
    assert_same(str_replace("HREF = 'index.php#verhuur'", "HREF = 'verhuur'", $html), get_page_by_slug('oude-verhuur')['inhoud']);
    assert_contains('Instelling: verhuur_voorwaarden', implode(', ', find_upload_usage('voorwaarden.pdf')));

    db()->exec("UPDATE verhuur_fotos SET actief = 0, onderschrift = 'Gewijzigd'");
    set_setting('verhuur_page_active', '0');
    assert_same([], verhuur_fotos(true));
    assert_true(in_array('Verhuur – Fotogalerij', find_upload_usage($filename), true));
    assert_true(in_array('Instelling: verhuur_photo', find_upload_usage($filename), true));
    db()->exec("DELETE FROM header_menu_items WHERE link_type = 'verhuur'");
    verhuur_test_migrate();
    assert_same(['Gewijzigd'], array_column(verhuur_fotos(), 'onderschrift'));
    assert_same('0', db()->query("SELECT setting_value FROM settings WHERE setting_key='verhuur_page_active'")->fetchColumn());
    assert_same([], db()->query("SELECT id FROM header_menu_items WHERE link_type = 'verhuur'")->fetchAll());
    db()->exec('DELETE FROM verhuur_fotos');
    verhuur_test_migrate();
    assert_same([], verhuur_fotos(), 'opnieuw uitvoeren herstelt verwijderde items niet');
    assert_true(is_file(UPLOAD_DIR . '/' . $filename));
});

test('0017 voegt geen verhuurbestemming toe als die eerder uit het menu is verwijderd', function () {
    verhuur_test_prepare_upgrade();
    db()->exec("DELETE FROM header_menu_items WHERE seed_key='verhuur'");
    verhuur_test_migrate();
    assert_same([], db()->query("SELECT id FROM header_menu_items WHERE link_type='verhuur'")->fetchAll());
});

test('0018 voegt bestaande adrestekst veilig en eenmalig samen met bereikbaarheid', function () {
    set_setting('verhuur_adres_tekst', "Ingang via <poort>\nNaast het pad");
    set_setting('verhuur_bereikbaarheid', '<p>Volg het fietspad.</p>');
    $migrate = static function (): void {
        require TEST_ROOT . '/sql/migrations/0018_verhuur_bereikbaarheid.php';
    };
    $read = static function () {
        return db()->query("SELECT setting_value FROM settings WHERE setting_key = 'verhuur_bereikbaarheid'")->fetchColumn();
    };
    $migrate();
    assert_same("<p>Ingang via &lt;poort&gt;<br>\nNaast het pad</p><p>Volg het fietspad.</p>", $read());
    assert_same(false, db()->query("SELECT setting_value FROM settings WHERE setting_key = 'verhuur_adres_tekst'")->fetchColumn());
    set_setting('verhuur_bereikbaarheid', '<p>Nieuwe aanwijzing.</p>');
    $migrate();
    assert_same('<p>Nieuwe aanwijzing.</p>', $read());
});
