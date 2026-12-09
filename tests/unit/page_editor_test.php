<?php
require_once TEST_ROOT . '/includes/functions.php';
require_once TEST_ROOT . '/admin/includes/settings_schema.php';
require_once TEST_ROOT . '/admin/includes/page_definitions.php';
require_once TEST_ROOT . '/admin/includes/settings_editor.php';

test('paginaschema verdeelt instellingen uniek en selecteert alleen bekende opslaghandlers', function () {
    assert_same(['algemeen', 'analytics', 'organisatie'], array_keys(system_settings_schema()));
    $definitions = page_editor_definitions();
    assert_same(['home', 'programma', 'speltakken', 'verhuur', 'contact', 'content'], array_keys($definitions));
    assert_same(['hero', 'kennismaken', 'lidworden', 'info_cards'], array_keys($definitions['home']['tabs']));
    $schema = settings_schema();
    $groups = array_merge(array_keys(system_settings_schema()), ['footer']);
    foreach ($definitions as $definition) {
        foreach ($definition['tabs'] as $tab => $config) {
            assert_true(in_array($config['handler'], ['settings', 'page_record', 'info_cards', 'verhuur_fotos'], true));
            if ($config['handler'] === 'settings') {
                $group = $config['group'] ?? $tab;
                assert_true(isset($schema[$group]));
                $groups[] = $group;
            }
        }
    }
    $allGroups = array_keys($schema);
    $groups = array_values(array_unique($groups));
    sort($groups);
    sort($allGroups);
    assert_same($allGroups, $groups, 'iedere groep is bereikbaar');
    $keys = [];
    foreach ($schema as $group) {
        $keys = array_merge($keys, array_keys($group['fields']));
    }
    assert_same(count($keys), count(array_unique($keys)), 'ieder veld heeft één eigenaar');
    assert_same(['programma_intro', 'programma_footer_note'], array_keys($schema['programma']['fields']));
    assert_same(['speltakken_intro'], array_keys($schema['speltakken']['fields']));
});

test('oude instellingen en sectie-editors verwijzen naar de centrale editor', function () {
    foreach (['hero', 'kennismaken', 'programma', 'lidworden'] as $tab) {
        assert_same(page_editor_url($tab === 'programma' ? 'programma' : 'home', $tab), legacy_settings_url($tab));
    }
    assert_same(page_editor_url('verhuur', 'inhoud'), legacy_settings_url('verhuur'));
    assert_same(page_editor_url('verhuur', 'inhoud'), legacy_page_editor_url('home', 'verhuur'));
    assert_same(page_editor_url('verhuur', 'inhoud'), legacy_page_editor_url('verhuur', 'verhuur'));
    assert_same(page_editor_url('verhuur'), legacy_page_editor_url('verhuur'));
    assert_same(page_editor_url('contact', 'inhoud'), legacy_settings_url('contact'));
    assert_same(page_editor_url('contact'), legacy_page_editor_url('contact'));
    assert_same(page_editor_url('contact', 'inhoud'), legacy_page_editor_url('home', 'contact'));
    assert_same(null, legacy_settings_url('algemeen'));
    assert_same(null, legacy_settings_url('inhoud'));
    assert_same(null, legacy_settings_url('../onbekend'));
    foreach (['programma', 'lidworden'] as $section) {
        assert_same(page_editor_url($section === 'programma' ? 'programma' : 'home', $section === 'programma' ? '' : $section), legacy_page_editor_url($section));
        assert_same(page_editor_url($section === 'programma' ? 'programma' : 'home', $section), legacy_page_editor_url($section, $section));
        assert_same(null, legacy_page_editor_url($section, 'organisatie'));
        assert_same(null, legacy_page_editor_url($section, ['hero']));
    }
    assert_same(page_editor_url('home'), legacy_page_editor_url('home'));
    assert_same(page_editor_url('speltakken'), legacy_page_editor_url('speltakken'));
    assert_same(null, legacy_page_editor_url('content'));
    assert_same(null, legacy_page_editor_url('onbekend'));
});

test('opslag weigert CSRF en afwijkend POST-tabblad vóór databasegebruik', function () {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['csrf_token' => 'ongeldig', 'tab' => 'hero'];
    assert_contains('Ongeldige aanvraag', save_settings_group(settings_schema()['hero'], 'hero', ''));
    $_POST['csrf_token'] = csrf_token();
    $_POST['tab'] = 'organisatie';
    assert_contains('Ongeldig tabblad', save_settings_group(settings_schema()['hero'], 'hero', ''));
});
