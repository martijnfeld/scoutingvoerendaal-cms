<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/header_menu.php';

$pdo = db();
if ($pdo->query("SELECT id FROM pages WHERE slug = 'contact'")->fetchColumn()) {
    throw new RuntimeException('De slug "contact" is al in gebruik. Kies via Inhoud → Pagina’s een andere slug voor die pagina en voer de migratie opnieuw uit.');
}

$pdo->beginTransaction();
try {
    $rows = $pdo->query('SELECT * FROM header_menu_items ORDER BY volgorde, id FOR UPDATE')->fetchAll();
    $claim = $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('contact_menu_migrated', '1')");
    if ($claim) {
        $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
            ('contact_page_active', '1'), ('contact_meta_omschrijving', '')");
        $pdo->exec("UPDATE header_menu_items SET link_type = 'contact', link_value = ''
            WHERE link_type = 'section' AND link_value = 'contact'");

        // Verplaats alleen het standaarditem en laat handmatig ingerichte menu's intact.
        $parent = $rental = null;
        foreach ($rows as $item) {
            if ($item['seed_key'] === 'contact' && $item['parent_id'] === null
                && ($item['link_type'] === 'contact' || ($item['link_type'] === 'section' && $item['link_value'] === 'contact'))
                && in_array($item['dropdown_type'], ['none', 'manual'], true)) {
                $parent = $item;
            }
            if ($item['seed_key'] === 'verhuur' && $item['parent_id'] === null
                && $item['dropdown_type'] === 'none' && $item['link_type'] === 'verhuur') {
                $rental = $item;
            }
        }
        if ($parent && $rental) {
            $children = array_filter($rows, static function (array $item) use ($parent): bool {
                return (int) $item['parent_id'] === (int) $parent['id'];
            });
            $hasRental = array_filter($children, static function (array $item): bool {
                return header_menu_is_fixed_page($item, 'verhuur');
            });
            if (!$hasRental) {
                $pdo->prepare("UPDATE header_menu_items SET dropdown_type = 'manual' WHERE id = ?")->execute([$parent['id']]);
                $pdo->prepare('UPDATE header_menu_items SET parent_id = ? WHERE id = ?')->execute([$parent['id'], $rental['id']]);
            }
        }
    }
    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}
