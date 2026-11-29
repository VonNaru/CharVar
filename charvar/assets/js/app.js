(() => {
  'use strict';
  const C = window.CHARVAR || { base: '', auth: false };
  const csrf = document.querySelector('meta[name="csrf"]')?.content || '';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  /* ---------- Toast ---------- */
  function toast(msg, type = 'ok') {
    const el = document.createElement('div');
    el.className = 'toast toast-' + type;
    el.setAttribute('role', type === 'err' ? 'alert' : 'status');
    el.textContent = msg;
    document.body.appendChild(el);
    setTimeout(() => el.classList.add('out'), 3200);
    setTimeout(() => el.remove(), 3700);
  }

  /* ---------- POST ke API ---------- */
  async function post(path, data) {
    try {
      const res = await fetch(C.base + path, {
        method: 'POST',
        headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
        body: new URLSearchParams(data),
        credentials: 'same-origin',
      });
      let json = {};
      try { json = await res.json(); } catch (_) { /* respons bukan JSON */ }
      return { httpStatus: res.status, ...json };
    } catch (_) {
      return { ok: false, message: 'Koneksi bermasalah. Coba lagi.' };
    }
  }

  function goLogin(msg) {
    toast(msg, 'err');
    setTimeout(() => { location.href = C.base + '/login.php'; }, 900);
  }

  /* ---------- Kuota vote: tandai habis tanpa reload ---------- */
  function markQuotaUsed(card) {
    $$('[data-vote]').forEach(b => { b.disabled = true; b.title = 'Kuota vote minggu ini sudah habis'; });
    const quota = $('#quota');
    if (quota) quota.dataset.used = '1';
    if (card) {
      card.classList.add('is-picked');
      if (!$('.badge', card)) {
        const b = document.createElement('span');
        b.className = 'badge';
        b.textContent = 'Pilihanmu minggu ini';
        $('.card-media', card).appendChild(b);
      }
    }
  }

  /* ---------- Klik: favorit & vote ---------- */
  document.addEventListener('click', async (ev) => {
    const favBtn = ev.target.closest('[data-fav]');
    if (favBtn) {
      if (!C.auth) return goLogin('Masuk dulu untuk menyimpan favorit.');
      const card = favBtn.closest('.card');
      favBtn.disabled = true;
      const r = await post('/api/favorite.php', { character_id: card.dataset.id });
      favBtn.disabled = false;
      if (!r.ok) return toast(r.message || 'Gagal memperbarui favorit.', 'err');
      favBtn.classList.toggle('is-on', r.favorited);
      favBtn.setAttribute('aria-pressed', r.favorited ? 'true' : 'false');
      const name = $('.card-name', card).textContent;
      toast(r.favorited ? name + ' ditambahkan ke Favorites.' : name + ' dihapus dari Favorites.');
      const grid = card.parentElement;
      if (!r.favorited && grid.hasAttribute('data-remove-on-unfav')) {
        card.remove();
        if (!$('.card', grid)) {
          const empty = $('[data-empty-fav]');
          if (empty) empty.hidden = false;
        }
      }
      return;
    }

    const voteBtn = ev.target.closest('[data-vote]');
    if (voteBtn) {
      if (!C.auth) return goLogin('Masuk dulu untuk memberi vote.');
      const card = voteBtn.closest('.card');
      const name = $('.card-name', card).textContent;
      if (!confirm('Vote untuk ' + name + '?\nKamu hanya punya 1 suara per minggu dan tidak bisa mengubahnya.')) return;
      $$('[data-vote]').forEach(b => { b.disabled = true; });
      const r = await post('/api/vote.php', { character_id: card.dataset.id });
      if (r.ok) {
        markQuotaUsed(card);
        const votes = $('[data-votes]', card);
        if (votes) {
          const n = Number(votes.dataset.votes) + 1;
          votes.dataset.votes = String(n);
          votes.textContent = String(n);
        }
        toast('Vote untuk ' + name + ' tersimpan.');
      } else if (r.quotaUsed) {
        markQuotaUsed(null);
        toast(r.message, 'err');
      } else {
        $$('[data-vote]').forEach(b => { b.disabled = false; });
        toast(r.message || 'Vote gagal. Coba lagi.', 'err');
      }
    }
  });

  /* ---------- Pencarian langsung ---------- */
  $$('[data-filter]').forEach(input => {
    const list = $(input.dataset.filter);
    if (!list) return;
    const empty = list.parentElement.querySelector('[data-empty-search]');
    input.addEventListener('input', () => {
      const q = input.value.trim().toLowerCase();
      let shown = 0;
      $$('[data-name]', list).forEach(item => {
        const hit = !q || item.dataset.name.includes(q);
        item.hidden = !hit;
        if (hit) shown++;
      });
      if (empty) empty.hidden = shown > 0;
    });
  });

  /* ---------- Hitung mundur reset kuota ---------- */
  const pad = n => String(n).padStart(2, '0');
  function fmt(ms) {
    const s = Math.max(0, Math.floor(ms / 1000));
    const d = Math.floor(s / 86400), h = Math.floor((s % 86400) / 3600), m = Math.floor((s % 3600) / 60);
    return (d ? d + ' hari ' : '') + pad(h) + ':' + pad(m) + ':' + pad(s % 60);
  }
  function startCountdown(q) {
    // Pakai jam server sebagai acuan agar tidak terpengaruh jam perangkat yang salah.
    const offset = Number(q.dataset.now) - Date.now();
    const reset = Number(q.dataset.reset);
    const tick = () => {
      const left = reset - (Date.now() + offset);
      if (left <= 0) {
        let last = 0;
        try { last = Number(sessionStorage.getItem('cv-reload') || 0); } catch (_) { /* abaikan */ }
        if (Date.now() - last > 15000) {
          try { sessionStorage.setItem('cv-reload', String(Date.now())); } catch (_) { /* abaikan */ }
          location.reload();
        }
        return;
      }
      $$('[data-countdown]', q).forEach(el => { el.textContent = fmt(left); });
    };
    tick();
    setInterval(tick, 1000);
  }
  $$('[data-reset]').forEach(startCountdown);

  /* ---------- Menu profil & dialog nickname ---------- */
  const toggle = $('[data-menu-toggle]');
  const menu = $('[data-menu]');
  if (toggle && menu) {
    const close = () => { menu.hidden = true; toggle.setAttribute('aria-expanded', 'false'); };
    toggle.addEventListener('click', () => {
      menu.hidden = !menu.hidden;
      toggle.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
    });
    document.addEventListener('click', e => { if (!menu.hidden && !e.target.closest('.avatar-wrap')) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !menu.hidden) { close(); toggle.focus(); } });
  }
  $$('[data-open-dialog]').forEach(b => b.addEventListener('click', () => {
    const dlg = document.getElementById(b.dataset.openDialog);
    if (menu) menu.hidden = true;
    if (dlg && dlg.showModal) { dlg.showModal(); $('input', dlg)?.select(); }
  }));
  $$('[data-close-dialog]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));

  /* ---------- Konfirmasi form (hapus) ---------- */
  document.addEventListener('submit', e => {
    const f = e.target.closest('form[data-confirm]');
    if (f && !confirm(f.dataset.confirm)) e.preventDefault();
  });

  /* ---------- Pratinjau gambar sebelum upload ---------- */
  $$('input[type=file][data-preview]').forEach(input => {
    const img = $(input.dataset.preview);
    if (!img) return;
    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (!file) return;
      img.src = URL.createObjectURL(file);
      img.hidden = false;
    });
  });
})();
