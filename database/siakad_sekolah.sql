-- ============================================================================
-- SIAKAD SEKOLAH - Sistem Informasi Akademik Sekolah
-- Database Schema + Seed Data (MySQL 8.0+ / MariaDB 10.4+)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `siakad_sekolah`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `siakad_sekolah`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

-- ============================================================================
-- 1. STRUKTUR TABEL
-- ============================================================================

CREATE TABLE IF NOT EXISTS `users` (
  `id_user` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','guru','siswa') NOT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `guru` (
  `id_guru` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `nip` varchar(30) DEFAULT NULL,
  `nama_guru` varchar(100) NOT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text,
  PRIMARY KEY (`id_guru`),
  UNIQUE KEY `nip` (`nip`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `guru_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jurusan` (
  `id_jurusan` int NOT NULL AUTO_INCREMENT,
  `kode_jurusan` varchar(20) DEFAULT NULL,
  `nama_jurusan` varchar(100) DEFAULT NULL,
  `keterangan` text,
  PRIMARY KEY (`id_jurusan`),
  UNIQUE KEY `kode_jurusan` (`kode_jurusan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kelas` (
  `id_kelas` int NOT NULL AUTO_INCREMENT,
  `id_jurusan` int DEFAULT NULL,
  `id_guru` int DEFAULT NULL,
  `nama_kelas` varchar(30) NOT NULL,
  `tingkat` enum('X','XI','XII') NOT NULL,
  PRIMARY KEY (`id_kelas`),
  KEY `id_jurusan` (`id_jurusan`),
  KEY `id_guru` (`id_guru`),
  CONSTRAINT `kelas_ibfk_1` FOREIGN KEY (`id_jurusan`) REFERENCES `jurusan` (`id_jurusan`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `kelas_ibfk_2` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `siswa` (
  `id_siswa` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_kelas` int DEFAULT NULL,
  `nis` varchar(30) NOT NULL,
  `nisn` varchar(30) DEFAULT NULL,
  `nama_siswa` varchar(100) NOT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `alamat` text,
  `no_hp` varchar(20) DEFAULT NULL,
  `status` enum('aktif','lulus','keluar') DEFAULT 'aktif',
  PRIMARY KEY (`id_siswa`),
  UNIQUE KEY `nis` (`nis`),
  UNIQUE KEY `id_user` (`id_user`),
  UNIQUE KEY `nisn` (`nisn`),
  KEY `id_kelas` (`id_kelas`),
  CONSTRAINT `siswa_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `siswa_ibfk_2` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tahun_ajaran` (
  `id_tahaj` int NOT NULL AUTO_INCREMENT,
  `nama_tahun` varchar(20) NOT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'nonaktif',
  PRIMARY KEY (`id_tahaj`),
  UNIQUE KEY `nama_tahun` (`nama_tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `semester` (
  `id_semester` int NOT NULL AUTO_INCREMENT,
  `id_tahaj` int NOT NULL,
  `nama_semester` enum('Ganjil','Genap') NOT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'nonaktif',
  PRIMARY KEY (`id_semester`),
  UNIQUE KEY `id_tahaj` (`id_tahaj`,`nama_semester`),
  CONSTRAINT `semester_ibfk_1` FOREIGN KEY (`id_tahaj`) REFERENCES `tahun_ajaran` (`id_tahaj`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mata_pelajaran` (
  `id_mapel` int NOT NULL AUTO_INCREMENT,
  `kode_mapel` varchar(20) NOT NULL,
  `nama_mapel` varchar(100) NOT NULL,
  `deskripsi` text,
  PRIMARY KEY (`id_mapel`),
  UNIQUE KEY `kode_mapel` (`kode_mapel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mengajar` (
  `id_mengajar` int NOT NULL AUTO_INCREMENT,
  `id_guru` int NOT NULL,
  `id_mapel` int NOT NULL,
  `id_kelas` int NOT NULL,
  `id_semester` int NOT NULL,
  PRIMARY KEY (`id_mengajar`),
  UNIQUE KEY `id_guru` (`id_guru`,`id_mapel`,`id_kelas`,`id_semester`),
  KEY `id_mapel` (`id_mapel`),
  KEY `id_kelas` (`id_kelas`),
  KEY `id_semester` (`id_semester`),
  CONSTRAINT `mengajar_ibfk_1` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `mengajar_ibfk_2` FOREIGN KEY (`id_mapel`) REFERENCES `mata_pelajaran` (`id_mapel`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `mengajar_ibfk_3` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `mengajar_ibfk_4` FOREIGN KEY (`id_semester`) REFERENCES `semester` (`id_semester`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jadwal_pelajaran` (
  `id_jadpal` int NOT NULL AUTO_INCREMENT,
  `id_mengajar` int NOT NULL,
  `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `ruangan` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id_jadpal`),
  KEY `id_mengajar` (`id_mengajar`),
  CONSTRAINT `jadwal_pelajaran_ibfk_1` FOREIGN KEY (`id_mengajar`) REFERENCES `mengajar` (`id_mengajar`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `absensi` (
  `id_absensi` int NOT NULL AUTO_INCREMENT,
  `id_siswa` int NOT NULL,
  `id_jadpal` int NOT NULL,
  `tanggal` date NOT NULL,
  `status` enum('Hadir','Izin','Sakit','Alpa') NOT NULL,
  `keterangan` text,
  PRIMARY KEY (`id_absensi`),
  UNIQUE KEY `id_siswa` (`id_siswa`,`id_jadpal`,`tanggal`),
  KEY `id_jadpal` (`id_jadpal`),
  CONSTRAINT `absensi_ibfk_1` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `absensi_ibfk_2` FOREIGN KEY (`id_jadpal`) REFERENCES `jadwal_pelajaran` (`id_jadpal`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nilai` (
  `id_nilai` int NOT NULL AUTO_INCREMENT,
  `id_siswa` int NOT NULL,
  `id_mengajar` int NOT NULL,
  `jenis_nilai` enum('Tugas','UH','UTS','UAS','Praktik') NOT NULL,
  `nama_penilaian` varchar(100) DEFAULT NULL,
  `nilai` decimal(5,2) NOT NULL,
  `tanggal` date DEFAULT NULL,
  PRIMARY KEY (`id_nilai`),
  KEY `id_siswa` (`id_siswa`),
  KEY `id_mengajar` (`id_mengajar`),
  CONSTRAINT `nilai_ibfk_1` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `nilai_ibfk_2` FOREIGN KEY (`id_mengajar`) REFERENCES `mengajar` (`id_mengajar`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengumuman` (
  `id_pengumuman` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `judul` varchar(200) NOT NULL,
  `isi` text NOT NULL,
  `tanggal_dibuat` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pengumuman`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `pengumuman_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. DATA DUMMY (Akun, Master Akademik, Relasi, Nilai, Absensi, Pengumuman)
-- Password default:
--   admin : admin123
--   guru  : guru123
--   siswa : siswa123
-- ============================================================================

INSERT INTO `users` (`id_user`, `username`, `password`, `role`, `status`) VALUES
(1, 'admin', '$2y$10$/guKkLXOIA27KjeojDJzI.HFDDhp/llDp8mijzr7cQbybUfDLdtAi', 'admin', 'aktif'),
(2, 'guru1', '$2y$10$lq27PiW4I0hKIddV/DABJumZgXCa2CydUdc2oVOr0/WB0XYH3Wm6y', 'guru', 'aktif'),
(3, 'guru2', '$2y$10$lq27PiW4I0hKIddV/DABJumZgXCa2CydUdc2oVOr0/WB0XYH3Wm6y', 'guru', 'aktif'),
(4, 'guru3', '$2y$10$lq27PiW4I0hKIddV/DABJumZgXCa2CydUdc2oVOr0/WB0XYH3Wm6y', 'guru', 'aktif'),
(5, 'guru4', '$2y$10$lq27PiW4I0hKIddV/DABJumZgXCa2CydUdc2oVOr0/WB0XYH3Wm6y', 'guru', 'aktif'),
(6, 'guru5', '$2y$10$lq27PiW4I0hKIddV/DABJumZgXCa2CydUdc2oVOr0/WB0XYH3Wm6y', 'guru', 'aktif'),
(7, 'siswa1', '$2y$10$DFojwgLzp4wW9/dt0jSpIey3Bz7vrrvQjzKKXBb0I3F.TUsHTDp3.', 'siswa', 'aktif'),
(8, 'siswa2', '$2y$10$DFojwgLzp4wW9/dt0jSpIey3Bz7vrrvQjzKKXBb0I3F.TUsHTDp3.', 'siswa', 'aktif'),
(9, 'siswa3', '$2y$10$DFojwgLzp4wW9/dt0jSpIey3Bz7vrrvQjzKKXBb0I3F.TUsHTDp3.', 'siswa', 'aktif'),
(10, 'siswa4', '$2y$10$DFojwgLzp4wW9/dt0jSpIey3Bz7vrrvQjzKKXBb0I3F.TUsHTDp3.', 'siswa', 'aktif'),
(11, 'siswa5', '$2y$10$DFojwgLzp4wW9/dt0jSpIey3Bz7vrrvQjzKKXBb0I3F.TUsHTDp3.', 'siswa', 'aktif'),
(12, 'siswa6', '$2y$10$DFojwgLzp4wW9/dt0jSpIey3Bz7vrrvQjzKKXBb0I3F.TUsHTDp3.', 'siswa', 'aktif');

INSERT INTO `guru` (`id_guru`, `id_user`, `nip`, `nama_guru`, `jenis_kelamin`, `email`, `no_hp`, `alamat`) VALUES
(1, 2, '198403122010011001', 'Budi Santoso, S.Pd.', 'L', 'budi.santoso@sekolah.sch.id', '081234567801', 'Jl. Merdeka No. 12, Bandung'),
(2, 3, '198706192011012004', 'Siti Aminah, M.Pd.', 'P', 'siti.aminah@sekolah.sch.id', '081234567802', 'Jl. Diponegoro No. 45, Bandung'),
(3, 4, '199001252015031002', 'Ahmad Fauzi, S.Kom.', 'L', 'ahmad.fauzi@sekolah.sch.id', '081234567803', 'Jl. Ahmad Yani No. 88, Bandung'),
(4, 5, '198911082014022003', 'Dewi Lestari, S.Si.', 'P', 'dewi.lestari@sekolah.sch.id', '081234567804', 'Jl. Asia Afrika No. 19, Bandung'),
(5, 6, '199205142019031007', 'Rizky Pratama, S.Pd.', 'L', 'rizky.pratama@sekolah.sch.id', '081234567805', 'Jl. Cihampelas No. 31, Bandung');

INSERT INTO `jurusan` (`id_jurusan`, `kode_jurusan`, `nama_jurusan`, `keterangan`) VALUES
(1, 'IPA', 'Ilmu Pengetahuan Alam', 'Pemfokusan sains eksakta: Matematika, Fisika, Kimia, dan Biologi.'),
(2, 'IPS', 'Ilmu Pengetahuan Sosial', 'Pemfokusan kajian sosial: Ekonomi, Geografi, Sosiologi, dan Sejarah.'),
(3, 'RPL', 'Rekayasa Perangkat Lunak', 'Kompetensi keahlian pemrograman web, basis data, dan rekayasa aplikasi.');

INSERT INTO `kelas` (`id_kelas`, `id_jurusan`, `id_guru`, `nama_kelas`, `tingkat`) VALUES
(1, 1, 1, 'X IPA 1', 'X'),
(2, 1, 4, 'XI IPA 1', 'XI'),
(3, 2, 2, 'X IPS 1', 'X'),
(4, 2, 5, 'XI IPS 1', 'XI'),
(5, 3, 3, 'XII RPL 1', 'XII'),
(6, 3, 1, 'X RPL 1', 'X');

INSERT INTO `siswa` (`id_siswa`, `id_user`, `id_kelas`, `nis`, `nisn`, `nama_siswa`, `jenis_kelamin`, `tanggal_lahir`, `alamat`, `no_hp`, `status`) VALUES
(1, 7, 1, '20261001', '0089123401', 'Andi Wijaya', 'L', '2010-03-14', 'Jl. Setiabudi No. 14, Bandung', '085211001001', 'aktif'),
(2, 8, 1, '20261002', '0089123402', 'Nadia Putri Maharani', 'P', '2010-07-22', 'Jl. Dago Pakar No. 8, Bandung', '085211001002', 'aktif'),
(3, 9, 1, '20261003', '0089123403', 'Dimas Saputra', 'L', '2010-01-09', 'Jl. Sukajadi No. 72, Bandung', '085211001003', 'aktif'),
(4, 10, 2, '20251004', '0079123404', 'Citra Kirana Dewi', 'P', '2009-05-18', 'Jl. Buah Batu No. 110, Bandung', '085211001004', 'aktif'),
(5, 11, 5, '20241005', '0069123405', 'Fajar Nugroho', 'L', '2008-11-02', 'Jl. Antapani No. 27, Bandung', '085211001005', 'aktif'),
(6, 12, 3, '20261006', '0089123406', 'Rina Marlina', 'P', '2010-09-30', 'Jl. Pasteur No. 51, Bandung', '085211001006', 'aktif'),
(7, NULL, 1, '20261007', '0089123407', 'Bagas Pratama', 'L', '2010-04-11', 'Jl. Cibaduyut No. 33, Bandung', '085211001007', 'aktif'),
(8, NULL, 2, '20251008', '0079123408', 'Salsa Azzahra', 'P', '2009-08-15', 'Jl. Kopo No. 92, Bandung', '085211001008', 'aktif'),
(9, NULL, 3, '20261009', '0089123409', 'Hendra Kusuma', 'L', '2010-02-27', 'Jl. Cibiru No. 18, Bandung', '085211001009', 'aktif'),
(10, NULL, 4, '20251010', '0079123410', 'Maya Safitri', 'P', '2009-12-05', 'Jl. Lengkong No. 60, Bandung', '085211001010', 'aktif'),
(11, NULL, 5, '20241011', '0069123411', 'Rafi Ramadhan', 'L', '2008-06-21', 'Jl. Arcamanik No. 40, Bandung', '085211001011', 'aktif'),
(12, NULL, 6, '20261012', '0089123412', 'Intan Permata Sari', 'P', '2010-10-12', 'Jl. Cicendo No. 25, Bandung', '085211001012', 'aktif');

INSERT INTO `tahun_ajaran` (`id_tahaj`, `nama_tahun`, `tanggal_mulai`, `tanggal_selesai`, `status`) VALUES
(1, '2025/2026', '2025-07-14', '2026-06-20', 'nonaktif'),
(2, '2026/2027', '2026-07-13', '2027-06-19', 'aktif');

INSERT INTO `semester` (`id_semester`, `id_tahaj`, `nama_semester`, `status`) VALUES
(1, 1, 'Ganjil', 'nonaktif'),
(2, 1, 'Genap', 'nonaktif'),
(3, 2, 'Ganjil', 'aktif'),
(4, 2, 'Genap', 'nonaktif');

INSERT INTO `mata_pelajaran` (`id_mapel`, `kode_mapel`, `nama_mapel`, `deskripsi`) VALUES
(1, 'MTK-01', 'Matematika Wajib', 'Aljabar, fungsi, trigonometri, dan kalkulus dasar.'),
(2, 'BIN-01', 'Bahasa Indonesia', 'Literasi teks akademik, sastra, dan penulisan ilmiah.'),
(3, 'BIG-01', 'Bahasa Inggris', 'Reading comprehension, grammar, dan komunikasi akademik.'),
(4, 'FIS-01', 'Fisika', 'Mekanika, termodinamika, gelombang, dan kelistrikan.'),
(5, 'KIM-01', 'Kimia', 'Struktur atom, stoikiometri, dan reaksi kimia.'),
(6, 'INF-01', 'Pemrograman Web & Basis Data', 'HTML, CSS, PHP, JavaScript, dan desain database relasional.'),
(7, 'EKO-01', 'Ekonomi', 'Konsep ekonomi mikro, makro, dan akuntansi dasar.'),
(8, 'PKN-01', 'Pendidikan Pancasila', 'Wawasan kebangsaan, konstitusi, dan kewarganegaraan.');

INSERT INTO `mengajar` (`id_mengajar`, `id_guru`, `id_mapel`, `id_kelas`, `id_semester`) VALUES
(1, 1, 1, 1, 3),
(2, 2, 2, 1, 3),
(3, 4, 4, 1, 3),
(4, 3, 6, 1, 3),
(5, 5, 3, 1, 3),
(6, 1, 1, 2, 3),
(7, 4, 5, 2, 3),
(8, 2, 7, 3, 3),
(9, 3, 6, 5, 3),
(10, 5, 8, 3, 3),
(11, 1, 1, 1, 2);

INSERT INTO `jadwal_pelajaran` (`id_jadpal`, `id_mengajar`, `hari`, `jam_mulai`, `jam_selesai`, `ruangan`) VALUES
(1, 1, 'Senin', '07:00:00', '08:30:00', 'Ruang 101'),
(2, 2, 'Senin', '08:45:00', '10:15:00', 'Ruang 101'),
(3, 3, 'Selasa', '07:00:00', '08:30:00', 'Lab Fisika'),
(4, 4, 'Rabu', '09:00:00', '10:30:00', 'Lab Komputer 1'),
(5, 5, 'Kamis', '07:00:00', '08:30:00', 'Ruang 101'),
(6, 6, 'Selasa', '09:00:00', '10:30:00', 'Ruang 201'),
(7, 7, 'Rabu', '07:00:00', '08:30:00', 'Lab Kimia'),
(8, 8, 'Senin', '10:30:00', '12:00:00', 'Ruang 103'),
(9, 9, 'Jumat', '07:30:00', '09:30:00', 'Lab RPL'),
(10, 10, 'Kamis', '09:00:00', '10:30:00', 'Ruang 103');

INSERT INTO `absensi` (`id_absensi`, `id_siswa`, `id_jadpal`, `tanggal`, `status`, `keterangan`) VALUES
(1, 1, 1, '2026-11-30', 'Hadir', 'Tepat waktu'),
(2, 2, 1, '2026-11-30', 'Hadir', 'Tepat waktu'),
(3, 3, 1, '2026-11-30', 'Izin', 'Mengikuti lomba olimpiade sains'),
(4, 7, 1, '2026-11-30', 'Hadir', NULL),
(5, 1, 2, '2026-11-30', 'Hadir', NULL),
(6, 2, 2, '2026-11-30', 'Sakit', 'Surat keterangan dokter'),
(7, 3, 2, '2026-11-30', 'Hadir', NULL),
(8, 7, 2, '2026-11-30', 'Alpa', 'Tanpa keterangan'),
(9, 1, 3, '2026-12-01', 'Hadir', NULL),
(10, 2, 3, '2026-12-01', 'Hadir', NULL),
(11, 3, 3, '2026-12-01', 'Hadir', NULL),
(12, 1, 4, '2026-12-02', 'Hadir', NULL);

INSERT INTO `nilai` (`id_nilai`, `id_siswa`, `id_mengajar`, `jenis_nilai`, `nama_penilaian`, `nilai`, `tanggal`) VALUES
(1, 1, 1, 'Tugas', 'Tugas 1 - Persamaan Kuadrat', 88.50, '2026-09-10'),
(2, 1, 1, 'UH', 'Ulangan Harian 1', 90.00, '2026-09-24'),
(3, 1, 1, 'UTS', 'Penilaian Tengah Semester Ganjil', 86.00, '2026-10-15'),
(4, 2, 1, 'Tugas', 'Tugas 1 - Persamaan Kuadrat', 92.00, '2026-09-10'),
(5, 2, 1, 'UH', 'Ulangan Harian 1', 94.00, '2026-09-24'),
(6, 2, 1, 'UTS', 'Penilaian Tengah Semester Ganjil', 91.50, '2026-10-15'),
(7, 3, 1, 'Tugas', 'Tugas 1 - Persamaan Kuadrat', 80.00, '2026-09-10'),
(8, 1, 2, 'Tugas', 'Resensi Buku Nonfiksi', 87.00, '2026-09-18'),
(9, 1, 2, 'UTS', 'UTS Bahasa Indonesia', 89.00, '2026-10-16'),
(10, 1, 3, 'Praktik', 'Praktikum Hukum Newton', 91.00, '2026-10-02'),
(11, 1, 4, 'Praktik', 'Proyek Web CRUD PHP', 95.00, '2026-11-05'),
(12, 1, 11, 'UAS', 'UAS Matematika Semester Genap', 88.00, '2026-06-08');

INSERT INTO `pengumuman` (`id_pengumuman`, `id_user`, `judul`, `isi`, `tanggal_dibuat`) VALUES
(1, 1, 'Jadwal Penilaian Akhir Semester (PAS) Ganjil 2026/2027', 'Diberitahukan kepada seluruh guru dan siswa bahwa Penilaian Akhir Semester Ganjil Tahun Ajaran 2026/2027 akan dilaksanakan mulai tanggal 7 Desember hingga 15 Desember 2026. Seluruh siswa wajib membawa kartu peserta ujian dan hadir 15 menit sebelum ujian dimulai.', '2026-12-01 01:30:00'),
(2, 1, 'Batas Akhir Penginputan Nilai Rapor oleh Guru Pengampu', 'Kepada Bapak/Ibu Guru pengampu mata pelajaran, dimohon untuk melengkapi seluruh nilai Tugas, UH, UTS, UAS, dan Praktik paling lambat 18 Desember 2026 melalui portal SIAKAD Guru agar proses cetak rapor berjalan tepat waktu.', '2026-12-03 03:00:00'),
(3, 1, 'Pekan Literasi dan Pameran Proyek Inovasi Siswa', 'SMA Nusantara akan menyelenggarakan Pekan Literasi dan Pameran Proyek Inovasi pada minggu ketiga bulan Desember di Aula Utama. Perwakilan kelas X, XI, dan XII diharapkan berkoordinasi dengan wali kelas masing-masing.', '2026-12-05 02:15:00');

COMMIT;
