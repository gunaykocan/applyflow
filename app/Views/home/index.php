<section class="hero" aria-labelledby="hero-title">
    <?php $currentUser = auth_user(); ?>
    <div class="hero-copy" data-reveal>
        <p class="eyebrow"><span>İş başvurusu takip sistemi</span><span>Yeni çalışma alanı</span></p>
        <h1 id="hero-title">Kariyer sürecini<br><em>tesadüfe bırakma.</em></h1>
        <p class="hero-lead">Başvurularını, görüşmelerini ve sonraki adımlarını tek bir sakin akışta tut. Ne yaptığını değil, şimdi ne yapman gerektiğini gör.</p>
        <div class="hero-actions">
            <a class="button button-primary" href="<?= e($currentUser === null ? url('/register') : '#pipeline') ?>"><?= $currentUser === null ? 'Ücretsiz hesabını oluştur' : 'Başvuru akışını gör' ?> <span aria-hidden="true">→</span></a>
            <a class="text-link" href="#next-steps">Kurulumdan sonra neler var?</a>
        </div>
    </div>

    <aside class="today-card" aria-label="Bugünün özeti" data-reveal>
        <div class="today-card-head">
            <p>Bugün</p>
            <time datetime="<?= e(date('Y-m-d')) ?>"><?= e(date('d.m.Y')) ?></time>
        </div>
        <div class="focus-ring" aria-hidden="true">
            <span>0</span>
            <small>bekleyen adım</small>
        </div>
        <p class="today-message"><?= $currentUser === null ? 'İlk başvurunu eklediğinde takip tarihleri ve görüşmeler burada görünecek.' : 'Hoş geldin ' . e($currentUser['name']) . '. Başvuru yönetimi için çalışma alanın hazır.' ?></p>
        <div class="status-line"><span></span> Çalışma alanın hazır</div>
    </aside>
</section>

<section class="pipeline-section" id="pipeline" aria-labelledby="pipeline-title">
    <div class="section-heading" data-reveal>
        <div>
            <p class="section-kicker">Başvuru rotası</p>
            <h2 id="pipeline-title">Her fırsatın nerede olduğunu bil.</h2>
        </div>
        <p>Kaydettiğin her fırsat bu rota üzerinde yerini alır. Bir sonraki adımı ve sürecin genel dağılımını tek bakışta görürsün.</p>
    </div>

    <div class="pipeline" data-reveal>
        <div class="pipeline-track" aria-hidden="true"></div>
        <?php foreach ($stages as $index => $stage): ?>
            <article class="pipeline-stage<?= $index === 0 ? ' is-current' : '' ?>">
                <div class="stage-marker"><?= e($stage['short']) ?></div>
                <p><?= e($stage['label']) ?></p>
                <strong>0</strong>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="empty-board" data-reveal>
        <div class="empty-board-icon" aria-hidden="true">
            <span></span><span></span><span></span>
        </div>
        <div>
            <p class="empty-label">Başlangıç noktası</p>
            <h3>İlk fırsatın için yer hazır.</h3>
            <p>Hesabını oluştur; şirket, pozisyon, ilan bağlantısı ve takip tarihini ekleyerek ilk kariyer rotanı başlat.</p>
        </div>
        <span class="board-note">MVP / 01</span>
    </div>
</section>

<section class="next-steps" id="next-steps" aria-labelledby="steps-title">
    <div class="section-heading compact" data-reveal>
        <div>
            <p class="section-kicker">Yol haritası</p>
            <h2 id="steps-title">Dağınıklıktan net bir ritme.</h2>
        </div>
    </div>

    <div class="step-grid">
        <article data-reveal>
            <span class="step-index">01</span>
            <h3>Hesabını oluştur</h3>
            <p>Güvenli kayıt, giriş ve yalnızca kendi verilerine erişim.</p>
        </article>
        <article data-reveal>
            <span class="step-index">02</span>
            <h3>Fırsatları kaydet</h3>
            <p>Şirket, pozisyon, durum ve önemli tarihleri tek yerde tut.</p>
        </article>
        <article data-reveal>
            <span class="step-index">03</span>
            <h3>Akışı iyileştir</h3>
            <p>Takip tarihleri ve canlı dashboard ile sıradaki hamleni görünür kıl.</p>
        </article>
    </div>
</section>
