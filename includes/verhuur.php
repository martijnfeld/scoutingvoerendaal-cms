<?php

const VERHUUR_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

function verhuur_url(bool $absolute = false): string
{
    return $absolute ? absolute_url('verhuur') : 'verhuur';
}

function verhuur_page_active(): bool
{
    return get_setting('verhuur_page_active', '1') === '1'
        && (get_setting('verhuur_migrated') === '1' || get_page_by_slug('verhuur') === null);
}

/** Herken uitsluitend oude links naar Home binnen deze installatie. */
function verhuur_legacy_href(string $url, string $siteUrl): bool
{
    $paths = ['#verhuur', './#verhuur', 'index.php#verhuur', './index.php#verhuur'];
    $base = rtrim($siteUrl, '/');
    $path = rtrim((string) parse_url($base, PHP_URL_PATH), '/');
    foreach ([$path, $base] as $prefix) {
        $paths[] = $prefix . '/#verhuur';
        $paths[] = $prefix . '/index.php#verhuur';
    }
    return in_array($url, $paths, true);
}

function verhuur_image_info(string $filename, ?string $temporaryFile = null): ?array
{
    if (!preg_match('/^[^\x00-\x1f\x7f.\/\\\\]+\.(?:jpe?g|png|gif|webp)$/iD', $filename)) {
        return null;
    }
    $file = $temporaryFile ?? rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $filename;
    if (!is_file($file) || !is_readable($file)) {
        return null;
    }
    $info = @getimagesize($file);
    $types = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG,
        'gif' => IMAGETYPE_GIF, 'webp' => IMAGETYPE_WEBP];
    return $info && $info[2] === $types[strtolower(pathinfo($filename, PATHINFO_EXTENSION))] ? $info : null;
}

function verhuur_maps_url_valid(string $url, bool $embed): bool
{
    if (preg_match('/[\x00-\x20\x7f\\\\]/', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $parts = parse_url($url);
    if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user'])
        || isset($parts['pass']) || isset($parts['port']) || isset($parts['fragment'])) {
        return false;
    }
    $host = strtolower($parts['host'] ?? '');
    $path = $parts['path'] ?? '';
    parse_str($parts['query'] ?? '', $query);
    if ($embed) {
        return $host === 'www.google.com' && $path === '/maps/embed'
            && is_string($query['pb'] ?? null) && $query['pb'] !== '';
    }
    if (($query['output'] ?? '') === 'embed') {
        return false;
    }
    return (in_array($host, ['www.google.com', 'google.com', 'www.google.nl', 'google.nl'], true)
            && preg_match('~^/maps(?:$|/(?!embed(?:/|$)))~', $path))
        || ($host === 'maps.app.goo.gl' && preg_match('~^/[a-zA-Z0-9]+$~D', $path))
        || ($host === 'goo.gl' && preg_match('~^/maps/[a-zA-Z0-9]+$~D', $path));
}

/** Een beperkte beginweergave rond de marker, binnen de kaartgrenzen. */
function verhuur_osm_embed(string $coordinates): string
{
    if (!preg_match('/^(-?[0-9]{1,3}(?:\.[0-9]{1,8})?),\s*(-?[0-9]{1,3}(?:\.[0-9]{1,8})?)$/D', $coordinates, $match)) {
        return '';
    }
    $lat = (float) $match[1];
    $lon = (float) $match[2];
    if (abs($lat) > 85.05 || abs($lon) > 180) {
        return '';
    }
    return 'https://www.openstreetmap.org/export/embed.html?' . http_build_query([
        'bbox' => implode(',', [max(-180, $lon - 0.008), max(-85.05, $lat - 0.004),
            min(180, $lon + 0.008), min(85.05, $lat + 0.004)]),
        'layer' => 'mapnik',
        'marker' => $lat . ',' . $lon,
    ], '', '&', PHP_QUERY_RFC3986);
}

function verhuur_map_normalize(string $url): string
{
    $url = trim($url);
    if ($url !== '' && verhuur_osm_embed($url) === '' && !verhuur_maps_url_valid($url, true)) {
        throw new RuntimeException('Vul geldige coördinaten in, bijvoorbeeld 50.88237436, 5.93201482, of gebruik een HTTPS-insluitlink van Google Maps.');
    }
    return $url;
}

function verhuur_location(): array
{
    $street = trim(get_setting('org_straat'));
    $city = trim(get_setting('org_postcode') . ' ' . get_setting('org_plaats'));
    $addressLines = array_filter([$street, $city], 'strlen');
    $address = implode(', ', $addressLines);
    $override = get_setting('verhuur_map_url');
    $route = trim(get_setting('org_maps_link'));
    if (!verhuur_maps_url_valid($route, false) || preg_match('~^https://[^/]+/maps/?$~D', $route)) {
        $route = $address === '' ? '' : 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($address);
    }
    $osm = '';
    $embed = '';
    if (get_setting('verhuur_map_active', '1') === '1') {
        $osm = verhuur_osm_embed($override);
        if (verhuur_maps_url_valid($override, true)) {
            $embed = $override;
        } elseif ($osm === '') {
            if (strcasecmp($street, 'Goswijnstraat 17') === 0 && strcasecmp(trim(get_setting('org_plaats')), 'Voerendaal') === 0) {
                // Adrespunt uit de BAG (PDOK) voor het clubgebouw in Voerendaal.
                $osm = verhuur_osm_embed('50.88237436, 5.93201482');
            } elseif ($address !== '') {
                $embed = 'https://www.google.com/maps?output=embed&q=' . rawurlencode($address);
            }
        }
    }
    return ['address' => $address, 'address_lines' => $addressLines, 'route' => $route,
        'embed' => $osm ?: $embed, 'open_map' => $osm !== ''];
}

function verhuur_email_normalize(string $email): string
{
    $email = trim($email);
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Vul een geldig e-mailadres voor verhuur in.');
    }
    return $email;
}

function verhuur_fotos(bool $activeOnly = false): array
{
    try {
        return db()->query('SELECT * FROM verhuur_fotos'
            . ($activeOnly ? ' WHERE actief = 1' : '') . ' ORDER BY volgorde, id')->fetchAll();
    } catch (PDOException $exception) {
        if ($exception->getCode() !== '42S02') {
            throw $exception;
        }
        return [];
    }
}

function verhuur_foto_url(string $filename): string
{
    return rtrim(UPLOAD_URL, '/') . '/' . rawurlencode($filename);
}
