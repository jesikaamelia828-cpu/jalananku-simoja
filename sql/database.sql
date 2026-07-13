-- ============================================================
-- sql/database.sql  –  JalanAnku (SIMOJA) – jalananku2
-- Author: Jesika Amelia – NIM 24416257201033 – UBP Karawang
-- ============================================================

CREATE DATABASE IF NOT EXISTS jalananku_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jalananku_db;

CREATE TABLE IF NOT EXISTS tb_pengguna (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(100) NOT NULL,
    email       VARCHAR(120) UNIQUE NOT NULL,
    password    VARCHAR(255) NOT NULL,
    no_hp       VARCHAR(20)  DEFAULT '',
    role        ENUM('warga','admin','petugas') DEFAULT 'warga',
    foto_profil VARCHAR(200) DEFAULT '',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tb_kategori (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(80) NOT NULL,
    deskripsi     TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tb_laporan (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna    INT NOT NULL,
    id_kategori    INT,
    judul          VARCHAR(200) NOT NULL,
    deskripsi      TEXT,
    foto           VARCHAR(200) DEFAULT '',
    latitude       DOUBLE DEFAULT -6.3052,
    longitude      DOUBLE DEFAULT 107.3193,
    alamat         VARCHAR(300) DEFAULT '',
    status         ENUM('baru','diproses','selesai','ditolak') DEFAULT 'baru',
    status_detail  VARCHAR(100) DEFAULT 'menunggu_verifikasi',
    created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengguna) REFERENCES tb_pengguna(id) ON DELETE CASCADE,
    FOREIGN KEY (id_kategori) REFERENCES tb_kategori(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tb_petugas (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    jabatan     VARCHAR(100) DEFAULT '',
    wilayah     VARCHAR(100) DEFAULT '',
    no_telp     VARCHAR(20)  DEFAULT '',
    FOREIGN KEY (id_pengguna) REFERENCES tb_pengguna(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tb_penanganan (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    id_laporan      INT NOT NULL,
    id_petugas      INT,
    catatan         TEXT,
    foto_penanganan VARCHAR(200) DEFAULT '',
    tgl_penanganan  DATETIME DEFAULT CURRENT_TIMESTAMP,
    status_update   VARCHAR(50)  DEFAULT '',
    FOREIGN KEY (id_laporan) REFERENCES tb_laporan(id) ON DELETE CASCADE,
    FOREIGN KEY (id_petugas) REFERENCES tb_petugas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tb_notifikasi (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    id_laporan  INT,
    pesan       TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengguna) REFERENCES tb_pengguna(id) ON DELETE CASCADE,
    FOREIGN KEY (id_laporan)  REFERENCES tb_laporan(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── SEED DATA ──────────────────────────────────────────────
INSERT INTO tb_pengguna (nama,email,password,no_hp,role) VALUES
('Jesika Amelia',  'admin@jalananku.id',    'admin123',   '08111000001', 'admin'),
('Budi Wibowo',    'warga@jalananku.id',    'warga123',   '08123456789', 'warga'),
('Aqila',          'petugas@jalananku.id',  'petugas123', '08567891234', 'petugas'),
('Siti Rahayu',    'warga2@jalananku.id',   'warga123',   '08234567890', 'warga'),
('Dedi Kurniawan', 'petugas2@jalananku.id', 'petugas123', '08678912345', 'petugas');

INSERT INTO tb_petugas (id_pengguna,jabatan,wilayah,no_telp) VALUES
(3,'Teknisi Jalan Senior','Karawang Barat', '08567891234'),
(5,'Teknisi Jalan',       'Karawang Timur', '08678912345');

INSERT INTO tb_kategori (nama_kategori,deskripsi) VALUES
('Berlubang',    'Jalan berlubang dengan kedalaman bervariasi, berbahaya bagi kendaraan'),
('Retak',        'Permukaan jalan mengalami keretakan memanjang atau melintang'),
('Rusak Parah',  'Kerusakan berat pada permukaan jalan, aspal terkelupas luas'),
('Retak Tepi',   'Keretakan di tepi badan jalan mendekati bahu jalan'),
('Ambles',       'Jalan mengalami penurunan permukaan atau ambles'),
('Genangan Air', 'Genangan air permanen akibat drainase tersumbat');

-- ── LAPORAN – nama jalan Karawang asli ────────────────────
INSERT INTO tb_laporan
  (id_pengguna,id_kategori,judul,deskripsi,latitude,longitude,alamat,status,status_detail,created_at)
VALUES
(2,1,'Jalan berlubang di Jl. Arteri Interchange Karawang',
 'Terdapat beberapa lubang cukup dalam (±30x40cm), sangat berbahaya untuk pengendara motor di malam hari.',
 -6.3010,107.3180,'Jl. Arteri Interchange, Karawang Barat','baru','menunggu_verifikasi','2026-01-10 09:00:00'),

(2,2,'Retak memanjang di Jl. Sudirman – depan RSUD Karawang',
 'Retakan memanjang sepanjang ±15 meter di jalur utama, perlu segera ditambal sebelum semakin melebar.',
 -6.3040,107.3210,'Jl. Jend. Sudirman, depan RSUD Karawang','diproses','proses_perbaikan','2026-02-14 10:15:00'),

(4,3,'Aspal rusak parah di Jl. Kertabumi Raya',
 'Aspal terkelupas hampir di seluruh lebar jalan sepanjang 50 meter, sangat membahayakan.',
 -6.3070,107.3150,'Jl. Kertabumi Raya, Karawang Barat','baru','menunggu_verifikasi','2026-03-05 11:30:00'),

(2,1,'Lubang besar di Jl. Tuparev – sebelum lampu merah Johar',
 'Lubang diameter ±60cm di lajur kiri, sudah menyebabkan beberapa motor jatuh.',
 -6.3088,107.3235,'Jl. Tuparev, sebelum lampu merah Johar, Karawang','diproses','menuju_lokasi','2026-04-18 14:00:00'),

(4,4,'Retak tepi di Jl. Syekh Quro arah Klari',
 'Tepi jalan mulai retak and ambles ±10cm, berisiko melebar saat musim hujan.',
 -6.3020,107.3300,'Jl. Syekh Quro, arah Klari, Karawang','baru','menunggu_verifikasi','2026-05-12 15:45:00'),

(2,2,'Kerusakan di Jl. Raya Badami – depan pasar',
 'Jalan retak dan berlubang di depan Pasar Badami, sering terjadi kemacetan.',
 -6.2990,107.3120,'Jl. Raya Badami, depan Pasar Badami, Karawang','selesai','selesai','2026-05-28 16:30:00'),

(4,1,'Jalan berlubang di Jl. Lingkar Tanjungpura',
 'Beberapa lubang berjejer di sepanjang 100 meter, drainase tersumbat membuat air menggenangi lubang.',
 -6.3150,107.3080,'Jl. Lingkar Tanjungpura, Karawang Barat','baru','menunggu_verifikasi','2026-06-03 08:00:00'),

(2,5,'Jalan ambles di Jl. Galuh Mas – depan Cluster B',
 'Permukaan jalan ambles ±15cm tepat di depan pintu masuk Cluster B Galuh Mas.',
 -6.3200,107.2950,'Jl. Galuh Mas, depan Cluster B, Karawang Barat','diproses','tiba_dilokasi','2026-06-16 13:20:00');

-- ── PENANGANAN ───────────────────────────────────────────
INSERT INTO tb_penanganan (id_laporan,id_petugas,catatan,status_update,tgl_penanganan)
VALUES
(2,1,'Tim sudah turun ke lokasi. Penambalan retak sedang dilakukan dengan aspal panas.','proses_perbaikan',NOW()-INTERVAL 2 DAY),
(6,1,'Penambalan selesai. Jalan sudah bisa dilalui normal.','selesai',NOW()-INTERVAL 5 DAY),
(4,2,'Petugas sedang persiapan material untuk menutup lubang besar di Jl. Tuparev.','menuju_lokasi',NOW()-INTERVAL 1 DAY),
(8,1,'Petugas telah tiba, melakukan pengecekan kondisi ambles.','tiba_dilokasi',NOW()-INTERVAL 3 HOUR);

-- ── NOTIFIKASI ───────────────────────────────────────────
INSERT INTO tb_notifikasi (id_pengguna,id_laporan,pesan,is_read) VALUES
-- Ke admin: laporan baru
(1,1,'📋 Laporan baru masuk: "Jalan berlubang di Jl. Arteri Interchange Karawang" – Jl. Arteri Interchange, Karawang Barat',0),
(1,3,'📋 Laporan baru masuk: "Aspal rusak parah di Jl. Kertabumi Raya" – Jl. Kertabumi Raya, Karawang Barat',0),
(1,5,'📋 Laporan baru masuk: "Retak tepi di Jl. Syekh Quro arah Klari"',0),
(1,7,'📋 Laporan baru masuk: "Jalan berlubang di Jl. Lingkar Tanjungpura"',0),
(1,8,'📋 Laporan baru masuk: "Jalan ambles di Jl. Galuh Mas"',0),

-- Ke petugas: penugasan
(3,2,'🔧 Anda ditugaskan menangani: "Retak memanjang di Jl. Sudirman – depan RSUD Karawang"',0),
(5,4,'🔧 Anda ditugaskan menangani: "Lubang besar di Jl. Tuparev – sebelum lampu merah Johar"',0),
(3,8,'🔧 Anda ditugaskan menangani: "Jalan ambles di Jl. Galuh Mas – depan Cluster B"',0),

-- Ke warga: update progress
(2,2,'🔧 Petugas Ahmad Fauzi sedang MENUJU LOKASI kerusakan "Retak memanjang di Jl. Sudirman".',1),
(2,2,'🔧 Perbaikan SEDANG BERLANGSUNG untuk "Retak memanjang di Jl. Sudirman" oleh petugas Ahmad Fauzi.',0),
(2,4,'🚗 Petugas Dedi Kurniawan sedang MENUJU LOKASI kerusakan "Lubang besar di Jl. Tuparev".',0),
(4,8,'📍 Petugas Ahmad Fauzi telah TIBA DI LOKASI dan sedang melakukan pengecekan "Jalan ambles di Jl. Galuh Mas".',0),
(2,6,'🎉 Selamat! Laporan "Kerusakan di Jl. Raya Badami" telah SELESAI DIPERBAIKI. Terima kasih!',1),
(2,2,'✅ Laporan Anda "Retak memanjang di Jl. Sudirman" telah DIVERIFIKASI oleh admin.',1),

-- Konfirmasi ke warga saat laporan masuk
(2,1,'✅ Laporan Anda "Jalan berlubang di Jl. Arteri Interchange" telah berhasil dikirim dan menunggu verifikasi.',0),
(4,3,'✅ Laporan Anda "Aspal rusak parah di Jl. Kertabumi Raya" telah berhasil dikirim dan menunggu verifikasi.',0);
