<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/page_definitions.php';
require_once __DIR__ . '/includes/page_actions.php';
require_once __DIR__ . '/includes/settings_schema.php';
require_once __DIR__ . '/includes/settings_editor.php';

// Oude bladwijzers naar verplaatste Home-tabbladen blijven werken.
if (($_GET['pagina'] ?? '') === 'home' && ($_GET['tab'] ?? '') === 'programma') {
    header('Location: ' . page_editor_url('programma'), true, 303);
    exit;
}

if (($_GET['pagina'] ?? '') === 'home' && ($_GET['tab'] ?? '') === 'verhuur') {
    header('Location: ' . page_editor_url('verhuur', 'inhoud'), true, 303);
    exit;
}

if (($_GET['pagina'] ?? '') === 'home' && ($_GET['tab'] ?? '') === 'contact') {
    header('Location: ' . page_editor_url('contact', 'inhoud'), true, 303);
    exit;
}

$definitions = page_editor_definitions();
$pageKey = $_GET['pagina'] ?? 'content';
$error = '';
$page = null;
$id = 0;
$status = 200;
if (!is_string($pageKey) || !isset($definitions[$pageKey])) {
    $status = 404;
    $error = 'Pagina niet gevonden.';
} elseif ($pageKey === 'content') {
    $requestedId = $_GET['id'] ?? $_POST['id'] ?? '0';
    if (!is_scalar($requestedId) || !ctype_digit((string) $requestedId)) {
        $status = 400;
        $error = 'Ongeldig pagina-ID.';
    } else {
        $id = (int) $requestedId;
        $page = $id ? get_page($id) : null;
        if ($id && !$page) {
            $status = 404;
            $error = 'Pagina niet gevonden.';
        }
    }
}
if ($status === 200) {
    $definition = page_editor_definition($pageKey, $page ?? []);
    $activeTab = $_GET['tab'] ?? array_key_first($definition['tabs']);
    if (!is_string($activeTab) || !isset($definition['tabs'][$activeTab])) {
        $status = 400;
        $error = 'Ongeldig tabblad.';
    }
}
if ($status !== 200) {
    http_response_code($status);
    $pageTitle = $error;
    $editorNavigation = ['public_url' => null, 'unavailable_text' => 'Open een pagina vanuit het paginaoverzicht.'];
    include __DIR__ . '/includes/layout_top.php';
    include __DIR__ . '/includes/page_editor_top.php';
    include __DIR__ . '/includes/page_editor_bottom.php';
    include __DIR__ . '/includes/layout_bottom.php';
    exit;
}

$pageTitle = $pageKey === 'content' && !$id ? 'Nieuwe pagina' : $definition['titel'] . ' bewerken';
$editorNavigation = page_editor_navigation($definition, $activeTab);
$editorUrl = page_editor_url($pageKey, $activeTab, $definition['id'] ?? 0);
$canSave = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($canSave) {
    if (!csrf_verify()) {
        $error = 'Ongeldige aanvraag. Ververs de pagina en probeer het opnieuw.';
    } elseif (($_POST['tab'] ?? $activeTab) !== $activeTab) {
        $error = 'Ongeldig tabblad. Ververs de pagina en probeer het opnieuw.';
    } elseif (array_filter($_POST, function ($value) { return !is_string($value); })) {
        $error = 'Ongeldige veldwaarde. Ververs de pagina en probeer het opnieuw.';
    }
    $canSave = $error === '';
}

// Alleen de server-side configuratie bepaalt welke opslag en velden bereikbaar zijn.
switch ($definition['tabs'][$activeTab]['handler']) {
    case 'settings':
        $group = settings_schema()[$definition['tabs'][$activeTab]['group'] ?? $activeTab];
        if ($canSave) {
            $error = save_settings_group($group, $activeTab, $editorUrl);
        }
        $existingImages = get_uploaded_files(['jpg', 'jpeg', 'png', 'gif', 'webp']);
        $editorView = 'settings_form.php';
        break;
    case 'verhuur_fotos':
        include __DIR__ . '/includes/verhuur_fotos_controller.php';
        $editorView = 'verhuur_fotos_view.php';
        break;
    case 'page_record':
        include __DIR__ . '/includes/page_record_controller.php';
        $editorView = 'page_record_view.php';
        break;
    case 'info_cards':
        $cardAction = $_GET['actie'] ?? '';
        if (!is_string($cardAction) || !in_array($cardAction, ['', 'nieuw', 'bewerken'], true)) {
            header('Location: ' . page_editor_url('home', 'info_cards'), true, 303);
            exit;
        }
        if ($cardAction === '') {
            include __DIR__ . '/includes/info_cards_controller.php';
            $editorView = 'info_cards_view.php';
        } else {
            include __DIR__ . '/includes/info_card_form_controller.php';
            $editorView = 'info_card_form_view.php';
        }
        break;
}

include __DIR__ . '/includes/layout_top.php';
include __DIR__ . '/includes/page_editor_top.php';
?>
<?php if ($error): ?><div class="admin-flash admin-flash-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($pageKey === 'speltakken'): ?>
<p>Beheer namen, afbeeldingen en inhoud van individuele groepen via <a href="speltakken.php">Speltakken</a>.</p>
<?php endif; ?>
<?php if (in_array($pageKey, ['verhuur', 'contact'], true) && $activeTab === 'locatie'):
    $location = verhuur_location();
    $mapUrl = $location['embed'];
?>
<div class="row g-3">
  <div class="col-12 col-lg-7">
    <?php include __DIR__ . '/includes/' . $editorView; ?>
  </div>
  <div class="col-12 col-lg-5">
    <div class="admin-card">
      <h2>Locatievoorbeeld</h2>
      <?php if ($location['address'] !== ''): ?><address><?= e($location['address']) ?></address><?php endif; ?>
      <?php if ($mapUrl !== ''): ?>
        <?php include __DIR__ . '/../includes/verhuur_map.php'; ?>
        <?php if (!$location['open_map']): ?><script src="../<?= e(asset_url('assets/js/verhuur.js')) ?>" defer></script><?php endif; ?>
      <?php else: ?>
        <p>De kaart staat uit of er is geen locatie beschikbaar.</p>
      <?php endif; ?>
      <p class="mt-3 mb-0"><a href="settings.php?tab=organisatie#f_org_straat">Adres en kaartinstellingen aanpassen</a></p>
    </div>
  </div>
</div>
<?php else: ?>
  <?php include __DIR__ . '/includes/' . $editorView; ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/page_editor_bottom.php'; ?>
<?php include __DIR__ . '/includes/layout_bottom.php'; ?>
