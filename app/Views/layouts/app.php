<?php

declare(strict_types=1);

$applicationName = (string) config('app.name', 'ApplyFlow');
$resolvedTitle = isset($pageTitle) ? $pageTitle . ' · ' . $applicationName : $applicationName;
$currentUser = auth_user();
$successMessage = flash('success');
$errorMessage = flash('error');
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ApplyFlow ile iş başvurularını, görüşmeleri ve takip tarihlerini tek bir akışta yönet.">
    <meta name="theme-color" content="#0d1b2a">
    <title><?= e($resolvedTitle) ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
    <script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content">İçeriğe geç</a>

    <header class="site-header">
        <a class="brand" href="<?= e(url('/')) ?>" aria-label="ApplyFlow ana sayfa">
            <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
            <span><?= e($applicationName) ?></span>
        </a>

        <nav class="site-nav" aria-label="Ana menü">
            <?php if ($currentUser !== null): ?>
                <a href="<?= e(url('/dashboard')) ?>">Başvuru merkezi</a>
                <a href="<?= e(url('/kanban')) ?>">Kanban</a>
                <a href="<?= e(url('/applications/create')) ?>">Yeni başvuru</a>
                <a href="<?= e(url('/resumes')) ?>">CV arşivi</a>
            <?php else: ?>
                <a href="<?= e(url('/#pipeline')) ?>">Başvuru akışı</a>
                <a href="<?= e(url('/#next-steps')) ?>">Nasıl çalışır?</a>
            <?php endif; ?>
        </nav>

        <?php if ($currentUser !== null): ?>
            <div class="account-actions">
                <span class="user-chip" title="<?= e($currentUser['email']) ?>"><?= e($currentUser['name']) ?></span>
                <form action="<?= e(url('/logout')) ?>" method="post">
                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                    <button class="logout-button" type="submit">Çıkış</button>
                </form>
            </div>
        <?php else: ?>
            <div class="guest-actions">
                <a class="login-link" href="<?= e(url('/login')) ?>">Giriş yap</a>
                <a class="header-action" href="<?= e(url('/register')) ?>">Hesap oluştur <span aria-hidden="true">↗</span></a>
            </div>
        <?php endif; ?>
    </header>

    <?php if (is_string($successMessage) && $successMessage !== ''): ?>
        <div class="flash-message flash-success" role="status"><span aria-hidden="true">✓</span><?= e($successMessage) ?></div>
    <?php endif; ?>

    <?php if (is_string($errorMessage) && $errorMessage !== ''): ?>
        <div class="flash-message flash-error" role="alert"><span aria-hidden="true">!</span><?= e($errorMessage) ?></div>
    <?php endif; ?>

    <main id="main-content">
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <p><span><?= e($applicationName) ?></span> · Kariyer sürecin için açık ve sakin bir çalışma alanı.</p>
        <p class="footer-meta">PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?> / Güvenli MVC uygulaması</p>
    </footer>
</body>
</html>
