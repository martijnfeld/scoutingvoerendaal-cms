<?php
require_once __DIR__ . '/footer_menu.php';

$footerGroups = footer_menu_groups($homeHref, $publicHeaderMenu);
$footerName = get_setting('org_naam');
$footerCopyright = get_setting_with_year('footer_copyright');
$footerSocial = [
    'facebook-f' => ['Facebook', get_setting('social_facebook')],
    'instagram' => ['Instagram', get_setting('social_instagram')],
    'youtube' => ['YouTube', get_setting('social_youtube')],
];
?>
<footer>
  <div class="site-footer">
    <div class="container py-4 py-lg-5">
      <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 gy-4 gx-lg-5">
        <div class="col-12 col-md-4 col-lg-3">
          <a class="d-inline-flex align-items-center gap-3 fw-bold fs-5 mb-3" href="<?= e($homeHref) ?>#top">
            <img class="flex-shrink-0 h-auto" src="<?= e(site_logo_path()) ?>" alt="" width="52">
            <?= e($footerName) ?>
          </a>
          <address class="mb-2">
            <?= e(get_setting('org_straat')) ?><br>
            <?= e(trim(get_setting('org_postcode') . ' ' . get_setting('org_plaats'))) ?>
          </address>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($footerSocial as $icon => [$label, $url]): ?>
              <?php if (preg_match('~^https?://~i', $url) && header_menu_safe_url($url)): ?>
                <a class="site-footer-social d-inline-flex align-items-center justify-content-center rounded-circle" href="<?= e($url) ?>" aria-label="<?= e($label) ?>">
                  <i class="fa-brands fa-<?= e($icon) ?>" aria-hidden="true"></i>
                </a>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
        <?php foreach ($footerGroups as $key => $section): ?>
          <?php if (!$section['links'] && empty($section['url'])) { continue; } ?>
          <nav class="col" aria-labelledby="footer-<?= e($key) ?>">
            <h2 class="h6 fw-bold mb-3" id="footer-<?= e($key) ?>">
              <?php if (!empty($section['url'])): ?>
                <a href="<?= e($section['url']) ?>"><?= e($section['title']) ?></a>
              <?php else: ?>
                <?= e($section['title']) ?>
              <?php endif; ?>
            </h2>
            <?php if ($section['links']): ?>
            <ul class="list-unstyled d-grid gap-2 mb-0">
              <?php foreach ($section['links'] as $link): ?>
                <li><a href="<?= e($link['url']) ?>"><?= e($link['label']) ?></a></li>
              <?php endforeach; ?>
            </ul>
            <?php endif; ?>
          </nav>
        <?php endforeach; ?>
      </div>
      <?php if ($footerCopyright !== '' || $gaId): ?>
        <div class="site-footer-bottom d-flex flex-wrap align-items-baseline justify-content-between gap-2 mt-4 pt-3 small">
          <div class="site-footer-copyright"><?= add_lazy_loading(render_shortcodes($footerCopyright)) /* HTML toegestaan, beheerd via CMS */ ?></div>
          <?php if ($gaId): ?>
            <button type="button" class="link-button" data-cc="show-preferencesModal">Cookie-instellingen</button>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</footer>
