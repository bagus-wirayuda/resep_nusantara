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

function animateCartAddition(button, cart) {
  if (!button.animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const start = button.getBoundingClientRect();
  const end = cart.getBoundingClientRect();
  const x = end.left + end.width / 2 - start.left - start.width / 2;
  const y = end.top + end.height / 2 - start.top - start.height / 2;
  const item = document.createElement('span');
  item.className = 'cart-flight';
  item.setAttribute('aria-hidden', 'true');
  const icon = cart.querySelector('svg');
  if (icon) item.append(icon.cloneNode(true));
  item.style.left = start.left + start.width / 2 - 16 + 'px';
  item.style.top = start.top + start.height / 2 - 16 + 'px';
  document.body.append(item);
  const flight = item.animate([
    { transform: 'translate(0, 0)', opacity: 1 },
    { transform: 'translate(' + x / 2 + 'px, ' + (y / 2 - 48) + 'px)', opacity: 1 },
    { transform: 'translate(' + x + 'px, ' + y + 'px) scale(.4)', opacity: 0 },
  ], { duration: 550, easing: 'ease-out' });
  flight.finished.then(() => item.remove(), () => item.remove());
}

const cart = document.querySelector('.cart-link');
if (cart && window.fetch) {
  let addingToCart = false;
  document.querySelectorAll('[data-cart-add]').forEach(form => {
    form.addEventListener('submit', async event => {
      event.preventDefault();
      const button = form.querySelector('button[type="submit"], button:not([type])');
      const feedback = form.nextElementSibling;
      if (addingToCart) {
        feedback.textContent = 'Tunggu hingga produk sebelumnya selesai ditambahkan.';
        return;
      }
      addingToCart = true;
      button.disabled = true;
      feedback.textContent = '';
      try {
        const response = await fetch(form.getAttribute('action'), {
          method: 'POST',
          body: new URLSearchParams(new FormData(form)),
          headers: { Accept: 'application/json' },
        });
        const result = await response.json();
        const count = cart.querySelector('[data-cart-count]');
        count.textContent = result.count;
        count.hidden = result.count === 0;
        feedback.textContent = result.message;
        feedback.classList.toggle('danger-text', !response.ok);
        if (response.ok) animateCartAddition(button, cart);
      } catch (_) {
        feedback.textContent = 'Status keranjang belum dapat dikonfirmasi. Periksa keranjang sebelum mencoba lagi.';
        feedback.classList.add('danger-text');
      } finally {
        addingToCart = false;
        button.disabled = false;
      }
    });
  });
}
