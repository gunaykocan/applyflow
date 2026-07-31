# ApplyFlow Security Policy

ApplyFlow kişisel başvuru ve CV verisi işlediği için güvenlik kararlarını ürün davranışının bir parçası olarak ele alır.

## Güvenlik açığı bildirimi

Bu depo GitHub'a taşındıktan sonra güvenlik açıkları herkese açık issue yerine GitHub'ın **Private vulnerability reporting** özelliği üzerinden bildirilmelidir. Bildirimde etkilenen rota, yeniden üretme adımları ve mümkünse önerilen çözüm bulunmalıdır.

## Uygulanan kontroller

- Şifreler `password_hash()` ile saklanır ve `password_verify()` ile doğrulanır.
- Başarılı giriş ve çıkışlarda session kimliği yenilenir.
- Session cookie'leri HTTP-only ve SameSite=Lax olarak ayarlanır.
- Tüm veri değiştiren formlar CSRF token ile korunur.
- PDO gerçek prepared statement kullanacak şekilde yapılandırılır.
- Başvuru, aktivite, CV, uyum maddesi ve mülakat brifingi sorguları kullanıcı kimliğiyle sınırlandırılır.
- Başka bir kullanıcıya ait CV bir başvuruya bağlanamaz.
- Mülakat brifingi kaydedilmeden önce başvurunun kullanıcıya ait olduğu model katmanında yeniden doğrulanır.
- Kanban işlemlerinin dönüş adresi yalnızca uygulama içindeki izin verilen rotalardan seçilir.
- CSV dışa aktarımında formül enjeksiyonu oluşturabilecek hücreler etkisizleştirilir.
- HTTP cevaplarında `X-Content-Type-Options`, `X-Frame-Options` ve güvenli referrer politikası bulunur.

## CV dosyaları

- Yalnızca PDF uzantısı kabul edilir.
- MIME türü ve `%PDF-` dosya imzası sunucuda doğrulanır.
- Varsayılan üst sınır 5 MB'dır.
- Dosyalar rastgele adla ve web kökünün dışındaki `storage/resumes` alanında saklanır.
- Görüntüleme ve indirme yalnızca oturum açmış dosya sahibine açıktır.
- Orijinal dosya adı doğrudan disk yolu olarak kullanılmaz.

## Yayın öncesi kontrol listesi

- `APP_ENV=production` ve `APP_DEBUG=false` kullanılmalı.
- HTTPS zorunlu olmalı ve güvenli cookie davranışı doğrulanmalı.
- Veritabanı kullanıcısına yalnızca gerekli yetkiler verilmeli.
- `storage` klasörleri web sunucusu üzerinden doğrudan yayınlanmamalı.
- Demo hesabı canlı ortamda kaldırılmalı.
- Düzenli veritabanı ve CV depolama yedeği planlanmalı.
- Hassas değerler yalnızca `.env` veya bir secret manager içinde tutulmalı.

## Bilinen sınırlar

- Giriş ve yükleme uçlarında kalıcı hız sınırlaması henüz bulunmuyor.
- E-posta doğrulama ve şifre sıfırlama akışı henüz eklenmedi.
- PDF dosyaları antivirüs/CDR servisinden geçirilmez.
- Yerel geliştirme kurulumu dosya tabanlı session kullanır; çok sunuculu yayın için ortak session deposu gerekir.

Bu sınırlar ürün yol haritasında güvenlik sertleştirme paketi altında ele alınacaktır.
