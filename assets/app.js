document.addEventListener('click', e => {
  const c = e.target.closest('[data-confirm]');
  if (c && !confirm(c.dataset.confirm)) { e.preventDefault(); e.stopPropagation(); return; }
  if (e.target.closest('#menuBtn')) document.body.classList.toggle('menu');
});
function modal(title, html) {
  const o = document.createElement('div'); o.className = 'ov';
  o.innerHTML = '<div class="md"><div class="mh"><b>' + title + '</b><button class="x" type="button">✕</button></div><div class="mb">' + html + '</div></div>';
  o.addEventListener('click', e => { if (e.target === o || e.target.classList.contains('x')) o.remove(); });
  document.body.appendChild(o); return o;
}
function toast(msg, bad) {
  const t = document.createElement('div'); t.className = 'toast ' + (bad ? 'bad' : 'ok'); t.textContent = msg;
  document.body.appendChild(t); setTimeout(() => t.remove(), 3500);
}
setTimeout(() => document.querySelectorAll('.alert.ok').forEach(a => a.style.display = 'none'), 6000);
