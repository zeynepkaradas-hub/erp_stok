CREATE DATABASE IF NOT EXISTS erp_stok CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE erp_stok;
SET NAMES utf8mb4;

CREATE TABLE urunler (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ad VARCHAR(100) NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  stok INT NOT NULL DEFAULT 0,
  parametreler JSON
);

CREATE TABLE hareketler (
  id INT AUTO_INCREMENT PRIMARY KEY,
  urun_id INT NOT NULL,
  tur ENUM('giris','cikis') NOT NULL,
  miktar INT NOT NULL,
  tarih DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (urun_id) REFERENCES urunler(id) ON DELETE CASCADE
);

INSERT INTO urunler (ad, kategori, stok, parametreler) VALUES
('Laptop','Bilgisayar',12,'{"kritikStok":5,"birim":"adet"}'),
('Mouse','Aksesuar',40,'{"kritikStok":10,"birim":"adet"}'),
('Klavye','Aksesuar',8,'{"kritikStok":10,"birim":"adet"}'),
('Monitör','Ekran',15,'{"kritikStok":4,"birim":"adet"}'),
('A4 Kağıt','Kırtasiye',3,'{"kritikStok":20,"birim":"paket"}');

INSERT INTO hareketler (urun_id, tur, miktar, tarih) VALUES
(1,'giris',10,NOW() - INTERVAL 5 DAY),
(2,'cikis',6,NOW() - INTERVAL 4 DAY),
(3,'cikis',12,NOW() - INTERVAL 3 DAY),
(4,'giris',5,NOW() - INTERVAL 2 DAY),
(5,'cikis',17,NOW() - INTERVAL 1 DAY);
