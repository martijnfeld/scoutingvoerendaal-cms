<?php if ($location['open_map']): ?>
<div class="ratio ratio-16x9 border rounded overflow-hidden">
  <iframe src="<?= e($mapUrl) ?>" title="OpenStreetMap – locatie clubgebouw" referrerpolicy="no-referrer"></iframe>
</div>
<?php else: ?>
<div class="border rounded p-3" data-verhuur-map="<?= e($mapUrl) ?>">
  <p>Bij het laden van de kaart maakt je browser verbinding met Google.</p>
  <button class="btn btn-outline-secondary" type="button" disabled>Kaart laden</button>
  <noscript><p>Schakel JavaScript in om de kaart op deze pagina te laden.</p></noscript>
</div>
<?php endif; ?>
