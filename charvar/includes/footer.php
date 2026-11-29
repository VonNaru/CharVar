</main>

<footer class="foot">
    <div class="foot-in">
        <p><strong>CharVar</strong> adalah platform voting dan leaderboard karakter game. Satu suara per minggu, peringkat di-reset tiap Senin.</p>
        <p class="foot-sub">Proyek akhir Pemrograman Web. Dibuat oleh Neilvent Victor Chenarias, Muhammad Rafi Alfatih, dan Yohan S Jalo Prakasa.</p>
    </div>
</footer>

<?php if (current_user() && empty($bare)): ?>
    <dialog id="nick-dialog" class="dialog" aria-labelledby="nick-title">
        <form method="post" action="<?= e(url('profile.php')) ?>">
            <?= csrf_field() ?>
            <h2 id="nick-title">Ganti nickname</h2>
            <label for="nick">Nickname baru</label>
            <input id="nick" name="username" type="text" value="<?= e(current_user()['username']) ?>"
                   required minlength="3" maxlength="30" pattern="[A-Za-z0-9_.\-]{3,30}" autocomplete="username">
            <p class="hint">3-30 karakter: huruf, angka, titik, garis bawah, atau strip.</p>
            <div class="actions">
                <button type="button" class="btn btn-ghost" data-close-dialog>Batal</button>
                <button type="submit" class="btn">Simpan nickname</button>
            </div>
        </form>
    </dialog>
<?php endif; ?>
</body>
</html>
