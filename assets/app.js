document.addEventListener('submit', (e) => {
  const form = e.target;
  if (!(form instanceof HTMLFormElement)) return;

  const confirmMsg = form.dataset.confirm;
  if (confirmMsg && !window.confirm(confirmMsg)) {
    e.preventDefault();
    return;
  }

  const qtyInput = form.querySelector('input[name="qty"]');
  if (qtyInput && Number(qtyInput.value) < 1) {
    e.preventDefault();
    alert('Jumlah barang minimal 1.');
    return;
  }

  const btn = form.querySelector('button[type="submit"]');
  if (btn) {
    btn.disabled = true;
    btn.dataset.origText = btn.textContent;
    btn.textContent = 'Memproses...';
  }
});
