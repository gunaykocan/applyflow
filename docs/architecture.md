# ApplyFlow Architecture

ApplyFlow, harici framework kullanmadan PHP 8 ve MySQL üzerinde çalışan sunucu taraflı bir MVC uygulamasıdır. Amaç yalnızca CRUD göstermek değil; kimlik doğrulama, kullanıcı izolasyonu, güvenli dosya yönetimi ve karar destekli kariyer akışını tek ürün içinde sergilemektir.

## Sistem görünümü

```mermaid
flowchart LR
    Browser["Tarayıcı"] --> Front["public/index.php\nFront controller"]
    Front --> Router["Router"]
    Router --> Controllers["Controller katmanı"]
    Controllers --> Models["Model katmanı"]
    Models --> MySQL[("MySQL")]
    Controllers --> Views["PHP view + layout"]
    Views --> Browser
    Controllers --> PrivateFiles["storage/resumes\nKorumalı PDF alanı"]
    PrivateFiles --> Controllers
```

## İstek yaşam döngüsü

1. Apache veya PHP geliştirme sunucusu isteği `public/index.php` dosyasına gönderir.
2. Bootstrap ortam değişkenlerini, autoloader'ı, session'ı ve yardımcı fonksiyonları hazırlar.
3. Router HTTP metodu ve URL kalıbına göre controller metodunu seçer.
4. Controller kimlik, CSRF ve iş kuralı kontrollerini uygular.
5. Model PDO prepared statement ile kullanıcıya özel sorguyu çalıştırır.
6. View katmanı çıktıyı escape ederek ortak layout içinde sunar.

## Veri modeli

```mermaid
erDiagram
    USERS ||--o{ APPLICATIONS : owns
    USERS ||--o{ RESUMES : owns
    USERS ||--o{ APPLICATION_REQUIREMENTS : owns
    USERS ||--o{ INTERVIEW_PREPARATIONS : owns
    APPLICATIONS ||--o{ APPLICATION_ACTIVITIES : records
    APPLICATIONS ||--o{ APPLICATION_REQUIREMENTS : contains
    APPLICATIONS ||--o| INTERVIEW_PREPARATIONS : prepares
    RESUMES o|--o{ APPLICATIONS : used_for

    USERS {
        bigint id PK
        string email UK
        string password_hash
    }
    APPLICATIONS {
        bigint id PK
        bigint user_id FK
        bigint resume_id FK
        text job_description
        string status
        date follow_up_date
    }
    RESUMES {
        bigint id PK
        bigint user_id FK
        string stored_name UK
        boolean is_primary
    }
    APPLICATION_REQUIREMENTS {
        bigint id PK
        bigint application_id FK
        bigint user_id FK
        string content
        string status
        int sort_order
    }
    INTERVIEW_PREPARATIONS {
        bigint id PK
        bigint application_id FK
        bigint user_id FK
        string interview_type
        datetime scheduled_at
        text role_pitch
        text star_story
        int confidence
    }
    APPLICATION_ACTIVITIES {
        bigint id PK
        bigint application_id FK
        string event_type
        string from_status
        string to_status
    }
```

## Temel tasarım kararları

### Bağımlılıksız MVC

Framework davranışlarını görünür kılmak amacıyla router, view katmanı, environment loader, session ve CSRF mekanizması proje içinde uygulanır. Üretim ölçeğinde framework tercih edilebilecek olsa da bu yaklaşım portföyde temel web mekaniklerinin anlaşıldığını gösterir.

### Kullanıcı izolasyonu

Kaynak sorguları yalnızca kayıt kimliğiyle değil, `user_id` ile birlikte sınırlandırılır. Controller doğrulamasına ek olarak CV ilişkilendirme ve uyum maddesi senkronizasyonu model katmanında tekrar doğrulanır.

### Korumalı CV depolama

CV dosyaları `public` dışında saklanır. Tarayıcı dosyaya doğrudan ulaşmaz; yetkili controller dosya sahipliğini doğruladıktan sonra içeriği kontrollü cevapla gönderir.

### İşlemsel güncellemeler

Başvuru, aktivite geçmişi ve uyum kontrol listesi aynı transaction içinde güncellenir. Parçalardan biri başarısız olduğunda değişikliklerin tamamı geri alınır.

### İlan hafızası

İlan metni ve yapılandırılmış beklentiler ayrı tutulur. Serbest metin bağlamı korurken uyum maddeleri analitik üretir ve gelecekteki isteğe bağlı AI değerlendirmesi için temiz giriş sağlar.

### Erişilebilir aşama yönetimi

Kanban yalnızca sürükle-bırak davranışına bağlı değildir. Her kart standart HTML form düğmeleri ve aşama seçicisiyle taşınabilir; JavaScript yalnızca `Alt + ← / →` kısayollarını ekleyen bir kolaylık katmanıdır. JavaScript çalışmadığında temel akış korunur.

### Mülakat brifingi

Mülakat hazırlığı başvuruyla bire bir ilişkili ayrı bir kayıttır. İlan bağlamı ve uyum maddeleri değiştirilmeden çalışma alanında okunur; görüşme notları bağımsız saklanır. Hazırlık yüzdesi altı anlamlı alanın doluluk durumundan hesaplanır ve kullanıcıya bir sonraki eksik adımı gösterir.

## Kalite kapıları

- PHP sözdizimi kontrolü
- MySQL üzerinde transaction kullanan entegrasyon testleri
- GitHub Actions üzerinde PHP 8.0 ve 8.4 matrisi
- Tekrarlanabilir SQL migration'ları
- `git diff --check` ile whitespace doğrulaması

Güvenlik ayrıntıları için [SECURITY.md](../SECURITY.md) dosyasına bakın.
