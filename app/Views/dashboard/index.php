<?php
declare(strict_types=1);

$currentUser = auth_user();
$firstName = trim(explode(' ', (string) ($currentUser['name'] ?? ''))[0] ?? '');
$today = new DateTimeImmutable('today');
$dateFormatter = static function (?string $date): string {
    if ($date === null || $date === '') {
        return 'Tarih yok';
    }

    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $parsed instanceof DateTimeImmutable ? $parsed->format('d.m.Y') : $date;
};
$employmentLabels = [
    'full_time' => 'Tam zamanlı',
    'part_time' => 'Yarı zamanlı',
    'contract' => 'Sözleşmeli',
    'internship' => 'Staj',
    'freelance' => 'Serbest',
];
$workModelLabels = ['on_site' => 'Ofisten', 'hybrid' => 'Hibrit', 'remote' => 'Uzaktan'];
$hasFilters = $query !== '' || $selectedStatus !== '';
$activityTime = static function (string $date): string {
    $eventDate = new DateTimeImmutable($date);
    $today = new DateTimeImmutable('today');
    $eventDay = $eventDate->setTime(0, 0);
    $days = (int) $eventDay->diff($today)->format('%r%a');

    if ($days === 0) {
        return 'Bugün ' . $eventDate->format('H:i');
    }

    if ($days === 1) {
        return 'Dün ' . $eventDate->format('H:i');
    }

    return $eventDate->format('d.m.Y · H:i');
};
?>
<section class="dashboard-shell" aria-labelledby="dashboard-title">
    <header class="dashboard-intro" data-reveal>
        <div>
            <p class="eyebrow"><span>Başvuru merkezi</span><span><?= e(date('d.m.Y')) ?></span></p>
            <h1 id="dashboard-title">Merhaba <?= e($firstName !== '' ? $firstName : ''); ?>,<br><em>sıradaki hamlen ne?</em></h1>
            <p>Fırsatlarını tek rotada gör, yaklaşan takipleri kaçırma ve her görüşmeye bağlamını koruyarak hazırlan.</p>
        </div>
        <div class="dashboard-intro-actions">
            <a class="text-link" href="<?= e(url('/kanban')) ?>">Kanban görünümü</a>
            <a class="button button-primary dashboard-create" href="<?= e(url('/applications/create')) ?>">Yeni başvuru <span aria-hidden="true">＋</span></a>
        </div>
    </header>

    <div class="metric-strip" aria-label="Başvuru özeti" data-reveal>
        <article>
            <span>Toplam kayıt</span>
            <strong><?= e($summary['total']) ?></strong>
            <small>tüm fırsatlar</small>
        </article>
        <article>
            <span>Aktif süreç</span>
            <strong><?= e($summary['active']) ?></strong>
            <small>takipte olan</small>
        </article>
        <article>
            <span>Görüşme</span>
            <strong><?= e($summary['interviews']) ?></strong>
            <small>İK + teknik</small>
        </article>
        <article class="metric-accent<?= $summary['overdue'] > 0 ? ' has-alert' : '' ?>">
            <span>Geciken takip</span>
            <strong><?= e($summary['overdue']) ?></strong>
            <small><?= $summary['overdue'] > 0 ? 'bugün ilgilen' : 'akış güncel' ?></small>
        </article>
    </div>

    <section class="trajectory-panel" aria-labelledby="trajectory-title" data-reveal>
        <div class="trajectory-heading">
            <div>
                <p class="section-kicker">Canlı başvuru rotası</p>
                <h2 id="trajectory-title">Sürecin nabzı</h2>
            </div>
            <p>Her nokta, fırsatlarının karar yolundaki gerçek dağılımını gösterir.</p>
        </div>
        <div class="trajectory" role="list">
            <div class="trajectory-line" aria-hidden="true"></div>
            <?php foreach ($stages as $index => $stage): ?>
                <a class="trajectory-stage<?= $selectedStatus === $stage['value'] ? ' is-selected' : '' ?><?= $stage['count'] > 0 ? ' has-items' : '' ?>" href="<?= e(url('/dashboard?status=' . $stage['value'] . '#applications')) ?>" role="listitem" aria-label="<?= e($stage['label'] . ': ' . $stage['count'] . ' başvuru') ?>">
                    <span class="trajectory-marker"><?= e($stage['short']) ?></span>
                    <span class="trajectory-label"><?= e($stage['label']) ?></span>
                    <strong><?= e($stage['count']) ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="analytics-panel" aria-labelledby="analytics-title" data-reveal>
        <div class="analytics-heading">
            <div>
                <p class="section-kicker">Dönüşüm defteri</p>
                <h2 id="analytics-title">Rotanın sinyalleri</h2>
                <p>Mevcut başvuruların hangi noktada güçlendiğini ve nerede hazırlık istediğini gösterir.</p>
            </div>
            <div class="export-actions" aria-label="Başvuru verilerini dışa aktar">
                <span>Verilerini al</span>
                <a href="<?= e(url('/exports/applications.csv')) ?>">CSV <span aria-hidden="true">↓</span></a>
                <a href="<?= e(url('/exports/applications.json')) ?>">JSON <span aria-hidden="true">↓</span></a>
            </div>
        </div>

        <div class="analytics-ledger">
            <article>
                <div><span>Görüşmeye geçiş</span><strong>%<?= e($analytics['interview_rate']) ?></strong></div>
                <progress max="100" value="<?= e($analytics['interview_rate']) ?>"><?= e($analytics['interview_rate']) ?>%</progress>
                <small><?= e($analytics['interview']) ?> / <?= e($analytics['total']) ?> başvuru</small>
            </article>
            <article>
                <div><span>Teklife dönüşüm</span><strong>%<?= e($analytics['offer_rate']) ?></strong></div>
                <progress max="100" value="<?= e($analytics['offer_rate']) ?>"><?= e($analytics['offer_rate']) ?>%</progress>
                <small><?= e($analytics['offers']) ?> teklif kaydı</small>
            </article>
            <article>
                <div><span>Takip planı</span><strong>%<?= e($analytics['planning_rate']) ?></strong></div>
                <progress max="100" value="<?= e($analytics['planning_rate']) ?>"><?= e($analytics['planning_rate']) ?>%</progress>
                <small><?= e($analytics['planned']) ?> / <?= e($analytics['active']) ?> aktif süreç</small>
            </article>
            <article>
                <div><span>Hazırlık kapsamı</span><strong>%<?= e($analytics['readiness_rate']) ?></strong></div>
                <progress max="100" value="<?= e($analytics['readiness_rate']) ?>"><?= e($analytics['readiness_rate']) ?>%</progress>
                <small><?= e($analytics['ready']) ?> / <?= e($analytics['requirements']) ?> beklenti hazır</small>
            </article>
        </div>
    </section>

    <div class="dashboard-grid">
        <section class="applications-panel" id="applications" aria-labelledby="applications-title">
            <div class="panel-heading" data-reveal>
                <div>
                    <p class="section-kicker">Çalışma listesi</p>
                    <h2 id="applications-title">Başvurular</h2>
                </div>
                <span><?= e(count($applications)) ?> kayıt gösteriliyor</span>
            </div>

            <form class="application-filters" action="<?= e(url('/dashboard')) ?>" method="get" data-reveal>
                <label class="search-field" for="application-search">
                    <span class="visually-hidden">Şirket, pozisyon veya konum ara</span>
                    <span aria-hidden="true">⌕</span>
                    <input id="application-search" name="q" type="search" value="<?= e($query) ?>" placeholder="Şirket, pozisyon veya konum ara">
                </label>
                <label class="filter-field" for="status-filter">
                    <span class="visually-hidden">Duruma göre filtrele</span>
                    <select id="status-filter" name="status">
                        <option value="">Tüm aşamalar</option>
                        <?php foreach ($statusOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= $selectedStatus === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="filter-submit" type="submit">Filtrele</button>
                <?php if ($hasFilters): ?>
                    <a class="filter-reset" href="<?= e(url('/dashboard#applications')) ?>">Temizle</a>
                <?php endif; ?>
            </form>

            <?php if ($applications === []): ?>
                <div class="application-empty" data-reveal>
                    <span class="empty-route-mark" aria-hidden="true"><i></i><i></i><i></i></span>
                    <?php if ($hasFilters): ?>
                        <p class="section-kicker">Sonuç bulunamadı</p>
                        <h3>Bu filtreyle eşleşen bir fırsat yok.</h3>
                        <p>Arama ifadesini değiştir veya tüm başvurularına geri dön.</p>
                        <a class="button button-secondary" href="<?= e(url('/dashboard#applications')) ?>">Filtreleri temizle</a>
                    <?php else: ?>
                        <p class="section-kicker">Rotanın ilk noktası</p>
                        <h3>İlk fırsatını kaydet.</h3>
                        <p>Şirketi, rolü ve takip tarihini eklediğinde kariyer sürecin hafızana bağlı olmaktan çıkar.</p>
                        <a class="button button-primary" href="<?= e(url('/applications/create')) ?>">İlk başvuruyu ekle <span aria-hidden="true">→</span></a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="application-list">
                    <?php foreach ($applications as $application): ?>
                        <?php
                        $followUp = ! empty($application['follow_up_date'])
                            ? DateTimeImmutable::createFromFormat('!Y-m-d', (string) $application['follow_up_date'])
                            : null;
                        $isOverdue = $followUp instanceof DateTimeImmutable && $followUp < $today;
                        $isToday = $followUp instanceof DateTimeImmutable && $followUp == $today;
                        $statusValue = in_array($application['status'], array_keys($statusOptions), true)
                            ? $application['status']
                            : 'saved';
                        ?>
                        <article class="application-card" data-reveal>
                            <div class="company-monogram" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $application['company_name'], 0, 1))) ?></div>
                            <div class="application-main">
                                <div class="application-title-row">
                                    <div>
                                        <p class="company-name"><?= e($application['company_name']) ?></p>
                                        <h3><?= e($application['position']) ?></h3>
                                    </div>
                                    <span class="status-badge status-<?= e($statusValue) ?>"><?= e($statusOptions[$statusValue]) ?></span>
                                </div>
                                <div class="application-meta">
                                    <?php if (! empty($application['location'])): ?><span>⌖ <?= e($application['location']) ?></span><?php endif; ?>
                                    <?php if (! empty($application['work_model'])): ?><span><?= e($workModelLabels[$application['work_model']] ?? $application['work_model']) ?></span><?php endif; ?>
                                    <?php if (! empty($application['employment_type'])): ?><span><?= e($employmentLabels[$application['employment_type']] ?? $application['employment_type']) ?></span><?php endif; ?>
                                    <?php if (! empty($application['application_date'])): ?><span>Başvuru: <?= e($dateFormatter($application['application_date'])) ?></span><?php endif; ?>
                                </div>
                                <?php if (! empty($application['resume_id']) && ! empty($application['resume_title'])): ?>
                                    <a class="application-resume-chip" href="<?= e(url('/resumes/' . $application['resume_id'] . '/view')) ?>" target="_blank" rel="noopener">
                                        <span aria-hidden="true">PDF</span>
                                        Gönderilen CV: <?= e($application['resume_title']) ?>
                                        <i aria-hidden="true">↗</i>
                                    </a>
                                <?php endif; ?>
                                <?php if ((int) ($application['requirement_total'] ?? 0) > 0): ?>
                                    <?php
                                    $requirementTotal = (int) $application['requirement_total'];
                                    $requirementReady = (int) $application['requirement_ready'];
                                    $requirementRate = (int) round($requirementReady / $requirementTotal * 100);
                                    ?>
                                    <div class="application-readiness">
                                        <div>
                                            <span>Hazırlık</span>
                                            <strong><?= e($requirementReady) ?>/<?= e($requirementTotal) ?> hazır</strong>
                                        </div>
                                        <progress max="100" value="<?= e($requirementRate) ?>"><?= e($requirementRate) ?>%</progress>
                                    </div>
                                <?php endif; ?>
                                <?php if (! empty($application['notes'])): ?>
                                    <p class="application-note"><?= e(mb_strimwidth((string) $application['notes'], 0, 160, '…')) ?></p>
                                <?php endif; ?>
                                <div class="application-actions">
                                    <form class="quick-status" action="<?= e(url('/applications/' . $application['id'] . '/status')) ?>" method="post">
                                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                        <label for="status-<?= e($application['id']) ?>">Aşama</label>
                                        <select id="status-<?= e($application['id']) ?>" name="status">
                                            <?php foreach ($statusOptions as $value => $label): ?>
                                                <option value="<?= e($value) ?>"<?= $statusValue === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit">Güncelle</button>
                                    </form>
                                    <?php if (! empty($application['job_url'])): ?>
                                        <a href="<?= e($application['job_url']) ?>" target="_blank" rel="noopener noreferrer">İlanı aç <span aria-hidden="true">↗</span></a>
                                    <?php endif; ?>
                                    <a href="<?= e(url('/applications/' . $application['id'] . '/interview')) ?>">Mülakata hazırlan</a>
                                    <a href="<?= e(url('/applications/' . $application['id'] . '/edit')) ?>">Düzenle</a>
                                    <form action="<?= e(url('/applications/' . $application['id'] . '/delete')) ?>" method="post" data-confirm="Bu başvuruyu kalıcı olarak kaldırmak istiyor musun?">
                                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                        <button class="danger-link" type="submit">Sil</button>
                                    </form>
                                </div>
                            </div>
                            <div class="follow-up-chip<?= $isOverdue ? ' is-overdue' : '' ?><?= $isToday ? ' is-today' : '' ?>">
                                <span><?= $isOverdue ? 'Gecikti' : ($isToday ? 'Bugün' : 'Takip') ?></span>
                                <strong><?= e($dateFormatter($application['follow_up_date'])) ?></strong>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <div class="dashboard-side-column">
            <aside class="focus-panel" aria-labelledby="focus-title" data-reveal>
                <div class="focus-panel-heading">
                    <p class="section-kicker">Yaklaşan takipler</p>
                    <h2 id="focus-title">Radarında</h2>
                </div>
                <?php if ($upcoming === []): ?>
                    <div class="focus-empty">
                        <span aria-hidden="true">○</span>
                        <p>Planlanmış bir takip yok.</p>
                        <small>Başvuruna takip tarihi ekleyerek sonraki hamleni görünür kıl.</small>
                    </div>
                <?php else: ?>
                    <ol class="focus-list">
                        <?php foreach ($upcoming as $item): ?>
                            <?php
                            $followDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $item['follow_up_date']);
                            $difference = $followDate instanceof DateTimeImmutable ? (int) $today->diff($followDate)->format('%r%a') : 0;
                            $relativeLabel = $difference < 0
                                ? abs($difference) . ' gün gecikti'
                                : ($difference === 0 ? 'Bugün' : ($difference === 1 ? 'Yarın' : $difference . ' gün sonra'));
                            ?>
                            <li class="<?= $difference < 0 ? 'is-overdue' : '' ?>">
                                <time datetime="<?= e($item['follow_up_date']) ?>">
                                    <strong><?= e(substr((string) $item['follow_up_date'], 8, 2)) ?></strong>
                                    <span><?= e(substr((string) $item['follow_up_date'], 5, 2)) ?></span>
                                </time>
                                <div>
                                    <p><?= e($item['company_name']) ?></p>
                                    <small><?= e($item['position']) ?></small>
                                    <span><?= e($relativeLabel) ?></span>
                                </div>
                                <a href="<?= e(url('/applications/' . $item['id'] . '/edit')) ?>" aria-label="<?= e($item['company_name'] . ' başvurusunu düzenle') ?>">→</a>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
                <div class="focus-principle">
                    <span>ApplyFlow ilkesi</span>
                    <p>Her aktif başvurunun görünür bir sonraki adımı olmalı.</p>
                </div>
            </aside>

            <aside class="activity-panel" aria-labelledby="activity-title" data-reveal>
                <div class="activity-heading">
                    <div>
                        <p class="section-kicker">Aktivite geçmişi</p>
                        <h2 id="activity-title">Son hareketler</h2>
                    </div>
                    <span aria-hidden="true">↘</span>
                </div>

                <?php if ($activities === []): ?>
                    <div class="activity-empty">
                        <p>Henüz bir hareket yok.</p>
                        <small>Başvurularındaki değişiklikler burada kronolojik olarak görünür.</small>
                    </div>
                <?php else: ?>
                    <ol class="activity-timeline">
                        <?php foreach ($activities as $activity): ?>
                            <?php
                            $eventType = (string) $activity['event_type'];
                            $eventLabel = match ($eventType) {
                                'created' => 'Rotaya eklendi',
                                'updated' => 'Ayrıntılar güncellendi',
                                'status_changed' => 'Aşama değişti',
                                'interview_prepared' => 'Mülakat planı güncellendi',
                                default => 'Başvuru güncellendi',
                            };
                            ?>
                            <li>
                                <span class="activity-marker activity-<?= e($eventType) ?>" aria-hidden="true"></span>
                                <div>
                                    <a href="<?= e(url('/applications/' . $activity['application_id'] . '/edit')) ?>"><?= e($activity['company_name']) ?></a>
                                    <p><?= e($eventLabel) ?></p>
                                    <?php if ($eventType === 'status_changed'): ?>
                                        <small><?= e($statusOptions[$activity['from_status']] ?? '—') ?> <span aria-hidden="true">→</span> <?= e($statusOptions[$activity['to_status']] ?? '—') ?></small>
                                    <?php else: ?>
                                        <small><?= e($activity['position']) ?></small>
                                    <?php endif; ?>
                                    <time datetime="<?= e($activity['created_at']) ?>"><?= e($activityTime((string) $activity['created_at'])) ?></time>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</section>
