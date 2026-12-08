<?php
require_once __DIR__ . '/../../includes/functions.php';

$pdo = db();
$pdo->beginTransaction();
try {
    $values = $pdo->query("SELECT setting_key, setting_value FROM settings
        WHERE setting_key IN ('verhuur_adres_tekst', 'verhuur_bereikbaarheid') FOR UPDATE")->fetchAll(PDO::FETCH_KEY_PAIR);
    if (isset($values['verhuur_adres_tekst'])) {
        if (trim($values['verhuur_adres_tekst']) !== '') {
            $legacy = '<p>' . nl2br(e($values['verhuur_adres_tekst']), false) . '</p>';
            set_setting('verhuur_bereikbaarheid', $legacy . ($values['verhuur_bereikbaarheid'] ?? ''));
        }
        // Na het overzetten is de oude invoer verwerkt. Opnieuw draaien laat de nieuwe tekst intact.
        $pdo->exec("DELETE FROM settings WHERE setting_key = 'verhuur_adres_tekst'");
    }
    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}
