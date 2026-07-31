<?php
$errors = flash('errors', []);
?>
<section class="auth-shell auth-shell-login" aria-labelledby="login-title">
    <aside class="auth-story" data-reveal>
        <p class="section-kicker">Devam / Başvuru akışın</p>
        <h1>Kaldığın adıma <em>geri dön.</em></h1>
        <p>Görüşme tarihlerini, bekleyen takiplerini ve fırsatlarının hangi aşamada olduğunu yeniden görünür kıl.</p>

        <blockquote>
            <span aria-hidden="true">“</span>
            <p>İyi bir başvuru sistemi hafızanın yerini almaz; dikkatini doğru adıma yönlendirir.</p>
        </blockquote>
    </aside>

    <div class="auth-form-panel" data-reveal>
        <div class="auth-form-heading">
            <p class="form-step">Çalışma alanına dön</p>
            <h2 id="login-title">Giriş yap</h2>
            <p>İlk kez mi geliyorsun? <a href="<?= e(url('/register')) ?>">Hesap oluştur</a></p>
        </div>

        <?php if (is_array($errors) && $errors !== []): ?>
            <div class="form-errors" role="alert" aria-labelledby="login-errors-title">
                <strong id="login-errors-title">Giriş bilgilerini kontrol et:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="auth-form" action="<?= e(url('/login')) ?>" method="post" novalidate>
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

            <div class="field-group">
                <label for="email">E-posta adresi</label>
                <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="email" maxlength="190" required autofocus>
            </div>

            <div class="field-group">
                <label for="password">Şifre</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>

            <button class="button button-primary form-submit" type="submit">Akışıma dön <span aria-hidden="true">→</span></button>
        </form>

        <p class="form-footnote">Oturum bilgilerin HTTP-only ve SameSite korumalı cookie ile tutulur.</p>
    </div>
</section>
