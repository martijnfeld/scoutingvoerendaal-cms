<?php
require_once __DIR__ . '/includes/functions.php';

$speltakken = get_speltakken(true);
$lidworden_cards = get_info_cards('lidworden');
$isHome = true;

function doc_url(?array $doc): string
{
    return $doc ? rtrim(UPLOAD_URL, '/') . '/' . $doc['bestand'] : '#';
}

include __DIR__ . '/includes/site_layout_top.php';

?>
<section class="hero" id="top">
  <div class="container">
    <h1><?= e(get_setting('hero_title')) ?></h1>
    <p><?= e(get_setting('hero_text')) ?></p>
    <div class="hero-buttons">
      <a href="<?= e(get_setting('hero_btn1_link')) ?>" class="btn btn-light"<?= ga_event_attrs('cta_click', ['cta_position' => 'hero_1', 'cta_text' => get_setting('hero_btn1_text')]) ?>><?= e(get_setting('hero_btn1_text')) ?></a>
      <a href="<?= e(get_setting('hero_btn2_link')) ?>" class="btn btn-outline"<?= ga_event_attrs('cta_click', ['cta_position' => 'hero_2', 'cta_text' => get_setting('hero_btn2_text')]) ?>><?= e(get_setting('hero_btn2_text')) ?></a>
    </div>
  </div>
</section>

<h2 class="sr-only">Waarom <?= e(get_setting('org_naam')) ?></h2>
<div class="feature-strip">
  <?php for ($i = 1; $i <= 3; $i++): ?>
  <div class="feature-card">
    <?php if (get_setting("feature{$i}_image")): ?>
    <img src="<?= e(get_setting("feature{$i}_image")) ?>" alt="<?= e(get_setting("feature{$i}_alt")) ?>">
    <?php endif; ?>
    <div class="feature-card-body">
      <h3><?= e(get_setting("feature{$i}_title")) ?></h3>
      <p><?= get_setting("feature{$i}_text") /* HTML toegestaan */ ?></p>
    </div>
  </div>
  <?php endfor; ?>
</div>

<!-- ================= LID WORDEN ================= -->
<section class="alt" id="lidworden">
  <div class="container">
    <h2 class="section-title">Doe mee!</h2>
    <p class="section-sub"><?= e(get_setting('lidworden_intro')) ?></p>

    <p><?= get_setting('lidworden_tekst_1') ?></p>
    <p><?= get_setting('lidworden_tekst_2') ?></p>

    <table class="leeftijden">
      <thead><tr><th>Speltak</th><th>Leeftijd</th><th>Wanneer</th></tr></thead>
      <tbody>
      <?php foreach ($speltakken as $sp): ?>
      <tr>
        <td class="leeftijden-naam">
          <a class="leeftijden-speltak" href="<?= e(speltak_url($sp['slug'])) ?>">
            <?php if (!empty($sp['logo'])): ?>
            <img src="<?= e($sp['logo']) ?>" alt="" width="36" height="36" loading="lazy">
            <?php else: ?>
            <span class="leeftijden-dot" style="background:<?= e($sp['kleur']) ?>" aria-hidden="true"></span>
            <?php endif; ?>
            <?= e($sp['naam']) ?>
          </a>
        </td>
        <td data-label="Leeftijd"><?= e($sp['leeftijd'] ?: '-') ?></td>
        <td data-label="Wanneer"><?= e($sp['dag_tijd'] ?: '-') ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <div class="info-cards">
      <?php foreach ($lidworden_cards as $card): $doc = get_document($card['document_id']); ?>
      <div class="info-card"<?= $card['anchor'] ? ' id="' . e($card['anchor']) . '"' : '' ?>>
        <?php if (!empty($card['afbeelding'])): ?>
        <img src="<?= e($card['afbeelding']) ?>" loading="lazy" alt="<?= e($card['titel']) ?>">
        <?php endif; ?>
        <h3><?= $card['titel'] /* mag eenvoudige HTML zoals &amp; bevatten */ ?></h3>
        <?= add_lazy_loading($card['tekst']) /* HTML toegestaan, beheerd via CMS */ ?>
        <?php if ($doc): ?>
        <a class="btn-download" href="<?= e(doc_url($doc)) ?>" target="_blank" rel="noopener"<?= ga_event_attrs('document_download', ['document_name' => $doc['naam'], 'card_title' => html_entity_decode(strip_tags($card['titel']), ENT_QUOTES, 'UTF-8')]) ?>><i class="fa-solid fa-file-pdf"></i> <?= e($card['knop_tekst'] ?: $doc['naam']) ?></a>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= CONTACT ================= -->
<section class="alt" id="contact">
  <div class="container">
    <h2 class="section-title">Contact</h2>
    <p class="section-sub">Heb je een vraag of zoek je de weg naar ons clubgebouw?</p>
    <?php if (contact_page_active()): ?>
    <div class="text-center">
      <a class="btn btn-home" href="<?= e(contact_url()) ?>">Naar de contactpagina</a>
    </div>
    <?php else: ?>
    <div class="text-center">
      <a href="mailto:<?= e(get_setting('org_email')) ?>"><?= e(get_setting('org_email')) ?></a>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/site_layout_bottom.php'; ?>
