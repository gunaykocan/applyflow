<?php
declare(strict_types=1);

$oldInput = is_array($oldInput) ? $oldInput : [];
$errors = is_array($errors) ? $errors : [];
$source = $oldInput !== [] ? $oldInput : ($preparation ?? []);
$value = static fn (string $key, mixed $default = ''): mixed => array_key_exists($key, $source) ? $source[$key] : $default;
$scheduledValue = (string) $value('scheduled_at');

if ($oldInput === [] && $scheduledValue !== '') {
    $scheduled = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $scheduledValue);
    $scheduledValue = $scheduled instanceof DateTimeImmutable ? $scheduled->format('Y-m-d\TH:i') : '';
}

$confidence = (int) $value('confidence', 3);
$interviewType = (string) $value('interview_type', 'hr');
$statusLabels = \App\Controllers\ApplicationController::statusOptions();
$statusLabel = $statusLabels[$application['status']] ?? $application['status'];
?>
<section class="interview-shell" aria-labelledby="interview-title">
    <nav class="interview-breadcrumb" aria-label="Sayfa yolu">
        <a href="<?= e(url('/dashboard')) ?>">Başvuru merkezi</a>
        <span aria-hidden="true">/</span>
        <a href="<?= e(url('/kanban')) ?>">Kanban</a>
        <span aria-hidden="true">/</span>
        <span>Mülakat brifingi</span>
    </nav>

    <div class="interview-workspace">
        <aside class="interview-rail" aria-labelledby="interview-context-title">
            <div>
                <p class="section-kicker">Görüşme dosyası</p>
                <h1 id="interview-context-title"><?= e($application['company_name']) ?></h1>
                <p><?= e($application['position']) ?></p>
                <span class="status-badge status-<?= e($application['status']) ?>"><?= e($statusLabel) ?></span>
            </div>

            <div class="prep-score" style="--prep-progress: <?= e($progress['percentage']) ?>">
                <div aria-hidden="true"><strong>%<?= e($progress['percentage']) ?></strong><span>hazır</span></div>
                <progress max="100" value="<?= e($progress['percentage']) ?>">%<?= e($progress['percentage']) ?></progress>
                <p><?= e($progress['completed']) ?>/<?= e($progress['total']) ?> hazırlık alanı tamamlandı</p>
            </div>

            <section class="interview-context" aria-labelledby="saved-context-title">
                <h2 id="saved-context-title">İlandan kalan bağlam</h2>
                <?php if (! empty($application['job_description'])): ?>
                    <p><?= e(mb_strimwidth((string) $application['job_description'], 0, 520, '…')) ?></p>
                <?php else: ?>
                    <p class="interview-context-empty">İlan metni henüz eklenmedi. Başvuruyu düzenleyerek bu alanı güçlendirebilirsin.</p>
                <?php endif; ?>
            </section>

            <section class="interview-requirements" aria-labelledby="interview-requirements-title">
                <h2 id="interview-requirements-title">Uyum kontrol listesi</h2>
                <?php if ($requirements === []): ?>
                    <p>Henüz uyum maddesi yok.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($requirements as $requirement): ?>
                            <li class="is-<?= e($requirement['status']) ?>">
                                <span aria-hidden="true"></span>
                                <div>
                                    <p><?= e($requirement['content']) ?></p>
                                    <small><?= e($requirementStatuses[$requirement['status']] ?? $requirement['status']) ?></small>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <a class="interview-edit-link" href="<?= e(url('/applications/' . $application['id'] . '/edit')) ?>">Başvuru ayrıntılarını düzenle <span aria-hidden="true">↗</span></a>
        </aside>

        <main class="interview-dossier">
            <header class="interview-dossier-heading">
                <div>
                    <p class="section-kicker">Hazırlık çalışma alanı</p>
                    <h2 id="interview-title">Odaya girmeden<br><em>anlatını kur.</em></h2>
                    <p>Notlarını kısa ve konuşulabilir tut. Bu sayfayı görüşme öncesinde yazdırarak tek sayfalık brifing olarak da kullanabilirsin.</p>
                </div>
                <span class="interview-file-number">AF / <?= e(str_pad((string) $application['id'], 4, '0', STR_PAD_LEFT)) ?></span>
            </header>

            <?php if ($errors !== []): ?>
                <div class="form-error-summary" role="alert" tabindex="-1">
                    <strong>Kaydedilmesi gereken alanları kontrol et.</strong>
                    <ul>
                        <?php foreach ($errors as $field => $message): ?>
                            <li><a href="#<?= e($field) ?>"><?= e($message) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="interview-form" action="<?= e(url('/applications/' . $application['id'] . '/interview')) ?>" method="post">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

                <fieldset>
                    <legend><span>01</span> Görüşme koordinatları</legend>
                    <div class="interview-field-grid three-columns">
                        <div class="field-group">
                            <label for="interview_type">Görüşme türü</label>
                            <select id="interview_type" name="interview_type">
                                <?php foreach ($interviewTypes as $type => $label): ?>
                                    <option value="<?= e($type) ?>"<?= $interviewType === $type ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field-group">
                            <label for="scheduled_at">Tarih ve saat</label>
                            <input id="scheduled_at" name="scheduled_at" type="datetime-local" value="<?= e($scheduledValue) ?>"<?= isset($errors['scheduled_at']) ? ' aria-invalid="true"' : '' ?>>
                        </div>
                        <div class="field-group">
                            <label for="confidence">Hazırlık hissin</label>
                            <select id="confidence" name="confidence">
                                <?php foreach ([1 => '1 · Başlangıç', 2 => '2 · Eksikler var', 3 => '3 · Yolda', 4 => '4 · Hazırım', 5 => '5 · Çok hazırım'] as $score => $label): ?>
                                    <option value="<?= e($score) ?>"<?= $confidence === $score ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="interview-field-grid two-columns">
                        <div class="field-group">
                            <label for="interviewer_name">Görüşmeci</label>
                            <input id="interviewer_name" name="interviewer_name" type="text" maxlength="120" value="<?= e($value('interviewer_name')) ?>" placeholder="Adı ve soyadı">
                        </div>
                        <div class="field-group">
                            <label for="interviewer_role">Rolü</label>
                            <input id="interviewer_role" name="interviewer_role" type="text" maxlength="160" value="<?= e($value('interviewer_role')) ?>" placeholder="Örn. Engineering Manager">
                        </div>
                    </div>
                    <div class="field-group">
                        <label for="meeting_url">Görüşme bağlantısı</label>
                        <input id="meeting_url" name="meeting_url" type="url" maxlength="2048" value="<?= e($value('meeting_url')) ?>" placeholder="https://…"<?= isset($errors['meeting_url']) ? ' aria-invalid="true"' : '' ?>>
                    </div>
                </fieldset>

                <fieldset>
                    <legend><span>02</span> Anlatı omurgası</legend>
                    <div class="field-group">
                        <label for="company_research">Şirket ve rol hakkında bildiklerin</label>
                        <textarea id="company_research" name="company_research" rows="6" maxlength="5000" placeholder="Ürün, ekip, müşteriler ve bu rolün çözdüğü temel problem…"><?= e($value('company_research')) ?></textarea>
                        <p class="field-hint">İlanı tekrar etmek yerine görüşmede kullanacağın üç güçlü bağlamı yaz.</p>
                    </div>
                    <div class="interview-field-grid two-columns">
                        <div class="field-group">
                            <label for="role_pitch">30 saniyelik tanıtımın</label>
                            <textarea id="role_pitch" name="role_pitch" rows="8" maxlength="2500" placeholder="Ben kimim, hangi problemi iyi çözerim ve bu rolle neden ilgileniyorum?"><?= e($value('role_pitch')) ?></textarea>
                        </div>
                        <div class="field-group">
                            <label for="star_story">STAR hikâyen</label>
                            <textarea id="star_story" name="star_story" rows="8" maxlength="5000" placeholder="Durum · Görev · Eylem · Ölçülebilir sonuç"><?= e($value('star_story')) ?></textarea>
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend><span>03</span> Odadaki gündem</legend>
                    <div class="interview-field-grid two-columns">
                        <div class="field-group">
                            <label for="technical_focus">Teknik veya role özel odak</label>
                            <textarea id="technical_focus" name="technical_focus" rows="9" maxlength="5000" placeholder="Tekrar edilecek konular, mimari kararlar, örnek projeler…"><?= e($value('technical_focus')) ?></textarea>
                        </div>
                        <div class="field-group">
                            <label for="questions_to_ask">Senin soracağın sorular</label>
                            <textarea id="questions_to_ask" name="questions_to_ask" rows="9" maxlength="5000" placeholder="İlk 90 günün başarısı nasıl ölçülür? Ekip hangi teknik borcu çözmeye çalışıyor?"><?= e($value('questions_to_ask')) ?></textarea>
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend><span>04</span> Görüşme sonrası</legend>
                    <div class="field-group">
                        <label for="closing_notes">Kararlar ve takip notları</label>
                        <textarea id="closing_notes" name="closing_notes" rows="6" maxlength="5000" placeholder="Görüşmede öğrendiklerin, gönderilecek mesaj ve sonraki adım…"><?= e($value('closing_notes')) ?></textarea>
                        <p class="field-hint">Görüşme bittiğinde bu alanı doldur; sonraki görüşmede bağlamı kaybetme.</p>
                    </div>
                </fieldset>

                <div class="interview-form-actions">
                    <a href="<?= e(url('/kanban')) ?>">Kanban'a dön</a>
                    <button class="interview-print" type="button" data-print-interview>Brifingi yazdır</button>
                    <button class="button button-primary" type="submit">Mülakat hazırlığını kaydet <span aria-hidden="true">→</span></button>
                </div>
            </form>
        </main>
    </div>
</section>
