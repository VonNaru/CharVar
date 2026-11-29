# CharVar: Platform Voting & Leaderboard Karakter Game

Aplikasi web native (HTML, CSS, JavaScript, PHP, MySQL, tanpa framework) sesuai proposal dan wireframe.

## Cara menjalankan (XAMPP / Laragon)
1. Salin folder `charvar` ke `htdocs` (XAMPP) atau `www` (Laragon), lalu jalankan Apache dan MySQL.
2. Jika perlu, ubah kredensial database di `config.php` (bawaan: user `root`, password kosong).
3. Buka `http://localhost/charvar/`. Karena database belum ada, kamu otomatis diarahkan ke **installer** (`install.php`).
4. Di installer, isi password untuk akun admin, lalu klik **Pasang CharVar**. Database, semua tabel, akun admin (username `admin`), dan data contoh dibuat otomatis. Setelah selesai, `install.php` menghapus dirinya sendiri.

Butuh PHP 8.0 atau lebih baru dengan ekstensi `pdo_mysql` dan `fileinfo` (aktif secara bawaan di XAMPP/Laragon).

Alternatif manual: import `database.sql` lewat phpMyAdmin. Dengan cara ini akun admin memakai password bawaan `Admin123!`, yang harus segera diganti.

## Alur halaman
| Halaman | File | Akses |
|---|---|---|
| Home: Pemenang Minggu Lalu, Most Voted All-Time / Minggu Ini | `index.php` | Semua |
| Ingame Character: filter game, search, bintang favorit, VOTE | `characters.php` | Semua (vote/favorit perlu login) |
| Favorites | `favorites.php` | User |
| Riwayat Vote (tambahan) | `history.php` | User |
| Sign up / Login / Sign out | `register.php`, `login.php`, `logout.php` | Semua |
| Ganti nickname (menu avatar) | `profile.php` | User |
| Create, Edit (tambahan), Delete | `admin/create.php`, `admin/edit.php`, `admin/delete.php` | Admin |
| Endpoint AJAX | `api/vote.php`, `api/favorite.php` | User |

## Aturan vote mingguan
- Satu akun hanya boleh 1 vote per minggu. Minggu berjalan Senin 00:00 sampai Senin berikutnya 00:00 (zona waktu `Asia/Jakarta`, ubah di `config.php`).
- Pengecekan dilakukan di server (PHP) di dalam transaksi database dengan penguncian baris user, jadi klik ganda atau dua tab sekaligus tidak bisa lolos dua kali.
- Setelah vote, semua tombol VOTE otomatis nonaktif tanpa reload. Banner menampilkan hitung mundur menuju reset kuota.
- Leaderboard All-Time menghitung seluruh vote. Leaderboard Minggu Ini dan Pemenang Minggu Lalu menghitung vote pada rentang minggunya.

## Perbedaan dengan proposal (sudah disetujui)
- **Tabel `users`** ditambah kolom `email`. Login bisa memakai username atau email.
- **Tabel `games`** baru (`game_id`, `game_name`, `image_url`). Kolom `characters.game_origin` diganti `characters.game_id` (foreign key ke `games`).
- **Gambar** diunggah dari komputer (JPG/PNG/WEBP/GIF, maksimal 3 MB) dan disimpan di `uploads/`. Kolom `image_url` menyimpan path-nya.
- **Fitur tambahan:** hitung mundur reset kuota, upload gambar, edit karakter oleh admin, dan riwayat vote user.

## Keamanan
Password di-hash (`password_hash`), semua query memakai prepared statement, output di-escape, form dan AJAX dilindungi token CSRF, ID sesi diganti saat login, dan folder `uploads/` menolak eksekusi script (`.htaccess`, untuk Apache).

## Catatan
- Menghapus karakter ikut menghapus vote dan favorit karakter itu. Game hanya bisa dihapus bila sudah tidak punya karakter.
- Font memakai Google Fonts (Open Sans) dan otomatis memakai font sistem bila offline.
- Jika gambar atau CSS tidak muncul, atur `BASE_URL` manual di `config.php` (mis. `'/charvar'`).

## Kolaborasi

Repositori menggunakan Git. Untuk setup developer lokal:

1. Salin `config.local.php.example` menjadi `config.local.php`, lalu sesuaikan database.
2. Buat branch dengan `git switch -c feat/nama-fitur`.
3. Commit dan push branch, lalu buka Pull Request untuk ditinjau.

Jangan commit `config.local.php`, file dalam `uploads/`, atau file database lokal. Detail alur kerja tersedia di `CONTRIBUTING.md`.
