(function () {
  const $ = id => document.getElementById(id);
  const r2 = n => Math.round((+n + Number.EPSILON) * 100) / 100;
  const f = n => (+n).toFixed(2);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const P = D.products.map(p => ({ ...p, id: +p.id, price: +p.price, stock: +p.stock, c: +p.c || 0 }));
  let cart = [], cat = 0, cust = 0;

  function chips() {
    $('cats').innerHTML = '<button class="chip ' + (!cat ? 'on' : '') + '" data-c="0">All</button>' +
      D.cats.map(c => '<button class="chip ' + (cat == c.id ? 'on' : '') + '" data-c="' + c.id + '">' + esc(c.name) + '</button>').join('');
  }
  function grid() {
    const s = $('s').value.toLowerCase().trim();
    $('pg').innerHTML = P.filter(p => (!cat || p.c == cat) && (!s || p.name.toLowerCase().includes(s) || (p.barcode || '').toLowerCase().includes(s)))
      .slice(0, 120).map(p => '<button class="pcard ' + (p.stock <= 0 ? 'out' : '') + '" data-id="' + p.id + '"><span class="pn">' + esc(p.name) + '</span><b>' + f(p.price) +
        '</b><small>' + (p.stock <= 0 ? 'Out of stock' : 'Stock ' + +p.stock.toFixed(3) + ' ' + esc(p.unit)) + '</small></button>').join('') || '<div class="muted">No products found</div>';
  }
  function add(id) {
    const p = P.find(x => x.id == id); if (!p) return;
    const i = cart.find(x => x.id == id);
    if (i) { if (i.qty + 1 > p.stock + 1e-9) return toast('Only ' + p.stock + ' in stock', 1); i.qty = r2(i.qty + 1); }
    else { if (p.stock < 1 && p.unit === 'pcs') return toast('Out of stock', 1); cart.push({ id: p.id, name: p.name, price: p.price, qty: p.stock >= 1 ? 1 : p.stock, unit: p.unit, stock: p.stock }); }
    draw();
  }
  function calc() {
    const sub = r2(cart.reduce((a, i) => a + r2(i.price * i.qty), 0));
    let d = Math.max(0, +$('dc').value || 0);
    d = r2(Math.min($('dt').value === 'p' ? sub * Math.min(d, 100) / 100 : d, sub));
    const tx = r2((sub - d) * D.tax / 100);
    return { sub, d, tx, tot: r2(sub - d + tx) };
  }
  function draw() {
    $('empty').style.display = cart.length ? 'none' : 'block';
    $('cl').innerHTML = cart.map((i, k) => '<tr><td class="cn">' + esc(i.name) + '<small>' + f(i.price) + ' / ' + esc(i.unit) + '</small></td>' +
      '<td class="cq"><button class="btn sm" data-k="' + k + '" data-d="-1">−</button><input type="number" step="any" min="0" value="' + i.qty + '" data-k="' + k + '" class="qin"><button class="btn sm" data-k="' + k + '" data-d="1">+</button></td>' +
      '<td class="r">' + f(i.price * i.qty) + '</td><td><button class="btn ghost sm" data-rm="' + k + '">✕</button></td></tr>').join('');
    const c = calc();
    $('sub').textContent = f(c.sub); $('tx').textContent = f(c.tx); $('tt').textContent = f(c.tot);
    const paid = r2((+$('pc').value || 0) + (+$('pk').value || 0) + (+$('pq').value || 0));
    $('pdt').textContent = f(paid); $('ch').textContent = f(Math.max(0, paid - c.tot));
    $('payBtn').disabled = !cart.length || paid < c.tot - 0.005;
  }
  function reset() { cart = []; cust = 0; $('cu').value = ''; ['dc', 'pc', 'pk', 'pq'].forEach(i => $(i).value = ''); $('dt').value = 'a'; draw(); $('s').focus(); }
  async function api(a, body) {
    const r = await fetch('api.php?a=' + a, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': D.csrf }, body: JSON.stringify(body || {}) });
    return r.json();
  }
  async function pay() {
    if ($('payBtn').disabled) return;
    $('payBtn').disabled = true;
    const c = calc();
    const w = window.open('about:blank', '_blank', 'width=420,height=700');
    const res = await api('sale', { items: cart.map(i => ({ id: i.id, qty: i.qty })), discount: +$('dc').value || 0, dtype: $('dt').value, customer: cust,
      pay: { cash: +$('pc').value || 0, card: +$('pk').value || 0, qr: +$('pq').value || 0 } });
    if (!res.ok) { if (w) w.close(); toast(res.err, 1); return draw(); }
    cart.forEach(i => { const p = P.find(x => x.id == i.id); if (p) p.stock = r2(p.stock - i.qty); });
    if (w) w.location = 'receipt.php?id=' + res.id + '&print=1'; else toast('Allow pop-ups to print receipts (or open it from Sales).', 1);
    toast('Sale completed · Total ' + f(c.tot)); reset(); grid();
  }
  async function hold() {
    if (!cart.length) return;
    const label = prompt('Label for this held bill (e.g. customer name):', '') ; if (label === null) return;
    const res = await api('hold', { label, cart: { items: cart, cust, cuName: $('cu').value, dc: $('dc').value, dt: $('dt').value } });
    if (res.ok) { toast('Bill held'); reset(); } else toast(res.err, 1);
  }
  async function recall() {
    const res = await api('held'); if (!res.ok) return toast(res.err, 1);
    if (!res.rows.length) return toast('No held bills');
    const m = modal('Held bills', '<table class="tbl">' + res.rows.map(h => '<tr><td><b>' + esc(h.label) + '</b><br><small>' + esc(h.name) + ' · ' + esc(h.created_at) +
      '</small></td><td class="r"><button class="btn pri sm" data-h="' + h.id + '">Recall</button> <button class="btn bad sm" data-hd="' + h.id + '">Delete</button></td></tr>').join('') + '</table>');
    m.addEventListener('click', async e => {
      const id = e.target.dataset.h || e.target.dataset.hd; if (!id) return;
      const del = !!e.target.dataset.hd;
      if (del && !confirm('Delete this held bill?')) return;
      if (!del && cart.length && !confirm('Replace current cart with the held bill?')) return;
      const r = await api('recall', { id, delete: true });
      if (!r.ok) return toast(r.err, 1);
      m.remove();
      if (!del) {
        const c = r.cart; cart = (c.items || []).map(i => { const p = P.find(x => x.id == i.id); return p ? { ...i, price: p.price, stock: p.stock, name: p.name } : null; }).filter(Boolean);
        cust = c.cust || 0; $('cu').value = c.cuName || ''; $('dc').value = c.dc || ''; $('dt').value = c.dt || 'a'; draw();
      } else toast('Deleted');
    });
  }
  function addCustomer() {
    const m = modal('New customer', '<div class="stack"><label>Name<input id="ncn"></label><label>Phone<input id="ncp"></label><button class="btn pri" id="ncs" type="button">Save</button></div>');
    m.querySelector('#ncs').onclick = async () => {
      const r = await api('customer_add', { name: m.querySelector('#ncn').value, phone: m.querySelector('#ncp').value });
      if (!r.ok) return toast(r.err, 1);
      D.custs.push({ id: r.id, name: r.name, phone: r.phone, points: 0 });
      const o = document.createElement('option'); o.value = r.name + (r.phone ? ' · ' + r.phone : ''); o.dataset.id = r.id; $('culist').appendChild(o);
      cust = r.id; $('cu').value = o.value; m.remove(); toast('Customer added');
    };
    m.querySelector('#ncn').focus();
  }

  document.addEventListener('click', e => {
    const t = e.target;
    if (t.dataset.c !== undefined && t.classList.contains('chip')) { cat = +t.dataset.c; chips(); grid(); }
    const pc = t.closest('.pcard'); if (pc) add(pc.dataset.id);
    if (t.dataset.rm !== undefined) { cart.splice(+t.dataset.rm, 1); draw(); }
    if (t.dataset.d && t.dataset.k !== undefined) {
      const i = cart[+t.dataset.k], n = r2(i.qty + +t.dataset.d);
      if (n <= 0) cart.splice(+t.dataset.k, 1); else if (n > i.stock + 1e-9) toast('Only ' + i.stock + ' in stock', 1); else i.qty = n; draw();
    }
    if (t.dataset.q) {
      const c = calc();
      if (t.dataset.q === 'exact') { $('pc').value = f(c.tot); $('pk').value = ''; $('pq').value = ''; }
      else $('pc').value = f((+$('pc').value || 0) + +t.dataset.q);
      draw();
    }
  });
  document.addEventListener('change', e => {
    if (e.target.classList.contains('qin')) {
      const i = cart[+e.target.dataset.k]; let n = r2(+e.target.value);
      if (n <= 0) cart.splice(+e.target.dataset.k, 1); else { if (n > i.stock) { n = i.stock; toast('Only ' + i.stock + ' in stock', 1); } i.qty = n; }
      draw();
    }
  });
  $('s').addEventListener('input', grid);
  $('s').addEventListener('keydown', e => {
    if (e.key !== 'Enter') return;
    const v = $('s').value.trim().toLowerCase(); if (!v) return;
    let p = P.find(x => (x.barcode || '').toLowerCase() === v);
    if (!p) { const m = P.filter(x => x.name.toLowerCase().includes(v)); if (m.length === 1) p = m[0]; }
    if (p) { add(p.id); $('s').value = ''; grid(); } else toast('No exact match', 1);
  });
  $('cu').addEventListener('input', () => {
    const o = [...$('culist').options].find(x => x.value === $('cu').value); cust = o ? +o.dataset.id : 0;
  });
  $('cuClr').onclick = () => { cust = 0; $('cu').value = ''; };
  $('cuAdd').onclick = addCustomer;
  ['dc', 'dt', 'pc', 'pk', 'pq'].forEach(i => $(i).addEventListener('input', draw));
  $('payBtn').onclick = pay; $('holdBtn').onclick = hold; $('recallBtn').onclick = recall;
  $('clrBtn').onclick = () => { if (!cart.length || confirm('Clear the cart?')) reset(); };
  document.addEventListener('keydown', e => {
    const k = { F2: () => $('s').focus(), F4: hold, F6: recall, F8: () => $('clrBtn').click(), F9: pay }[e.key];
    if (k) { e.preventDefault(); k(); }
  });
  chips(); grid(); draw(); $('s').focus();
})();
