# Kuponcu

> **Geliştirme aşamasında.** Bu proje aktif olarak geliştiriliyor. API'ler, veritabanı şeması ve model davranışı önceden haber verilmeden değişebilir. Üretim ortamında kullanmadan önce kurulumu ve güvenlik ayarlarını gözden geçirin.

Kuponcu, futbol maçları için olasılık tabanlı analiz sunan bir Laravel uygulamasıdır. Tahminler garanti değildir; amaç olasılıkları, gerekçeleri ve geçmiş kayıtları şeffaf biçimde göstermektir.

## Özellikler

- **Tahminler:** Yaklaşan maçlar için Poisson tabanlı model olasılıkları (1X2, çifte şans, alt/üst, KG Var vb.).
- **Canlı skorlar ve analiz:** Canlı maç takibi ve kupon kodu analizcisi.
- **Yapay zekâ kuponları:** AI motoru (FastAPI), geçmiş sonuçlara göre kalibre edilmiş pazarlardan kupon üretir. Kalibrasyon için pazar başına yeterli sayıda sonuçlanmış tahmin gerekir.
- **Manuel kuponlar:** Kullanıcıların kendi kuponlarını paylaşabildiği ekran.
- **Kupon değerlendirme (yönetici):** Bekleyen kuponlar yönetici panelinde "Coupon review" menüsünden ve ana panel uyarısından görülür.
- **Türkçe / İngilizce dil desteği:** Üst menüdeki `TR / EN` bağlantısıyla değiştirilir. Varsayılan dil Türkçedir.
- **Blog ve yorumlar:** Yönetici ve üyeler Markdown editörüyle yazı yazabilir; yazılara yorum yapılabilir ve beğeni/beğenmeme verilebilir.
- **Değerlendirmeler:** Kullanıcılar siteyi yıldız puanı ve yorumla değerlendirebilir.
- **Elo sıralaması:** Yönetici tarafından değerlendirilen kuponlara göre Elo puanı (başlangıç 1500) ve en başarılı kullanıcılar listelenir.
- **Günün AI kuponu:** Bugün onaylanan AI kuponları arasından en yüksek olasılıklı olan ana sayfada gösterilir.
- **İlk 11 tahmini:** Maç başlamadan önce kullanıcılar maçın ilk 11'ini seçer. Maç başladığında gerçek kadrolar alınır: doğru her ilk 11 oyuncusu için +4 puan, tam 11/11 için +20 puan verilir. Puanlar Elo sıralamasına eklenir. Tahminlere yorum yapılabilir.
- **Üye kuponları ve ağırlıklı ortalama:** Ana sayfadaki tahmin masasında seçili maç için onaylanmış üye kuponları toplanır. Her seçeneğin yüzdesi, kuponu veren üyenin Elo puanıyla ağırlıklandırılarak hesaplanır.
- **Blog değerlendirmeleri:** Ana sayfanın üst kısmında üye değerlendirmeleri ve blog yazıları gösterilir. Blog yazılarında 👍 / 👎 tepkileri ve yorumlar bulunur.
- **Planlar:** Free ve Pro (haftalık, aylık, yıllık) planları.

> **Demo veri:** Blog, yorum, tepki, Elo, AI kuponu, üye kuponları ve ilk 11 tahminleri için örnek veri `php artisan db:seed --class=CommunityDemoSeeder` ile eklenir. Komut tekrar çalıştırılabilir; mevcut kayıtları çoğaltmaz.

## Ekran görüntüleri

| Tahminler | Kuponlar |
|---|---|
| ![Tahminler](docs/screenshots/02-tahminler.png) | ![Kuponlar](docs/screenshots/03-kuponlar.png) |

| Planlar | Ana sayfa |
|---|---|
| ![Planlar](docs/screenshots/05-fiyatlandirma.png) | ![Ana sayfa](docs/screenshots/01-ana-sayfa.png) |

## Gereksinimler

- Windows + XAMPP (PHP 8.3 veya üzeri, Apache, MySQL)
- Composer
- Python 3.11+ (AI motoru için)
- Git

## Kurulum

### 1. Projeyi indirin

```powershell
cd C:\xampp
git clone https://github.com/ogulcanunverenpt-star/Kuponcu.git
cd Kuponcu
```

### 2. Laravel bağımlılıklarını kurun

```powershell
composer install
copy .env.example .env
C:\xampp\php\php.exe artisan key:generate
```

### 3. Veritabanını ayarlayın

phpMyAdmin üzerinden `kuponcu` adında bir veritabanı oluşturun ve `.env` dosyasında şu alanları düzenleyin:

```env
APP_NAME="Kuponcu"
APP_LOCALE=tr
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kuponcu
DB_USERNAME=root
DB_PASSWORD=
```

Ardından tabloları ve başlangıç verilerini oluşturun:

```powershell
C:\xampp\php\php.exe artisan migrate --seed
```

### 4. Uygulamayı çalıştırın

Proje kökündeki `.htaccess` sayesinde XAMPP üzerinden `http://localhost` adresi açılabilir. Alternatif olarak:

```powershell
C:\xampp\php\php.exe artisan serve
```

Ardından tarayıcıdan `http://127.0.0.1:8000` adresini açın.

### 5. AI motorunu başlatın (isteğe bağlı)

Yapay zekâ kuponları ve model tahminleri için AI motorunun çalışması gerekir. İlk seferde sanal ortamı oluşturun:

```powershell
cd ai-engine
python -m venv .venv
.venv\Scripts\pip install -r requirements.txt
cd ..
```

Sonrasında proje kökündeki `start-ai-engine.bat` dosyasını çift tıklayarak çalıştırın. Betik motoru `http://127.0.0.1:8100` adresinde başlatır ve `/health` uç noktasını kontrol eder.

## Testler

```powershell
C:\xampp\php\php.exe vendor\bin\phpunit
```

Bilinen durum: FCM (bildirim) testleri, yerel OpenSSL yapılandırmasına bağlı olarak başarısız olabilir (`openssl_pkey_new` hatası).

## Bilinen sınırlamalar

- Yapay zekâ kuponları, pazar başına en az 30 sonuçlanmış tahmin ve yeterli isabet oranı olmadan yayınlanmaz.
- Backtest verisi (`is_backtest=true`) kalibrasyona dahildir. Bu, sonuçların canlı performansı tam yansıtmadığı anlamına gelir.
- Yönetici paneli İngilizcedir. Kullanıcıya dönük bazı model etiketleri (ör. "Home or Away", "Double Chance") ve hata sayfaları hâlâ İngilizcedir.
- AI motorunun başlatma betiği ve sağlık kontrolü "Betly AI Engine" adını kullanır.
- Ödeme entegrasyonu (Paystack / Bachs) anahtar gerektirir; yapılandırılmadığında yönetici planı manuel etkinleştirir.
- Railway üzerinde AI motoru dağıtımı henüz tamamlanmamıştır.

## Güvenlik notları

- `.env` dosyasını asla depoya eklemeyin. Depoda yalnızca `.env.example` bulunur ve gizli değer içermez.
- Geçmişte depoya eklenmiş bir `.env.example` sürümünde anahtar benzeri değerler bulunuyordu. Bu değerlerin döndürülmesi (rotate) önerilir.

## Lisans

Bu depo şu an özel geliştirme aşamasındadır; lisans koşulları henüz belirlenmemiştir.
