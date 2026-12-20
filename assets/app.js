function calcShipping(prod) {
  if (!prod || Number(prod.is_physical) !== 1) return { kg: 0, idr: 0, usd: 0 };
  const cfg = window.STORE_CFG || { shipRateIdr: 15000, shipRateUsd: 1.0 };
  const kg = Math.max(1, Math.ceil((Number(prod.weight_gram) || 0) / 1000));
  return {
    kg,
    idr: kg * (Number(cfg.shipRateIdr) || 0),
    usd: kg * (Number(cfg.shipRateUsd) || 0)
  };
}

function methodLabel(m) {
  const map = {
    QRIS: 'QRIS (Barcode)',
    DANA: 'DANA',
    OVO: 'OVO',
    GOPAY: 'GoPay',
    SHOPEEPAY: 'ShopeePay',
    LINKAJA: 'LinkAja',
    PAYPAL_USD: 'PayPal (USD)',
    COD: 'COD (Bayar di Tempat)'
  };
  return map[m] || m;
}

function syncPaymentOptions() {
  const isPhys = selectedProduct && Number(selectedProduct.is_physical) === 1;
  const codEnabled = !!(window.STORE_CFG && window.STORE_CFG.codEnabled);
  const codBtn = document.getElementById('payCodBtn');
  if (codBtn) {
    codBtn.style.display = (isPhys && codEnabled) ? 'inline-flex' : 'none';
  }
  if ((!isPhys || !codEnabled) && selectedPayment === 'COD') {
    setPaymentMethod('QRIS');
  }
}

function setPaymentMethod(method) {
  selectedPayment = method;
  document.querySelectorAll('.pay-opt-btn').forEach(b => {
    b.classList.toggle('active', b.dataset.method === method);
  });
  updateSummary();
}

function renderProducts() {
  const box = document.getElementById('productContainer');
  if (!box) return;
  const kw = (searchKeyword || '').trim().toLowerCase();
  const list = (CATALOG || []).filter(p => {
    const matchCat = currentCategory === 'all' || p.category === currentCategory;
    const matchKw = !kw || p.name.toLowerCase().includes(kw) || p.code.toLowerCase().includes(kw);
    return matchCat && matchKw;
  });
  if (list.length === 0) {
    box.innerHTML = '<div style="grid-column:1/-1; font-size:13px; color:#71717a;">Produk tidak ditemukan.</div>';
    return;
  }
  box.innerHTML = list.map(p => {
    const sel = selectedProduct && selectedProduct.code === p.code ? ' selected' : '';
    const tag = Number(p.is_physical) === 1 ? `Fisik (${Number(p.weight_gram) || 0}g)` : 'Digital';
    return `<div class="mp-prod-card${sel}" data-product-name="${p.name}" onclick="selectProduct('${p.code}')">
      <div style="font-weight:700; font-size:13px;">${p.name}</div>
      <div style="font-size:11px; color:#a1a1aa; margin:4px 0;">${tag}</div>
      <div style="font-weight:800; color:#fbbf24;">Rp ${Number(p.price_idr).toLocaleString('id-ID')} <span style="font-size:10px;color:#d4d4d8;">($${Number(p.price_usd).toFixed(2)})</span></div>
    </div>`;
  }).join('');
  syncPaymentOptions();
  updateSummary();
}

function selectProduct(code) {
  selectedProduct = CATALOG.find(p => p.code === code) || null;
  const addrBox = document.getElementById('physicalAddressBox');
  if (addrBox) {
    addrBox.style.display = (selectedProduct && Number(selectedProduct.is_physical) === 1) ? 'block' : 'none';
  }
  syncPaymentOptions();
  renderProducts();
}

function filterCat(slug, btn) {
  currentCategory = slug;
  document.querySelectorAll('.mp-cat-tile').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  renderProducts();
}

function handleTopSearch(val) {
  searchKeyword = val || '';
  renderProducts();
}

function updateSummary() {
  const sp = document.getElementById('sumProd');
  const st = document.getElementById('sumType');
  const stg = document.getElementById('sumTarget');
  const ssh = document.getElementById('sumShip');
  const sm = document.getElementById('sumMethod');
  const tot = document.getElementById('sumTotal');
  const inp = document.getElementById('custTarget');

  const ship = calcShipping(selectedProduct);
  const baseUsd = selectedProduct ? Number(selectedProduct.price_usd) : 0;
  const baseIdr = selectedProduct ? Number(selectedProduct.price_idr) : 0;
  const totalUsd = baseUsd + ship.usd;
  const totalIdr = baseIdr + ship.idr;

  if (sp) sp.textContent = selectedProduct ? selectedProduct.name : '-';
  if (st) st.textContent = selectedProduct ? (Number(selectedProduct.is_physical) === 1 ? 'Fisik' : 'Digital') : '-';
  if (stg) stg.textContent = inp && inp.value ? inp.value : '-';
  if (ssh) ssh.textContent = ship.idr > 0 ? `Rp ${ship.idr.toLocaleString('id-ID')} ($${ship.usd.toFixed(2)})` : 'Gratis / Digital';
  if (sm) sm.textContent = methodLabel(selectedPayment);
  if (tot) {
    tot.textContent = selectedProduct
      ? (selectedPayment === 'PAYPAL_USD'
          ? `$${totalUsd.toFixed(2)} USD (Rp ${totalIdr.toLocaleString('id-ID')})`
          : `Rp ${totalIdr.toLocaleString('id-ID')} ($${totalUsd.toFixed(2)})`)
      : 'Rp 0';
  }
}

function scrollToCheckout() {
  const el = document.getElementById('checkoutSection') || document.querySelector('.mp-bottom-dock');
  if (el) el.scrollIntoView({ behavior: 'smooth' });
}

function openModal(id) {
  const m = document.getElementById(id);
  if (m) m.style.display = 'flex';
}

function closeModal(id) {
  const m = document.getElementById(id);
  if (m) m.style.display = 'none';
}

function toggleThemeMode() {
  const root = document.documentElement;
  const body = document.body;
  const isDark = !root.classList.contains('dark-mode');
  root.classList.toggle('dark-mode', isDark);
  body.classList.toggle('dark-mode', isDark);
  try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch (e) {}
}

function copyText(txt) {
  if (navigator.clipboard) {
    navigator.clipboard.writeText(txt).then(() => alert('Disalin: ' + txt));
  } else {
    prompt('Salin nomor / kode:', txt);
  }
}

function showPaymentModal(data) {
  const body = document.getElementById('payModalBody');
  if (!body) {
    alert('Pesanan tercatat: ' + data.ref_id + ' | Rp ' + Number(data.amount_idr).toLocaleString('id-ID'));
    return;
  }
  const amountText = 'Rp ' + Number(data.amount_idr).toLocaleString('id-ID');
  let extra = '';
  if (data.payment_method === 'QRIS') {
    const imgHtml = data.qris_image_url
      ? `<img src="${data.qris_image_url}" alt="QRIS Barcode" style="max-width:220px;width:100%;border-radius:12px;border:1px solid #e4e4e7;margin:10px auto;display:block;"/>`
      : `<div style="padding:18px;border:2px dashed #f67938;border-radius:12px;margin:10px 0;font-size:12px;color:#64748b;">Upload / isi <strong>URL Gambar Barcode QRIS</strong> di Admin &gt; Pengaturan agar barcode tampil di sini.</div>`;
    extra = imgHtml + `<div style="font-size:12px;color:#475569;">Scan QRIS menggunakan m-Banking atau e-Wallet Indonesia, lalu bayar tepat <strong>${amountText}</strong>.</div>`;
  } else if (data.payment_method === 'COD') {
    extra = `<div style="padding:12px;background:#fff7ed;border-radius:10px;margin:10px 0;font-size:13px;">Siapkan uang tunai <strong>${amountText}</strong> (sudah termasuk ongkir Rp ${Number(data.shipping_fee_idr).toLocaleString('id-ID')}) saat paket tiba.</div>`;
  } else {
    const acc = data.ewallet_account || 'Belum diatur di Admin > Pengaturan';
    extra = `<div style="padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin:10px 0;">
      <div style="font-size:12px;color:#64748b;">Tujuan Transfer ${data.payment_method}:</div>
      <div style="font-size:18px;font-weight:900;margin:4px 0;">${acc}</div>
      ${data.ewallet_account ? `<button type="button" class="adm-btn-sm" onclick="copyText('${data.ewallet_account}')">Salin Nomor</button>` : ''}
    </div>`;
  }
  body.innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
      <strong>${methodLabel(data.payment_method)}</strong>
      <button type="button" class="rd-topbar-btn" onclick="closeModal('payModal')" aria-label="Tutup">&times;</button>
    </div>
    <div style="font-size:12px;color:#64748b;">Ref: <strong>${data.ref_id}</strong></div>
    <div style="font-size:20px;font-weight:900;color:#f67938;margin:6px 0;">${amountText}</div>
    <div style="font-size:12px;margin-bottom:8px;">${data.product_name}</div>
    ${extra}
    <div style="display:flex;gap:8px;margin-top:14px;">
      <a class="mp-dock-btn" style="padding:10px;font-size:13px;" href="index.php?rpage=dashboard&ref=${encodeURIComponent(data.ref_id)}">Cek Status Order</a>
    </div>
  `;
  openModal('payModal');
}

async function submitOrder() {
  const target = (document.getElementById('custTarget')?.value || '').trim();
  const address = (document.getElementById('shippingAddress')?.value || '').trim();
  if (!selectedProduct) {
    alert('Silakan pilih produk terlebih dahulu.');
    return;
  }
  if (!target) {
    alert('Silakan isi nomor HP / ID tujuan / nama penerima.');
    document.getElementById('custTarget')?.focus();
    return;
  }
  if (Number(selectedProduct.is_physical) === 1 && !address) {
    alert('Alamat pengiriman wajib diisi untuk produk fisik.');
    document.getElementById('shippingAddress')?.focus();
    return;
  }

  const btn = document.getElementById('btnSubmit');
  if (btn) { btn.disabled = true; btn.style.opacity = '0.7'; }

  try {
    const res = await fetch('api/order.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        product_code: selectedProduct.code,
        target_number: target,
        shipping_address: address,
        payment_method: selectedPayment
      })
    });
    const data = await res.json();
    if (!data.ok) {
      alert(data.error || 'Gagal membuat pesanan.');
      return;
    }
    if (data.payment_method === 'PAYPAL_USD' && data.checkout_url) {
      window.location.href = data.checkout_url;
      return;
    }
    showPaymentModal(data);
  } catch (e) {
    alert('Kesalahan jaringan saat memproses order.');
  } finally {
    if (btn) { btn.disabled = false; btn.style.opacity = '1'; }
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const inp = document.getElementById('custTarget');
  if (inp) inp.addEventListener('input', updateSummary);
  const params = new URLSearchParams(window.location.search);
  const pick = params.get('pick');
  if (pick && CATALOG.some(p => p.code === pick)) {
    selectProduct(pick);
  } else {
    renderProducts();
  }
});
