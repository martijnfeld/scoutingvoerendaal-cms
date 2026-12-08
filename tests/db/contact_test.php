<?php
require_once TEST_ROOT . '/includes/functions.php';
require_once TEST_ROOT . '/includes/header_menu.php';

function migrate_contact_page(): void
{
    require TEST_ROOT . '/sql/migrations/0019_contact_page.php';
}

test('migratie koppelt Verhuur aan Contact zonder inhoud, labels of ids te wijzigen', function () {
    db()->exec("DELETE FROM settings WHERE setting_key = 'contact_menu_migrated'");
    db()->exec("UPDATE header_menu_items SET parent_id = NULL, label = 'Huur ons gebouw' WHERE seed_key = 'verhuur'");
    db()->exec("UPDATE header_menu_items SET link_type = 'section', link_value = 'contact', dropdown_type = 'none' WHERE seed_key = 'contact'");
    set_setting('contact_intro', 'Bestaande introductie');
    $rentalId = db()->query("SELECT id FROM header_menu_items WHERE seed_key = 'verhuur'")->fetchColumn();
    $contactId = db()->query("SELECT id FROM header_menu_items WHERE seed_key = 'contact'")->fetchColumn();
    migrate_contact_page();
    $contact = db()->query("SELECT * FROM header_menu_items WHERE seed_key = 'contact'")->fetch();
    $rental = db()->query("SELECT * FROM header_menu_items WHERE seed_key = 'verhuur'")->fetch();
    assert_same($contactId, $contact['id']);
    assert_same('contact', $contact['link_type']);
    assert_same('manual', $contact['dropdown_type']);
    assert_same($rentalId, $rental['id']);
    assert_same($contactId, $rental['parent_id']);
    assert_same('Huur ons gebouw', $rental['label']);
    assert_same('Bestaande introductie', db()->query("SELECT setting_value FROM settings WHERE setting_key = 'contact_intro'")->fetchColumn());

    db()->exec("DELETE FROM header_menu_items WHERE seed_key = 'verhuur'");
    migrate_contact_page();
    assert_same(false, db()->query("SELECT id FROM header_menu_items WHERE seed_key = 'verhuur'")->fetchColumn());
});

test('migratie stopt wanneer de vaste slug al door een vrije pagina wordt gebruikt', function () {
    db()->exec("INSERT INTO pages (titel, slug) VALUES ('Eigen contact', 'contact')");
    $before = header_menu_rows();
    try {
        migrate_contact_page();
        fail('Migratie ging door met een slugconflict.');
    } catch (RuntimeException $exception) {
        assert_contains('slug "contact" is al in gebruik', $exception->getMessage());
    }
    assert_same($before, header_menu_rows());
});

test('0020 voegt Contact en Declareren toe zonder eigen submenu-items te verdubbelen', function () {
    db()->exec("DELETE FROM header_menu_items WHERE seed_key IN ('contact_submenu', 'declaratie_submenu')");
    db()->exec("DELETE FROM settings WHERE setting_key = 'contact_submenu_migrated'");
    $id = (int) db()->query("SELECT id FROM header_menu_items WHERE seed_key = 'contact'")->fetchColumn();
    db()->prepare("INSERT INTO header_menu_items (parent_id, label, link_type, link_value)
        VALUES (?, 'Eigen contactlink', 'url', './contact')")->execute([$id]);
    $migrate = static function (): void {
        require TEST_ROOT . '/sql/migrations/0020_contact_submenu.php';
    };
    $migrate();
    $children = db()->prepare('SELECT label FROM header_menu_items WHERE parent_id = ? ORDER BY volgorde, id');
    $children->execute([$id]);
    assert_same(['Eigen contactlink', 'Declareren'], $children->fetchAll(PDO::FETCH_COLUMN));
    db()->exec("DELETE FROM header_menu_items WHERE seed_key = 'declaratie_submenu'");
    $migrate();
    $children->execute([$id]);
    assert_same(['Eigen contactlink'], $children->fetchAll(PDO::FETCH_COLUMN));
});

test('0020 maakt het standaarditem ook een dropdown als Verhuur eerder is verwijderd', function () {
    db()->exec("DELETE FROM header_menu_items WHERE label = 'Eigen contactlink'");
    db()->exec("DELETE FROM settings WHERE setting_key = 'contact_submenu_migrated'");
    db()->exec("UPDATE header_menu_items SET dropdown_type = 'none' WHERE seed_key = 'contact'");
    require TEST_ROOT . '/sql/migrations/0020_contact_submenu.php';
    $parent = array_values(array_filter(header_menu_tree(''), static function (array $item): bool {
        return $item['seed_key'] === 'contact';
    }))[0];
    assert_same('manual', $parent['dropdown_type']);
    assert_same(['Contact', 'Declareren'], array_column($parent['children'], 'label'));
});
