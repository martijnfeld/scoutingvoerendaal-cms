<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/header_menu.php';

$pdo = db();
$pdo->beginTransaction();
try {
    $rows = $pdo->query('SELECT * FROM header_menu_items ORDER BY volgorde, id FOR UPDATE')->fetchAll();
    $claim = $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('contact_submenu_migrated', '1')");
    if ($claim) {
        $parentId = null;
        foreach ($rows as $item) {
            if ($item['seed_key'] === 'contact' && $item['link_type'] === 'contact'
                && $item['parent_id'] === null && in_array($item['dropdown_type'], ['none', 'manual'], true)) {
                $parentId = (int) $item['id'];
                break;
            }
        }
        if ($parentId !== null) {
            $pdo->prepare("UPDATE header_menu_items SET dropdown_type = 'manual' WHERE id = ? AND dropdown_type = 'none'")
                ->execute([$parentId]);
            $hasContact = $hasDeclarations = false;
            $declarations = declaratie_url();
            foreach ($rows as $item) {
                if ((int) $item['parent_id'] !== $parentId) {
                    continue;
                }
                $hasContact = $hasContact || header_menu_is_fixed_page($item, 'contact');
                $hasDeclarations = $hasDeclarations || $item['link_type'] === 'declaratie'
                    || ($declarations !== null && header_menu_url($item, './') === $declarations);
            }
            $insert = $pdo->prepare("INSERT INTO header_menu_items (parent_id, label, link_type, volgorde, seed_key)
                VALUES (?, ?, ?, ?, ?)");
            if (!$hasContact) {
                $insert->execute([$parentId, 'Contact', 'contact', 1, 'contact_submenu']);
            }
            if (!$hasDeclarations) {
                $insert->execute([$parentId, 'Declareren', 'declaratie', 10, 'declaratie_submenu']);
            }
        }
    }
    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}
