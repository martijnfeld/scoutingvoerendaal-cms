<?php if ($photoForm): ?>
<div class="admin-card">
  <h2><?= $editing ? 'Foto bewerken' : 'Foto toevoegen' ?></h2>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="tab" value="fotogalerij">
    <input type="hidden" name="action" value="save">
    <div class="field">
      <label for="verhuur-afbeelding">Afbeelding uit Bestanden</label>
      <?php $hasPreview = verhuur_image_info($photo['afbeelding']) !== null; ?>
      <img class="thumb mb-2" alt="Voorvertoning van de gekozen foto" data-verhuur-preview="../<?= e(verhuur_foto_url('')) ?>"<?=
          $hasPreview ? ' src="../' . e(verhuur_foto_url($photo['afbeelding'])) . '"' : ' hidden' ?>>
      <?php if (!$hasPreview && $photo['afbeelding'] !== ''): ?>
        <p>De huidige afbeelding ontbreekt of is ongeldig. Kies een vervangend bestand.</p>
      <?php endif; ?>
      <select id="verhuur-afbeelding" class="form-select" name="afbeelding">
        <option value="">Kies een bestand</option>
        <?php foreach ($existingImages as $file): ?>
          <option value="<?= e($file['name']) ?>"<?= $photo['afbeelding'] === $file['name'] ? ' selected' : '' ?>><?= e($file['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="verhuur-upload">Of upload een nieuwe afbeelding</label>
      <input id="verhuur-upload" type="file" name="upload_afbeelding" accept=".jpg,.jpeg,.png,.gif,.webp">
    </div>
    <div class="field">
      <label for="verhuur-alt">Alt-tekst</label>
      <input id="verhuur-alt" type="text" name="alt_tekst" maxlength="255" value="<?= e($photo['alt_tekst']) ?>">
      <span class="hint">Beschrijf kort wat er op de foto te zien is.</span>
    </div>
    <div class="field">
      <label for="verhuur-onderschrift">Onderschrift (optioneel)</label>
      <input id="verhuur-onderschrift" type="text" name="onderschrift" maxlength="255" value="<?= e($photo['onderschrift']) ?>">
    </div>
    <div class="field">
      <label class="field-inline-label"><input type="checkbox" name="actief"<?= $photo['actief'] ? ' checked' : '' ?>> Zichtbaar in de galerij</label>
    </div>
    <button class="btn" type="submit">Opslaan</button>
    <a class="btn btn-secondary" href="<?= e($editorUrl) ?>">Annuleren</a>
  </form>
</div>
<script src="../<?= e(asset_url('assets/js/verhuur.js')) ?>" defer></script>
<?php else: ?>
<div class="top-actions">
  <a class="btn" href="<?= e($editorUrl . '&actie=nieuw') ?>">+ Foto toevoegen</a>
</div>
<div class="admin-card table-responsive">
  <table class="admin-table">
    <thead><tr><th>Volgorde</th><th>Foto</th><th>Zichtbaarheid</th><th>Acties</th></tr></thead>
    <tbody>
      <?php foreach ($photos as $i => $item): ?>
      <tr>
        <td>
          <form method="post" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <input type="hidden" name="action" value="move">
            <button type="submit" class="btn btn-secondary btn-small" name="dir" value="up" aria-label="Omhoog"<?= $i === 0 ? ' disabled' : '' ?>><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></button>
            <button type="submit" class="btn btn-secondary btn-small" name="dir" value="down" aria-label="Omlaag"<?= $i === count($photos) - 1 ? ' disabled' : '' ?>><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></button>
          </form>
        </td>
        <td>
          <?php if (verhuur_image_info($item['afbeelding'])): ?>
            <img class="thumb" src="../<?= e(verhuur_foto_url($item['afbeelding'])) ?>" alt="<?= e($item['alt_tekst']) ?>" loading="lazy">
          <?php else: ?>
            <span class="text-body-secondary">Afbeelding ontbreekt of is ongeldig</span>
          <?php endif; ?>
          <div><?= e($item['onderschrift'] ?: ($item['alt_tekst'] ?: $item['afbeelding'])) ?></div>
        </td>
        <td><?= $item['actief'] ? 'Zichtbaar' : 'Verborgen' ?></td>
        <td class="actions">
          <a class="btn btn-small" href="<?= e($editorUrl . '&actie=bewerken&id=' . (int) $item['id']) ?>">Bewerken</a>
          <form method="post" class="d-inline" data-confirm="Deze foto uit de galerij verwijderen? Het bestand blijft bewaard.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <button class="btn btn-danger btn-small" type="submit" name="action" value="delete">Verwijderen</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$photos): ?><tr><td colspan="4">Er staan nog geen foto's in de galerij.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
