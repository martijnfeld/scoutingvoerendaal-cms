<?php
require_once __DIR__ . '/includes/functions.php';

// Laat bij een nog onopgelost migratieconflict de bestaande pagina bereikbaar.
if (get_setting('verhuur_migrated') !== '1' && get_page_by_slug('verhuur') !== null) {
    $_GET['slug'] = 'verhuur';
    require __DIR__ . '/pagina.php';
    exit;
}

if (!verhuur_page_active()) {
    require __DIR__ . '/404.php';
    exit;
}

$intro = trim(get_setting('verhuur_intro'));
$photo = get_setting('verhuur_photo');
$email = trim(get_setting('verhuur_email'));
$contact = trim(get_setting('verhuur_contact_tekst'));
$addressText = trim(get_setting('verhuur_adres_tekst'));
$location = verhuur_location();
$mapUrl = $location['embed'];
$renderRich = static function (string $key): string {
    return trim(add_lazy_loading(render_shortcodes(get_setting($key))));
};
$access = $renderRich('verhuur_bereikbaarheid');
$facilities = $renderRich('verhuur_voorzieningen');
$conditions = $renderRich('verhuur_voorwaarden');

$photos = [];
foreach (verhuur_fotos(true) as $record) {
    $info = verhuur_image_info($record['afbeelding']);
    if ($info !== null) {
        $record['width'] = $info[0];
        $record['height'] = $info[1];
        $photos[] = $record;
    }
}

$pageTitle = 'Verhuur — ' . get_setting('org_naam');
$metaDescription = trim(get_setting('verhuur_meta_omschrijving')) ?: ($intro ?: get_setting('meta_description'));
$canonicalUrl = verhuur_url(true);
if ($photo !== '') {
    $ogImage = $photo;
}
$activeNav = 'verhuur';
$useBaseHref = true;
$gaPage = ['page_type' => 'verhuur'];
$crumbs = [['Home', './'], ['Verhuur', verhuur_url()]];
$jsonLd = [breadcrumb_json_ld([['Home', absolute_url('')], ['Verhuur', $canonicalUrl]])];

include __DIR__ . '/includes/site_layout_top.php';
?>
<div class="pagina-content py-5">
  <div class="container">
    <?= breadcrumbs_html($crumbs) ?>
    <h1>Verhuur</h1>
    <?php if ($intro !== ''): ?><p class="speltakken-intro mb-4"><?= e($intro) ?></p><?php endif; ?>

    <?php if ($photo !== '' || $facilities !== ''): ?>
    <div class="row g-4 align-items-stretch mb-4">
      <?php if ($photo !== ''): ?>
      <div class="<?= $facilities !== '' ? 'col-12 col-md-7' : 'col-12' ?>">
        <div class="ratio ratio-16x9 rounded-3 overflow-hidden">
          <img class="object-fit-cover" src="<?= e($photo) ?>" alt="Clubgebouw van <?= e(get_setting('org_naam')) ?>">
        </div>
      </div>
      <?php endif; ?>
      <?php if ($facilities !== ''): ?>
      <div class="<?= $photo !== '' ? 'col-12 col-md-5' : 'col-12' ?>">
        <div class="verhuur-informatie rounded-3 h-100 p-3 p-lg-4">
          <h2 class="h4 fw-bold mb-3">Voorzieningen</h2>
          <div class="verhuur-opsomming"><?= $facilities /* HTML toegestaan, beheerd via CMS */ ?></div>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($photos): ?>
    <section class="pt-5 pb-4" id="fotogalerij">
      <h2 class="fw-bold mb-3">Fotogalerij</h2>
      <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
        <?php foreach ($photos as $index => $record): ?>
        <figure class="col mb-0">
          <button type="button" class="btn verhuur-galerijfoto p-0 border-0 d-block w-100 ratio ratio-4x3 rounded-3 overflow-hidden" data-bs-toggle="modal"
                  data-bs-target="#verhuur-fotomodal" data-foto="<?= $index ?>"
                  aria-label="<?= e('Vergroot foto ' . ($index + 1) . ($record['alt_tekst'] !== '' ? ': ' . $record['alt_tekst'] : '')) ?>">
            <img class="object-fit-cover" src="<?= e(verhuur_foto_url($record['afbeelding'])) ?>"
                 alt="<?= e($record['alt_tekst']) ?>" loading="lazy" width="<?= $record['width'] ?>" height="<?= $record['height'] ?>">
          </button>
          <?php if ($record['onderschrift'] !== ''): ?>
            <figcaption class="small text-body-secondary mt-2"><?= e($record['onderschrift']) ?></figcaption>
          <?php endif; ?>
        </figure>
        <?php endforeach; ?>
      </div>
    </section>
    <div class="modal fade" id="verhuur-fotomodal" tabindex="-1" aria-labelledby="verhuur-fotomodal-titel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title fs-5 fw-bold" id="verhuur-fotomodal-titel">Fotogalerij</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Sluiten"></button>
          </div>
          <div class="modal-body text-center">
            <img class="img-fluid object-fit-contain" style="max-height:65vh" alt="" hidden>
            <p class="mt-2 mb-0" data-foto-onderschrift hidden></p>
            <span class="visually-hidden" data-foto-status aria-live="polite"></span>
          </div>
          <?php if (count($photos) > 1): ?>
          <div class="modal-footer justify-content-between">
            <button type="button" class="btn btn-ghost" data-foto-stap="-1">Vorige foto</button>
            <button type="button" class="btn btn-ghost" data-foto-stap="1">Volgende foto</button>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($location['address'] !== '' || $addressText !== '' || $access !== '' || $location['route'] !== '' || $mapUrl !== ''): ?>
    <section class="pt-5 pb-4" id="locatie">
      <div class="row g-4 align-items-start">
        <div class="<?= $mapUrl !== '' ? 'col-12 col-md-5' : 'col-12' ?>">
          <h2 class="fw-bold">Locatie en bereikbaarheid</h2>
          <?php if ($location['address_lines'] || $location['route'] !== ''): ?>
          <div class="bg-body-tertiary rounded-3 p-3 p-xl-4">
            <?php if ($location['address_lines']): ?>
            <div class="d-flex align-items-start gap-3">
              <i class="fa-solid fa-location-dot text-success fs-5 mt-1" aria-hidden="true"></i>
              <div>
                <address class="mb-0">
                  <?= implode('<br>', array_map('e', $location['address_lines'])) ?>
                </address>
              </div>
            </div>
            <?php endif; ?>
            <?php if ($location['route'] !== ''): ?>
              <a class="btn btn-home px-3 py-2 fs-6 d-inline-flex align-items-center gap-1<?= $location['address_lines'] ? ' mt-3' : '' ?>" href="<?= e($location['route']) ?>" target="_blank" rel="noopener noreferrer">
                <i class="fa-solid fa-route" aria-hidden="true"></i>
                <span>Route plannen<span class="visually-hidden"> (opent in een nieuw tabblad)</span></span>
              </a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
          <?php if ($addressText !== '' || $access !== ''): ?>
          <div class="<?= $location['address_lines'] || $location['route'] !== '' ? 'mt-4' : '' ?>">
            <?php if ($addressText !== ''): ?><p<?= $access === '' ? ' class="mb-0"' : '' ?>><?= e($addressText) ?></p><?php endif; ?>
            <?= $access /* HTML toegestaan, beheerd via CMS */ ?>
          </div>
          <?php endif; ?>
        </div>
        <?php if ($mapUrl !== ''): ?>
          <div class="col-12 col-md-7">
            <?php include __DIR__ . '/includes/verhuur_map.php'; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($conditions !== '' || $contact !== '' || $email !== ''): ?>
    <div class="row g-4 align-items-stretch pt-5 pb-4">
      <?php if ($conditions !== ''): ?>
      <section class="<?= $contact !== '' || $email !== '' ? 'col-12 col-md-6' : 'col-12' ?> py-0" id="verhuurvoorwaarden">
        <div class="verhuur-informatie rounded-3 h-100 p-3 p-lg-4">
          <h2 class="h4 fw-bold mb-3">Verhuurvoorwaarden</h2>
          <div class="verhuur-opsomming"><?= $conditions /* HTML toegestaan, beheerd via CMS */ ?></div>
        </div>
      </section>
      <?php endif; ?>
      <?php if ($contact !== '' || $email !== ''): ?>
      <section class="<?= $conditions !== '' ? 'col-12 col-md-6' : 'col-12' ?> py-0" id="verhuur-contact">
        <div class="verhuur-informatie rounded-3 h-100 p-3 p-lg-4">
          <h2 class="h4 fw-bold mb-3">Contact over verhuur</h2>
          <?php if ($contact !== ''): ?><p class="mb-0"><?= e($contact) ?></p><?php endif; ?>
          <?php if ($email !== ''): ?>
            <a class="btn btn-home px-3 py-2 fs-6 d-inline-flex align-items-center gap-1 text-break<?= $contact !== '' ? ' mt-3' : '' ?>" href="mailto:<?= e($email) ?>"<?= ga_event_attrs('contact_click', ['contact_type' => 'verhuur', 'contact_method' => 'email', 'section' => 'verhuur']) ?>>
              <i class="fa-solid fa-envelope" aria-hidden="true"></i>
              <span>Mail naar <?= e($email) ?></span>
            </a>
          <?php endif; ?>
        </div>
      </section>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php if ($photos || ($mapUrl !== '' && !$location['open_map'])): ?>
<script src="<?= e(asset_url('assets/js/verhuur.js')) ?>" defer></script>
<?php endif; ?>
<?php include __DIR__ . '/includes/site_layout_bottom.php'; ?>
