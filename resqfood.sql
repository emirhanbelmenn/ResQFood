CREATE DATABASE IF NOT EXISTS resqfood CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE resqfood;

CREATE TABLE kullanicilar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad_soyad VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    sifre VARCHAR(255) NOT NULL,
    telefon VARCHAR(20),
    rol ENUM('alici', 'satici', 'admin') DEFAULT 'alici',
    sehir VARCHAR(50),
    ilce VARCHAR(50),
    isletme_adi VARCHAR(120) NULL,
    isletme_turu VARCHAR(50) NULL,
    adres TEXT NULL,
    onayli_mi TINYINT(1) DEFAULT 1,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE kategoriler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(80) NOT NULL
);

CREATE TABLE ilanlar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    satici_id INT NOT NULL,
    kategori_id INT NOT NULL,
    baslik VARCHAR(150) NOT NULL,
    aciklama TEXT NOT NULL,
    resim VARCHAR(255) NULL,
    normal_fiyat DECIMAL(10,2) NOT NULL,
    baslangic_fiyat DECIMAL(10,2) NOT NULL,
    en_dusuk_fiyat DECIMAL(10,2) NOT NULL,
    stok INT NOT NULL DEFAULT 1,
    agirlik_kg DECIMAL(5,2) DEFAULT 0.50,
    bitis_zamani DATETIME NOT NULL,
    durum ENUM('aktif', 'pasif') DEFAULT 'aktif',
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (satici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    FOREIGN KEY (kategori_id) REFERENCES kategoriler(id)
);

CREATE TABLE siparisler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    alici_id INT NOT NULL,
    satici_id INT NOT NULL,
    teslim_kodu VARCHAR(10) NOT NULL,
    odeme_yontemi ENUM('kart', 'nakit') NOT NULL,
    toplam_tutar DECIMAL(10,2) NOT NULL,
    tasarruf_tutari DECIMAL(10,2) DEFAULT 0,
    kurtarilan_kg DECIMAL(5,2) DEFAULT 0,
    durum ENUM('bekliyor', 'teslim_edildi', 'iptal') DEFAULT 'bekliyor',
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (alici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    FOREIGN KEY (satici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
);

CREATE TABLE siparis_detay (
    id INT AUTO_INCREMENT PRIMARY KEY,
    siparis_id INT NOT NULL,
    ilan_id INT NOT NULL,
    adet INT NOT NULL,
    birim_fiyat DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (siparis_id) REFERENCES siparisler(id) ON DELETE CASCADE,
    FOREIGN KEY (ilan_id) REFERENCES ilanlar(id)
);

INSERT INTO kategoriler (ad) VALUES
('Fırın & Unlu Mamuller'),
('Meyve & Sebze'),
('Süt & Kahvaltılık'),
('Sıcak Yemek'),
('Pastane & Tatlı'),
('Market Ürünleri');

INSERT INTO kullanicilar (ad_soyad, email, sifre, telefon, rol, sehir, ilce, isletme_adi, isletme_turu, adres, onayli_mi) VALUES
('Sistem Yöneticisi', 'admin@resqfood.com', '$2y$10$kU7AMLBwUoFuD4w3J6ozXevutTTpc0rwIa4UKyEHHKg8qfiIRDd92', '05000000001', 'admin', 'Amasya', 'Merkez', NULL, NULL, NULL, 1),
('Ahmet Yılmaz', 'firin@resqfood.com', '$2y$10$kU7AMLBwUoFuD4w3J6ozXevutTTpc0rwIa4UKyEHHKg8qfiIRDd92', '05321112233', 'satici', 'Amasya', 'Merkez', 'Yeşilırmak Taş Fırını', 'Fırın', 'Atatürk Cad. No:42 Merkez/Amasya', 1),
('Fatma Demir', 'manav@resqfood.com', '$2y$10$kU7AMLBwUoFuD4w3J6ozXevutTTpc0rwIa4UKyEHHKg8qfiIRDd92', '05334445566', 'satici', 'Amasya', 'Merkez', 'Bereket Doğal Manav', 'Manav', 'İstasyon Mah. No:15 Merkez/Amasya', 1),
('Emirhan Belmen', 'alici@resqfood.com', '$2y$10$kU7AMLBwUoFuD4w3J6ozXevutTTpc0rwIa4UKyEHHKg8qfiIRDd92', '05447778899', 'alici', 'Amasya', 'Merkez', NULL, NULL, NULL, 1);

INSERT INTO ilanlar (satici_id, kategori_id, baslik, aciklama, normal_fiyat, baslangic_fiyat, en_dusuk_fiyat, stok, agirlik_kg, bitis_zamani) VALUES
(2, 1, 'Gün Sonu Simit & Poğaça Paketi', '3 adet taze simit ve 3 adet peynirli poğaçadan oluşan gün sonu paketi.', 120.00, 75.00, 40.00, 6, 0.80, DATE_ADD(NOW(), INTERVAL 5 HOUR)),
(2, 1, 'Ekşi Mayalı Köy Ekmeği (2 Adet)', 'Bugün fırından çıkan taze ekşi mayalı köy ekmekleri.', 90.00, 60.00, 35.00, 4, 1.20, DATE_ADD(NOW(), INTERVAL 90 MINUTE)),
(3, 2, 'Menemenlik Olgun Domates (2 Kg)', 'Hafif ezik ama taze, menemen ve sos için ideal yerli domates.', 100.00, 65.00, 30.00, 5, 2.00, DATE_ADD(NOW(), INTERVAL 3 HOUR)),
(3, 2, 'Amasya Elması Paketi (1.5 Kg)', 'Üzerinde ufak dal izleri olan taze Amasya elmaları.', 85.00, 55.00, 28.00, 8, 1.50, DATE_ADD(NOW(), INTERVAL 45 MINUTE));

CREATE TABLE iletisim_mesajlari (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT NULL,
    ad_soyad VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    konu_turu VARCHAR(60) NOT NULL,
    siparis_no VARCHAR(20) NULL,
    mesaj TEXT NOT NULL,
    durum ENUM('yeni', 'cozuldu') DEFAULT 'yeni',
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE SET NULL
);

CREATE TABLE degerlendirmeler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    siparis_id INT NOT NULL UNIQUE,
    alici_id INT NOT NULL,
    satici_id INT NOT NULL,
    puan TINYINT NOT NULL,
    yorum TEXT NULL,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siparis_id) REFERENCES siparisler(id) ON DELETE CASCADE,
    FOREIGN KEY (alici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    FOREIGN KEY (satici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
);

CREATE TABLE favoriler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT NOT NULL,
    ilan_id INT NOT NULL,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY benzersiz_favori (kullanici_id, ilan_id),
    FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    FOREIGN KEY (ilan_id) REFERENCES ilanlar(id) ON DELETE CASCADE
);