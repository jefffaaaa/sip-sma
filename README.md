# sistem pemilihan peminatan sma
administrasi digital

Aplikasi sistem informasi berbasis web untuk mendigitalisasi proses pemilihan mata pelajaran pilihan Fase F di SMA. Sistem ini menghubungkan **Siswa**, **Guru Bimbingan Konseling (BK)**, dan **Admin Sekolah** dalam satu alur kerja terpadu.

## 🌐 Tautan Demonstrasi Aplikasi (Live Demo)
Aplikasi dapat diakses secara publik melalui tautan berikut:
**[http://peminatan.free.nf/index.php](http://peminatan.free.nf/index.php)**

---

## 🛠️ Teknologi yang Digunakan
* **Backend:** PHP 8.x (Native, Session Management, `password_hash`/`password_verify`, MySQLi Prepared Statements)
* **Database:** MySQL / MariaDB (InnoDB dengan relasi `FOREIGN KEY`)
* **Frontend:** HTML5, CSS3 (*Mobile-First Responsive Frame*), JavaScript

---

## ✨ Fitur Utama
1. **Autentikasi Multi-Peran (*Role-Based Access Control*):** Halaman login terpadu untuk Siswa, Guru BK, dan Admin dengan enkripsi kata sandi.
2. **Modul Siswa:**
   * Katalog informasi mata pelajaran pilihan beserta beban JP, kode minat RIASEC, prospek karier, dan program studi kuliah terkait.
   * Pemilihan 4 prioritas mata pelajaran utama (total 20 JP) dan 4 cadangan dengan validasi anti-duplikat otomatis.
   * Pemantauan status persetujuan dan catatan bimbingan dari Guru BK secara *real-time*.
3. **Modul Guru BK:**
   * Peninjauan formulir pendaftaran siswa (nilai akademik IPA/IPS, profil RIASEC, cita-cita, dan persetujuan orang tua).
   * Validasi status pendaftaran (*Disetujui*, *Disetujui dengan Perubahan*, atau *Perlu Konseling*) beserta pengisian catatan konseling.
4. **Modul Admin:**
   * Manajemen akun pengguna (*Create, Read, Delete* untuk akun Siswa, Guru BK, dan Admin).
   * Manajemen master katalog mata pelajaran pilihan (*Create, Read, Delete*).

---

## 📸 Dokumentasi / Tangkapan Layar Aplikasi
| Halaman Login Multi-Peran | Dashboard Siswa |
| :---: | :---: |
| ![Login](screenshots/screenshotsadmin.png) | ![Siswa](screenshots/screenshotssiswa.png) |

| Dashboard Guru BK | Dashboard Admin |
| :---: | :---: |
| ![Guru BK](screenshots/screenshotsbk.png) | ![Admin](screenshots/screenshotsadmin.png) |

---

