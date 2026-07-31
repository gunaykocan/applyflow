# ApplyFlow — Job Application Tracker

![ApplyFlow — iş başvurusu çalışma alanı](docs/applyflow-cover.png)

![PHP 8+](https://img.shields.io/badge/PHP-8.0%2B-315efb?style=flat-square&logo=php&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8.x-0d1b2a?style=flat-square&logo=mysql&logoColor=white)
![Integration checks](https://img.shields.io/badge/integration_checks-25_passing-16856d?style=flat-square)
![License: MIT](https://img.shields.io/badge/license-MIT-ff735d?style=flat-square)

ApplyFlow, iş ve staj başvurularını tek bir karar akışında takip etmek için geliştirilen PHP + MySQL tabanlı bir portföy projesidir. Bağımlılıksız MVC çekirdeği üzerinde güvenli kimlik doğrulama, korumalı CV arşivi, ilan hafızası, klavyeyle kullanılabilen Kanban ve yazdırılabilir mülakat brifingi sunar.

[Mimari kararlar](docs/architecture.md) · [Güvenlik politikası](SECURITY.md) · [3 dakikalık demo rehberi](docs/demo-guide.md)

## Neden ApplyFlow?

| Gerçek problem | ApplyFlow çözümü | Gösterdiği yetkinlik |
|---|---|---|
| İlan yayından kalkınca görüşme bağlamı kayboluyor | İlan hafızası ve yapılandırılmış uyum maddeleri | Veri modelleme ve ürün düşüncesi |
| Hangi şirkete hangi CV'nin gönderildiği unutuluyor | Başvuruya bağlı, sahiplik korumalı CV sürümleri | Güvenli dosya yönetimi |
| Başvuruların bir sonraki adımı görünmüyor | Klavye erişilebilir Kanban ve takip tarihleri | Erişilebilir arayüz ve progressive enhancement |
| Görüşme notları farklı yerlerde kalıyor | Hazırlık yüzdeli, yazdırılabilir mülakat brifingi | Uçtan uca özellik tasarımı |
| Kişisel veriler kullanıcılar arasında karışabilir | Model katmanında sahiplik kontrolü ve entegrasyon testleri | Backend güvenliği ve test yaklaşımı |

## Ürün görünümü

### Başvuru merkezi

![ApplyFlow başvuru merkezi ve kariyer özeti](docs/screenshots/dashboard-overview.png)

### Canlı başvuru rotası

![Başvuruların aşamalara göre dağılımını gösteren süreç rotası](docs/screenshots/application-pipeline.png)

### Başvurular ve yaklaşan takipler

![Başvuru listesi ve Radarında takip alanı](docs/screenshots/applications-and-follow-ups.png)

### Aktivite geçmişi

![Başvuru kartları ve kronolojik aktivite zaman çizelgesi](docs/screenshots/activity-timeline.png)

### Yeni başvuru akışı

![Yeni başvuru formunun fırsat ve çalışma düzeni alanları](docs/screenshots/application-form-details.png)

![Yeni başvuru formunun aşama, tarih ve not alanları](docs/screenshots/application-form-workflow.png)

## Şu anda çalışan parçalar

- PHP 8 uyumlu MVC klasör yapısı
- Front controller ve temiz URL destekli router
- Controller ve layout tabanlı view sistemi
- `.env` üzerinden uygulama ve MySQL yapılandırması
- PDO ile güvenli, lazy database bağlantısı
- Responsive ve erişilebilir tanıtım, dashboard ve form ekranları
- Özel 404 ve 500 sayfaları
- `/health` sistem kontrol rotası
- `users`, `applications`, `resumes` ve aktivite geçmişi veritabanı şeması
- Güvenli kayıt, giriş ve çıkış akışı
- Kullanıcıya özel başvuru ekleme, listeleme, düzenleme ve silme
- Hızlı aşama güncelleme, metin araması ve durum filtreleme
- Gerçek verilerden üretilen başvuru özeti ve süreç rotası
- Geciken ve yaklaşan takip tarihlerini öne çıkaran “Radarında” alanı
- Başvuru oluşturma, düzenleme ve aşama değişikliklerini gösteren aktivite zaman çizelgesi
- Birden fazla PDF CV yükleme, görüntüleme, indirme, varsayılan seçme ve silme
- Başvuruyu gönderilen CV sürümüyle ilişkilendirme ve dashboard'dan doğrudan görüntüleme
- CV arşivinde her sürümün kaç başvuruda kullanıldığını izleme
- İlan metnini kaybetmeden saklayan “İlan Hafızası” alanı
- Hazırım, hazırlanmalıyım ve görüşmede sor durumlu uyum kontrol listesi
- Fare gerektirmeyen aşama düğmeleri ve `Alt + ← / →` kısayollarıyla erişilebilir Kanban görünümü
- Hazırlık yüzdesi, görüşme koordinatları, STAR hikâyesi ve sorulacak soruları birleştiren mülakat brifingi
- Mülakat brifingini görüşme öncesinde yazdırabilme
- Görüşme, teklif, takip planı ve hazırlık oranlarını gösteren dönüşüm analitiği
- Formül enjeksiyonuna karşı korumalı CSV ve yapılandırılmış JSON dışa aktarma
- CV dosyalarında uzantı, MIME, PDF imzası ve boyut doğrulaması
- CV'leri web kökü dışında, kullanıcıya özel erişim denetimiyle saklama
- Transaction destekli veri ve geçmiş güncellemeleri
- Tekrar çalıştırılabilir migration ve demo veri komutları
- MySQL üzerinde çalışan bağımlılıksız entegrasyon testleri
- PHP 8.0 ve 8.4 için GitHub Actions kalite kontrolü
- Session fixation koruması ve HTTP-only/SameSite cookie ayarları
- Tüm POST formlarında CSRF doğrulaması
- Sunucu taraflı form doğrulama ve güvenli şifre hash'leme

## Gereksinimler

- XAMPP (PHP 8.0 veya daha yeni, Apache, MySQL/MariaDB)
- `mod_rewrite` (XAMPP Apache kurulumunda varsayılan olarak bulunur)
- Modern bir web tarayıcısı

## Hızlı kurulum — XAMPP PHP ile

Bu yöntem kaynak kodunu mevcut `projeler` klasöründe tutar ve Apache ayarı gerektirmez.

1. XAMPP Control Panel üzerinden **MySQL** servisini başlat.
2. PowerShell açıp proje klasörüne geç:

   ```powershell
   Set-Location -LiteralPath 'C:\projects\applyflow'
   ```

3. Örnek ortam dosyasını kopyala:

   ```powershell
   Copy-Item -LiteralPath '.env.example' -Destination '.env'
   ```

4. `.env` içindeki `APP_URL` değerini aşağıdaki gibi değiştir:

   ```dotenv
   APP_URL=http://localhost:8000
   ```

5. XAMPP ile gelen PHP sunucusunu başlat:

   ```powershell
   & 'C:\xampp\php\php.exe' -S localhost:8000 -t public public/index.php
   ```

6. Tarayıcıda `http://localhost:8000` adresini aç. Sistem kontrolü için `http://localhost:8000/health` adresini kullanabilirsin.

## Apache ile önerilen XAMPP kurulumu

Kaynak kodunun tamamını web kökü altında bırakmamak için Apache'nin `DocumentRoot` değerini doğrudan `public` klasörüne yönlendir.

1. `C:\xampp\apache\conf\extra\httpd-vhosts.conf` dosyasına ekle:

   ```apache
   <VirtualHost *:80>
       ServerName applyflow.test
       DocumentRoot "C:/projects/applyflow/public"

       <Directory "C:/projects/applyflow/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

2. Yönetici yetkisiyle `C:\Windows\System32\drivers\etc\hosts` dosyasına ekle:

   ```text
   127.0.0.1 applyflow.test
   ```

3. `.env.example` dosyasını `.env` adıyla kopyala. Varsayılan `APP_URL=http://applyflow.test` değeri bu kurulum için hazırdır.
4. XAMPP Control Panel üzerinden Apache ve MySQL servislerini yeniden başlat.
5. `http://applyflow.test` adresini aç.

> Apache başlamazsa 80 portunu başka bir uygulamanın kullanıp kullanmadığını XAMPP günlüklerinden kontrol et.

## Veritabanını hazırlama

1. XAMPP üzerinden MySQL'i başlat.
2. `http://localhost/phpmyadmin` adresini aç.
3. **İçe aktar / Import** bölümünden `database/schema.sql` dosyasını seçip çalıştır.
4. MySQL kullanıcın farklıysa `.env` içindeki `DB_USERNAME` ve `DB_PASSWORD` değerlerini güncelle.

Ana sayfa veritabanı hazır değilken de açılır. Veritabanı bağlantısı, onu kullanan ilk model çağrısında kurulur.

Kayıt ve giriş işlemlerini kullanmadan önce `database/schema.sql` dosyasının içe aktarılmış olması gerekir.

### Mevcut veritabanını güncelleme

Daha önce `schema.sql` dosyasını içe aktardıysan yeni tabloları migration komutuyla ekleyebilirsin:

```powershell
& 'C:\xampp\php\php.exe' 'database\migrate.php'
```

Komut daha önce çalıştırılmış migration'ları güvenle atlar.

### Demo çalışma alanı

Dashboard'u dolu verilerle incelemek için yerel demo hesabını oluştur:

```powershell
& 'C:\xampp\php\php.exe' 'database\seed.php'
```

```text
E-posta: demo@applyflow.test
Şifre:   ApplyFlowDemo!2026
```

Seeder tekrar çalıştırıldığında mevcut demo kayıtlarını çoğaltmaz. Bu hesap yalnızca yerel geliştirme ve ekran görüntüsü hazırlama amacıyla kullanılmalıdır.

## Testler

Veritabanı hazırlandıktan ve migration'lar çalıştırıldıktan sonra entegrasyon kontrollerini başlat:

```powershell
& 'C:\xampp\php\php.exe' 'tests\run.php'
```

Testler kendi transaction'ı içinde çalışır ve oluşturduğu kullanıcıları, başvuruları, CV kayıtlarını ve aktiviteleri veritabanında bırakmaz. GitHub Actions aynı kontrolleri PHP 8.0 ve 8.4 üzerinde otomatik olarak çalıştırır.

## Klasör yapısı

```text
applyflow/
├── app/
│   ├── Controllers/
│   ├── Core/
│   ├── Models/
│   └── Views/
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   ├── migrate.php
│   ├── seed.php
│   └── schema.sql
├── public/
│   ├── assets/
│   ├── .htaccess
│   └── index.php
├── routes/
├── docs/
├── storage/
├── tests/
├── .github/workflows/
├── .env.example
└── README.md
```

## Yeni rota ekleme

`routes/web.php` içinde bir rota tanımla:

```php
$router->get('/applications/{id}', [ApplicationController::class, 'show']);
```

Controller metodu, `{id}` değerini parametre olarak alır. Form işlemleri için `$router->post(...)` kullanılabilir.

## Kullanıcı rotaları

```text
GET  /register                    Kayıt formu
POST /register                    Hesap oluşturma
GET  /login                       Giriş formu
POST /login                       Oturum açma
POST /logout                      Oturum kapatma
GET  /dashboard                   Kullanıcıya özel başvuru merkezi
GET  /kanban                     Klavyeyle kullanılabilen aşama panosu
GET  /applications/create         Yeni başvuru formu
POST /applications                Başvuru oluşturma
GET  /applications/{id}/edit      Başvuru düzenleme formu
POST /applications/{id}/update    Başvuru güncelleme
POST /applications/{id}/status    Hızlı aşama güncelleme
GET  /applications/{id}/interview Mülakat hazırlık çalışma alanı
POST /applications/{id}/interview Mülakat brifingini kaydetme
POST /applications/{id}/delete    Başvuru silme
GET  /resumes                     Kullanıcıya özel CV arşivi
POST /resumes                     PDF CV yükleme
GET  /resumes/{id}/view           CV'yi tarayıcıda görüntüleme
GET  /resumes/{id}/download       CV'yi indirme
POST /resumes/{id}/primary        Varsayılan CV seçme
POST /resumes/{id}/delete         CV silme
GET  /exports/applications.csv    Başvuru verilerini güvenli CSV olarak indirme
GET  /exports/applications.json   Başvuru ve uyum verilerini JSON olarak indirme
```

## Güvenlik notları

- `.env` Git'e eklenmez; yalnızca `.env.example` paylaşılır.
- PDO gerçek prepared statement kullanacak şekilde yapılandırılmıştır.
- View içinde kullanıcı kaynaklı tüm çıktılar `e()` ile escape edilmelidir.
- Apache'nin belge kökü her zaman `public` klasörü olmalıdır.
- Şifreler `password_hash()` ile saklanır ve `password_verify()` ile doğrulanır.
- Kimlik doğrulama başarılı olduğunda session kimliği yenilenir.
- Başvuru sorguları hem kayıt hem kullanıcı kimliğiyle sınırlandırılarak yatay yetki aşımı engellenir.
- İlan bağlantıları yalnızca geçerli `http` ve `https` adresleri olarak kabul edilir.
- CV dosyaları `public` dışında tutulur; dosya içeriği, uzantısı ve MIME türü sunucuda doğrulanır.
- CV görüntüleme ve indirme rotaları hem dosya hem kullanıcı kimliğiyle sınırlandırılır.
- Bir başvuruya yalnızca aynı kullanıcıya ait CV bağlanabilir; CV silindiğinde başvuru korunur ve yalnızca dosya bağlantısı kaldırılır.
- Uyum maddeleri yalnızca başvuru sahibi tarafından değiştirilebilir ve başvuruyla aynı transaction içinde güncellenir.
- Mülakat brifingi model katmanında tekrar sahiplik kontrolünden geçer; başka bir kullanıcıya ait başvuruya eklenemez.
- Kanban aşama değişiklikleri CSRF korumalı POST formlarıyla yapılır ve dönüş adresi güvenli izin listesiyle sınırlandırılır.
- CSV hücrelerinde formül olarak çalışabilecek kullanıcı girdileri dışa aktarım sırasında etkisizleştirilir.

## Portföy odağı

Bu proje yalnızca bir CRUD örneği değil; ürün düşüncesi, güvenli sunucu tarafı geliştirme ve bilinçli arayüz tasarımını aynı akışta göstermek üzere geliştirilmektedir. Dashboard, kullanıcının geçmiş kayıtlarını sergilemekten çok “şimdi ne yapmalıyım?” sorusuna yanıt verecek şekilde tasarlanmıştır.

## Sıradaki geliştirme adımları

1. Giriş ve dosya yükleme uçlarında kalıcı hız sınırlaması
2. E-posta doğrulama ve şifre sıfırlama akışı
3. Kullanıcı onayıyla isteğe bağlı yapay zekâ destekli CV değerlendirmesi
4. HTTP seviyesinde test kapsamı ve statik analiz
5. Kanban, CV ve mülakat ekran görüntüleriyle kısa ürün demosu
6. Portföy için canlı yayın ortamı

## Lisans

Bu proje [MIT Lisansı](LICENSE) ile sunulmaktadır.
