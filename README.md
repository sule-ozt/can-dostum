# 🐾 Can Dostum - Hayvan Sahiplenme Platformu

Can Dostum, sokak hayvanları ve sahiplendirilmeyi bekleyen evcil dostlar için geliştirilmiş; **asenkron REST-benzeri API mimarisine**, **sunucu tarafı otomatik WebP görsel işleme hattına** ve **Docker konteyner desteğine** sahip PHP/MySQL tabanlı bir web platformudur.

## 📸 Ekran Görüntüleri

| Anasayfa | İlanlar ve Canlı Filtreleme |
| :---: | :---: |
| ![Anasayfa](screenshots/01-anasayfa.png) | ![İlanlar ve Filtreleme](screenshots/02-ilanlar-filtreleme.png) |

| İlan Detay Sayfası | Yönetim Paneli / İlan Ekleme |
| :---: | :---: |
| ![İlan Detay](screenshots/03-ilan-detay.png) | ![İlan Ekleme](screenshots/04-ilan-ekle.png) |

---

## 🚀 Öne Çıkan Mühendislik Özellikleri

- **Asenkron & Katmanlı API Mimarisi (`api/`):** İlan arama, çoklu kriter filtreleme (`api/listings.php`) ve favori yönetimi (`api/favorite.php`) sayfayı yenilemeden `Fetch API` (JSON) ve `debounce` mekanizması üzerinden çalışır.
- **Sunucu Tarafı Görsel İşleme & WebP Optimizasyonu:** Yüklenen `JPG`, `PNG` ve `GIF` görselleri PHP `GD` kütüphanesi ile en-boy oranı korunarak maksimum `1200px` genişliğe ölçeklenir ve otomatik olarak **WebP** formatına dönüştürülerek %70-80 oranında depolama ve bant genişliği tasarrufu sağlanır.
- **Ortam Bağımsız Yapılandırma:** `config/config.php` ve `config/database.php` dosyaları ortam değişkenlerini (`getenv`) destekler; hem yerel **XAMPP** hem de **Docker** ortamlarında kod değişikliği gerektirmeden çalışır.
- **Güvenlik ve Veri Bütünlüğü:**
  - Tüm veritabanı sorgularında **PDO Prepared Statements** ile SQL Injection koruması.
  - Form ve JSON AJAX uç noktalarında **CSRF Token** (`hash_equals`) doğrulaması.
  - İlan ve görsel kayıtlarında **ACID Transaction** (`beginTransaction` / `commit` / `rollBack`) yönetimi.
  - Dosya yüklemelerinde gerçek MIME tipi (`finfo`) kontrolü ve `uploads/` dizininde `.htaccess` ile script çalıştırma engeli.

---

## 🛠️ Kullanılan Teknolojiler

| Teknoloji | Açıklama |
|-----------|----------|
| PHP 8.2+ | Sunucu tarafı programlama (PDO, GD Image Processing, JSON API) |
| MySQL 8.0 / MariaDB | İlişkisel veritabanı (`utf8mb4_unicode_ci`) |
| Vanilla JavaScript (ES6+) | Asenkron `Fetch API` istemcisi, canlı arama, resim önizleme |
| HTML5 / CSS3 | Responsive arayüz yapısı ve stillendirme |
| Docker & Docker Compose | PHP-Apache, MySQL ve phpMyAdmin konteyner orkestrasyonu |
| Font Awesome 6 & Google Fonts | İkon kütüphanesi ve Poppins tipografi |

---

## 📁 Klasör Yapısı

    can-dostum/
    ├── admin/
    │   ├── admin-header.php      (Yönetim paneli üst menüsü)
    │   ├── admin-footer.php      (Yönetim paneli alt kısmı)
    │   ├── dashboard.php         (Yönetim ana paneli)
    │   ├── listings.php          (İlan yönetimi)
    │   └── users.php             (Kullanıcı yönetimi)
    ├── api/
    │   ├── favorite.php          (AJAX favori ekleme/çıkarma JSON uç noktası)
    │   └── listings.php          (AJAX ilan arama ve filtreleme JSON uç noktası)
    ├── assets/
    │   ├── css/
    │   │   └── style.css         (Tüm stil tanımları)
    │   └── js/
    │       └── main.js           (Fetch API istemcisi, debounce arama, UI etkileşimleri)
    ├── config/
    │   ├── config.php            (Ortam duyarlı uygulama ayarları ve BASE_URL tespiti)
    │   └── database.php          (Ortam duyarlı PDO veritabanı bağlantısı)
    ├── includes/
    │   ├── auth.php              (Giriş/kayıt ve rol yetkilendirme fonksiyonları)
    │   ├── functions.php         (WebP görsel dönüştürücü, CSRF, flash mesaj yardımcıları)
    │   ├── header.php            (Site üst menüsü)
    │   └── footer.php            (Site alt kısmı ve cache-busting script yükleyici)
    ├── uploads/
    │   ├── .htaccess             (Güvenlik kuralı - PHP çalıştırma engeli)
    │   └── listings/             (Optimize edilmiş .webp ilan görselleri)
    ├── create-listing.php        (Transaction korumalı yeni ilan oluşturma)
    ├── database.sql              (Veritabanı şeması ve başlangıç verileri)
    ├── delete-listing.php        (İlan silme)
    ├── Dockerfile                (PHP 8.2 + Apache + GD WebP imaj tanımı)
    ├── docker-compose.yml        (Web, MySQL 8.0 ve phpMyAdmin servis tanımları)
    ├── edit-listing.php          (İlan düzenleme)
    ├── favorites.php             (Favori ilanlar sayfası)
    ├── .htaccess                 (Güvenlik ayarları)
    ├── index.php                 (Anasayfa)
    ├── listing.php               (İlan detay sayfası ve asenkron favori butonu)
    ├── listings.php              (Dinamik filtrelemeli tüm ilanlar sayfası)
    ├── login.php                 (Giriş sayfası)
    ├── logout.php                (Çıkış işlemi)
    ├── my-listings.php           (Kullanıcının kendi ilanları)
    ├── profile.php               (Profil yönetimi)
    ├── register.php              (Kayıt sayfası)
    ├── setup.php                 (Test hesapları oluşturma betiği)
    └── README.md                 (Proje dokümantasyonu)

---

## 🐳 Seçenek 1: Docker ile Tek Komutta Kurulum (Önerilen)

Bilgisayarınızda XAMPP veya PHP/MySQL kurulu olmasa bile projeyi Docker ile saniyeler içinde ayağa kaldırabilirsiniz.

### Gereksinimler
- Docker Desktop (Windows / macOS) veya Docker Engine + Docker Compose (Linux)

### Çalıştırma Adımları

1. Proje dizinine girin ve konteynerleri derleyip başlatın:

    docker-compose up -d --build

> `database.sql` şeması ilk başlatmada MySQL konteynerine otomatik olarak aktarılır.

2. Test hesaplarını oluşturmak için tarayıcıdan kurulum betiğini bir kez çalıştırın:

    http://localhost:8080/setup.php

3. Uygulamaya ve veritabanı arayüzüne erişin:
   - **Web Uygulaması:** `http://localhost:8080`
   - **phpMyAdmin:** `http://localhost:8081`

4. Servisleri durdurmak için:

    docker-compose down

---

## 💻 Seçenek 2: Yerel Sunucu (XAMPP) ile Kurulum

### Gereksinimler
- **XAMPP** (PHP 8.0+ ve MySQL/MariaDB içerir) — https://www.apachefriends.org/download.html
- PHP `GD` eklentisi (Otomatik WebP dönüştürme özelliği için)

### Adım Adım Kurulum

1. **XAMPP Kurulumu:** XAMPP'yi `C:\xampp` dizinine kurun ve Control Panel'den **Apache** ile **MySQL** servislerini **Start** yapın.
2. **GD Eklentisini Aktifleştirme (WebP Desteği İçin):**
   - XAMPP Control Panel → Apache → **Config** → **`PHP (php.ini)`** dosyasını açın.
   - `;extension=gd` satırını bulun ve başındaki `;` işaretini kaldırarak `extension=gd` yapın.
   - Dosyayı kaydedip Apache'yi yeniden başlatın.
3. **Proje Dosyalarını Yerleştirme:** Proje klasörünü `C:\xampp\htdocs\can-dostum` dizinine kopyalayın.
4. **Veritabanını İçe Aktarma:**
   - Tarayıcıda `http://localhost/phpmyadmin` adresine gidin.
   - `can_dostum` adında bir veritabanı oluşturun ve **Import** sekmesinden `database.sql` dosyasını içe aktarın.
5. **Test Hesaplarını Oluşturma:**
   - Tarayıcıda `http://localhost/can-dostum/setup.php` adresine giderek örnek kullanıcıları oluşturun.
6. **Siteyi Açma:**
   - `http://localhost/can-dostum/` adresinden uygulamayı kullanmaya başlayabilirsiniz.

---

## 👤 Test Giriş Bilgileri

`setup.php` betiği çalıştırıldığında aşağıdaki test hesapları oluşturulur (güvenlik için canlı ortamda `setup.php` dosyasını silmeniz önerilir):

| Rol | E-posta | Şifre |
|-----|---------|-------|
| **Yönetici (Admin)** | `admin@candostum.com` | `Admin123!` |
| **Standart Kullanıcı** | `user@candostum.com` | `User123!` |

---

## 🔧 Yönetici ve Kullanıcı Yetkileri

| Özellik | Yönetici | Kullanıcı |
|---------|----------|-----------|
| İlan görüntüleme & AJAX filtreleme | ✅ | ✅ |
| İlan oluşturma (Otomatik WebP optimizasyonu) | ✅ | ✅ |
| Kendi ilanlarını düzenleme/silme | ✅ | ✅ |
| Başkalarının ilanlarını düzenleme/silme | ✅ | ❌ |
| Yönetim paneline erişim & kullanıcı yönetimi | ✅ | ❌ |
| İlan durumu değiştirme | ✅ (tüm ilanlar) | ✅ (sadece kendi ilanları) |
| Öne çıkan ilan işaretleme | ✅ | ❌ |
| Asenkron favorilere ekleme/çıkarma | ✅ | ✅ |
| Profil yönetimi & şifre değiştirme | ✅ | ✅ |

---

## ❌ Sık Karşılaşılan Hatalar ve Çözümleri

### 1. Yüklenen Resimler `.webp` Yerine `.jpg` Kaydediliyor
**Neden:** XAMPP üzerinde PHP `GD` kütüphanesi varsayılan olarak kapalı olabilir.
**Çözüm:** `php.ini` dosyasında `;extension=gd` satırının başındaki noktalı virgülü (`;`) kaldırıp Apache'yi yeniden başlatın.

### 2. "Veritabanı Bağlantı Hatası"
**Neden:** MySQL servisi çalışmıyor veya veritabanı oluşturulmamış.
**Çözüm:**
- XAMPP Control Panel'de MySQL'in yeşil (running) olduğundan emin olun.
- `can_dostum` veritabanının oluşturulduğunu ve `database.sql` dosyasının içe aktarıldığını doğrulayın.

### 3. Apache / MySQL Port Çakışması
**Neden:** 80 veya 3306 portu başka bir uygulama tarafından kullanılıyor.
**Çözüm:** Çakışan uygulamayı kapatın veya Docker kurulumunu (`http://localhost:8080`) tercih edin.

### 4. "CSRF token hatası / Geçersiz istek"
**Neden:** Oturum süresi dolmuş veya çerezler temizlenmiş.
**Çözüm:** Sayfayı yenileyin ve tekrar giriş yapın.

---

© 2026 Can Dostum - Hayvan Sahiplenme Platformu