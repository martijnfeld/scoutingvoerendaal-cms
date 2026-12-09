<?php
/** Publicatie en verwijdering gebruiken dezelfde controles in overzicht en editor. */
require_once __DIR__ . '/../../includes/header_menu.php';

/** Ook verborgen menu-items en eigen URL's gelden als bestaande navigatiekoppeling. */
function page_header_used(string $key, array $page = [], ?array $lockedRows = null): bool
{
    $rows = $lockedRows ?? header_menu_rows() ?? header_menu_legacy_rows();
    $fixed = in_array($key, ['speltakken', 'verhuur', 'contact'], true);
    $slug = $fixed ? $key : ($page['slug'] ?? '');
    foreach ($rows as $row) {
        if ($key === 'content' && $row['link_type'] === 'page' && (int) $row['page_id'] === (int) $page['id']) {
            return true;
        }
        if (($fixed && $row['link_type'] === $key) || ($key === 'verhuur' && header_menu_is_fixed_page($row, 'verhuur'))
            || ($key === 'contact' && header_menu_is_fixed_page($row, 'contact'))) {
            return true;
        }
        if ($row['link_type'] !== 'url') { continue; }
        $url = $row['link_value'];
        if (preg_match('#^https?://#i', $url)) {
            $base = rtrim(get_setting('site_url'), '/') . '/';
            if (strpos($url, $base) !== 0) { continue; }
            $url = substr($url, strlen($base));
        }
        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        $path = trim(preg_replace('#^(?:\./|/)+#', '', $path), '/');
        if ($path === $slug) { return true; }
        if ($fixed && $path === $key . '.php') { return true; }
        if ($key === 'content' && $path === 'pagina.php') {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            if (($query['slug'] ?? null) === $slug) { return true; }
        }
    }
    return false;
}

/** Menuwijzigingen en publicatie delen hun vergrendeling. */
function page_lock_header(): ?array
{
    try {
        return db()->query('SELECT * FROM header_menu_items ORDER BY volgorde, id FOR UPDATE')->fetchAll();
    } catch (PDOException $exception) {
        if (!header_menu_missing_table($exception)) { throw $exception; }
        return null;
    }
}

/** Headeritems die rechtstreeks naar deze pagina (via ID) verwijzen. */
function page_menu_items(int $pageId, ?array $rows): array
{
    return array_values(array_filter($rows ?? [], function ($row) use ($pageId) {
        return $row['link_type'] === 'page' && (int) $row['page_id'] === $pageId;
    }));
}

/** Zichtbaar in het menu = minstens één actief headeritem naar deze pagina. */
function page_menu_visible(int $pageId): bool
{
    foreach (page_menu_items($pageId, header_menu_rows()) as $row) {
        if ($row['actief']) { return true; }
    }
    return false;
}

/** Zet de menuzichtbaarheid; draait binnen de transactie met vergrendelde $rows. Nieuw item komt achteraan in het hoofdmenu. */
function page_menu_set_visible(int $pageId, string $title, bool $visible, ?array $rows): void
{
    if ($rows === null) { return; }
    $items = page_menu_items($pageId, $rows);
    if ($items) {
        db()->prepare('UPDATE header_menu_items SET actief = ? WHERE page_id = ? AND link_type = ?')
            ->execute([$visible ? 1 : 0, $pageId, 'page']);
        $changed = false;
        foreach ($items as $row) { if ((bool) $row['actief'] !== $visible) { $changed = true; } }
        if ($changed) {
            audit_log('update', 'header_menu', (int) $items[0]['id'],
                'Headermenu: ' . $items[0]['label'] . ($visible ? ' zichtbaar gemaakt' : ' verborgen'));
        }
    } elseif ($visible) {
        $position = 1;
        foreach ($rows as $row) {
            if ($row['parent_id'] === null) { $position = max($position, min(2147483647, (int) $row['volgorde'] + 1)); }
        }
        db()->prepare(
            'INSERT INTO header_menu_items (label, link_type, page_id, link_value, dropdown_type, parent_id, volgorde, actief)
             VALUES (?, ?, ?, ?, ?, NULL, ?, 1)'
        )->execute([mb_substr($title, 0, 150), 'page', $pageId, '', 'none', $position]);
        audit_log('create', 'header_menu', (int) db()->lastInsertId(), 'Headermenu: ' . $title);
    }
}

function page_overview_mutate(string $key, int $id, string $action): void
{
    db()->beginTransaction();
    try {
        // Dezelfde vergrendelvolgorde als het headerbeheer: eerst het menu, dan de pagina.
        $headerRows = page_lock_header();
        $page = [];
        if ($key === 'content') {
            $stmt = db()->prepare('SELECT * FROM pages WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $page = $stmt->fetch();
            if (!$page) { throw new RuntimeException('Pagina niet gevonden.'); }
        }
        $definition = page_editor_definition($key, $page);
        $publicationKey = in_array($key, ['speltakken', 'verhuur', 'contact'], true) ? $key . '_page_active' : null;
        if ($publicationKey !== null) {
            $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ? FOR UPDATE');
            $stmt->execute([$publicationKey]);
            $value = $stmt->fetchColumn();
            $definition['actief'] = $value === false || $value === '1';
        }
        if ($action === 'delete' && $definition['can_delete']) {
            if (page_header_used($key, $page, $headerRows)) {
                throw new RuntimeException('Deze pagina wordt gebruikt in de header. Verwijder eerst de navigatiekoppelingen via Inhoud → Menu.');
            }
            if (header_menu_page_used($id, true)) {
                throw new RuntimeException('Deze pagina wordt gebruikt in de footer. Verwijder eerst de koppelingen via Inhoud → Menu → Footer.');
            }
            db()->prepare('DELETE FROM pages WHERE id = ?')->execute([$id]);
            audit_log('delete', 'pagina', $id, 'Pagina "' . $definition['titel'] . '" verwijderd');
        } elseif ($action === 'toggle' && $definition['can_toggle']) {
            $active = !$definition['actief'];
            if (!$active && page_header_used($key, $page, $headerRows)) {
                throw new RuntimeException('Deze pagina wordt gebruikt in de header. Verwijder eerst de navigatiekoppelingen via Inhoud → Menu.');
            }
            if ($publicationKey !== null) {
                set_setting($publicationKey, $active ? '1' : '0');
            } else {
                db()->prepare('UPDATE pages SET actief = ? WHERE id = ?')->execute([$active ? 1 : 0, $id]);
            }
            audit_log('toggle', 'pagina', $id ?: null, 'Pagina "' . $definition['titel'] . '" ' . ($active ? 'ingeschakeld' : 'uitgeschakeld'));
        } else {
            throw new RuntimeException('Deze actie is niet beschikbaar voor deze pagina.');
        }
        db()->commit();
    } catch (Throwable $exception) {
        if (db()->inTransaction()) { db()->rollBack(); }
        throw $exception;
    }
}
