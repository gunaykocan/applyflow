<?php
declare(strict_types=1);

$today = new DateTimeImmutable('today');
$activeStatuses = ['saved', 'applied', 'hr_interview', 'technical_interview', 'offer'];
$activeCount = 0;

foreach ($activeStatuses as $activeStatus) {
    $activeCount += count($columns[$activeStatus] ?? []);
}

$dateLabel = static function (?string $date) use ($today): string {
    if ($date === null || $date === '') {
        return 'Takip planlanmadı';
    }

    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    if (! $parsed instanceof DateTimeImmutable) {
        return $date;
    }

    $difference = (int) $today->diff($parsed)->format('%r%a');

    return match (true) {
        $difference < 0 => abs($difference) . ' gün gecikti',
        $difference === 0 => 'Bugün takip et',
        $difference === 1 => 'Yarın takip et',
        default => $parsed->format('d.m.Y') . ' takip',
    };
};
?>
<section class="kanban-shell" aria-labelledby="kanban-title">
    <header class="kanban-intro" data-reveal>
        <div>
            <p class="eyebrow"><span>Akış görünümü</span><span><?= e($activeCount) ?> aktif süreç</span></p>
            <h1 id="kanban-title">Başvurularını<br><em>karar yolunda taşı.</em></h1>
            <p id="kanban-keyboard-help">Bir karta odaklanıp <kbd>Alt</kbd> + <kbd>←</kbd> veya <kbd>→</kbd> tuşlarıyla aşamasını değiştirebilirsin. Her işlem gerçek düğmelerle de kullanılabilir.</p>
        </div>
        <div class="kanban-intro-actions">
            <a class="text-link" href="<?= e(url('/dashboard')) ?>">Liste görünümü</a>
            <a class="button button-primary" href="<?= e(url('/applications/create')) ?>">Yeni başvuru <span aria-hidden="true">＋</span></a>
        </div>
    </header>

    <div class="kanban-keyboard-strip" aria-label="Klavye kullanımı" data-reveal>
        <span><kbd>Tab</kbd> kartlar ve işlemler arasında ilerler</span>
        <span><kbd>Alt</kbd> + <kbd>←</kbd> önceki aşama</span>
        <span><kbd>Alt</kbd> + <kbd>→</kbd> sonraki aşama</span>
        <strong><?= e($totalApplications) ?> toplam kayıt</strong>
    </div>

    <p class="visually-hidden" aria-live="polite" data-kanban-announcer></p>

    <div class="kanban-viewport" tabindex="0" aria-label="Başvuru Kanban panosu. Yatay kaydırılabilir.">
        <div class="kanban-board">
            <?php foreach ($statusOrder as $stageIndex => $status): ?>
                <?php
                $stageApplications = $columns[$status] ?? [];
                $isArchive = in_array($status, ['rejected', 'withdrawn'], true);
                ?>
                <section class="kanban-column<?= $isArchive ? ' is-archive' : '' ?>" aria-labelledby="kanban-column-<?= e($status) ?>">
                    <header class="kanban-column-heading">
                        <span><?= e(str_pad((string) ($stageIndex + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                        <div>
                            <h2 id="kanban-column-<?= e($status) ?>"><?= e($statusOptions[$status]) ?></h2>
                            <p><?= e(count($stageApplications)) ?> başvuru</p>
                        </div>
                    </header>

                    <div class="kanban-stack">
                        <?php if ($stageApplications === []): ?>
                            <div class="kanban-empty">
                                <span aria-hidden="true">○</span>
                                <p>Bu aşamada başvuru yok.</p>
                            </div>
                        <?php endif; ?>

                        <?php foreach ($stageApplications as $application): ?>
                            <?php
                            $applicationId = (int) $application['id'];
                            $currentIndex = array_search($status, $statusOrder, true);
                            $previousStatus = is_int($currentIndex) && $currentIndex > 0 ? $statusOrder[$currentIndex - 1] : null;
                            $nextStatus = is_int($currentIndex) && $currentIndex < count($statusOrder) - 1 ? $statusOrder[$currentIndex + 1] : null;
                            $prepProgress = $preparationProgress[$applicationId] ?? ['completed' => 0, 'total' => 6, 'percentage' => 0];
                            $requirementTotal = (int) ($application['requirement_total'] ?? 0);
                            $requirementReady = (int) ($application['requirement_ready'] ?? 0);
                            ?>
                            <article class="kanban-card" tabindex="0" data-kanban-card aria-describedby="kanban-keyboard-help" aria-keyshortcuts="Alt+ArrowLeft Alt+ArrowRight">
                                <div class="kanban-card-route">
                                    <span><?= e(mb_strtoupper(mb_substr((string) $application['company_name'], 0, 1))) ?></span>
                                    <small><?= e($dateLabel($application['follow_up_date'])) ?></small>
                                </div>
                                <p class="kanban-company"><?= e($application['company_name']) ?></p>
                                <h3><?= e($application['position']) ?></h3>

                                <?php if (! empty($application['location'])): ?>
                                    <p class="kanban-location">⌖ <?= e($application['location']) ?></p>
                                <?php endif; ?>

                                <div class="kanban-prep-grid">
                                    <div>
                                        <span>İlan uyumu</span>
                                        <strong><?= e($requirementReady) ?>/<?= e($requirementTotal) ?></strong>
                                    </div>
                                    <div>
                                        <span>Mülakat brifingi</span>
                                        <strong>%<?= e($prepProgress['percentage']) ?></strong>
                                    </div>
                                </div>

                                <div class="kanban-card-links">
                                    <a href="<?= e(url('/applications/' . $applicationId . '/interview')) ?>">Mülakata hazırlan</a>
                                    <a href="<?= e(url('/applications/' . $applicationId . '/edit')) ?>">Düzenle</a>
                                </div>

                                <div class="kanban-movers" aria-label="<?= e($application['company_name'] . ' aşama işlemleri') ?>">
                                    <?php if ($previousStatus !== null): ?>
                                        <form action="<?= e(url('/applications/' . $applicationId . '/status')) ?>" method="post" data-kanban-move="previous">
                                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="_redirect" value="/kanban">
                                            <input type="hidden" name="status" value="<?= e($previousStatus) ?>">
                                            <button type="submit" aria-label="<?= e($statusOptions[$previousStatus] . ' aşamasına taşı') ?>">←</button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" disabled aria-label="Önceki aşama yok">←</button>
                                    <?php endif; ?>

                                    <form class="kanban-jump" action="<?= e(url('/applications/' . $applicationId . '/status')) ?>" method="post">
                                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="_redirect" value="/kanban">
                                        <label class="visually-hidden" for="kanban-status-<?= e($applicationId) ?>"><?= e($application['company_name']) ?> aşaması</label>
                                        <select id="kanban-status-<?= e($applicationId) ?>" name="status">
                                            <?php foreach ($statusOptions as $value => $label): ?>
                                                <option value="<?= e($value) ?>"<?= $value === $status ? ' selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit">Taşı</button>
                                    </form>

                                    <?php if ($nextStatus !== null): ?>
                                        <form action="<?= e(url('/applications/' . $applicationId . '/status')) ?>" method="post" data-kanban-move="next">
                                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="_redirect" value="/kanban">
                                            <input type="hidden" name="status" value="<?= e($nextStatus) ?>">
                                            <button type="submit" aria-label="<?= e($statusOptions[$nextStatus] . ' aşamasına taşı') ?>">→</button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" disabled aria-label="Sonraki aşama yok">→</button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
</section>
