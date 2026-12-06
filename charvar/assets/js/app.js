/*
 * app.js - JavaScript CharVar. Hanya 4 fitur, masing-masing sederhana:
 *   1. Bintang favorit  (fetch ke favorite.php, lalu ubah tampilan bintang = manipulasi DOM)
 *   2. Pencarian langsung (menyembunyikan kartu yang tidak cocok)
 *   3. Hitung mundur reset kuota vote
 *   4. Konfirmasi sebelum vote/hapus + pratinjau gambar upload
 */

/* ---------- Pesan kecil di bawah layar ---------- */
function tampilPesan(teks) {
  var el = document.createElement('div');
  el.className = 'toast';
  el.textContent = teks;
  document.body.appendChild(el);
  setTimeout(function () { el.remove(); }, 3000);
}

/* ---------- 1. Bintang favorit ---------- */
// Event listener dipasang di seluruh dokumen, lalu dicek apakah yang diklik adalah tombol bintang
document.addEventListener('click', function (e) {
  var tombol = e.target.closest('[data-fav]');
  if (!tombol) return;

  var kartu = tombol.closest('.card');                 // kartu tempat bintang berada
  var data = new FormData();
  data.append('character_id', kartu.dataset.id);

  fetch('favorite.php', { method: 'POST', body: data })
    .then(function (respon) {
      if (respon.status === 401) {                     // belum login -> ke halaman login
        window.location.href = 'login.php';
        return null;
      }
      return respon.json();
    })
    .then(function (hasil) {
      if (!hasil) return;
      if (!hasil.ok) { tampilPesan(hasil.pesan); return; }

      // Ubah tampilan bintang: menyala (kuning) atau mati
      tombol.classList.toggle('is-on', hasil.favorit);

      // Di halaman Favorites, kartu yang bintangnya dimatikan langsung dihapus dari layar
      var daftar = kartu.parentElement;
      if (!hasil.favorit && daftar.hasAttribute('data-hapus-saat-unfav')) {
        kartu.remove();
        if (daftar.querySelectorAll('.card').length === 0) {
          document.querySelector('[data-empty-fav]').hidden = false;
        }
      }
    });
});

/* ---------- 2. Pencarian langsung ---------- */
document.querySelectorAll('[data-filter]').forEach(function (kolom) {
  var daftar = document.querySelector(kolom.dataset.filter);
  var pesanKosong = daftar.parentElement.querySelector('[data-empty-search]');

  kolom.addEventListener('input', function () {
    var kata = kolom.value.trim().toLowerCase();
    var tampil = 0;

    daftar.querySelectorAll('[data-name]').forEach(function (item) {
      var cocok = item.dataset.name.indexOf(kata) !== -1;   // apakah nama mengandung kata yang diketik?
      item.hidden = !cocok;
      if (cocok) tampil++;
    });

    if (pesanKosong) pesanKosong.hidden = tampil > 0;
  });
});

/* ---------- 3. Hitung mundur ---------- */
function dua(angka) { return angka < 10 ? '0' + angka : '' + angka; }

function jalankanHitungMundur() {
  document.querySelectorAll('[data-reset]').forEach(function (kotak) {
    var sisa = Number(kotak.dataset.reset) - Math.floor(Date.now() / 1000);   // sisa detik
    var teks = 'Segera reset, muat ulang halaman';

    if (sisa > 0) {
      var hari = Math.floor(sisa / 86400);
      var jam = Math.floor((sisa % 86400) / 3600);
      var menit = Math.floor((sisa % 3600) / 60);
      teks = (hari > 0 ? hari + ' hari ' : '') + dua(jam) + ':' + dua(menit) + ':' + dua(sisa % 60);
    }
    kotak.querySelectorAll('[data-countdown]').forEach(function (el) { el.textContent = teks; });
  });
}
jalankanHitungMundur();
setInterval(jalankanHitungMundur, 1000);               // ulangi tiap 1 detik

/* ---------- 4. Konfirmasi form & pratinjau gambar ---------- */
document.addEventListener('submit', function (e) {
  var pesan = e.target.dataset.confirm;                // teks dari atribut data-confirm
  if (pesan && !confirm(pesan)) e.preventDefault();    // jika klik Batal, form tidak dikirim
});

document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
  var gambar = document.querySelector(input.dataset.preview);
  input.addEventListener('change', function () {
    if (input.files.length > 0) {
      gambar.src = URL.createObjectURL(input.files[0]);
      gambar.hidden = false;
    }
  });
});
