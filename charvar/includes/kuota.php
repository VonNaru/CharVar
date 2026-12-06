<?php
/* kuota.php - kotak informasi sisa kuota vote + hitung mundur reset (di-include oleh halaman) */
?>
<?php if ($user === null): ?>
    <div class="quota quota-guest">
        <p><a href="<?= $root ?>login.php">Masuk</a> untuk memberi vote dan menyimpan favorit. Setiap akun punya 1 suara per minggu.</p>
    </div>
<?php else: ?>
    <div class="quota" data-used="<?= $sudah_vote ? '1' : '0' ?>" data-reset="<?= $reset_detik ?>">
        <p class="q-open"><strong>1 suara tersedia minggu ini.</strong> Kuota di-reset dalam <b data-countdown>--:--:--</b></p>
        <p class="q-used"><strong>Kuota vote minggu ini sudah terpakai.</strong> Vote lagi dalam <b data-countdown>--:--:--</b></p>
    </div>
<?php endif; ?>
