# Panduan Kolaborasi

## Persiapan

1. Clone repositori dan buka folder proyek.
2. Salin `config.local.php.example` menjadi `config.local.php`.
3. Sesuaikan kredensial database di `config.local.php`.
4. Jangan commit `config.local.php`, isi database lokal, atau file hasil unggah.

Database MySQL dapat dibuat dari `database.sql` atau melalui `install.php`.

## Alur kerja

1. Buat branch baru untuk setiap tugas:
   `git switch -c feat/nama-fitur`
2. Lakukan perubahan kecil dan uji secara lokal.
3. Perbarui cabang utama:
   `git switch main`
   `git pull`
4. Gabungkan perubahan dan buka Pull Request:
   `git push -u origin feat/nama-fitur`
5. Mintalah minimal satu anggota lain untuk meninjau kode sebelum merge.

## Commit

Gunakan pesan singkat dan jelas:

- `feat: tambah filter karakter`
- `fix: perbaiki reset vote mingguan`
- `docs: perbarui panduan instalasi`

Pastikan PHP dapat diparsing sebelum push:

```bash
find . -name "*.php" -print0 | xargs -0 -n1 php -l
```
