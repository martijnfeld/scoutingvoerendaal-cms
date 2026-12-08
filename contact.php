<?php
require_once __DIR__ . '/includes/functions.php';

// Houd bij een migratieconflict de bestaande vrije pagina bereikbaar.
if (get_setting('contact_page_active') === '' && get_page_by_slug('contact') !== null) {
    $_GET['slug'] = 'contact';
    require __DIR__ . '/pagina.php';
    exit;
}
if (!contact_page_active()) {
    require __DIR__ . '/404.php';
    exit;
}

$intro = trim(get_setting('contact_intro'));
$email = trim(get_setting('org_email'));
$phone = trim(get_setting('org_telefoon_display'));
$phoneHref = preg_replace('/[^+0-9]/', '', (get_setting('org_telefoon') ?: $phone));
$correspondence = trim(get_setting('correspondentie_adres'));
$phoneNote = trim(get_setting('org_telefoon_note'));
$social = array_filter([
    'Facebook' => get_setting('social_facebook'),
    'Instagram' => get_setting('social_instagram'),
    'YouTube' => get_setting('social_youtube'),
], 'strlen');

$location = verhuur_location();
$locationTitle = 'Clubgebouw';
$addressText = trim(get_setting('org_gebouw_extra'));
$access = trim(add_lazy_loading(render_shortcodes(get_setting('verhuur_bereikbaarheid'))));
if ($addressText === trim(strip_tags($access))) {
    $addressText = '';
}
$mapUrl = $location['embed'];
$pageTitle = 'Contact — ' . get_setting('org_naam');
$metaDescription = trim(get_setting('contact_meta_omschrijving')) ?: ($intro ?: get_setting('meta_description'));
$canonicalUrl = contact_url(true);
$activeNav = 'contact';
$useBaseHref = true;
$gaPage = ['page_type' => 'contact'];
$jsonLd = [breadcrumb_json_ld([['Home', absolute_url('')], ['Contact', $canonicalUrl]])];

include __DIR__ . '/includes/site_layout_top.php';
?>
<div class="pagina-content py-5">
  <div class="container">
    <?= breadcrumbs_html([['Home', './'], ['Contact', contact_url()]]) ?>
    <h1>Contact</h1>
    <?php if ($intro !== ''): ?><p class="speltakken-intro mb-4"><?= e($intro) ?></p><?php endif; ?>

    <?php if ($email !== '' || $phone !== '' || $correspondence !== '' || $social): ?>
    <div class="row g-4 align-items-stretch mb-3">
      <?php if ($email !== '' || $phone !== ''): ?>
      <div class="col-12 col-md">
        <div class="club-informatie rounded-3 h-100 p-3 p-lg-4">
          <h2 class="h4 fw-bold mb-3">Neem contact op</h2>
          <dl class="mb-0">
            <?php if ($email !== ''): ?>
              <dt><i class="fa-solid fa-envelope text-success me-2" aria-hidden="true"></i>E-mail</dt>
              <dd class="text-break<?= $phone === '' ? ' mb-0' : ' mb-3' ?>">
                <a href="mailto:<?= e($email) ?>"<?= ga_event_attrs('contact_click', ['contact_type' => 'algemeen', 'contact_method' => 'email', 'section' => 'contact']) ?>><?= e($email) ?></a>
              </dd>
            <?php endif; ?>
            <?php if ($phone !== ''): ?>
              <dt><i class="fa-solid fa-phone text-success me-2" aria-hidden="true"></i>Telefoon</dt>
              <dd class="mb-0">
                <?php if ($phoneHref !== ''): ?><a href="tel:<?= e($phoneHref) ?>"<?= ga_event_attrs('contact_click', ['contact_type' => 'algemeen', 'contact_method' => 'telefoon', 'section' => 'contact']) ?>><?= e($phone) ?></a>
                <?php else: ?><?= e($phone) ?><?php endif; ?>
                <?php if ($phoneNote !== ''): ?><div class="small text-body-secondary mt-1"><?= e($phoneNote) ?></div><?php endif; ?>
              </dd>
            <?php endif; ?>
          </dl>
        </div>
      </div>
      <?php endif; ?>
      <?php if ($correspondence !== '' || $social): ?>
      <div class="col-12 col-md">
        <div class="border rounded-3 h-100 p-3 p-lg-4">
          <?php if ($correspondence !== ''): ?>
            <h2 class="h4 fw-bold mb-3">Postadres</h2>
            <address class="mb-0"><?= add_lazy_loading(render_shortcodes($correspondence)) /* HTML toegestaan, beheerd via CMS */ ?></address>
          <?php endif; ?>
          <?php if ($social): ?>
            <?php if ($correspondence !== ''): ?><hr class="my-3"><?php endif; ?>
            <h2 class="h6 fw-bold mb-2">Volg ons</h2>
            <div class="social-row">
              <?php foreach ($social as $name => $url): ?>
                <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($name) ?>">
                  <i class="fa-brands fa-<?= e($name === 'Facebook' ? 'facebook-f' : strtolower($name)) ?>" aria-hidden="true"></i>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php include __DIR__ . '/includes/clubgebouw_locatie.php'; ?>
  </div>
</div>
<?php if ($mapUrl !== '' && !$location['open_map']): ?>
<script src="<?= e(asset_url('assets/js/verhuur.js')) ?>" defer></script>
<?php endif; ?>
<?php include __DIR__ . '/includes/site_layout_bottom.php'; ?>
