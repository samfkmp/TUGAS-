-- Database: db_komunitas
CREATE DATABASE IF NOT EXISTS db_komunitas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_komunitas;

-- 1. Tabel users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('mahasiswa', 'pengurus', 'admin') NOT NULL DEFAULT 'mahasiswa'
) ENGINE=InnoDB;

-- 2. Tabel komunitas
CREATE TABLE IF NOT EXISTS komunitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_komunitas VARCHAR(120) NOT NULL,
    kategori ENUM('ORMAWA', 'UKM', 'Networking') NOT NULL,
    deskripsi TEXT NOT NULL,
    visi_misi TEXT NOT NULL,
    struktur_pengurus TEXT NOT NULL
) ENGINE=InnoDB;

-- 3. Tabel anggota_komunitas
CREATE TABLE IF NOT EXISTS anggota_komunitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    komunitas_id INT NOT NULL,
    jabatan VARCHAR(80) NOT NULL DEFAULT 'Anggota',
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    CONSTRAINT fk_anggota_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_anggota_komunitas FOREIGN KEY (komunitas_id) REFERENCES komunitas(id) ON DELETE CASCADE,
    UNIQUE KEY uq_user_komunitas (user_id, komunitas_id)
) ENGINE=InnoDB;

-- 4. Tabel kegiatan
CREATE TABLE IF NOT EXISTS kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    komunitas_id INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    tanggal DATE NOT NULL,
    CONSTRAINT fk_kegiatan_komunitas FOREIGN KEY (komunitas_id) REFERENCES komunitas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Tabel pengumuman
CREATE TABLE IF NOT EXISTS pengumuman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    komunitas_id INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    isi TEXT NOT NULL,
    tanggal_posting DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pengumuman_komunitas FOREIGN KEY (komunitas_id) REFERENCES komunitas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Akun dummy untuk masing-masing role (password semua akun: password)
INSERT INTO users (nama, nim, email, password, role) VALUES
('Admin Kampus', '00000001', 'admin@kampus.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Pengurus Komunitas', '20240001', 'pengurus@kampus.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pengurus'),
('Mahasiswa Demo', '20240002', 'mahasiswa@kampus.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa');

-- Data dummy komunitas
INSERT INTO komunitas (nama_komunitas, kategori, deskripsi, visi_misi, struktur_pengurus) VALUES
('BEM Fakultas Ilmu Komputer', 'ORMAWA', 'Badan Eksekutif Mahasiswa yang mewadahi aspirasi dan pengembangan mahasiswa tingkat fakultas.', 'Visi: Menjadi organisasi mahasiswa yang inovatif dan aspiratif. Misi: Mengembangkan potensi akademik, kepemimpinan, dan pengabdian masyarakat.', "Ketua: Budi Santoso\nWakil Ketua: Siti Aminah\nSekretaris: Rina Putri\nBendahara: Andi Wijaya"),
('UKM Paduan Suara Mahasiswa', 'UKM', 'Unit Kegiatan Mahasiswa di bidang seni vokal dan paduan suara untuk tampil di acara kampus maupun kompetisi.', 'Visi: Menjadi paduan suara mahasiswa yang berprestasi di tingkat nasional. Misi: Melatih teknik vokal, membangun kekompakan, dan berpartisipasi aktif dalam festival.', "Ketua: Dewi Lestari\nPelatih: Antonius\nSekretaris: Maya Sari"),
('Himpunan Developer Mahasiswa', 'Networking', 'Komunitas networking dan belajar bersama seputar pengembangan perangkat lunak, UI/UX, dan teknologi terbaru.', 'Visi: Membangun ekosistem talenta digital kampus yang kolaboratif. Misi: Mengadakan sharing session, hackathon internal, dan koneksi industri.', "Koordinator: Pengurus Komunitas\nDivisi Web: Dimas Pratama\nDivisi Mobile: Nadia Kusuma");

-- Hubungkan akun dummy pengurus ke komunitas Himpunan Developer Mahasiswa
INSERT IGNORE INTO anggota_komunitas (user_id, komunitas_id, jabatan, status)
SELECT id, 3, 'Ketua', 'approved' FROM users WHERE email = 'pengurus@kampus.ac.id' LIMIT 1;

-- Data dummy kegiatan
INSERT INTO kegiatan (komunitas_id, judul, deskripsi, tanggal) VALUES
(1, 'Musyawarah Besar Mahasiswa', 'Forum tahunan evaluasi program kerja dan pemilihan kepengurusan baru BEM.', '2026-12-20'),
(3, 'Workshop Web Native & Bootstrap 5', 'Belajar bersama membangun aplikasi web dinamis menggunakan PHP Native dan MySQL.', '2026-12-15');

-- Data dummy pengumuman
INSERT INTO pengumuman (komunitas_id, judul, isi, tanggal_posting) VALUES
(2, 'Jadwal Audisi Anggota Baru', 'Audisi terbuka untuk seluruh mahasiswa dilaksanakan setiap hari Rabu pukul 16.00 WIB di Ruang Musik.', '2026-12-07 10:00:00'),
(3, 'Pendaftaran Hackathon Internal', 'Segera daftarkan tim Anda maksimal 3 orang sebelum tanggal 18 Desember 2026.', '2026-12-07 14:30:00');
