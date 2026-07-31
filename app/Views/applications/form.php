<?php
declare(strict_types=1);

$errors = flash('errors', []);
$oldInput = \App\Core\Session::get('old_input', []);
$fieldValue = static function (string $key, array $application, string $default = ''): string {
    return old($key, isset($application[$key]) ? (string) $application[$key] : $default);
};
$formRequirements = $requirements;

if (is_array($oldInput) && array_key_exists('requirement_text', $oldInput)) {
    $oldRequirementTexts = is_array($oldInput['requirement_text']) ? $oldInput['requirement_text'] : [];
    $oldRequirementStates = is_array($oldInput['requirement_status'] ?? null) ? $oldInput['requirement_status'] : [];
    $formRequirements = [];

    foreach ($oldRequirementTexts as $index => $content) {
        if (! is_scalar($content)) {
            continue;
        }

        $formRequirements[] = [
            'content' => (string) $content,
            'status' => is_scalar($oldRequirementStates[$index] ?? null)
                ? (string) $oldRequirementStates[$index]
                : 'prepare',
        ];
    }
}

if ($formRequirements === []) {
    $formRequirements[] = ['content' => '', 'status' => 'prepare'];
}
$defaultResumeId = '';

if ($formMode === 'create') {
    foreach ($resumes as $resume) {
        if ((int) $resume['is_primary'] === 1) {
            $defaultResumeId = (string) $resume['id'];
            break;
        }
    }
}
?>
<section class="application-form-shell" aria-labelledby="application-form-title">
    <nav class="breadcrumb" aria-label="Sayfa yolu">
        <a href="<?= e(url('/dashboard')) ?>">Başvuru merkezi</a>
        <span aria-hidden="true">/</span>
        <span><?= $formMode === 'edit' ? 'Başvuruyu düzenle' : 'Yeni başvuru' ?></span>
    </nav>

    <div class="application-form-layout">
        <aside class="form-context" data-reveal>
            <p class="section-kicker"><?= $formMode === 'edit' ? 'Rotayı güncelle' : 'Yeni fırsat' ?></p>
            <h1 id="application-form-title"><?= $formMode === 'edit' ? 'Bağlamı koru, rotayı netleştir.' : 'Fırsatı hafızandan çıkar, rotana ekle.' ?></h1>
            <p><?= $formMode === 'edit' ? 'Görüşmeye hazırlanırken ihtiyacın olacak ayrıntıları güncel tut.' : 'Önce temel bilgileri kaydet. Süreç ilerledikçe tarihleri ve notları zenginleştirebilirsin.' ?></p>

            <div class="form-route" aria-label="Başvuru kayıt adımları">
                <div><span>01</span><p><strong>Fırsatı tanımla</strong><small>Şirket ve pozisyon</small></p></div>
                <div><span>02</span><p><strong>İlanı hafızaya al</strong><small>Beklentiler ve hazırlık</small></p></div>
                <div><span>03</span><p><strong>CV’yi ilişkilendir</strong><small>Gönderdiğin dosya</small></p></div>
                <div><span>04</span><p><strong>Aşamayı seç</strong><small>Sürecin bugünkü noktası</small></p></div>
                <div><span>05</span><p><strong>Sonraki adımı koy</strong><small>Takip tarihi ve notlar</small></p></div>
            </div>

            <a class="context-back" href="<?= e(url('/dashboard')) ?>"><span aria-hidden="true">←</span> Başvuru merkezine dön</a>
        </aside>

        <div class="application-form-panel" data-reveal>
            <div class="form-panel-heading">
                <div>
                    <p class="form-step"><?= $formMode === 'edit' ? 'Kayıt ayrıntıları' : 'Yeni kayıt' ?></p>
                    <h2><?= $formMode === 'edit' ? e($application['company_name'] ?? 'Başvuru') : 'Başvuru bilgileri' ?></h2>
                </div>
                <p><span>*</span> Zorunlu alan</p>
            </div>

            <?php if (is_array($errors) && $errors !== []): ?>
                <div class="form-errors" role="alert" aria-labelledby="application-errors-title">
                    <strong id="application-errors-title">Kaydetmeden önce şu alanları kontrol et:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="application-form" action="<?= e($formAction) ?>" method="post" novalidate>
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

                <fieldset>
                    <legend>Fırsat</legend>
                    <div class="field-row">
                        <div class="field-group">
                            <label for="company_name">Şirket adı <span>*</span></label>
                            <input id="company_name" name="company_name" type="text" value="<?= e($fieldValue('company_name', $application)) ?>" maxlength="160" autocomplete="organization" required autofocus>
                        </div>
                        <div class="field-group">
                            <label for="position">Pozisyon <span>*</span></label>
                            <input id="position" name="position" type="text" value="<?= e($fieldValue('position', $application)) ?>" maxlength="160" autocomplete="organization-title" required>
                        </div>
                    </div>
                    <div class="field-group">
                        <label for="job_url">İlan bağlantısı</label>
                        <input id="job_url" name="job_url" type="url" value="<?= e($fieldValue('job_url', $application)) ?>" maxlength="2048" inputmode="url" placeholder="https://…">
                    </div>
                </fieldset>

                <fieldset class="application-resume-fieldset">
                    <legend>Başvuru dosyası</legend>
                    <?php if ($resumes === []): ?>
                        <div class="application-resume-empty">
                            <span class="application-resume-document" aria-hidden="true">PDF</span>
                            <div>
                                <strong>Arşivinde henüz bir CV yok.</strong>
                                <p>Başvuruyu şimdi kaydedebilir, CV bağlantısını daha sonra ekleyebilirsin.</p>
                                <a href="<?= e(url('/resumes#upload')) ?>" target="_blank" rel="noopener">CV arşivini yeni sekmede aç <span aria-hidden="true">↗</span></a>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php $selectedResume = $fieldValue('resume_id', $application, $defaultResumeId); ?>
                        <div class="application-resume-selector">
                            <span class="application-resume-document" aria-hidden="true">PDF</span>
                            <div class="field-group">
                                <label for="resume_id">Bu başvuruda kullanılan CV</label>
                                <select id="resume_id" name="resume_id" aria-describedby="resume-selection-hint">
                                    <option value="">CV seçmeden devam et</option>
                                    <?php foreach ($resumes as $resume): ?>
                                        <option value="<?= e($resume['id']) ?>"<?= $selectedResume === (string) $resume['id'] ? ' selected' : '' ?>><?= e($resume['title']) ?><?= (int) $resume['is_primary'] === 1 ? ' · Varsayılan' : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="field-hint" id="resume-selection-hint">Şirkete gönderdiğin dosyayı seç; böylece hangi CV’yi kullandığını daha sonra görebilirsin.</p>
                                <a class="resume-library-link" href="<?= e(url('/resumes')) ?>" target="_blank" rel="noopener">CV arşivini yönet <span aria-hidden="true">↗</span></a>
                            </div>
                        </div>
                    <?php endif; ?>
                </fieldset>

                <fieldset class="job-memory-fieldset">
                    <legend>İlan hafızası</legend>
                    <div class="field-group">
                        <label for="job_description">İlan metni</label>
                        <textarea id="job_description" name="job_description" rows="8" maxlength="20000" placeholder="İlanın görevlerini, aranan nitelikleri ve dikkat çeken ayrıntıları buraya kaydet…"><?= e($fieldValue('job_description', $application)) ?></textarea>
                        <p class="field-hint">İlan yayından kalksa bile görüşme hazırlığında ihtiyaç duyacağın bağlam burada kalır.</p>
                    </div>

                    <div class="requirement-builder" data-requirement-builder data-max-items="12">
                        <div class="requirement-builder-heading">
                            <div>
                                <strong>Uyum kontrol listesi</strong>
                                <p>İlandaki kritik beklentileri hazırlık durumunla eşleştir.</p>
                            </div>
                            <span><b data-requirement-count><?= e(count($formRequirements)) ?></b>/12</span>
                        </div>

                        <div class="requirement-list" data-requirement-list>
                            <?php foreach ($formRequirements as $index => $requirement): ?>
                                <div class="requirement-row" data-requirement-row>
                                    <span class="requirement-number" data-requirement-number><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                                    <input name="requirement_text[]" type="text" value="<?= e($requirement['content'] ?? '') ?>" maxlength="255" placeholder="Örn. REST API tasarımı" aria-label="<?= e(($index + 1) . '. uyum maddesi') ?>">
                                    <select name="requirement_status[]" aria-label="<?= e(($index + 1) . '. uyum maddesinin durumu') ?>">
                                        <?php foreach ($requirementStatuses as $value => $label): ?>
                                            <option value="<?= e($value) ?>"<?= ($requirement['status'] ?? 'prepare') === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" data-remove-requirement aria-label="<?= e(($index + 1) . '. uyum maddesini kaldır') ?>">×</button>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <button class="requirement-add" type="button" data-add-requirement>Madde ekle <span aria-hidden="true">＋</span></button>

                        <template data-requirement-template>
                            <div class="requirement-row" data-requirement-row>
                                <span class="requirement-number" data-requirement-number>00</span>
                                <input name="requirement_text[]" type="text" maxlength="255" placeholder="Örn. REST API tasarımı" aria-label="Yeni uyum maddesi">
                                <select name="requirement_status[]" aria-label="Yeni uyum maddesinin durumu">
                                    <?php foreach ($requirementStatuses as $value => $label): ?>
                                        <option value="<?= e($value) ?>"<?= $value === 'prepare' ? ' selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" data-remove-requirement aria-label="Uyum maddesini kaldır">×</button>
                            </div>
                        </template>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Çalışma düzeni</legend>
                    <div class="field-row three-columns">
                        <div class="field-group">
                            <label for="employment_type">Çalışma türü</label>
                            <?php $selectedEmployment = $fieldValue('employment_type', $application); ?>
                            <select id="employment_type" name="employment_type">
                                <option value="">Seçim yap</option>
                                <?php foreach ($employmentTypes as $value => $label): ?>
                                    <option value="<?= e($value) ?>"<?= $selectedEmployment === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field-group">
                            <label for="work_model">Çalışma modeli</label>
                            <?php $selectedModel = $fieldValue('work_model', $application); ?>
                            <select id="work_model" name="work_model">
                                <option value="">Seçim yap</option>
                                <?php foreach ($workModels as $value => $label): ?>
                                    <option value="<?= e($value) ?>"<?= $selectedModel === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field-group">
                            <label for="location">Konum</label>
                            <input id="location" name="location" type="text" value="<?= e($fieldValue('location', $application)) ?>" maxlength="160" placeholder="İstanbul veya Remote">
                        </div>
                    </div>
                    <div class="salary-row">
                        <div class="field-group">
                            <label for="salary_expectation">Maaş beklentisi</label>
                            <input id="salary_expectation" name="salary_expectation" type="number" value="<?= e($fieldValue('salary_expectation', $application)) ?>" min="0" max="9999999999.99" step="0.01" inputmode="decimal" placeholder="Opsiyonel">
                        </div>
                        <div class="field-group currency-field">
                            <label for="currency">Para birimi</label>
                            <?php $selectedCurrency = $fieldValue('currency', $application, 'TRY'); ?>
                            <select id="currency" name="currency">
                                <?php foreach (['TRY', 'USD', 'EUR', 'GBP'] as $currency): ?>
                                    <option value="<?= e($currency) ?>"<?= $selectedCurrency === $currency ? ' selected' : '' ?>><?= e($currency) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Akış</legend>
                    <div class="field-group">
                        <label for="status">Başvuru aşaması <span>*</span></label>
                        <?php $selectedStatus = $fieldValue('status', $application, 'saved'); ?>
                        <select id="status" name="status" required>
                            <?php foreach ($statusOptions as $value => $label): ?>
                                <option value="<?= e($value) ?>"<?= $selectedStatus === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-row three-columns">
                        <div class="field-group">
                            <label for="application_date">Başvuru tarihi</label>
                            <input id="application_date" name="application_date" type="date" value="<?= e($fieldValue('application_date', $application)) ?>">
                        </div>
                        <div class="field-group">
                            <label for="deadline">Son başvuru tarihi</label>
                            <input id="deadline" name="deadline" type="date" value="<?= e($fieldValue('deadline', $application)) ?>">
                        </div>
                        <div class="field-group">
                            <label for="follow_up_date">Takip tarihi</label>
                            <input id="follow_up_date" name="follow_up_date" type="date" value="<?= e($fieldValue('follow_up_date', $application)) ?>" aria-describedby="follow-up-hint">
                        </div>
                    </div>
                    <p class="field-hint" id="follow-up-hint">Takip tarihi, dashboard’daki “Radarında” alanını besler.</p>
                    <div class="field-group">
                        <label for="notes">Notlar</label>
                        <textarea id="notes" name="notes" rows="6" maxlength="5000" placeholder="İlanın öne çıkan beklentileri, iletişim kişisi, görüşme notları…"><?= e($fieldValue('notes', $application)) ?></textarea>
                    </div>
                </fieldset>

                <div class="form-actions">
                    <a href="<?= e(url('/dashboard')) ?>">Vazgeç</a>
                    <button class="button button-primary" type="submit"><?= e($submitLabel) ?> <span aria-hidden="true">→</span></button>
                </div>
            </form>
        </div>
    </div>
</section>
