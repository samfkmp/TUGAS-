-- Database: db_komunitas
DROP DATABASE IF EXISTS db_komunitas;
CREATE DATABASE db_komunitas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_komunitas;

-- 1. Tabel users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('mahasiswa', 'pengurus', 'admin') NOT NULL DEFAULT 'mahasiswa'
) ENGINE=InnoDB;

-- 2. Tabel komunitas
CREATE TABLE komunitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_komunitas VARCHAR(120) NOT NULL,
    kategori ENUM('ORMAWA', 'UKM', 'Networking') NOT NULL,
    deskripsi TEXT NOT NULL,
    visi_misi TEXT NOT NULL,
    struktur_pengurus TEXT NOT NULL
) ENGINE=InnoDB;

-- 3. Tabel anggota_komunitas
CREATE TABLE anggota_komunitas (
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
CREATE TABLE kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    komunitas_id INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    tanggal DATE NOT NULL,
    CONSTRAINT fk_kegiatan_komunitas FOREIGN KEY (komunitas_id) REFERENCES komunitas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Tabel pengumuman
CREATE TABLE pengumuman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    komunitas_id INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    isi TEXT NOT NULL,
    tanggal_posting DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pengumuman_komunitas FOREIGN KEY (komunitas_id) REFERENCES komunitas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Akun dummy untuk masing-masing role (password semua akun: password)
INSERT INTO users (nama, nim, email, password, role) VALUES
('Admin Kampus UEU', '00000001', 'admin@kampus.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Pengurus Komunitas UEU', '20240001', 'pengurus@kampus.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pengurus'),
('Mahasiswa Demo UEU', '20240002', 'mahasiswa@kampus.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa');

-- Data dummy komunitas resmi Universitas Esa Unggul
INSERT INTO komunitas (nama_komunitas, kategori, deskripsi, visi_misi, struktur_pengurus) VALUES
(
    'BEM Universitas Esa Unggul',
    'ORMAWA',
    'Badan Eksekutif Mahasiswa tingkat universitas yang berperan sebagai lembaga eksekutif dalam mewadahi aspirasi, advokasi, dan pengembangan potensi mahasiswa Universitas Esa Unggul.',
    'Visi: Mewujudkan BEM UEU yang progresif, aspiratif, dan berdampak nyata.\nMisi: Mengawal aspirasi mahasiswa UEU, mendorong pengabdian masyarakat, serta memfasilitasi pengembangan kepemimpinan.',
    "Presiden Mahasiswa: Ahmad Fauzan\nWakil Presiden Mahasiswa: Nadya Putri\nSekretaris Jenderal: Raka Pratama\nKementerian Advokasi & Aksi: Sinta Dewi\nKementerian PSDM: Dimas Saputra"
),
(
    'HIMATIKA Universitas Esa Unggul',
    'ORMAWA',
    'Himpunan Mahasiswa Teknik Informatika Fakultas Ilmu Komputer Universitas Esa Unggul yang berfokus pada pengembangan keprofesian IT, riset, dan solidaritas mahasiswa Teknik Informatika.',
    'Visi: Menjadi himpunan mahasiswa Teknik Informatika yang unggul dalam riset dan inovasi teknologi.\nMisi: Menyelenggarakan pelatihan pemrograman, riset kolaboratif, dan pengabdian berbasis teknologi informasi.',
    "Ketua Himpunan: Bagas Ramadhan\nWakil Ketua: Clarissa Wijaya\nSekretaris: Fajar Nugroho\nBendahara: Tiara Lestari\nDivisi Riset & Keprofesian: Kevin Halim"
),
(
    'UKM Robotika Esa Unggul',
    'UKM',
    'Unit Kegiatan Mahasiswa yang berfokus pada riset dan rekayasa robotika, meliputi robot autonomous, line follower, serta sistem mikrokontroler di Universitas Esa Unggul.',
    'Visi: Menjadikan UKM Robotika Esa Unggul sebagai pusat inovasi robotika mahasiswa yang berprestasi di ajang Kontes Robot Indonesia (KRI).\nMisi: Melakukan riset mikrokontroler dan sensor, membina tim kompetisi KRI, serta mengadakan pelatihan robotika.',
    "Ketua: Pengurus Komunitas UEU\nWakil Ketua: Hendra Kusuma\nDivisi Mekanik: Rizky Maulana\nDivisi Elektronik & Mikrokontroler: Aldi Setiawan\nDivisi Pemrograman: Putri Ayuningtyas"
),
(
    'UKM MAPALA Esa Unggul',
    'UKM',
    'Mahasiswa Pecinta Alam Universitas Esa Unggul yang bergerak di bidang kepencintaalaman, konservasi lingkungan, penanggulangan bencana, dan ekspedisi alam bebas.',
    'Visi: Membentuk mahasiswa yang tangguh, peduli kelestarian alam, dan berjiwa sosial tinggi.\nMisi: Melaksanakan pendidikan dasar kepencintaalaman, aksi konservasi lingkungan, serta ekspedisi gunung hutan dan panjat tebing.',
    "Ketua Umum: Surya Darmawan\nSekretaris: Melati Anggraini\nBendahara: Gilang Permana\nDivisi Gunung Hutan: Andrean Putra\nDivisi Konservasi: Nisa Rahmawati"
),
(
    'GDGoC (Google Developer Groups on Campus) Universitas Esa Unggul',
    'Networking',
    'Komunitas developer teknologi Google dan rekayasa perangkat lunak lintas jurusan di Universitas Esa Unggul untuk belajar, berkolaborasi, dan membangun solusi digital bersama.',
    'Visi: Membangun ekosistem developer mahasiswa UEU yang kolaboratif dan siap menghadapi industri teknologi global.\nMisi: Mengadakan Study Jam, tech talk bersama praktisi, serta proyek kolaboratif menggunakan teknologi Google.',
    "Lead GDGoC UEU: Michelle Tan\nCo-Lead: Yoga Pratama\nCore Team Web & Cloud: Farhan Hakim\nCore Team Mobile & AI: Aulia Zahra\nCommunity Manager: Bima Sakti"
);

-- Hubungkan akun dummy pengurus ke UKM Robotika Esa Unggul
INSERT INTO anggota_komunitas (user_id, komunitas_id, jabatan, status)
SELECT id, 3, 'Ketua', 'approved' FROM users WHERE email = 'pengurus@kampus.ac.id' LIMIT 1;

-- Data dummy kegiatan (Konteks UEU)
INSERT INTO kegiatan (komunitas_id, judul, deskripsi, tanggal) VALUES
(3, 'Workshop Mikrokontroler & Line Follower Robot', 'Pelatihan merakit dan memprogram robot line follower menggunakan mikrokontroler untuk persiapan Kontes Robot Indonesia (KRI).', '2026-12-18'),
(5, 'Kickstart Tech Journey & Study Jam', 'Sesi pengenalan ekosistem GDGoC Universitas Esa Unggul dan Study Jam pengembangan aplikasi web modern.', '2026-12-15'),
(1, 'Sosialisasi Program Kreativitas Mahasiswa (PKM) & LKMM', 'Pembekalan penyusunan proposal PKM serta Latihan Keterampilan Manajemen Mahasiswa tingkat Universitas Esa Unggul.', '2026-12-22');

-- Data dummy pengumuman (Konteks UEU)
INSERT INTO pengumuman (komunitas_id, judul, isi, tanggal_posting) VALUES
(2, 'Open Recruitment Anggota Baru HIMATIKA UEU', 'Pendaftaran anggota baru HIMATIKA Teknik Informatika Universitas Esa Unggul dibuka hingga 20 Desember 2026. Segera daftar melalui portal ini!', '2026-12-07 09:00:00'),
(4, 'Pendaftaran Pendidikan Dasar UKM MAPALA Esa Unggul', 'Terbuka untuk seluruh mahasiswa aktif UEU yang berminat mengikuti kegiatan kepencintaalaman dan konservasi alam.', '2026-12-07 13:30:00');
