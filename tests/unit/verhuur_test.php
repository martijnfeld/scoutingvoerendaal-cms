<?php
require_once TEST_ROOT . '/includes/functions.php';

test('Maps-insluitlinks en routelinks hebben afzonderlijke validatie', function () {
    $embed = 'https://www.google.com/maps/embed?pb=!1m0';
    assert_same($embed, verhuur_map_normalize(' ' . $embed . ' '));
    assert_same('', verhuur_map_normalize(' '));
    assert_false(verhuur_maps_url_valid($embed, false));
    assert_true(verhuur_maps_url_valid('https://maps.app.goo.gl/ABc123', false));
    assert_true(verhuur_maps_url_valid('https://www.google.nl/maps/dir/?api=1', false));
    foreach (['https://www.google.com/maps', 'http://www.google.com/maps/embed?pb=x',
        'https://www.google.com.evil.test/maps/embed?pb=x', 'https://user@www.google.com/maps/embed?pb=x',
        'https://www.google.com:443/maps/embed?pb=x', 'https://www.google.com/maps/embed',
        'https://www.google.com/maps/../maps/embed?pb=x', 'https://www.google.com/maps/embed?pb=x#test',
        'javascript:alert(1)', '<iframe src="' . $embed . '"></iframe>'] as $url) {
        try {
            verhuur_map_normalize($url);
            fail('Ongeldige kaartlink aanvaard: ' . $url);
        } catch (RuntimeException $exception) {
            assert_contains('HTTPS-insluitlink', $exception->getMessage());
        }
    }
});

test('legacy-verhuurlinks herkennen de installatiemap zonder externe URL’s te herschrijven', function () {
    $site = 'https://example.test/vereniging/';
    foreach (['#verhuur', './#verhuur', 'index.php#verhuur', '/vereniging/#verhuur', $site . 'index.php#verhuur'] as $url) {
        assert_true(verhuur_legacy_href($url, $site), $url);
    }
    foreach (['https://other.test/#verhuur', '/andere-map/#verhuur', '/#verhuur', 'pagina#verhuur', '#verhuurvoorwaarden'] as $url) {
        assert_false(verhuur_legacy_href($url, $site), $url);
    }
    assert_true(verhuur_legacy_href('/index.php#verhuur', 'https://example.test'));
    assert_true(in_array('verhuur', PAGE_RESERVED_SLUGS, true));
    assert_same('verhuur', verhuur_url());
});

test('OpenStreetMap-insluitlink centreert op geldige coördinaten', function () {
    $coordinates = '50.88237436, 5.93201482';
    assert_same($coordinates, verhuur_map_normalize($coordinates));
    $url = verhuur_osm_embed($coordinates);
    assert_contains('https://www.openstreetmap.org/export/embed.html?', $url);
    parse_str(parse_url($url, PHP_URL_QUERY), $params);
    assert_same('50.88237436,5.93201482', $params['marker']);
    assert_same('mapnik', $params['layer']);
    foreach (['91,5', '50,181', 'NaN,5', '50,5&layer=ander', '50,5,6'] as $value) {
        assert_same('', verhuur_osm_embed($value));
    }
});
