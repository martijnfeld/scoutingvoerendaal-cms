<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$activeTab = ($_GET['tab'] ?? '') === 'footer' ? 'footer' : 'header';
$isFooterMenu = $activeTab === 'footer';
$menuUrl = $isFooterMenu ? 'menu.php?tab=footer' : 'menu.php';
$menuQuery = $menuUrl . ($isFooterMenu ? '&' : '?');
$menuArea = $isFooterMenu ? 'footer' : 'header';
require_once __DIR__ . '/includes/header_menu_controller.php';
if ($isFooterMenu) {
    require_once __DIR__ . '/includes/settings_schema.php';
    require_once __DIR__ . '/includes/settings_editor.php';
    $footerSettings = settings_schema()['footer'];
    if (!isset($_POST['action'])) {
        $error = save_settings_group($footerSettings, $activeTab, $menuUrl) ?: $error;
    }
}

$pageTitle = 'Menu';
$adminMainClass = 'header-settings-main';
include __DIR__ . '/includes/layout_top.php';
?>
<nav class="tabs" aria-label="Onderdelen van het menu">
  <?php foreach (['header' => 'Header', 'footer' => 'Footer'] as $tab => $label): ?>
  <a href="<?= $tab === 'header' ? 'menu.php' : 'menu.php?tab=footer' ?>"<?= $tab === $activeTab ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<?php if ($error): ?><div class="admin-flash admin-flash-error"><?= e($error) ?></div><?php endif; ?>
<?php include __DIR__ . '/includes/header_menu_view.php'; ?>
<?php if ($isFooterMenu && !$isHeaderEditor): ?>
  <?php include __DIR__ . '/includes/footer_menu_view.php'; ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/layout_bottom.php'; ?>
