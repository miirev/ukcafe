// Kedai Kopi Senja - JavaScript antarmuka (tanpa library)
(function () {
  const rp = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');

  // konfirmasi sebelum aksi berbahaya: <form data-confirm="Yakin?">
  document.addEventListener('submit', function (e) {
    const msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  // ---- form pesanan kasir: hitung subtotal, service 5%, pajak 10% (pratinjau; server tetap yang menghitung resmi)
  const form = document.getElementById('order-form');
  if (form) {
    const inputs = [...form.querySelectorAll('input.qty-in')];
    const hitung = () => {
      let sub = 0, item = 0;
      inputs.forEach((i) => {
        const q = Math.max(0, parseInt(i.value || '0', 10) || 0);
        sub += q * parseInt(i.dataset.harga, 10);
        item += q;
      });
      const service = Math.floor((sub * 5 + 50) / 100);
      const pajak = Math.floor(((sub + service) * 10 + 50) / 100);
      document.getElementById('s-item').textContent = item;
      document.getElementById('s-sub').textContent = rp(sub);
      document.getElementById('s-svc').textContent = rp(service);
      document.getElementById('s-pjk').textContent = rp(pajak);
      document.getElementById('s-tot').textContent = rp(sub + service + pajak);
    };
    form.addEventListener('click', (e) => {
      const b = e.target.closest('button[data-step]');
      if (!b) return;
      const i = document.getElementById(b.dataset.for);
      i.value = Math.min(99, Math.max(0, (parseInt(i.value || '0', 10) || 0) + parseInt(b.dataset.step, 10)));
      hitung();
    });
    inputs.forEach((i) => i.addEventListener('input', hitung));

    const cari = document.getElementById('cari');
    if (cari) cari.addEventListener('input', () => {
      const k = cari.value.trim().toLowerCase();
      form.querySelectorAll('.menu-row').forEach((r) => { r.style.display = r.dataset.nama.includes(k) ? '' : 'none'; });
    });
    hitung();
  }

  // ---- halaman bahan: tombol "Ubah" mengisi panel form
  document.querySelectorAll('[data-edit-bahan]').forEach((b) => b.addEventListener('click', () => {
    const d = JSON.parse(b.dataset.editBahan);
    const f = document.getElementById('form-bahan');
    f.action = d.url;
    f.querySelector('[name=_method]').value = 'PUT';
    f.querySelector('[name=nama]').value = d.nama;
    f.querySelector('[name=harga_per_satuan]').value = d.harga;
    f.querySelectorAll('.only-new').forEach((x) => (x.style.display = 'none'));
    document.getElementById('judul-bahan').textContent = 'Ubah bahan';
    f.querySelector('[name=nama]').focus();
  }));
  const reset = document.getElementById('reset-bahan');
  if (reset) reset.addEventListener('click', () => location.reload());
})();
