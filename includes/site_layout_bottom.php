</main>

<?php include __DIR__ . '/site_footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
<?php if ($gaId):
    $ccTexts = cookie_banner_texts();
?>
<!-- Cookiebanner (orestbida/cookieconsent) + Google tag (gtag.js) met Consent Mode, zie assets/js/gtag.js -->
<script src="https://cdn.jsdelivr.net/npm/vanilla-cookieconsent@<?= COOKIECONSENT_VERSION ?>/dist/cookieconsent.umd.js"></script>
<script src="<?= e(asset_url('assets/js/gtag.js')) ?>" data-ga-id="<?= e($gaId) ?>" data-cc-texts="<?= e(json_encode([
    'title' => $ccTexts['cookie_banner_title'],
    'text' => $ccTexts['cookie_banner_text'], /* HTML toegestaan */
    'accept' => $ccTexts['cookie_banner_accept'],
    'reject' => $ccTexts['cookie_banner_reject'],
    'settings' => $ccTexts['cookie_banner_settings'],
    'privacy_link' => $ccTexts['cookie_privacy_link'],
])) ?>" data-ga-page="<?= e(json_encode($gaPage)) ?>"></script>
<script src="<?= e(asset_url('assets/js/ga-events.js')) ?>"></script>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($gaId) ?>"></script>
<?php endif; ?>
</body>
</html>
