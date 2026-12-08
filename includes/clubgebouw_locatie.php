<?php /* Gedeeld locatieblok voor Contact en Verhuur. */ ?>
<?php if ($location['address'] !== '' || $addressText !== '' || $access !== '' || $location['route'] !== '' || $mapUrl !== ''): ?>
<section class="pt-5 pb-4" id="locatie">
  <div class="row g-4 align-items-start">
    <div class="<?= $mapUrl !== '' ? 'col-12 col-md-5' : 'col-12' ?>">
      <h2 class="fw-bold"><?= e($locationTitle ?? 'Locatie en bereikbaarheid') ?></h2>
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
        <?php include __DIR__ . '/verhuur_map.php'; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>
