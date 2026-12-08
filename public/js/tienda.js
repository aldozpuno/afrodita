/* ============================================================
   TIENDA MYPE — JavaScript principal
   ============================================================ */

'use strict';

// ── CARRITO AJAX ─────────────────────────────────────────────
function actualizarBadge(count) {
  document.querySelectorAll('#badge-carrito').forEach(el => {
    el.textContent = count;
    el.classList.add('bounce');
    setTimeout(() => el.classList.remove('bounce'), 400);
  });
}

function agregarAlCarrito(id, qty = 1, btn = null) {
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
  }
  fetch(`?accion=agregar&id=${id}&qty=${qty}`)
    .then(r => r.json())
    .then(data => {
      actualizarBadge(data.count);
      mostrarToast('✓ ' + (document.documentElement.lang === 'en' ? 'Added to cart!' : '¡Agregado al carrito!'));
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = btn.dataset.original || (document.documentElement.lang === 'en' ? 'Add to cart' : 'Agregar');
      }
    });
}

// ── TOAST NOTIFICACIÓN ───────────────────────────────────────
function mostrarToast(msg) {
  let toast = document.getElementById('toast-carrito');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'toast-carrito';
    toast.style.cssText = `
      position:fixed; bottom:1.5rem; right:1.5rem; z-index:9999;
      background:#1B2A4A; color:#fff; padding:.7rem 1.4rem;
      border-radius:10px; font-size:.88rem; font-weight:600;
      box-shadow:0 4px 20px rgba(0,0,0,.25);
      border-left:4px solid #C8A951;
      transition: opacity .3s ease, transform .3s ease;
      opacity:0; transform:translateY(10px);
    `;
    document.body.appendChild(toast);
  }
  toast.textContent = msg;
  toast.style.opacity = '1';
  toast.style.transform = 'translateY(0)';
  clearTimeout(toast._timer);
  toast._timer = setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(10px)';
  }, 2800);
}

// ── CANTIDAD EN CARRITO ──────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {

  // Botones "Agregar" en tarjetas
  document.querySelectorAll('[data-add-cart]').forEach(btn => {
    btn.dataset.original = btn.innerHTML;
    btn.addEventListener('click', e => {
      e.preventDefault();
      e.stopPropagation();
      agregarAlCarrito(btn.dataset.addCart, 1, btn);
    });
  });

  // Formulario cantidad en página producto
  const formProducto = document.getElementById('form-agregar');
  if (formProducto) {
    formProducto.addEventListener('submit', e => {
      e.preventDefault();
      const id  = formProducto.dataset.id;
      const qty = parseInt(document.getElementById('qty-producto').value) || 1;
      const btn = formProducto.querySelector('button[type=submit]');
      btn.dataset.original = btn.innerHTML;
      agregarAlCarrito(id, qty, btn);
    });
  }

  // Controles +/- de cantidad
  document.querySelectorAll('.qty-plus').forEach(btn => {
    btn.addEventListener('click', () => {
      const inp = btn.previousElementSibling;
      inp.value = parseInt(inp.value || 1) + 1;
    });
  });
  document.querySelectorAll('.qty-minus').forEach(btn => {
    btn.addEventListener('click', () => {
      const inp = btn.nextElementSibling;
      const v   = parseInt(inp.value || 1) - 1;
      if (v >= 1) inp.value = v;
    });
  });

  // Actualizar carrito en tiempo real (página carrito)
  document.querySelectorAll('[data-update-cart]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id  = btn.dataset.updateCart;
      const inp = document.querySelector(`input[data-qty="${id}"]`);
      const qty = parseInt(inp?.value || 1);
      fetch(`?accion=actualizar&id=${id}&qty=${qty}`)
        .then(r => r.json())
        .then(d => { actualizarBadge(d.count); location.reload(); });
    });
  });

  document.querySelectorAll('[data-remove-cart]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.removeCart;
      fetch(`?accion=quitar&id=${id}`)
        .then(r => r.json())
        .then(() => { btn.closest('.carrito-item')?.remove(); location.reload(); });
    });
  });

  // Auto-cerrar alertas
  setTimeout(() => {
    document.querySelectorAll('.alert-flash').forEach(el => el.classList.remove('show'));
  }, 4000);

  // Lazy load imágenes
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(entries => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          const img = e.target;
          if (img.dataset.src) { img.src = img.dataset.src; delete img.dataset.src; }
          io.unobserve(img);
        }
      });
    });
    document.querySelectorAll('img[data-src]').forEach(img => io.observe(img));
  }
});
