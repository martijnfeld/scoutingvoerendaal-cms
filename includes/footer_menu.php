<?php
require_once __DIR__ . '/header_menu.php';

/** Vormt de footernavigatie uit de zichtbare website-inhoud. */
function footer_menu_legacy_groups(array $headerMenu, bool $includeHiddenNavigation = false): array
{
    $practical = array_filter([
        'Contact' => contact_page_active() ? contact_url() : null,
        'Verhuur' => verhuur_page_active() ? verhuur_url() : null,
        'Declareren' => declaratie_url(),
    ]);

    $speltakken = [];
    if (get_setting('footer_show_speltakken', '1') === '1') {
        foreach (get_speltakken(true) as $speltak) {
            $speltakken[] = ['label' => $speltak['naam'], 'url' => speltak_url($speltak['slug'])];
        }
    }

    $navigation = [];
    if ($includeHiddenNavigation || get_setting('footer_show_navigation', '1') === '1') {
        $seen = array_fill_keys(array_merge(array_values($practical), array_column($speltakken, 'url')), true);
        foreach ($headerMenu as $item) {
            $links = [$item];
            if ($item['dropdown_type'] === 'manual') {
                $links = array_merge($links, $item['children']);
            }
            foreach ($links as $link) {
                if (!isset($seen[$link['url']])) {
                    $navigation[] = $link;
                    $seen[$link['url']] = true;
                }
            }
        }
    }

    $practicalLinks = [];
    foreach ($practical as $label => $url) {
        $practicalLinks[] = ['label' => $label, 'url' => $url];
    }

    return [
        'website' => ['title' => 'Snel naar', 'links' => $navigation],
        'speltakken' => ['title' => 'Onze speltakken', 'links' => $speltakken],
        'praktisch' => ['title' => 'Contact en regelen', 'links' => $practicalLinks],
    ];
}

function footer_menu_groups(string $homeHref, array $headerMenu): array
{
    $rows = header_menu_rows(true);
    if ($rows === null) {
        return footer_menu_legacy_groups($headerMenu);
    }
    $groups = [];
    foreach (header_menu_tree($homeHref, '', '', true, $rows) as $item) {
        $groups[$item['id']] = ['title' => $item['label'], 'url' => $item['url'], 'links' => $item['children']];
    }
    return $groups;
}
