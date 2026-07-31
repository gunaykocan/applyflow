# ApplyFlow — 3 Dakikalık Demo Rehberi

Bu rehber, ApplyFlow'u bir işe alım uzmanına veya teknik görüşmeciye kısa ve anlaşılır biçimde anlatmak için hazırlandı. Amaç bütün alanları tek tek göstermek değil; ürün problemini, en güçlü teknik kararları ve çalışan sonucu görünür kılmaktır.

## Demo öncesi

1. MySQL ve PHP geliştirme sunucusunu başlat.
2. Demo verisini hazırla:

   ```powershell
   & 'C:\xampp\php\php.exe' 'database\seed.php'
   ```

3. Şu hesapla giriş yap:

   ```text
   E-posta: demo@applyflow.test
   Şifre:   ApplyFlowDemo!2026
   ```

4. Tarayıcı yakınlaştırmasını `%100` yap ve kişisel CV dosyası görünmediğini kontrol et.

## 00:00–00:35 — Problemi anlat

Dashboard'u aç ve şu cümleyle başla:

> ApplyFlow'u, başvuruların yalnızca listesini tutmak yerine “şimdi hangi adımı atmalıyım?” sorusuna cevap veren bir çalışma alanı olarak geliştirdim.

Toplam kayıt, aktif süreç, görüşme ve geciken takip alanlarını göster. Ardından dönüşüm oranlarının doğrudan kullanıcının verisinden hesaplandığını belirt.

## 00:35–01:10 — İlan hafızası ve CV ilişkisi

Bir başvuruyu düzenle:

- İlan metninin yayından kalksa bile saklandığını göster.
- Uyum maddelerindeki `Hazırım`, `Hazırlanmalıyım` ve `Görüşmede sor` durumlarını anlat.
- Başvuruya gönderilen CV sürümünün bağlandığını göster.

Teknik vurgu:

> CV dosyalarını public klasörü dışında sakladım. Uzantı, MIME ve PDF imzası doğrulanıyor; dosyaya yalnızca sahibi erişebiliyor.

## 01:10–01:50 — Kanban ve erişilebilirlik

Kanban görünümünü aç. Bir karta `Tab` ile odaklan ve `Alt + →` kullanarak sonraki aşamaya taşı.

Şunu açıkla:

> Kanban'ı yalnızca sürükle-bırak davranışına bağlamadım. Her hareket standart HTML formuyla yapılabiliyor; JavaScript yalnızca klavye kısayolu ekliyor. Bu nedenle JavaScript çalışmasa bile temel işlem korunuyor.

Bu yaklaşımın adı **progressive enhancement**: önce çalışan ve erişilebilir temel davranış kurulur, ardından JavaScript kolaylık ekler.

## 01:50–02:30 — Mülakat brifingi

Görüşme aşamasındaki bir karttan `Mülakata hazırlan` bağlantısını aç:

- İlan bağlamı ve uyum maddelerinin sol tarafta kaldığını göster.
- Görüşme tarihi, STAR hikâyesi, teknik odak ve sorulacak soruları göster.
- Hazırlık yüzdesinin altı anlamlı alanın doluluk durumundan üretildiğini anlat.
- `Brifingi yazdır` düğmesinin görüşme öncesi tek dosyalık hazırlık sağladığını göster.

## 02:30–03:00 — Güvenlik ve kaliteyle bitir

Şu özeti kullan:

> Projede framework kullanmadan router, controller, model, view, session ve CSRF akışlarını kurdum. Kullanıcı izolasyonunu yalnızca controller'da bırakmadım; CV, uyum maddesi ve mülakat brifingi modellerinde tekrar doğruladım. Bu davranışları MySQL üzerinde çalışan 25 entegrasyon kontrolüyle test ettim.

GitHub Actions dosyasının PHP 8.0 ve 8.4 üzerinde sözdizimi, migration, demo verisi ve entegrasyon kontrollerini çalıştırdığını göster.

## Görüşmede gelebilecek sorular

### Neden framework kullanmadın?

Bu proje temel web mekaniklerini bildiğimi göstermek için bağımlılıksız tasarlandı. Gerçek üretim projesinde ekip, süre ve ölçeğe göre Laravel veya Symfony tercih edebilirim; burada router, session, CSRF ve veri erişim sorumluluklarını görünür kılmak istedim.

### Kullanıcı izolasyonu nasıl sağlanıyor?

Kayıtlar yalnızca `id` ile değil, `id + user_id` ile sorgulanıyor. İlişkili CV, uyum maddesi veya mülakat verisi kaydedilmeden önce başvurunun oturum açmış kullanıcıya ait olduğu model katmanında yeniden kontrol ediliyor.

### Kanban neden sürükle-bırak değil?

Sürükle-bırak tek başına klavye ve yardımcı teknoloji kullanıcıları için yeterli değildir. ApplyFlow standart form düğmelerini temel kabul ediyor; klavye kısayolu bu temelin üzerine ekleniyor.

### Projede bir sonraki teknik adım ne olurdu?

Kalıcı rate limiting, e-posta doğrulama, HTTP seviyesinde uçtan uca testler ve kullanıcının açık onayıyla isteğe bağlı CV değerlendirmesi eklenebilir.

## GitHub için çekilecek ekranlar

Ekran görüntülerinde gerçek kişisel CV veya iletişim bilgisi kullanma.

1. Dashboard genel görünümü ve dönüşüm defteri
2. Kanban panosu ve klavye komut şeridi
3. Mülakat brifingi üst bölümü ve hazırlık yüzdesi
4. Mülakat formunun STAR ve sorular bölümü
5. CV arşivi ve başvuruda kullanılan CV etiketi

Görselleri `docs/screenshots/` klasörüne açıklayıcı, küçük harfli dosya adlarıyla ekle.
