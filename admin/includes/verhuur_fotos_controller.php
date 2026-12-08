<?php
require_once __DIR__ . '/content_order.php';

$photos = verhuur_fotos();
$photoForm = in_array($_GET['actie'] ?? '', ['nieuw', 'bewerken'], true);
$editing = ($_GET['actie'] ?? '') === 'bewerken';
$photoId = filter_var($editing ? ($_GET['id'] ?? null) : ($_POST['id'] ?? null),
    FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
$photo = null;
foreach ($photos as $record) {
    if ((int) $record['id'] === $photoId) {
        $photo = $record;
        break;
    }
}
if ($editing && !$photo) {
    http_response_code(404);
    $error = 'Verhuurfoto niet gevonden.';
    $canSave = false;
    $photoForm = false;
}

$action = $_POST['action'] ?? '';
if ($canSave) {
    try {
        $isNew = ($_GET['actie'] ?? '') === 'nieuw';
        if ($action === 'save' && ($isNew || ($editing && $photo))) {
            $alt = trim($_POST['alt_tekst'] ?? '');
            $caption = trim($_POST['onderschrift'] ?? '');
            if (mb_strlen($alt) > 255 || mb_strlen($caption) > 255) {
                throw new RuntimeException('Alt-tekst en onderschrift mogen elk maximaal 255 tekens bevatten.');
            }
            $filename = $_POST['afbeelding'] ?? '';
            $active = isset($_POST['actief']) ? 1 : 0;
            $upload = $_FILES['upload_afbeelding'] ?? [];
            if ($upload && !is_int($upload['error'] ?? null)) {
                throw new RuntimeException('Ongeldige bestandsupload.');
            }
            if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($upload['error'] === UPLOAD_ERR_OK
                    && (!is_string($upload['tmp_name']) || !is_string($upload['name'])
                        || !is_uploaded_file($upload['tmp_name'])
                        || !verhuur_image_info('upload.' . pathinfo($upload['name'], PATHINFO_EXTENSION), $upload['tmp_name']))) {
                    throw new RuntimeException('Upload een geldige JPG-, PNG-, GIF- of WebP-afbeelding.');
                }
                $uploaded = handle_upload('upload_afbeelding', VERHUUR_IMAGE_EXTENSIONS);
                $filename = basename($uploaded);
            }
            if (!verhuur_image_info($filename)) {
                throw new RuntimeException('Kies een geldige afbeelding uit Bestanden of upload een nieuwe foto.');
            }

            $fileLock = lock_upload_file($filename);
            if ($fileLock === null) {
                throw new RuntimeException('De gekozen afbeelding is niet meer beschikbaar. Kies een ander bestand.');
            }
            try {
                db()->beginTransaction();
                if ($isNew) {
                    $positions = db()->query('SELECT volgorde FROM verhuur_fotos ORDER BY volgorde DESC, id DESC LIMIT 1 FOR UPDATE');
                    $position = max(0, (int) $positions->fetchColumn()) + 1;
                    db()->prepare('INSERT INTO verhuur_fotos (afbeelding, alt_tekst, onderschrift, actief, volgorde)
                        VALUES (?, ?, ?, ?, ?)')->execute([$filename, $alt, $caption, $active, $position]);
                    $photoId = (int) db()->lastInsertId();
                } else {
                    $lock = db()->prepare('SELECT actief FROM verhuur_fotos WHERE id = ? FOR UPDATE');
                    $lock->execute([$photoId]);
                    $oldActive = $lock->fetchColumn();
                    if ($oldActive === false) {
                        throw new RuntimeException('Verhuurfoto niet gevonden.');
                    }
                    db()->prepare('UPDATE verhuur_fotos SET afbeelding = ?, alt_tekst = ?, onderschrift = ?, actief = ? WHERE id = ?')
                        ->execute([$filename, $alt, $caption, $active, $photoId]);
                    if ((int) $oldActive !== $active) {
                        audit_log('toggle', 'verhuur_foto', $photoId, $active ? 'Verhuurfoto zichtbaar gemaakt' : 'Verhuurfoto verborgen');
                    }
                }
                audit_log($isNew ? 'create' : 'update', 'verhuur_foto', $photoId, 'Verhuurfoto: ' . $filename);
                db()->commit();
            } catch (Throwable $exception) {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
                throw $exception;
            } finally {
                fclose($fileLock);
            }
        } elseif (!$photoForm && $photo && $action === 'delete') {
            $delete = db()->prepare('DELETE FROM verhuur_fotos WHERE id = ?');
            $delete->execute([$photoId]);
            if ($delete->rowCount()) {
                audit_log('delete', 'verhuur_foto', $photoId, 'Verhuurfoto verwijderd uit galerij: ' . $photo['afbeelding']);
            }
        } elseif (!$photoForm && $photo && $action === 'move' && in_array($_POST['dir'] ?? '', ['up', 'down'], true)) {
            move_content_record('verhuur_fotos', $photoId, $_POST['dir']);
        } else {
            throw new RuntimeException('Ongeldige actie voor de fotogalerij.');
        }
        flash_set('success', 'Fotogalerij bijgewerkt.');
        header('Location: ' . $editorUrl, true, 303);
        exit;
    } catch (PDOException $exception) {
        $error = $exception->getCode() === '42S02'
            ? 'Voer eerst de verhuurmigratie uit via Systeem → Updates.'
            : 'De fotogalerij kon niet worden bijgewerkt. Probeer het opnieuw.';
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}

if ($photoForm) {
    $photo = $photo ?? ['afbeelding' => '', 'alt_tekst' => '', 'onderschrift' => '', 'actief' => 1];
    if ($canSave && $action === 'save') {
        $photo = array_replace($photo, array_intersect_key($_POST, array_flip(['afbeelding', 'alt_tekst', 'onderschrift'])));
        $photo['actief'] = isset($_POST['actief']);
    }
    $existingImages = get_uploaded_files(VERHUUR_IMAGE_EXTENSIONS);
}
