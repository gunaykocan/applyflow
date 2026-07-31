<?php

declare(strict_types=1);

$errors = flash('errors', []);
$errors = is_array($errors) ? $errors : [];
$maxSizeLabel = number_format($maxFileSize / 1024 / 1024, 0, ',', '.') . ' MB';
$formatFileSize = static function (int $bytes): string {
    return $bytes >= 1024 * 1024
        ? number_format($bytes / 1024 / 1024, 1, ',', '.') . ' MB'
        : number_format($bytes / 1024, 0, ',', '.') . ' KB';
};
$formatDate = static function (string $date): string {
    $parsed = new DateTimeImmutable($date);

    return $parsed->format('d.m.Y');
};
?>

<section class="resume-library-shell">
    <nav class="breadcrumb" aria-label="Sayfa yolu">
        <a href="<?= e(url('/dashboard')) ?>">Başvuru merkezi</a>
        <span aria-hidden="true">/</span>
        <span>CV arşivi</span>
    </nav>

    <header class="resume-library-intro" data-reveal>
        <div>
            <p class="eyebrow"><span>Belge kasası</span><span><?= e(str_pad((string) count($resumes), 2, '0', STR_PAD_LEFT)) ?> kayıt</span></p>
            <h1>CV’lerin,<br><em>tek bir hazır rafta.</em></h1>
            <p>Farklı roller için hazırladığın CV sürümlerini güvenli biçimde sakla; başvuru anında doğru dosyaya ulaş.</p>
        </div>
        <a class="button button-primary resume-upload-shortcut" href="#upload">Yeni CV ekle <span aria-hidden="true">↓</span></a>
    </header>

    <div class="resume-library-grid">
        <section class="resume-archive" aria-labelledby="resume-archive-title">
            <div class="resume-section-heading" data-reveal>
                <div>
                    <p class="section-kicker">Versiyon rafı</p>
                    <h2 id="resume-archive-title">Kayıtlı CV’ler</h2>
                </div>
                <p>Varsayılan dosyan, başvuru sırasında ilk tercihin olarak işaretlenir.</p>
            </div>

            <?php if ($resumes === []): ?>
                <div class="resume-empty" data-reveal>
                    <div class="resume-empty-sheet" aria-hidden="true"><span>PDF</span></div>
                    <p class="section-kicker">Raf henüz boş</p>
                    <h3>İlk CV sürümünü ekle.</h3>
                    <p>Dosyan yalnızca hesabın üzerinden görüntülenir ve doğrudan erişime kapalı alanda saklanır.</p>
                    <a class="button button-secondary" href="#upload">CV yüklemeye geç</a>
                </div>
            <?php else: ?>
                <div class="resume-list">
                    <?php foreach ($resumes as $index => $resume): ?>
                        <?php
                        $isPrimary = (int) $resume['is_primary'] === 1;
                        $usageCount = (int) ($resume['usage_count'] ?? 0);
                        $deleteConfirmation = $usageCount > 0
                            ? 'Bu CV ' . $usageCount . ' başvuruyla bağlantılı. CV silinecek ve başvuru bağlantıları kaldırılacak. Devam etmek istiyor musun?'
                            : 'Bu CV dosyasını kalıcı olarak silmek istiyor musun?';
                        ?>
                        <article class="resume-record<?= $isPrimary ? ' is-primary' : '' ?>" data-reveal>
                            <div class="resume-folio" aria-hidden="true">
                                <span><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                                <strong>PDF</strong>
                            </div>
                            <div class="resume-record-main">
                                <div class="resume-record-title">
                                    <div>
                                        <?php if ($isPrimary): ?><span class="primary-resume-label">Varsayılan CV</span><?php endif; ?>
                                        <h3><?= e($resume['title']) ?></h3>
                                    </div>
                                    <time datetime="<?= e($resume['created_at']) ?>"><?= e($formatDate((string) $resume['created_at'])) ?></time>
                                </div>
                                <p class="resume-original-name"><?= e($resume['original_name']) ?></p>
                                <div class="resume-record-meta">
                                    <span><?= e($formatFileSize((int) $resume['file_size'])) ?></span>
                                    <span>PDF belgesi</span>
                                    <span>Özel depolama</span>
                                    <span><?= $usageCount > 0 ? e($usageCount . ' başvuruda kullanılıyor') : 'Henüz başvuruya bağlı değil' ?></span>
                                </div>
                                <div class="resume-record-actions">
                                    <a href="<?= e(url('/resumes/' . $resume['id'] . '/view')) ?>" target="_blank" rel="noopener">Görüntüle <span aria-hidden="true">↗</span></a>
                                    <a href="<?= e(url('/resumes/' . $resume['id'] . '/download')) ?>">İndir <span aria-hidden="true">↓</span></a>
                                    <?php if (! $isPrimary): ?>
                                        <form action="<?= e(url('/resumes/' . $resume['id'] . '/primary')) ?>" method="post">
                                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                            <button type="submit">Varsayılan yap</button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="<?= e(url('/resumes/' . $resume['id'] . '/delete')) ?>" method="post" data-confirm="<?= e($deleteConfirmation) ?>">
                                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                        <button class="danger-link" type="submit">Sil</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <aside class="resume-upload-panel" id="upload" aria-labelledby="resume-upload-title" data-reveal>
            <div class="resume-upload-heading">
                <span aria-hidden="true">+</span>
                <div>
                    <p class="section-kicker">Yeni sürüm</p>
                    <h2 id="resume-upload-title">CV ekle</h2>
                </div>
            </div>
            <p>Dosyana nerede kullanacağını anlatan kısa bir başlık ver.</p>

            <?php if ($errors !== []): ?>
                <div class="form-errors" role="alert">
                    <strong>Yükleme tamamlanamadı</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="resume-upload-form" action="<?= e(url('/resumes')) ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <div class="field-group">
                    <label for="resume-title">CV başlığı <span>*</span></label>
                    <input id="resume-title" name="title" type="text" maxlength="120" value="<?= e(old('title')) ?>" placeholder="Örn. Backend Developer CV" required aria-invalid="<?= isset($errors['title']) ? 'true' : 'false' ?>">
                </div>

                <label class="resume-file-picker" for="resume-file">
                    <input id="resume-file" name="resume" type="file" accept=".pdf,application/pdf" required aria-describedby="resume-file-help" aria-invalid="<?= isset($errors['resume']) ? 'true' : 'false' ?>">
                    <span class="resume-file-mark" aria-hidden="true">PDF</span>
                    <span class="resume-file-copy">
                        <strong>PDF dosyanı seç</strong>
                        <small id="resume-file-help">En fazla <?= e($maxSizeLabel) ?> · yalnızca PDF</small>
                    </span>
                    <span class="resume-file-action" aria-hidden="true">Gözat</span>
                </label>

                <div class="resume-privacy-note">
                    <span aria-hidden="true">⌁</span>
                    <p><strong>Hesabına özel.</strong> CV dosyaları web’e açık klasörde tutulmaz; yalnızca oturumun üzerinden açılır.</p>
                </div>

                <button class="button button-primary resume-submit" type="submit">CV’yi arşive ekle <span aria-hidden="true">→</span></button>
            </form>
        </aside>
    </div>
</section>
