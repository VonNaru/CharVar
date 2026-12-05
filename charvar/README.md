# CharVar: Platform Voting & Leaderboard Karakter Game

Aplikasi web native (HTML, CSS, JavaScript, PHP, MySQL, tanpa framework). Kodenya sengaja ditulis dengan teknik dasar
dan komentar Indonesian supaya mudah dipelajari.

## Cara menjalankan
1. Salin folder `charvar` ke `htdocs` (XAMPP) atau `www` (Laragon), lalu nyalakan Apache dan MySQL.
2. Buka `http://localhost/charvar/`. Karena database belum ada, Anda otomatis diarahkan ke `install.php`.
3. Isi password admin lalu klik **Pasang CharVar**. Database, tabel, akun admin (username `admin`), dan data contoh dibuat otomatis.
   `install.php` lalu menghapus dirinya sendiri.

Jika MySQL Anda memakai user atau password lain, ubah 4 baris di bagian atas `config/koneksi.php` (dan `install.php`).
Alternatif manual: import `database/database.sql` lewat phpMyAdmin (password admin bawaan: `Admin123!`, segera ganti).
Jika database CharVar sudah terpasang, tambahkan kolom deskripsi satu kali lewat phpMyAdmin:
`ALTER TABLE games ADD COLUMN description VARCHAR(1000) NOT NULL DEFAULT '';`
Deskripsi game dapat diisi atau diedit admin lewat menu **Create**.

## Peta file
Halaman utama tetap berada di folder proyek agar URL seperti `login.php` dan `characters.php` tidak berubah.
File pendukung dikelompokkan berdasarkan fungsinya:

| Folder | Isi |
|---|---|
| `includes/` | Fungsi umum, kerangka header/footer, dan potongan tampilan yang dipakai ulang |
| `config/` | Koneksi dan fungsi query database |
| `database/` | Struktur tabel dan data contoh |
| `admin/` | Halaman pengelolaan karakter dan game |
| `assets/` | CSS, JavaScript, dan gambar statis |
| `uploads/` | Gambar karakter dan game yang diunggah |

| File | Fungsi |
|---|---|
| `config/koneksi.php` | Koneksi MySQL + 3 fungsi query: `ambil_semua()`, `ambil_satu()`, `jalankan()` |
| `includes/fungsi.php` | Dipanggil di awal tiap halaman: mulai session, cek siapa yang login, status vote, fungsi bantu |
| `includes/header.php`, `includes/footer.php` | Kerangka HTML yang sama untuk semua halaman |
| `includes/kartu.php`, `includes/kuota.php`, `includes/chip_game.php` | Potongan HTML yang dipakai berulang (kartu karakter, kotak kuota, filter game) |
| `index.php` | Beranda: statistik, pemenang minggu lalu, leaderboard |
| `games.php` | Katalog game dan jumlah karakter |
| `characters.php` | Daftar karakter, bintang favorit, tombol VOTE |
| `favorites.php`, `history.php` | Daftar favorit, riwayat vote |
| `login.php`, `register.php`, `logout.php`, `profile.php` | Akun user |
| `vote.php` | Memproses vote (tanpa tampilan, lalu kembali ke halaman asal) |
| `favorite.php` | Memproses favorit (dipanggil JavaScript, hasil berupa JSON) |
| `admin/create.php`, `edit.php`, `delete.php` | Halaman admin untuk menambah data dan mengedit game serta karakter |
| `assets/js/app.js` | Semua JavaScript (4 fitur kecil) |
| `database/database.sql` | Struktur tabel dan data contoh |

## Pola yang sama di setiap halaman
Setiap file halaman disusun urut dari atas ke bawah:
1. **Persiapan**: `require __DIR__ . '/includes/fungsi.php';`
2. **Baca input**: parameter URL (`$_GET`) atau isian form (`$_POST`)
3. **Proses / ambil data**: query ke database dengan `ambil_semua()` atau `jalankan()`
4. **Tampilkan HTML**: include `includes/header.php`, lalu HTML dengan sisipan PHP (`<?= ... ?>`, `foreach`, `if`), lalu include `includes/footer.php`

## Alur fitur utama
**Login.** Form login mengirim data `POST` ke `login.php`, lalu PHP mencari user di tabel `users` dan memeriksa password
dengan `password_verify()`. Jika cocok, `$_SESSION['user_id']` diisi. Sejak itu, di awal setiap halaman `fungsi.php`
membaca session tersebut untuk mengisi variabel `$user`. `$user === null` berarti tamu.

**Vote 1x per minggu.** Klik VOTE mengirim form ke `vote.php`. Di sana dicek: (1) karakternya ada, (2) `$sudah_vote` masih false.
`$sudah_vote` dihitung di `fungsi.php` dengan query `YEARWEEK(vote_timestamp, 1) = YEARWEEK(NOW(), 1)`, yaitu
"apakah ada vote user ini pada nomor minggu yang sama dengan sekarang". Nomor minggu berganti tiap Senin, jadi kuota otomatis
reset. Jika lolos, vote disimpan dengan `INSERT`, lalu user dikembalikan ke halaman asal.

**Leaderboard.** Fungsi `ambil_leaderboard()` di `fungsi.php` menggabungkan `characters` dengan `votes` (`LEFT JOIN`),
mengelompokkan per karakter (`GROUP BY`), menghitung vote (`COUNT`), dan mengurutkan dari terbanyak (`ORDER BY`).
Parameter `$periode` hanya menambah syarat waktu pada vote yang dihitung.

**Favorit.** Klik bintang memicu JavaScript (`assets/js/app.js`) yang mengirim `character_id` ke `favorite.php` dengan `fetch()`.
PHP menambah atau menghapus baris di tabel `favorites` lalu membalas JSON. JavaScript kemudian mengubah warna bintang
(manipulasi DOM) tanpa memuat ulang halaman.

**Upload gambar.** Form admin memakai `enctype="multipart/form-data"`. Fungsi `upload_gambar()` memeriksa ukuran, ekstensi, dan isi
file, memberi nama acak, lalu memindahkannya ke folder `uploads/`. Yang disimpan di database hanya path-nya.

## Hal yang sengaja disederhanakan
Agar mudah dipahami, versi ini tidak memakai beberapa teknik lanjutan. Cocok sebagai bahan pengembangan berikutnya:
- **Token CSRF** pada form (perlindungan agar form tidak bisa dikirim dari situs lain).
- **Transaksi database** pada vote. Jika seseorang menekan VOTE dua kali di waktu yang sama persis, secara teori bisa lolos dua kali.
- **Pembatasan percobaan login** (anti tebak password).

Yang tetap dipakai demi keamanan dasar: password di-hash (`password_hash`), query memakai tanda `?` (prepared statement),
output dibungkus `h()` (`htmlspecialchars`), dan halaman admin dicek lewat `wajib_admin()`.

## Catatan
- Menghapus karakter ikut menghapus vote dan favoritnya (`ON DELETE CASCADE`). Game hanya bisa dihapus jika sudah tidak punya karakter.
- Font memakai Google Fonts dan otomatis memakai font sistem jika offline.
- Butuh PHP 8.0 atau lebih baru dengan ekstensi `mysqli`, `mbstring`, dan `fileinfo` (aktif di XAMPP/Laragon).
