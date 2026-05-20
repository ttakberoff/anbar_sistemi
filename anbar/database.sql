-- Anbar İdarəetmə Sistemi - Verilənlər Bazası
CREATE DATABASE IF NOT EXISTS anbar_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE anbar_db;

-- Kateqoriyalar
CREATE TABLE IF NOT EXISTS kateqoriyalar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(100) NOT NULL,
    acıqlama TEXT,
    yaradilma_tarixi TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Təchizatçılar / Kontragentlər
CREATE TABLE IF NOT EXISTS kontragentler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(150) NOT NULL,
    nov ENUM('techizatci','musteri','her_ikisi') DEFAULT 'techizatci',
    telefon VARCHAR(20),
    email VARCHAR(100),
    unvan TEXT,
    voen VARCHAR(20),
    qeyd TEXT,
    status ENUM('aktiv','deaktiv') DEFAULT 'aktiv',
    yaradilma_tarixi TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Məhsullar
CREATE TABLE IF NOT EXISTS mehsullar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kateqoriya_id INT,
    ad VARCHAR(200) NOT NULL,
    barkod VARCHAR(50) UNIQUE,
    vahid VARCHAR(20) DEFAULT 'ədəd',
    alis_qiymeti DECIMAL(10,2) DEFAULT 0,
    satis_qiymeti DECIMAL(10,2) DEFAULT 0,
    stok_miqdar DECIMAL(10,3) DEFAULT 0,
    min_stok DECIMAL(10,3) DEFAULT 5,
    qeyd TEXT,
    status ENUM('aktiv','deaktiv') DEFAULT 'aktiv',
    yaradilma_tarixi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kateqoriya_id) REFERENCES kateqoriyalar(id) ON DELETE SET NULL
);

-- Alış Əməliyyatları (başlıq)
CREATE TABLE IF NOT EXISTS alis_emrler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kontragent_id INT,
    emr_no VARCHAR(30) UNIQUE,
    tarix DATE NOT NULL,
    umumi_mebleg DECIMAL(12,2) DEFAULT 0,
    status ENUM('gozleyir','tamamlandi','legv_edildi') DEFAULT 'tamamlandi',
    qeyd TEXT,
    yaradilma_tarixi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kontragent_id) REFERENCES kontragentler(id) ON DELETE SET NULL
);

-- Alış Əməliyyatları (detallar)
CREATE TABLE IF NOT EXISTS alis_detallar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    emr_id INT NOT NULL,
    mehsul_id INT NOT NULL,
    miqdar DECIMAL(10,3) NOT NULL,
    vahid_qiymeti DECIMAL(10,2) NOT NULL,
    umumi DECIMAL(12,2) GENERATED ALWAYS AS (miqdar * vahid_qiymeti) STORED,
    FOREIGN KEY (emr_id) REFERENCES alis_emrler(id) ON DELETE CASCADE,
    FOREIGN KEY (mehsul_id) REFERENCES mehsullar(id)
);

-- Satış Əməliyyatları (başlıq)
CREATE TABLE IF NOT EXISTS satis_emrler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kontragent_id INT,
    emr_no VARCHAR(30) UNIQUE,
    tarix DATE NOT NULL,
    umumi_mebleg DECIMAL(12,2) DEFAULT 0,
    endirim DECIMAL(5,2) DEFAULT 0,
    status ENUM('gozleyir','tamamlandi','legv_edildi') DEFAULT 'tamamlandi',
    qeyd TEXT,
    yaradilma_tarixi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kontragent_id) REFERENCES kontragentler(id) ON DELETE SET NULL
);

-- Satış Əməliyyatları (detallar)
CREATE TABLE IF NOT EXISTS satis_detallar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    emr_id INT NOT NULL,
    mehsul_id INT NOT NULL,
    miqdar DECIMAL(10,3) NOT NULL,
    vahid_qiymeti DECIMAL(10,2) NOT NULL,
    umumi DECIMAL(12,2) GENERATED ALWAYS AS (miqdar * vahid_qiymeti) STORED,
    FOREIGN KEY (emr_id) REFERENCES satis_emrler(id) ON DELETE CASCADE,
    FOREIGN KEY (mehsul_id) REFERENCES mehsullar(id)
);

-- Stok Hərəkətləri (audit)
CREATE TABLE IF NOT EXISTS stok_hereketler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mehsul_id INT NOT NULL,
    nov ENUM('alis','satis','duzeltme','ilkin') NOT NULL,
    referans_id INT,
    referans_nov VARCHAR(20),
    miqdar_deyisim DECIMAL(10,3) NOT NULL,
    kohne_miqdar DECIMAL(10,3) NOT NULL,
    yeni_miqdar DECIMAL(10,3) NOT NULL,
    qeyd TEXT,
    tarix TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mehsul_id) REFERENCES mehsullar(id)
);

-- Audit Log
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cedvel VARCHAR(50),
    emeliyyat ENUM('INSERT','UPDATE','DELETE') NOT NULL,
    qeyd TEXT,
    tarix TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Nümunə Məlumatlar
INSERT INTO kateqoriyalar (ad, acıqlama) VALUES
('Elektronika', 'Elektron cihazlar və aksesuarlar'),
('Geyim', 'Paltar və geyim məhsulları'),
('Ərzaq', 'Qida məhsulları'),
('Məişət', 'Ev əşyaları');

INSERT INTO kontragentler (ad, nov, telefon, email, unvan) VALUES
('ABC Şirkəti', 'techizatci', '+994501234567', 'abc@example.com', 'Bakı, Nərimanov r.'),
('XYZ MMC', 'musteri', '+994552345678', 'xyz@example.com', 'Bakı, Sabunçu r.'),
('Mega Təchizat', 'her_ikisi', '+994703456789', 'mega@example.com', 'Bakı, Xətai r.');

INSERT INTO mehsullar (kateqoriya_id, ad, barkod, vahid, alis_qiymeti, satis_qiymeti, stok_miqdar, min_stok) VALUES
(1, 'USB Kabel Type-C', '8901234567890', 'ədəd', 3.50, 7.00, 50, 10),
(1, 'Qulaqlıq Simsiz', '8901234567891', 'ədəd', 25.00, 55.00, 15, 5),
(2, 'Köynək (L ölçü)', '8901234567892', 'ədəd', 12.00, 28.00, 30, 8),
(3, 'Zeytun Yağı 1L', '8901234567893', 'litr', 8.00, 14.50, 100, 20),
(4, 'Termoslu Fincan', '8901234567894', 'ədəd', 6.50, 15.00, 3, 5),
(1, 'HDMI Kabel 2m', '8901234567895', 'ədəd', 5.00, 11.00, 2, 5);
