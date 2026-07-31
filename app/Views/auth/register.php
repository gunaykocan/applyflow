<?php
$errors = flash('errors', []);
?>
<section class="auth-shell" aria-labelledby="register-title">
    <aside class="auth-story" data-reveal>
        <p class="section-kicker">Başlangıç / Hesabın</p>
        <h1>Fırsatlarını tek bir <em>rotada</em> topla.</h1>
        <p>Hesabın; başvurularının, görüşmelerinin ve takip tarihlerinin yalnızca sana ait olduğu çalışma alanını açar.</p>

        <div class="auth-route" aria-label="ApplyFlow başvuru rotası">
            <div class="auth-route-item is-active"><span>K</span><p><strong>Kaydet</strong><small>Fırsatı kaçırma</small></p></div>
            <div class="auth-route-item"><span>B</span><p><strong>Başvur</strong><small>Kullandığın CV'yi bil</small></p></div>
            <div class="auth-route-item"><span>G</span><p><strong>Görüş</strong><small>Notlarını yanında tut</small></p></div>
            <div class="auth-route-item"><span>✓</span><p><strong>Sonuçlandır</strong><small>Sürecinden öğren</small></p></div>
        </div>
    </aside>

    <div class="auth-form-panel" data-reveal>
        <div class="auth-form-heading">
            <p class="form-step">Yeni çalışma alanı</p>
            <h2 id="register-title">Hesap oluştur</h2>
            <p>Zaten hesabın var mı? <a href="<?= e(url('/login')) ?>">Giriş yap</a></p>
        </div>

        <?php if (is_array($errors) && $errors !== []): ?>
            <div class="form-errors" role="alert" aria-labelledby="register-errors-title">
                <strong id="register-errors-title">Şu alanları kontrol et:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="auth-form" action="<?= e(url('/register')) ?>" method="post" novalidate>
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

            <div class="field-group">
                <label for="name">Ad soyad</label>
                <input id="name" name="name" type="text" value="<?= e(old('name')) ?>" autocomplete="name" maxlength="120" required autofocus>
            </div>

            <div class="field-group">
                <label for="email">E-posta adresi</label>
                <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="email" maxlength="190" required>
            </div>

            <div class="field-row">
                <div class="field-group">
                    <label for="password">Şifre</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" aria-describedby="password-hint" required>
                </div>
                <div class="field-group">
                    <label for="password_confirmation">Şifre tekrarı</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                </div>
            </div>

            <p class="field-hint" id="password-hint">En az 8 karakter kullan.</p>

            <button class="button button-primary form-submit" type="submit">Çalışma alanımı oluştur <span aria-hidden="true">→</span></button>
        </form>

        <p class="form-footnote">Hesap oluşturarak verilerinin bu cihazdaki ApplyFlow veritabanında saklanmasını kabul edersin.</p>
    </div>
</section>
