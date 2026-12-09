import React, { useMemo, useState } from 'react';
import {
  ArrowLeft,
  ArrowRight,
  Award,
  BookOpen,
  Building2,
  Check,
  ClipboardCheck,
  Clock,
  Copy,
  Database,
  Eye,
  EyeOff,
  FolderTree,
  Globe,
  GraduationCap,
  LayoutDashboard,
  LogOut,
  Megaphone,
  Search,
  ShieldCheck,
  Terminal,
  UserCheck,
  Users,
} from 'lucide-react';

type Role = 'admin' | 'guru' | 'siswa';
type AppView = 'portal' | 'login' | 'dashboard';
type DashboardTab = 'overview' | 'data' | 'setup';

interface DemoAccount {
  username: string;
  password: string;
  role: Role;
  name: string;
  subtitle: string;
  hash: string;
}

const DEMO_ACCOUNTS: DemoAccount[] = [
  {
    username: 'admin',
    password: 'admin123',
    role: 'admin',
    name: 'Administrator',
    subtitle: 'Hak akses penuh master data, jadwal, laporan & akun',
    hash: '$2y$10$/guKkLXOIA27KjeojDJzI.HFDDhp/llDp8mijzr7cQbybUfDLdtAi',
  },
  {
    username: 'guru1',
    password: 'guru123',
    role: 'guru',
    name: 'Budi Santoso, S.Pd.',
    subtitle: 'Guru Matematika Wajib · Wali Kelas X IPA 1',
    hash: '$2y$10$lq27PiW4I0hKIddV/DABJumZgXCa2CydUdc2oVOr0/WB0XYH3Wm6y',
  },
  {
    username: 'siswa1',
    password: 'siswa123',
    role: 'siswa',
    name: 'Andi Wijaya',
    subtitle: 'NIS 20261001 · Kelas X IPA 1',
    hash: '$2y$10$DFojwgLzp4wW9/dt0jSpIey3Bz7vrrvQjzKKXBb0I3F.TUsHTDp3.',
  },
];

const MAJORS = [
  {
    kode: 'IPA',
    nama: 'Ilmu Pengetahuan Alam',
    ket: 'Pemfokusan sains eksakta: Matematika, Fisika, Kimia, dan Biologi.',
  },
  {
    kode: 'IPS',
    nama: 'Ilmu Pengetahuan Sosial',
    ket: 'Pemfokusan kajian sosial: Ekonomi, Geografi, Sosiologi, dan Sejarah.',
  },
  {
    kode: 'RPL',
    nama: 'Rekayasa Perangkat Lunak',
    ket: 'Kompetensi keahlian pemrograman web, basis data, dan rekayasa aplikasi.',
  },
];

const FOLDER_TREE = `siakad_sekolah/
├── index.php                 # Portal akademik terpadu (sebelum login)
├── login.php                 # Halaman login terpadu (role dari database)
├── README_INSTALASI.md       # Panduan Laragon / XAMPP
├── config/
│   └── database.php          # Koneksi mysqli, session, CSRF, pagination
├── auth/
│   ├── cek_login.php         # Proteksi session & role-based access
│   ├── login_process.php     # Autentikasi password_verify()
│   └── logout.php            # Hancurkan session
├── includes/
│   ├── header.php            # Bootstrap 5.3 + Plus Jakarta Sans
│   ├── sidebar.php           # Navigasi dinamis Admin / Guru / Siswa
│   ├── navbar.php            # Topbar + notifikasi pengumuman DB
│   └── footer.php            # Modal hapus global + Chart.js
├── admin/                    # 12 halaman manajemen Administrator
├── guru/                     # 8 halaman portal Guru Pengampu
├── siswa/                    # 7 halaman portal Siswa
├── assets/                   # CSS custom Navy/Sky, JS, SVG crest
└── database/
    ├── siakad_sekolah.sql    # 13 tabel + FK + data dummy siap impor
    └── generate_hash.php     # Generator hash Bcrypt`;

const SAMPLE_STUDENTS = [
  { nis: '20261001', nisn: '0089123401', nama: 'Andi Wijaya', kelas: 'X IPA 1', rata: 89.5, hadir: '96%', status: 'Aktif' },
  { nis: '20261002', nisn: '0089123402', nama: 'Nadia Putri Maharani', kelas: 'X IPA 1', rata: 92.5, hadir: '98%', status: 'Aktif' },
  { nis: '20261003', nisn: '0089123403', nama: 'Dimas Saputra', kelas: 'X IPA 1', rata: 81.0, hadir: '90%', status: 'Aktif' },
  { nis: '20251004', nisn: '0079123404', nama: 'Citra Kirana Dewi', kelas: 'XI IPA 1', rata: 90.2, hadir: '95%', status: 'Aktif' },
  { nis: '20241005', nisn: '0069123405', nama: 'Fajar Nugroho', kelas: 'XII RPL 1', rata: 93.4, hadir: '97%', status: 'Aktif' },
  { nis: '20261006', nisn: '0089123406', nama: 'Rina Marlina', kelas: 'X IPS 1', rata: 85.8, hadir: '94%', status: 'Aktif' },
];

const SAMPLE_SCHEDULE = [
  { hari: 'Senin', jam: '07:00 - 08:30', kelas: 'X IPA 1', mapel: 'Matematika Wajib', guru: 'Budi Santoso, S.Pd.', ruang: 'Ruang 101' },
  { hari: 'Senin', jam: '08:45 - 10:15', kelas: 'X IPA 1', mapel: 'Bahasa Indonesia', guru: 'Siti Aminah, M.Pd.', ruang: 'Ruang 101' },
  { hari: 'Selasa', jam: '07:00 - 08:30', kelas: 'X IPA 1', mapel: 'Fisika', guru: 'Dewi Lestari, S.Si.', ruang: 'Lab Fisika' },
  { hari: 'Rabu', jam: '09:00 - 10:30', kelas: 'X IPA 1', mapel: 'Pemrograman Web & Basis Data', guru: 'Ahmad Fauzi, S.Kom.', ruang: 'Lab Komputer 1' },
  { hari: 'Jumat', jam: '07:30 - 09:30', kelas: 'XII RPL 1', mapel: 'Pemrograman Web & Basis Data', guru: 'Ahmad Fauzi, S.Kom.', ruang: 'Lab RPL' },
];

const ANNOUNCEMENTS = [
  {
    judul: 'Jadwal Penilaian Akhir Semester (PAS) Ganjil 2026/2027',
    tanggal: '01 Des 2026',
    penulis: 'admin',
    isi: 'Penilaian Akhir Semester Ganjil Tahun Ajaran 2026/2027 dilaksanakan tanggal 7–15 Desember 2026. Seluruh siswa wajib membawa kartu peserta ujian dan hadir 15 menit sebelum ujian dimulai.',
  },
  {
    judul: 'Batas Akhir Penginputan Nilai Rapor oleh Guru Pengampu',
    tanggal: '03 Des 2026',
    penulis: 'admin',
    isi: 'Bapak/Ibu Guru pengampu mata pelajaran dimohon melengkapi nilai Tugas, UH, UTS, UAS, dan Praktik paling lambat 18 Desember 2026 melalui portal SIAKAD.',
  },
  {
    judul: 'Pekan Literasi dan Pameran Proyek Inovasi Siswa',
    tanggal: '05 Des 2026',
    penulis: 'admin',
    isi: 'SMA Nusantara menyelenggarakan Pekan Literasi dan Pameran Proyek Inovasi pada minggu ketiga bulan Desember di Aula Utama.',
  },
];

export default function App() {
  const [view, setView] = useState<AppView>('portal');
  const [loggedAccount, setLoggedAccount] = useState<DemoAccount | null>(null);
  const [username, setUsername] = useState('admin');
  const [password, setPassword] = useState('admin123');
  const [showPass, setShowPass] = useState(false);
  const [loginError, setLoginError] = useState('');
  const [activeTab, setActiveTab] = useState<DashboardTab>('overview');
  const [searchTerm, setSearchTerm] = useState('');
  const [announcementFilter, setAnnouncementFilter] = useState('');
  const [copiedId, setCopiedId] = useState<string | null>(null);

  const filteredStudents = useMemo(() => {
    const q = searchTerm.trim().toLowerCase();
    if (!q) return SAMPLE_STUDENTS;
    return SAMPLE_STUDENTS.filter(
      (s) =>
        s.nama.toLowerCase().includes(q) ||
        s.nis.toLowerCase().includes(q) ||
        s.kelas.toLowerCase().includes(q),
    );
  }, [searchTerm]);

  const filteredAnnouncements = useMemo(() => {
    const q = announcementFilter.trim().toLowerCase();
    if (!q) return ANNOUNCEMENTS;
    return ANNOUNCEMENTS.filter(
      (a) => a.judul.toLowerCase().includes(q) || a.isi.toLowerCase().includes(q),
    );
  }, [announcementFilter]);

  function handleLogin(e: React.FormEvent) {
    e.preventDefault();
    const matched = DEMO_ACCOUNTS.find(
      (acc) => acc.username === username.trim() && acc.password === password,
    );
    if (!matched) {
      setLoginError('Username atau kata sandi tidak sesuai akun uji coba.');
      return;
    }
    setLoginError('');
    setLoggedAccount(matched);
    setActiveTab('overview');
    setView('dashboard');
  }

  function handleLogout() {
    setLoggedAccount(null);
    setView('portal');
  }

  function copyText(id: string, text: string) {
    navigator.clipboard.writeText(text);
    setCopiedId(id);
    window.setTimeout(() => setCopiedId(null), 1800);
  }

  // 1. PORTAL TERPADU (Satu portal utama sebelum login, bukan per role)
  if (view === 'portal') {
    return (
      <div className="min-h-screen flex flex-col bg-[#F8FAFC]">
        {/* Top Bar 3 Zona */}
        <header className="bg-white border-b border-slate-200 sticky top-0 z-20">
          <div className="max-w-6xl mx-auto px-5 py-3.5 flex items-center justify-between gap-8">
            <a href="#beranda" className="flex items-center gap-2.5 text-[#0B1F3A] font-bold text-base whitespace-nowrap shrink-0">
              <img src="/assets/img/school-crest.svg" alt="Logo Sekolah" className="w-8 h-8" />
              <span>SMA Nusantara</span>
            </a>

            <nav className="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
              <a href="#beranda" className="hover:text-[#0B1F3A] transition-colors whitespace-nowrap shrink-0">Beranda</a>
              <a href="#jurusan" className="hover:text-[#0B1F3A] transition-colors whitespace-nowrap shrink-0">Program Jurusan</a>
              <a href="#pengumuman" className="hover:text-[#0B1F3A] transition-colors whitespace-nowrap shrink-0">Pengumuman</a>
              <a href="#jadwal" className="hover:text-[#0B1F3A] transition-colors whitespace-nowrap shrink-0">Jadwal Aktif</a>
            </nav>

            <div className="shrink-0">
              {loggedAccount ? (
                <button
                  type="button"
                  onClick={() => setView('dashboard')}
                  className="inline-flex items-center gap-1.5 rounded-lg bg-[#0B1F3A] hover:bg-[#132D52] text-white text-xs font-semibold px-4 py-2 transition-colors whitespace-nowrap"
                >
                  <LayoutDashboard className="w-3.5 h-3.5" />
                  <span>Buka Dashboard</span>
                </button>
              ) : (
                <button
                  type="button"
                  onClick={() => setView('login')}
                  className="inline-flex items-center gap-1.5 rounded-lg bg-[#0B1F3A] hover:bg-[#132D52] text-white text-xs font-semibold px-4 py-2 transition-colors whitespace-nowrap"
                >
                  <span>Masuk SIAKAD</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </button>
              )}
            </div>
          </div>
        </header>

        {/* Hero Section */}
        <section id="beranda" className="bg-gradient-to-br from-[#09182E] via-[#0B1F3A] to-[#12335E] text-white py-14 md:py-20">
          <div className="max-w-6xl mx-auto px-5 grid lg:grid-cols-12 gap-8 items-center">
            <div className="lg:col-span-7">
              <p className="text-sky-400 text-xs font-semibold mb-2.5">
                Portal Akademik Terpadu · TA 2026/2027 · Semester Ganjil
              </p>
              <h1 className="text-3xl md:text-5xl font-bold tracking-tight leading-tight mb-4" style={{ textWrap: 'balance' }}>
                Sistem Informasi Akademik SMA Nusantara
              </h1>
              <p className="text-slate-300 text-sm md:text-base leading-relaxed max-w-xl mb-7">
                Satu portal resmi untuk seluruh warga sekolah. Akses informasi akademik, pengumuman resmi, jadwal pelajaran, penilaian, dan kehadiran siswa melalui satu pintu masuk.
              </p>
              <div className="flex flex-wrap items-center gap-3">
                <button
                  type="button"
                  onClick={() => setView(loggedAccount ? 'dashboard' : 'login')}
                  className="inline-flex items-center gap-2 rounded-lg bg-sky-500 hover:bg-sky-600 text-white font-semibold text-sm px-5 py-2.5 transition-colors"
                >
                  <span>{loggedAccount ? 'Buka Dashboard Saya' : 'Masuk ke SIAKAD'}</span>
                  <ArrowRight className="w-4 h-4" />
                </button>
                <a
                  href="#pengumuman"
                  className="inline-flex items-center rounded-lg border border-white/25 hover:bg-white/10 text-white text-sm font-medium px-5 py-2.5 transition-colors"
                >
                  Lihat Pengumuman
                </a>
              </div>
            </div>

            <div className="lg:col-span-5">
              <div className="bg-white text-slate-900 rounded-2xl p-5 border border-slate-200">
                <div className="font-bold text-sm text-[#0B1F3A] mb-0.5">Ringkasan Akademik Sekolah</div>
                <div className="text-xs text-slate-500 mb-4">Data aktual tahun ajaran 2026/2027</div>
                <div className="grid grid-cols-2 gap-3">
                  <div className="rounded-xl border border-slate-200 p-3.5">
                    <div className="text-xs text-slate-500">Siswa Aktif</div>
                    <div className="text-2xl font-bold text-[#0B1F3A] tabular-nums mt-0.5">12</div>
                  </div>
                  <div className="rounded-xl border border-slate-200 p-3.5">
                    <div className="text-xs text-slate-500">Tenaga Pendidik</div>
                    <div className="text-2xl font-bold text-[#0B1F3A] tabular-nums mt-0.5">5</div>
                  </div>
                  <div className="rounded-xl border border-slate-200 p-3.5">
                    <div className="text-xs text-slate-500">Rombongan Kelas</div>
                    <div className="text-2xl font-bold text-[#0B1F3A] tabular-nums mt-0.5">6</div>
                  </div>
                  <div className="rounded-xl border border-slate-200 p-3.5">
                    <div className="text-xs text-slate-500">Mata Pelajaran</div>
                    <div className="text-2xl font-bold text-[#0B1F3A] tabular-nums mt-0.5">8</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>

        {/* Program Jurusan */}
        <section id="jurusan" className="py-12 bg-white border-b border-slate-200">
          <div className="max-w-6xl mx-auto px-5">
            <div className="mb-6">
              <p className="text-sky-600 text-xs font-semibold mb-1">Kurikulum &amp; Peminatan</p>
              <h2 className="text-xl font-bold text-[#0B1F3A]">Program Jurusan Sekolah</h2>
            </div>
            <div className="grid md:grid-cols-3 gap-4">
              {MAJORS.map((m, idx) => (
                <div key={m.kode} className="rounded-xl border border-slate-200 bg-[#F8FAFC] p-5">
                  <div className="font-mono text-xs text-slate-500 mb-1.5">
                    0{idx + 1} · {m.kode}
                  </div>
                  <h3 className="text-base font-bold text-[#0B1F3A] mb-2">{m.nama}</h3>
                  <p className="text-xs text-slate-600 leading-relaxed">{m.ket}</p>
                </div>
              ))}
            </div>
          </div>
        </section>

        {/* Pengumuman Sekolah */}
        <section id="pengumuman" className="py-12">
          <div className="max-w-6xl mx-auto px-5">
            <div className="flex flex-wrap items-end justify-between gap-4 mb-6">
              <div>
                <p className="text-sky-600 text-xs font-semibold mb-1">Informasi Resmi</p>
                <h2 className="text-xl font-bold text-[#0B1F3A]">Pengumuman Sekolah</h2>
              </div>
              <div className="relative w-full sm:w-64">
                <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                <input
                  type="text"
                  value={announcementFilter}
                  onChange={(e) => setAnnouncementFilter(e.target.value)}
                  placeholder="Cari pengumuman..."
                  className="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 py-1.5 text-xs focus:outline-none focus:border-sky-500"
                />
              </div>
            </div>

            <div className="grid md:grid-cols-3 gap-4">
              {filteredAnnouncements.map((a, i) => (
                <article key={i} className="bg-white rounded-xl border border-slate-200 p-5 flex flex-col">
                  <div className="text-xs text-slate-400 mb-2">
                    {a.tanggal} · oleh {a.penulis}
                  </div>
                  <h3 className="text-sm font-bold text-[#0B1F3A] mb-2 leading-snug">{a.judul}</h3>
                  <p className="text-xs text-slate-600 leading-relaxed flex-1">{a.isi}</p>
                </article>
              ))}
              {filteredAnnouncements.length === 0 && (
                <div className="md:col-span-3 bg-white rounded-xl border border-slate-200 p-6 text-center text-xs text-slate-500">
                  Tidak ada pengumuman yang cocok dengan pencarian Anda.
                </div>
              )}
            </div>
          </div>
        </section>

        {/* Jadwal Pelajaran Ringkas */}
        <section id="jadwal" className="py-12 bg-white border-t border-slate-200">
          <div className="max-w-6xl mx-auto px-5">
            <div className="flex flex-wrap items-center justify-between gap-4 mb-6">
              <div>
                <p className="text-sky-600 text-xs font-semibold mb-1">Agenda Pembelajaran</p>
                <h2 className="text-xl font-bold text-[#0B1F3A]">Jadwal Pelajaran Semester Ganjil</h2>
              </div>
              <button
                type="button"
                onClick={() => setView(loggedAccount ? 'dashboard' : 'login')}
                className="rounded-lg border border-slate-300 px-3.5 py-1.5 text-xs font-medium text-[#0B1F3A] hover:bg-slate-50"
              >
                {loggedAccount ? 'Lihat di Dashboard' : 'Masuk untuk Akses Lengkap'}
              </button>
            </div>

            <div className="border border-slate-200 rounded-xl overflow-hidden">
              <div className="overflow-x-auto">
                <table className="w-full text-sm">
                  <thead className="bg-slate-50 text-xs text-slate-500 border-b border-slate-200">
                    <tr>
                      <th className="text-left px-4 py-3 font-semibold">Hari &amp; Jam</th>
                      <th className="text-left px-4 py-3 font-semibold">Kelas</th>
                      <th className="text-left px-4 py-3 font-semibold">Mata Pelajaran</th>
                      <th className="text-left px-4 py-3 font-semibold">Guru Pengampu</th>
                      <th className="text-left px-4 py-3 font-semibold">Ruangan</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {SAMPLE_SCHEDULE.map((row, idx) => (
                      <tr key={idx} className="hover:bg-slate-50">
                        <td className="px-4 py-3">
                          <span className="font-semibold text-[#0B1F3A]">{row.hari}</span>
                          <span className="text-slate-400 mx-1.5">·</span>
                          <span className="font-mono text-xs text-slate-500">{row.jam}</span>
                        </td>
                        <td className="px-4 py-3 font-medium text-slate-700">{row.kelas}</td>
                        <td className="px-4 py-3 font-medium text-[#0B1F3A]">{row.mapel}</td>
                        <td className="px-4 py-3 text-xs text-slate-500">{row.guru}</td>
                        <td className="px-4 py-3 text-xs text-slate-600">{row.ruang}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </section>

        {/* Footer */}
        <footer className="bg-[#0B1F3A] text-slate-300 py-5 mt-auto">
          <div className="max-w-6xl mx-auto px-5 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div>
              <span className="font-semibold text-white">SIAKAD SMA Nusantara</span> · Sistem Informasi Akademik Terpadu
            </div>
            <div className="flex items-center gap-4">
              <a href="#pengumuman" className="hover:text-white transition-colors">Pengumuman</a>
              <button
                type="button"
                onClick={() => setView(loggedAccount ? 'dashboard' : 'login')}
                className="text-sky-400 hover:text-sky-300 font-semibold"
              >
                {loggedAccount ? 'Dashboard' : 'Masuk SIAKAD'}
              </button>
            </div>
          </div>
        </footer>
      </div>
    );
  }

  // 2. HALAMAN LOGIN TERPADU (Role otomatis dari database)
  if (view === 'login') {
    return (
      <div className="min-h-screen grid lg:grid-cols-2 bg-white">
        <div className="hidden lg:flex flex-col justify-between p-12 text-white bg-gradient-to-br from-[#09182E] via-[#0B1F3A] to-[#12335E]">
          <div className="flex items-center justify-between">
            <button
              type="button"
              onClick={() => setView('portal')}
              className="flex items-center gap-3 text-left"
            >
              <img src="/assets/img/school-crest.svg" alt="Logo Sekolah" className="w-11 h-11" />
              <div>
                <div className="font-bold text-lg leading-tight">SMA Nusantara</div>
                <div className="text-xs text-slate-300">Sistem Informasi Akademik Terpadu</div>
              </div>
            </button>
            <button
              type="button"
              onClick={() => setView('portal')}
              className="inline-flex items-center gap-1.5 rounded-lg border border-white/25 px-3 py-1.5 text-xs font-medium text-white hover:bg-white/10"
            >
              <ArrowLeft className="w-3.5 h-3.5" />
              <span>Portal Sekolah</span>
            </button>
          </div>

          <div className="max-w-lg my-auto">
            <p className="text-sky-400 text-xs font-semibold mb-2">Satu Pintu Masuk SIAKAD</p>
            <h1 className="text-3xl font-bold tracking-tight mb-4 leading-snug" style={{ textWrap: 'balance' }}>
              Kelola Data Akademik, Nilai, dan Kehadiran dalam Satu Portal
            </h1>
            <p className="text-slate-300 text-sm leading-relaxed mb-8">
              Masukkan akun Anda. Sistem akan mengarahkan hak akses Administrator, Guru, atau Siswa secara otomatis sesuai data pada MySQL.
            </p>
            <div className="border-t border-white/15 pt-5 flex items-center gap-8 text-sm">
              <div>
                <div className="text-slate-400 text-xs">Tahun Ajaran Aktif</div>
                <div className="font-mono font-semibold mt-0.5">2026/2027 · Ganjil</div>
              </div>
              <div className="h-8 w-px bg-white/15" />
              <div>
                <div className="text-slate-400 text-xs">Database MySQL</div>
                <div className="font-mono font-semibold mt-0.5">siakad_sekolah (13 Tabel)</div>
              </div>
            </div>
          </div>

          <div className="text-xs text-slate-400">
            Kode sumber PHP Native + MySQL tersedia di direktori workspace untuk Laragon &amp; XAMPP
          </div>
        </div>

        <div className="flex items-center justify-center p-6 sm:p-10 bg-slate-50 lg:bg-white">
          <div className="w-full max-w-md">
            <div className="flex lg:hidden items-center justify-between mb-6">
              <div className="flex items-center gap-2.5">
                <img src="/assets/img/school-crest.svg" alt="Logo Sekolah" className="w-9 h-9" />
                <div>
                  <div className="font-bold text-[#0B1F3A] leading-tight">SMA Nusantara</div>
                  <div className="text-xs text-slate-500">SIAKAD Portal</div>
                </div>
              </div>
              <button
                type="button"
                onClick={() => setView('portal')}
                className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-[#0B1F3A]"
              >
                <ArrowLeft className="w-3.5 h-3.5" />
                <span>Portal</span>
              </button>
            </div>

            <h2 className="text-xl font-bold text-[#0B1F3A] mb-1">Masuk ke Akun SIAKAD</h2>
            <p className="text-sm text-slate-500 mb-6">
              Masukkan username dan kata sandi Anda. Role ditentukan otomatis dari database.
            </p>

            {loginError && (
              <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700">
                {loginError}
              </div>
            )}

            <form onSubmit={handleLogin} className="space-y-4">
              <div>
                <label className="block text-xs font-semibold text-[#0B1F3A] mb-1.5">Username</label>
                <input
                  type="text"
                  value={username}
                  onChange={(e) => setUsername(e.target.value)}
                  className="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-sky-500"
                  placeholder="Masukkan username"
                  required
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-[#0B1F3A] mb-1.5">Kata Sandi</label>
                <div className="relative">
                  <input
                    type={showPass ? 'text' : 'password'}
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    className="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 pr-10 text-sm focus:outline-none focus:border-sky-500"
                    placeholder="Masukkan kata sandi"
                    required
                  />
                  <button
                    type="button"
                    onClick={() => setShowPass((v) => !v)}
                    className="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1"
                    aria-label="Tampilkan password"
                  >
                    {showPass ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                  </button>
                </div>
              </div>

              <button
                type="submit"
                className="w-full rounded-lg bg-[#0B1F3A] hover:bg-[#132D52] text-white font-semibold text-sm py-2.5 transition-colors"
              >
                Masuk ke Sistem
              </button>
            </form>

            <div className="mt-6 pt-5 border-t border-slate-200">
              <div className="text-xs font-semibold text-slate-600 mb-2.5">Akun Uji Coba:</div>
              <div className="space-y-2">
                {DEMO_ACCOUNTS.map((acc) => (
                  <div
                    key={acc.username}
                    className="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs"
                  >
                    <div>
                      <span className="font-semibold text-[#0B1F3A]">{acc.name}</span>
                      <span className="text-slate-400 mx-1.5">·</span>
                      <span className="font-mono text-slate-600">{acc.username} / {acc.password}</span>
                    </div>
                    <button
                      type="button"
                      onClick={() => {
                        setUsername(acc.username);
                        setPassword(acc.password);
                        setLoginError('');
                      }}
                      className="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium shrink-0"
                    >
                      Isi
                    </button>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      </div>
    );
  }

  // 3. DASHBOARD SESUAI ROLE AKUN YANG LOGIN
  const activeAccount = loggedAccount ?? DEMO_ACCOUNTS[0];

  return (
    <div className="min-h-screen flex bg-[#F8FAFC]">
      <aside className="hidden md:flex w-64 flex-col bg-[#0B1F3A] text-slate-200 shrink-0">
        <div className="p-4 border-b border-white/10 flex items-center gap-2.5">
          <img src="/assets/img/school-crest.svg" alt="Logo" className="w-8 h-8" />
          <div>
            <div className="font-bold text-sm text-white leading-tight">SIAKAD</div>
            <div className="text-[11px] text-slate-400">
              {activeAccount.role === 'admin'
                ? 'Administrator'
                : activeAccount.role === 'guru'
                  ? 'Portal Guru'
                  : 'Portal Siswa'}
            </div>
          </div>
        </div>

        <nav className="p-3 flex-1 space-y-1 text-sm">
          <button
            type="button"
            onClick={() => setActiveTab('overview')}
            className={`w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-left transition-colors ${
              activeTab === 'overview' ? 'bg-sky-400/15 text-white font-semibold' : 'text-slate-300 hover:bg-white/5'
            }`}
          >
            <LayoutDashboard className="w-4 h-4 text-sky-400" />
            <span>Dashboard {activeAccount.role === 'admin' ? 'Admin' : activeAccount.role === 'guru' ? 'Guru' : 'Siswa'}</span>
          </button>

          <button
            type="button"
            onClick={() => setActiveTab('data')}
            className={`w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-left transition-colors ${
              activeTab === 'data' ? 'bg-sky-400/15 text-white font-semibold' : 'text-slate-300 hover:bg-white/5'
            }`}
          >
            <Users className="w-4 h-4 text-sky-400" />
            <span>
              {activeAccount.role === 'admin'
                ? 'Data Siswa & Jadwal'
                : activeAccount.role === 'guru'
                  ? 'Siswa & Jadwal Ampuan'
                  : 'Jadwal & Nilai Saya'}
            </span>
          </button>

          <button
            type="button"
            onClick={() => setActiveTab('setup')}
            className={`w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-left transition-colors ${
              activeTab === 'setup' ? 'bg-sky-400/15 text-white font-semibold' : 'text-slate-300 hover:bg-white/5'
            }`}
          >
            <FolderTree className="w-4 h-4 text-sky-400" />
            <span>Struktur PHP &amp; Laragon</span>
          </button>
        </nav>

        <div className="p-3 border-t border-white/10 space-y-1">
          <button
            type="button"
            onClick={() => setView('portal')}
            className="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-300 hover:bg-white/5"
          >
            <Globe className="w-4 h-4" />
            <span>Portal Sekolah</span>
          </button>
          <button
            type="button"
            onClick={handleLogout}
            className="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-rose-300 hover:bg-white/5"
          >
            <LogOut className="w-4 h-4" />
            <span>Keluar Sistem</span>
          </button>
        </div>
      </aside>

      <div className="flex-1 flex flex-col min-w-0">
        <header className="bg-white border-b border-slate-200 px-5 py-3 flex items-center justify-between gap-4 sticky top-0 z-10">
          <div>
            <h1 className="text-sm font-bold text-[#0B1F3A]">
              {activeTab === 'overview'
                ? `Dashboard ${activeAccount.role === 'admin' ? 'Administrator' : activeAccount.role === 'guru' ? 'Guru' : 'Siswa'}`
                : activeTab === 'data'
                  ? 'Pratinjau Data Akademik'
                  : 'Struktur Project PHP Native & Instalasi'}
            </h1>
            <p className="text-xs text-slate-500">TA 2026/2027 · Semester Ganjil</p>
          </div>

          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={() => setView('portal')}
              className="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-50 whitespace-nowrap"
            >
              Portal
            </button>
            <button
              type="button"
              onClick={handleLogout}
              className="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-[#0B1F3A] hover:bg-slate-50 whitespace-nowrap"
            >
              {activeAccount.name} · Keluar
            </button>
          </div>
        </header>

        <main className="p-5 md:p-6 space-y-6 max-w-6xl w-full mx-auto">
          {activeTab === 'overview' && (
            <>
              <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                {activeAccount.role === 'admin' && (
                  <>
                    <StatCard icon={<Users className="w-5 h-5" />} label="Siswa Aktif" value="12" />
                    <StatCard icon={<UserCheck className="w-5 h-5" />} label="Total Guru" value="5" />
                    <StatCard icon={<Building2 className="w-5 h-5" />} label="Rombongan Kelas" value="6" />
                    <StatCard icon={<BookOpen className="w-5 h-5" />} label="Mata Pelajaran" value="8" />
                  </>
                )}
                {activeAccount.role === 'guru' && (
                  <>
                    <StatCard icon={<Building2 className="w-5 h-5" />} label="Kelas Diajar" value="2" />
                    <StatCard icon={<BookOpen className="w-5 h-5" />} label="Mata Pelajaran" value="1" />
                    <StatCard icon={<Clock className="w-5 h-5" />} label="Sesi / Minggu" value="2" />
                    <StatCard icon={<ShieldCheck className="w-5 h-5" />} label="Wali Kelas" value="X IPA 1" />
                  </>
                )}
                {activeAccount.role === 'siswa' && (
                  <>
                    <StatCard icon={<GraduationCap className="w-5 h-5" />} label="Kelas Saya" value="X IPA 1" />
                    <StatCard icon={<UserCheck className="w-5 h-5" />} label="Wali Kelas" value="Budi Santoso" />
                    <StatCard icon={<Award className="w-5 h-5" />} label="Rata-rata Nilai" value="89.60" />
                    <StatCard icon={<ClipboardCheck className="w-5 h-5" />} label="Kehadiran" value="100%" />
                  </>
                )}
              </div>

              <div className="grid lg:grid-cols-3 gap-4">
                <div className="lg:col-span-2 bg-white border border-slate-200 rounded-xl overflow-hidden">
                  <div className="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
                    <h2 className="text-sm font-bold text-[#0B1F3A]">Jadwal Pelajaran Aktif</h2>
                    <button
                      type="button"
                      onClick={() => setActiveTab('data')}
                      className="text-xs font-medium text-sky-600 hover:underline"
                    >
                      Lihat Data Lengkap
                    </button>
                  </div>
                  <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                      <thead className="bg-slate-50 text-xs text-slate-500 border-b border-slate-200">
                        <tr>
                          <th className="text-left px-4 py-2.5 font-semibold">Hari &amp; Jam</th>
                          <th className="text-left px-4 py-2.5 font-semibold">Kelas</th>
                          <th className="text-left px-4 py-2.5 font-semibold">Mata Pelajaran</th>
                          <th className="text-left px-4 py-2.5 font-semibold">Ruangan</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-100">
                        {SAMPLE_SCHEDULE.map((row, idx) => (
                          <tr key={idx} className="hover:bg-slate-50">
                            <td className="px-4 py-2.5">
                              <div className="font-semibold text-[#0B1F3A]">{row.hari}</div>
                              <div className="text-xs font-mono text-slate-500">{row.jam}</div>
                            </td>
                            <td className="px-4 py-2.5 text-slate-700 font-medium">{row.kelas}</td>
                            <td className="px-4 py-2.5">
                              <div className="text-[#0B1F3A] font-medium">{row.mapel}</div>
                              <div className="text-xs text-slate-500">{row.guru}</div>
                            </td>
                            <td className="px-4 py-2.5 text-xs text-slate-600">{row.ruang}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </div>

                <div className="bg-white border border-slate-200 rounded-xl p-4 space-y-4">
                  <div className="flex items-center gap-2 border-b border-slate-200 pb-3">
                    <Megaphone className="w-4 h-4 text-[#0B1F3A]" />
                    <h2 className="text-sm font-bold text-[#0B1F3A]">Pengumuman Sekolah</h2>
                  </div>
                  <div className="space-y-4">
                    {ANNOUNCEMENTS.slice(0, 2).map((a, i) => (
                      <div key={i} className={i > 0 ? 'pt-3 border-t border-slate-100' : ''}>
                        <div className="text-xs font-bold text-[#0B1F3A] mb-1">{a.judul}</div>
                        <div className="text-[11px] text-slate-400 mb-1.5">
                          {a.tanggal} · oleh {a.penulis}
                        </div>
                        <p className="text-xs text-slate-600 leading-relaxed">{a.isi}</p>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </>
          )}

          {activeTab === 'data' && (
            <div className="bg-white border border-slate-200 rounded-xl overflow-hidden">
              <div className="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h2 className="text-sm font-bold text-[#0B1F3A]">Daftar Siswa &amp; Rekap Akademik</h2>
                  <p className="text-xs text-slate-500">Simulasi pencarian data dari tabel <code>siswa</code> &amp; <code>nilai</code></p>
                </div>
                <div className="relative w-full sm:w-64">
                  <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                  <input
                    type="text"
                    value={searchTerm}
                    onChange={(e) => setSearchTerm(e.target.value)}
                    placeholder="Cari NIS, nama, atau kelas..."
                    className="w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-xs focus:outline-none focus:border-sky-500"
                  />
                </div>
              </div>
              <div className="overflow-x-auto">
                <table className="w-full text-sm">
                  <thead className="bg-slate-50 text-xs text-slate-500 border-b border-slate-200">
                    <tr>
                      <th className="text-left px-4 py-2.5 font-semibold">NIS / NISN</th>
                      <th className="text-left px-4 py-2.5 font-semibold">Nama Siswa</th>
                      <th className="text-left px-4 py-2.5 font-semibold">Kelas</th>
                      <th className="text-right px-4 py-2.5 font-semibold">Rata-rata</th>
                      <th className="text-right px-4 py-2.5 font-semibold">Kehadiran</th>
                      <th className="text-left px-4 py-2.5 font-semibold">Status</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {filteredStudents.map((s) => (
                      <tr key={s.nis} className="hover:bg-slate-50">
                        <td className="px-4 py-2.5">
                          <div className="font-mono text-xs font-semibold text-[#0B1F3A]">{s.nis}</div>
                          <div className="font-mono text-[11px] text-slate-400">{s.nisn}</div>
                        </td>
                        <td className="px-4 py-2.5 font-medium text-[#0B1F3A]">{s.nama}</td>
                        <td className="px-4 py-2.5 text-xs text-slate-600">{s.kelas}</td>
                        <td className="px-4 py-2.5 text-right font-mono font-semibold text-[#0B1F3A]">{s.rata.toFixed(1)}</td>
                        <td className="px-4 py-2.5 text-right font-mono text-xs text-slate-600">{s.hadir}</td>
                        <td className="px-4 py-2.5 text-xs font-semibold text-emerald-700">{s.status}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {activeTab === 'setup' && (
            <div className="grid lg:grid-cols-2 gap-5">
              <div className="bg-white border border-slate-200 rounded-xl p-5">
                <div className="flex items-center justify-between mb-3">
                  <div className="flex items-center gap-2">
                    <FolderTree className="w-4 h-4 text-[#0B1F3A]" />
                    <h2 className="text-sm font-bold text-[#0B1F3A]">Struktur Folder PHP Native</h2>
                  </div>
                  <button
                    type="button"
                    onClick={() => copyText('tree', FOLDER_TREE)}
                    className="inline-flex items-center gap-1 text-xs text-slate-600 hover:text-[#0B1F3A] border border-slate-200 rounded px-2 py-1"
                  >
                    {copiedId === 'tree' ? <Check className="w-3.5 h-3.5 text-emerald-600" /> : <Copy className="w-3.5 h-3.5" />}
                    <span>{copiedId === 'tree' ? 'Disalin' : 'Salin'}</span>
                  </button>
                </div>
                <pre className="bg-slate-900 text-slate-100 rounded-lg p-4 text-xs font-mono overflow-x-auto leading-relaxed">
                  {FOLDER_TREE}
                </pre>
              </div>

              <div className="space-y-4">
                <div className="bg-white border border-slate-200 rounded-xl p-5 space-y-3">
                  <div className="flex items-center gap-2">
                    <Database className="w-4 h-4 text-[#0B1F3A]" />
                    <h2 className="text-sm font-bold text-[#0B1F3A]">Menjalankan di Laragon / XAMPP</h2>
                  </div>
                  <ol className="text-xs text-slate-600 space-y-2 list-decimal pl-4 leading-relaxed">
                    <li>Salin seluruh folder project ke <code className="font-mono bg-slate-100 px-1 py-0.5 rounded">C:\laragon\www\siakad_sekolah</code> atau <code className="font-mono bg-slate-100 px-1 py-0.5 rounded">C:\xampp\htdocs\siakad_sekolah</code>.</li>
                    <li>Jalankan Apache dan MySQL melalui panel Laragon / XAMPP.</li>
                    <li>Impor <code className="font-mono bg-slate-100 px-1 py-0.5 rounded">database/siakad_sekolah.sql</code> ke phpMyAdmin atau HeidiSQL.</li>
                    <li>Sesuaikan kredensial di <code className="font-mono bg-slate-100 px-1 py-0.5 rounded">config/database.php</code> (default: user <code className="font-mono">root</code>, password kosong).</li>
                    <li>Buka <code className="font-mono bg-slate-100 px-1 py-0.5 rounded">http://localhost/siakad_sekolah/</code> untuk melihat Portal Utama, lalu klik <strong>Masuk SIAKAD</strong>.</li>
                  </ol>
                </div>

                <div className="bg-white border border-slate-200 rounded-xl p-5 space-y-3">
                  <div className="flex items-center gap-2">
                    <Terminal className="w-4 h-4 text-[#0B1F3A]" />
                    <h2 className="text-sm font-bold text-[#0B1F3A]">Hash Password Bcrypt (Akun Dummy)</h2>
                  </div>
                  <div className="space-y-2">
                    {DEMO_ACCOUNTS.map((acc) => (
                      <div key={acc.username} className="border border-slate-200 rounded-lg p-2.5 text-xs">
                        <div className="flex items-center justify-between mb-1">
                          <span className="font-semibold text-[#0B1F3A]">
                            {acc.username} ({acc.role}) — password: <code>{acc.password}</code>
                          </span>
                          <button
                            type="button"
                            onClick={() => copyText(acc.username, acc.hash)}
                            className="text-sky-600 hover:underline font-medium"
                          >
                            {copiedId === acc.username ? 'Tersalin' : 'Salin Hash'}
                          </button>
                        </div>
                        <div className="font-mono text-[11px] text-slate-500 break-all">{acc.hash}</div>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </div>
          )}
        </main>
      </div>
    </div>
  );
}

function StatCard({ icon, label, value }: { icon: React.ReactNode; label: string; value: string }) {
  return (
    <div className="bg-white border border-slate-200 rounded-xl p-4 flex items-center justify-between gap-3">
      <div className="min-w-0">
        <div className="text-xs text-slate-500 mb-1">{label}</div>
        <div className="text-xl font-bold text-[#0B1F3A] tabular-nums truncate">{value}</div>
      </div>
      <div className="w-10 h-10 rounded-lg bg-[#EFF8FF] text-[#0B1F3A] flex items-center justify-center shrink-0">
        {icon}
      </div>
    </div>
  );
}
