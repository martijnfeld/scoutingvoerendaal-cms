<?php
require_once __DIR__ . '/../../includes/functions.php';

$pdo = db();
if ($pdo->query("SELECT id FROM pages WHERE slug = 'verhuur'")->fetchColumn()) {
    throw new RuntimeException('De slug "verhuur" is al in gebruik. Kies via Inhoud → Pagina’s een andere slug voor die pagina en voer de migratie opnieuw uit.');
}

// DDL commit impliciet. Alle datamutaties en de markering worden samen opgeslagen.
$pdo->exec(<<<'SQL'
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
);

$pdo->beginTransaction();
try {
    $claim = $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('verhuur_migrated', '1')");
    if ($claim) {
        $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
            ('verhuur_page_active', '1'), ('verhuur_map_active', '1'), ('verhuur_map_url', ''),
            ('verhuur_meta_omschrijving', ''), ('verhuur_bereikbaarheid', '')");
        $values = $pdo->query("SELECT setting_key, setting_value FROM settings
            WHERE setting_key IN ('site_url', 'verhuur_photo')")->fetchAll(PDO::FETCH_KEY_PAIR);
        $site = $values['site_url'] ?? '';
        $photo = $values['verhuur_photo'] ?? '';
        $uploadPrefix = rtrim(UPLOAD_URL, '/') . '/';
        $prefixes = [$uploadPrefix, './' . $uploadPrefix, '/' . $uploadPrefix];
        if ($site !== '') {
            $prefixes[] = rtrim($site, '/') . '/' . $uploadPrefix;
            $prefixes[] = rtrim((string) parse_url($site, PHP_URL_PATH), '/') . '/' . $uploadPrefix;
        }
        foreach ($prefixes as $prefix) {
            if (strpos($photo, $prefix) !== 0) {
                continue;
            }
            $filename = rawurldecode(substr($photo, strlen($prefix)));
            if (verhuur_image_info($filename)) {
                $pdo->prepare("INSERT INTO verhuur_fotos (afbeelding, alt_tekst, volgorde)
                    SELECT ?, 'Clubgebouw', 0 FROM DUAL
                    WHERE NOT EXISTS (SELECT 1 FROM verhuur_fotos WHERE afbeelding = ?)")
                    ->execute([$filename, $filename]);
                break;
            }
        }

        $menu = $pdo->prepare("UPDATE header_menu_items SET link_type = 'verhuur', link_value = '' WHERE id = ?");
        foreach ($pdo->query("SELECT id, link_type, link_value FROM header_menu_items WHERE link_type IN ('section', 'url')") as $item) {
            if (($item['link_type'] === 'section' && $item['link_value'] === 'verhuur')
                || ($item['link_type'] === 'url' && (verhuur_legacy_href($item['link_value'], $site)
                    || in_array($item['link_value'], ['/#verhuur', '/index.php#verhuur'], true)))) {
                $menu->execute([$item['id']]);
            }
        }

        // Pas uitsluitend echte ankerattributen aan en behoud de overige HTML letterlijk.
        $rewrite = static function (string $html, bool $isLink) use ($site): string {
            if ($isLink && verhuur_legacy_href($html, $site)) {
                return verhuur_url();
            }
            return preg_replace_callback(
                '~<!--.*?-->|<(script|style|textarea|template)\b[^>]*>.*?</\1\s*>|</?[a-z][a-z0-9:-]*(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~is',
                static function (array $tag) use ($site): string {
                    if (!preg_match('~^<a(?=[\s>])~i', $tag[0])) {
                        return $tag[0];
                    }
                    return preg_replace_callback(
                        '~("[^"]*"|\'[^\']*\')|(?<=\s)(href\s*=\s*)(["\'])(.*?)\3~is',
                        static function (array $attr) use ($site): string {
                            return isset($attr[4]) && verhuur_legacy_href(html_entity_decode($attr[4], ENT_QUOTES, 'UTF-8'), $site)
                                ? $attr[2] . $attr[3] . verhuur_url() . $attr[3] : $attr[0];
                        },
                        $tag[0]
                    );
                },
                $html
            );
        };
        foreach ([
            'settings' => ['setting_key', 'setting_value'],
            'info_cards' => ['id', 'tekst'],
            'pages' => ['id', 'inhoud'],
            'speltakken' => ['id', 'inhoud', 'toelichting'],
            'vrijwilliger_groepen' => ['id', 'toelichting'],
        ] as $table => $columns) {
            $key = array_shift($columns);
            foreach ($columns as $column) {
                $rows = $pdo->query("SELECT {$key}, {$column} FROM {$table} WHERE {$column} LIKE '%#verhuur%' FOR UPDATE")->fetchAll();
                $update = $pdo->prepare("UPDATE {$table} SET {$column} = ? WHERE {$key} = ?");
                foreach ($rows as $row) {
                    $value = $rewrite($row[$column], $table === 'settings' && preg_match('/_link$/D', $row[$key]));
                    if ($value !== $row[$column]) {
                        $update->execute([$value, $row[$key]]);
                    }
                }
            }
        }
    }
    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}
