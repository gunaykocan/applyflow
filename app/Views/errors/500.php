<section class="error-page">
    <p class="section-kicker">500 / Uygulama hatası</p>
    <h1>Akış bu adımda durdu.</h1>
    <p><?= isset($errorMessage) && $errorMessage !== '' ? e($errorMessage) : 'Ayrıntılar güvenli biçimde kaydedildi. Yapılandırmayı kontrol edip tekrar deneyebilirsin.' ?></p>
    <a class="button button-primary" href="<?= e(url('/')) ?>">Ana sayfaya dön <span aria-hidden="true">→</span></a>
</section>
