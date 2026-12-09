<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/footer_menu.php';

$pdo = db();
$pdo->exec(<<<'SQL'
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
SQL
);

$pdo->beginTransaction();
try {
    $claim = $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('footer_menu_initialized', '1')");
    if ($claim && !$pdo->query('SELECT id FROM footer_menu_items LIMIT 1')->fetchColumn()) {
        $groups = footer_menu_legacy_groups(header_menu_tree('./'), true);
        $targets = [];
        foreach (header_menu_rows() ?? [] as $item) {
            $url = $item['actief'] ? header_menu_url($item, './') : null;
            if ($url !== null) {
                $targets[$url][$item['label']] = $item;
            }
        }
        $insert = $pdo->prepare('INSERT INTO footer_menu_items
            (parent_id, label, link_type, page_id, link_value, dropdown_type, volgorde, actief, seed_key)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $position = 0;
        foreach ($groups as $key => $group) {
            $automatic = $key === 'speltakken';
            $visibilityKey = ['website' => 'footer_show_navigation', 'speltakken' => 'footer_show_speltakken'][$key] ?? null;
            $active = $visibilityKey === null || get_setting($visibilityKey, '1') === '1';
            $insert->execute([null, $group['title'], 'heading', null, '', $automatic ? 'speltakken' : 'manual',
                ++$position, $active ? 1 : 0, $key]);
            $parentId = (int) $pdo->lastInsertId();
            if ($automatic) {
                continue;
            }
            if ($key === 'praktisch') {
                $links = [['Contact', 'contact'], ['Verhuur', 'verhuur'], ['Declareren', 'declaratie']];
                foreach ($links as $index => [$label, $type]) {
                    $insert->execute([$parentId, $label, $type, null, '', 'none', $index + 1, 1, $type]);
                }
                continue;
            }
            foreach ($group['links'] as $index => $link) {
                $target = $targets[$link['url']][$link['label']] ?? null;
                $insert->execute([$parentId, $link['label'], $target['link_type'] ?? 'url', $target['page_id'] ?? null,
                    $target['link_value'] ?? $link['url'], 'none', $index + 1, 1, null]);
            }
        }
    }
    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}
