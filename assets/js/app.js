// Gallery: click thumbnail to swap main image
document.querySelectorAll('.thumb').forEach(t => t.addEventListener('click', () => {
  const m = document.getElementById('mainImg'); if (m) m.src = t.src;
}));
// Image upload preview (admin product form)
const inp = document.getElementById('images');
if (inp) inp.addEventListener('change', () => {
  const box = document.getElementById('preview'); box.innerHTML = '';
  [...inp.files].forEach(f => {
    if (!/^image\/(jpeg|png|webp)$/.test(f.type) || f.size > 2*1024*1024) {
      box.insertAdjacentHTML('beforeend', '<span class="text-danger small d-block">'+f.name+': invalid type or over 2 MB</span>'); return;
    }
    const img = document.createElement('img'); img.className = 'thumb me-2 mb-2'; img.src = URL.createObjectURL(f); box.appendChild(img);
  });
});
// Confirm destructive actions
document.querySelectorAll('[data-confirm]').forEach(b => b.addEventListener('click', e => { if (!confirm(b.dataset.confirm)) e.preventDefault(); }));
// Quantity +/- buttons
document.querySelectorAll('[data-qty]').forEach(b => b.addEventListener('click', () => {
  const i = document.getElementById(b.dataset.target); i.value = Math.max(1, Math.min(+i.max || 99, +i.value + +b.dataset.qty));
}));
