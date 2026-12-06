'use strict';
document.querySelector('[data-menu]')?.addEventListener('click', function () {
  const expanded = this.getAttribute('aria-expanded') === 'true';
  this.setAttribute('aria-expanded', String(!expanded));
  this.setAttribute('aria-label', expanded ? 'Buka navigasi' : 'Tutup navigasi');
  document.getElementById(this.getAttribute('aria-controls'))?.classList.toggle('open', !expanded);
});

document.addEventListener('keydown', event => {
  if (event.key !== 'Escape') return;
  const account = document.querySelector('[data-account-menu][open]');
  if (account) {
    account.open = false;
    account.querySelector('summary').focus();
    return;
  }
  const menu = document.querySelector('[data-menu][aria-expanded="true"]');
  if (menu) { menu.click(); menu.focus(); }
});
document.addEventListener('click', event => {
  event.target.closest('[data-dismiss]')?.closest('.alert')?.remove();
  if (event.target.closest('[data-print]')) window.print();
  const toggle = event.target.closest('[data-password]');
  if (toggle) {
    const input = document.getElementById(toggle.dataset.password);
    input.type = input.type === 'password' ? 'text' : 'password';
    toggle.textContent = input.type === 'password' ? 'Lihat' : 'Tutup';
    toggle.setAttribute('aria-label', input.type === 'password' ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
  }
  const amount = event.target.closest('[data-amount]');
  if (amount) {
    document.getElementById('amount').value = amount.dataset.amount;
    document.querySelectorAll('[data-amount]').forEach(button => button.classList.toggle('selected', button === amount));
  }
});
document.querySelectorAll('[data-autosubmit]').forEach(select => select.addEventListener('change', () => select.form.requestSubmit()));
document.querySelectorAll('[data-confirm]').forEach(form => form.addEventListener('submit', event => {
  if (!window.confirm(form.dataset.confirm)) event.preventDefault();
}));
document.querySelectorAll('[data-ingredient]').forEach(input => {
  try { input.checked = sessionStorage.getItem('ingredient-' + input.dataset.ingredient) === '1'; } catch (_) { /* Optional storage. */ }
  input.addEventListener('change', () => {
    try { sessionStorage.setItem('ingredient-' + input.dataset.ingredient, input.checked ? '1' : '0'); } catch (_) { /* Optional storage. */ }
  });
});
document.querySelector('[data-image-preview]')?.addEventListener('change', function () {
  const file = this.files[0];
  if (!file) { this.setCustomValidity(''); return; }
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
    this.setCustomValidity('Gunakan JPG, PNG, atau WebP maksimal 5 MB.'); this.reportValidity(); return;
  }
  this.setCustomValidity('');
  const photo = document.createElement('img'); photo.alt = 'Pratinjau foto resep';
  const objectURL = URL.createObjectURL(file); photo.onload = () => URL.revokeObjectURL(objectURL); photo.src = objectURL;
  document.querySelector('[data-preview]').replaceChildren(photo);
});
document.querySelector('[data-video]')?.addEventListener('change', function () {
  const file = this.files[0];
  this.setCustomValidity(file && (!['video/mp4', 'video/webm'].includes(file.type) || file.size > 50 * 1024 * 1024) ? 'Gunakan video MP4 atau WebM maksimal 50 MB.' : '');
  if (!this.checkValidity()) this.reportValidity();
});
document.addEventListener('click', event => {
  const toggle = document.querySelector('[data-menu][aria-expanded="true"]');
  if (toggle && !event.target.closest('.sidebar, [data-menu]')) toggle.click();
});

document.addEventListener('click', event => {
  const account = document.querySelector('[data-account-menu][open]');
  if (account && !account.contains(event.target)) account.open = false;
});
