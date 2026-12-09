# SIAKAD Sekolah — Sistem Informasi Akademik (PHP Native + MySQL + Bootstrap 5)

## 1. Struktur Folder Project

```text
siakad_sekolah/
├── index.php                 # Portal akademik terpadu (halaman utama sebelum login)
├── login.php                 # Halaman login terpadu (role ditentukan dari database)
├── config/
│   └── database.php          # Koneksi MySQL (mysqli), session, CSRF, pagination, helpers
├── auth/
│   ├── cek_login.php         # Middleware autentikasi & otorisasi berbasis role
│   ├── login_process.php     # Pemroses login (password_verify + session_regenerate_id)
│   └── logout.php            # Penghapusan session aman
├── includes/
│   ├── header.php            # Head HTML, Bootstrap 5.3, Bootstrap Icons, Google Fonts
│   ├── sidebar.php           # Sidebar navigasi dinamis sesuai role (admin/guru/siswa)
│   ├── navbar.php            # Topbar, periode aktif, notifikasi pengumuman, profil menu
│   └── footer.php            # Footer, modal konfirmasi hapus global, Chart.js & app.js
├── admin/
│   ├── dashboard.php         # Statistik sekolah, grafik Chart.js, ringkasan kelas & pengumuman
│   ├── guru.php              # CRUD Guru + pembuatan akun login opsional (transaksi DB)
│   ├── siswa.php             # CRUD Siswa + filter kelas/status + pembuatan akun opsional
│   ├── jurusan.php           # CRUD Jurusan
│   ├── kelas.php             # CRUD Kelas & pengaturan Wali Kelas
│   ├── mapel.php             # CRUD Mata Pelajaran
│   ├── tahun_ajaran.php      # Manajemen Tahun Ajaran & aktivasi Semester (transaksi DB)
│   ├── mengajar.php          # Pengaturan Guru Pengampu Mata Pelajaran per kelas/semester
│   ├── jadwal.php            # Pengaturan Jadwal Pelajaran + deteksi bentrok jadwal
│   ├── laporan.php           # Laporan Nilai & Rekap Absensi + Unduh CSV & Cetak
│   ├── pengumuman.php        # CRUD Pengumuman Sekolah
│   └── users.php             # Manajemen Akun Pengguna, role, status, & reset password
├── guru/
│   ├── dashboard.php         # Dashboard Guru, jadwal mengajar, grafik rata-rata nilai
│   ├── profil.php            # Profil pribadi Guru & ubah kata sandi
│   ├── kelas_saya.php        # Daftar kelas & mapel yang diajar
│   ├── jadwal.php            # Jadwal mengajar pribadi
│   ├── siswa.php             # Daftar siswa khusus kelas yang diajar/diwalikan
│   ├── nilai.php             # Input nilai batch (transaksi DB), ubah & hapus nilai ampuannya
│   ├── absensi.php           # Input absensi Hadir/Izin/Sakit/Alpa & rekap per pertemuan
│   └── pengumuman.php        # Membaca pengumuman sekolah
├── siswa/
│   ├── dashboard.php         # Dashboard Siswa, grafik nilai, jadwal kelas, pengumuman
│   ├── profil.php            # Profil pribadi Siswa & ubah kata sandi
│   ├── kelas.php             # Informasi kelas, wali kelas, & daftar teman sekelas
│   ├── jadwal.php            # Jadwal pelajaran kelas per semester
│   ├── nilai.php             # Ringkasan & rincian nilai berdasarkan mapel & semester
│   ├── absensi.php           # Ringkasan & riwayat absensi pribadi
│   └── pengumuman.php        # Membaca pengumuman sekolah
├── assets/
│   ├── css/style.css         # Desain tema Navy Blue, Putih, & Biru Muda
│   ├── js/app.js             # Validasi, toggle password, modal konfirmasi hapus, drawer
│   └── img/school-crest.svg  # Logo sekolah
└── database/
    ├── siakad_sekolah.sql    # SQL lengkap (13 tabel, PK, FK, & data dummy)
    └── generate_hash.php     # Utility pembuat password_hash() Bcrypt
```

---

## 2. Akun Dummy & Pembuatan Password Hash

Semua akun dummy di `database/siakad_sekolah.sql` menggunakan `password_hash(..., PASSWORD_BCRYPT)`:

| Role | Username | Password | Pemilik |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin` | `admin123` | Administrator Sistem |
| **Guru** | `guru1` | `guru123` | Budi Santoso, S.Pd. (Wali Kelas X IPA 1) |
| **Guru** | `guru2` | `guru123` | Siti Aminah, M.Pd. (Wali Kelas X IPS 1) |
| **Guru** | `guru3` | `guru123` | Ahmad Fauzi, S.Kom. (Wali Kelas XII RPL 1) |
| **Siswa** | `siswa1` | `siswa123` | Andi Wijaya (Kelas X IPA 1) |
| **Siswa** | `siswa2` | `siswa123` | Nadia Putri Maharani (Kelas X IPA 1) |
| **Siswa** | `siswa4` | `siswa123` | Citra Kirana Dewi (Kelas XI IPA 1) |

### Cara Membuat Password Hash Sendiri
1. **Melalui Terminal / CLI PHP**:
   ```bash
   php -r "echo password_hash('password_baru', PASSWORD_BCRYPT) . PHP_EOL;"
   ```
   Atau jalankan utility yang sudah disediakan:
   ```bash
   php database/generate_hash.php password_baru
   ```
2. **Melalui Browser**:
   Buka `http://localhost/siakad_sekolah/database/generate_hash.php`, masukkan password plaintext, lalu salin hasil hash ke kolom `password` pada tabel `users`.

---

## 3. Panduan Instalasi & Menjalankan Project

### A. Menggunakan Laragon (Windows)
1. Salin seluruh isi folder project (`index.php`, `config/`, `auth/`, `includes/`, `admin/`, `guru/`, `siswa/`, `assets/`, `database/`) ke dalam folder:
   `C:\laragon\www\siakad_sekolah\`
2. Buka **Laragon**, klik tombol **Start All** (pastikan Apache/Nginx dan MySQL berjalan).
3. Klik tombol **Database** (HeidiSQL atau phpMyAdmin), lalu impor file `database/siakad_sekolah.sql`.
   - Alternatif via Terminal Laragon:
     ```bash
     mysql -u root < C:\laragon\www\siakad_sekolah\database\siakad_sekolah.sql
     ```
4. Periksa konfigurasi di `config/database.php`:
   - Default Laragon: host `localhost`, user `root`, password kosong `""`, database `siakad_sekolah`.
5. Buka browser dan akses:
   - `http://localhost/siakad_sekolah/` atau `http://siakad_sekolah.test/`

### B. Menggunakan XAMPP (Windows / macOS / Linux)
1. Salin folder project ke:
   - Windows: `C:\xampp\htdocs\siakad_sekolah\`
   - macOS/Linux: `/opt/lampp/htdocs/siakad_sekolah/`
2. Buka **XAMPP Control Panel**, aktifkan module **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`.
4. Klik menu **Import**, pilih file `database/siakad_sekolah.sql`, lalu klik **Go / Import** (script sudah menyertakan `CREATE DATABASE IF NOT EXISTS siakad_sekolah`).
5. Pastikan kredensial di `config/database.php` sesuai dengan MySQL XAMPP Anda (`root` tanpa password secara default).
6. Akses aplikasi melalui browser di:
   `http://localhost/siakad_sekolah/`
