function getShippingServices() {
  const cfg = window.STORE_CFG || {};
  if (Array.isArray(cfg.shippingServices) && cfg.shippingServices.length > 0) {
    return cfg.shippingServices;
  }
  return [
    { code: 'REG', name: 'Reguler (JNE/J&T)', rate_idr: Number(cfg.shipRateIdr) || 15000, rate_usd: Number(cfg.shipRateUsd) || 1.0, etd: '2-4 hari' }
  ];
}

function getSelectedCourier() {
  const sel = document.getElementById('shippingCourier');
  const services = getShippingServices();
  const code = (sel && sel.value) ? sel.value : services[0].code;
  return services.find(s => String(s.code).toUpperCase() === String(code).toUpperCase()) || services[0];
}

function calcShipping(prod) {
  if (!prod || Number(prod.is_physical) !== 1) return { kg: 0, idr: 0, usd: 0, free: false, courier: null };
  const cfg = window.STORE_CFG || {};
  const svc = getSelectedCourier();
  const priceIdr = Number(prod.price_idr) || 0;
  const freeMin = Number(cfg.freeShipMinIdr) || 0;
  const free = freeMin > 0 && priceIdr >= freeMin;
  const kg = Math.max(1, Math.ceil((Number(prod.weight_gram) || 0) / 1000));
  return {
    kg,
    free,
    courier: svc,
    idr: free ? 0 : kg * (Number(svc.rate_idr) || 0),
    usd: free ? 0 : kg * (Number(svc.rate_usd) || 0)
  };
}

function getCodFee(prod, method) {
  if (method !== 'COD' || !prod || Number(prod.is_physical) !== 1) return { idr: 0, usd: 0 };
  const cfg = window.STORE_CFG || {};
  return {
    idr: Math.max(0, Number(cfg.codFeeIdr) || 0),
    usd: Math.max(0, Number(cfg.codFeeUsd) || 0)
  };
}

function syncPaymentOptions() {
  const isPhys = selectedProduct && Number(selectedProduct.is_physical) === 1;
  const cfg = window.STORE_CFG || {};
  const codEnabled = !!cfg.codEnabled;
  const codBtn = document.getElementById('payCodBtn');
  const codNoteBox = document.getElementById('codNoteBox');
  const shipBox = document.getElementById('shippingCourierBox');

  if (shipBox) shipBox.style.display = isPhys ? 'block' : 'none';
  if (codBtn) {
    codBtn.style.display = (isPhys && codEnabled) ? 'inline-flex' : 'none';
  }
  if (codNoteBox) {
    codNoteBox.style.display = (isPhys && codEnabled && selectedPayment === 'COD' && cfg.codNote) ? 'block' : 'none';
  }
  if ((!isPhys || !codEnabled) && selectedPayment === 'COD') {
    setPaymentMethod('PAYPAL_USD');
  }
}

function setPaymentMethod(method) {
  selectedPayment = method;
  document.querySelectorAll('.pay-opt-btn').forEach(b => {
    b.classList.toggle('active', b.dataset.method === method);
  });
  syncPaymentOptions();
  updateSummary();
  if (typeof updateConfirmModal === 'function') updateConfirmModal();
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
      <div style="font-weight:800; color:#fbbf24;">$${Number(p.price_usd).toFixed(2)} USD <span style="font-size:10px;color:#d4d4d8;">(Rp ${Number(p.price_idr).toLocaleString('id-ID')})</span></div>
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
  const scfRow = document.getElementById('sumCodFeeRow');
  const scf = document.getElementById('sumCodFee');
  const sm = document.getElementById('sumMethod');
  const tot = document.getElementById('sumTotal');
  const inp = document.getElementById('custTarget');

  const ship = calcShipping(selectedProduct);
  const codFee = getCodFee(selectedProduct, selectedPayment);
  const baseUsd = selectedProduct ? Number(selectedProduct.price_usd) : 0;
  const baseIdr = selectedProduct ? Number(selectedProduct.price_idr) : 0;
  const totalUsd = baseUsd + ship.usd + codFee.usd;
  const totalIdr = baseIdr + ship.idr + codFee.idr;

  if (sp) sp.textContent = selectedProduct ? selectedProduct.name : '-';
  if (st) st.textContent = selectedProduct ? (Number(selectedProduct.is_physical) === 1 ? 'Fisik' : 'Digital') : '-';
  if (stg) stg.textContent = inp && inp.value ? inp.value : '-';
  if (ssh) {
    if (!selectedProduct || Number(selectedProduct.is_physical) !== 1) {
      ssh.textContent = 'Gratis / Digital';
    } else if (ship.free) {
      ssh.textContent = `Gratis Ongkir (${ship.courier ? ship.courier.name : ''})`;
    } else {
      ssh.textContent = `${ship.courier ? ship.courier.name + ' • ' : ''}$${ship.usd.toFixed(2)} (Rp ${ship.idr.toLocaleString('id-ID')})`;
    }
  }
  if (scfRow && scf) {
    if (codFee.idr > 0 || codFee.usd > 0) {
      scfRow.style.display = 'flex';
      scf.textContent = `Rp ${codFee.idr.toLocaleString('id-ID')} ($${codFee.usd.toFixed(2)})`;
    } else {
      scfRow.style.display = 'none';
    }
  }
  if (sm) sm.textContent = selectedPayment === 'COD' ? 'COD (Bayar di Tempat)' : (selectedPayment === 'TRIPAY_IDR' ? 'Tripay (IDR)' : 'PayPal (USD)');
  if (tot) {
    tot.textContent = selectedProduct
      ? (selectedPayment === 'COD'
          ? `Rp ${totalIdr.toLocaleString('id-ID')} ($${totalUsd.toFixed(2)})`
          : (selectedPayment === 'TRIPAY_IDR' ? `Rp ${totalIdr.toLocaleString('id-ID')}` : `$${totalUsd.toFixed(2)} USD`))
      : '$0.00 USD';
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
  try {
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
  } catch (e) {}
}

function submitOrder() {
  const target = (document.getElementById('custTarget')?.value || '').trim();
  const address = (document.getElementById('shippingAddress')?.value || '').trim();
  if (!selectedProduct) return alert('Silakan pilih produk terlebih dahulu.');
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
  confirmMeta = { label: selectedProduct.name, validity: Number(selectedProduct.is_physical) === 1 ? 'Produk Fisik' : 'Instan' };
  openConfirmModal();
}

async function legacySubmitOrder() {
  const target = (document.getElementById('custTarget')?.value || '').trim();
  const address = (document.getElementById('shippingAddress')?.value || '').trim();
  const courier = (document.getElementById('shippingCourier')?.value || 'REG').trim();
  const cfg = window.STORE_CFG || {};
  const apiUrl = (cfg.apiBaseUrl ? cfg.apiBaseUrl.replace(/\/+$/, '') + '/' : '') + 'api/index.php';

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
    const res = await fetch(apiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        product_code: selectedProduct.code,
        target_number: target,
        shipping_address: address,
        shipping_courier: courier,
        payment_method: selectedPayment
      })
    });
    const data = await res.json();
    if (!data.ok) {
      alert(data.error || 'Gagal membuat pesanan.');
      return;
    }
    if (data.payment_method === 'COD') {
      const feeTxt = Number(data.cod_fee_idr) > 0 ? ` | Biaya COD: Rp ${Number(data.cod_fee_idr).toLocaleString('id-ID')}` : '';
      alert('Pesanan COD tercatat! Ref: ' + data.ref_id + ' | Kurir: ' + (data.shipping_courier || '-') + ' | Ongkir: Rp ' + Number(data.shipping_fee_idr).toLocaleString('id-ID') + feeTxt + ' | Total: Rp ' + Number(data.amount_idr).toLocaleString('id-ID'));
      return;
    }
    if (data.checkout_url) {
      window.location.href = data.checkout_url;
    } else {
      alert('Pesanan tercatat: ' + data.ref_id + ' (' + (data.payment_method === 'TRIPAY_IDR' ? 'Rp ' + Number(data.amount_idr).toLocaleString('id-ID') : '$' + data.amount_usd + ' USD') + '). ' + (data.gateway_info || 'Lengkapi kredensial di config.php atau Admin > Pengaturan.'));
    }
  } catch (e) {
    alert('Kesalahan jaringan saat memproses order.');
  } finally {
    if (btn) { btn.disabled = false; btn.style.opacity = '1'; }
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const inp = document.getElementById('custTarget');
  if (inp) inp.addEventListener('input', () => { updateOperatorBadge(); updateSummary(); });
  updateOperatorBadge();
  renderRecentNumbers();
  const courierSel = document.getElementById('shippingCourier');
  if (courierSel) courierSel.addEventListener('change', updateSummary);
  const params = new URLSearchParams(window.location.search);
  const pick = params.get('pick');
  if (pick && CATALOG.some(p => p.code === pick)) {
    selectProduct(pick);
  } else {
    renderProducts();
  }
});


let confirmMeta = { label: '', validity: '' };

function detectOperator(raw) {
  const digits = String(raw || '').replace(/[^0-9]/g, '');
  let p = digits;
  if (p.startsWith('62')) p = '0' + p.slice(2);
  if (p.length < 4) return null;
  const pref = p.slice(0, 4);
  if (['0851'].includes(pref) && p.startsWith('08515')) return { name: 'by.U', badge: 'by.U', color: '#0ea5e9' };
  if (['0811','0812','0813','0821','0822','0823','0851','0852','0853'].includes(pref)) return { name: 'Telkomsel', badge: 'TSEL', color: '#dc2626' };
  if (['0814','0815','0816','0855','0856','0857','0858'].includes(pref)) return { name: 'Indosat', badge: 'IM3', color: '#ca8a04' };
  if (['0817','0818','0819','0859','0877','0878'].includes(pref)) return { name: 'XL', badge: 'XL', color: '#2563eb' };
  if (['0831','0832','0833','0838'].includes(pref)) return { name: 'AXIS', badge: 'AXIS', color: '#7c3aed' };
  if (['0895','0896','0897','0898','0899'].includes(pref)) return { name: 'Tri', badge: '3', color: '#ea580c' };
  if (['0881','0882','0883','0884','0885','0886','0887','0888','0889'].includes(pref)) return { name: 'Smartfren', badge: 'SF', color: '#e11d48' };
  return null;
}

function formatPhonePlus62(raw) {
  const s = String(raw || '').trim();
  const digits = s.replace(/[^0-9]/g, '');
  if (digits.startsWith('08')) return '+62' + digits.slice(1);
  if (digits.startsWith('628')) return '+' + digits;
  return s || '-';
}

function getRecentNumbers() {
  try {
    const arr = JSON.parse(localStorage.getItem('rp_recent_nums') || '[]');
    return Array.isArray(arr) ? arr : [];
  } catch (e) { return []; }
}

function saveRecentNumber(num, opName) {
  const clean = String(num || '').trim();
  if (!clean) return;
  let arr = getRecentNumbers().filter(x => x.num !== clean);
  arr.unshift({ num: clean, op: opName || 'HP' });
  arr = arr.slice(0, 6);
  try { localStorage.setItem('rp_recent_nums', JSON.stringify(arr)); } catch (e) {}
  renderRecentNumbers();
}

function renderRecentNumbers() {
  const row = document.getElementById('gpRecentRow');
  if (!row) return;
  const list = getRecentNumbers();
  if (list.length === 0) {
    row.innerHTML = '<span style="font-size:12px;color:#71717a;">Belum ada riwayat nomor. Nomor yang dibayar akan muncul di sini.</span>';
    return;
  }
  row.innerHTML = list.map(item => {
    const op = detectOperator(item.num);
    const badge = op ? op.badge : 'HP';
    const col = op ? op.color : '#52525b';
    return `<button type="button" class="gp-recent-pill" onclick="pickRecentNumber('${item.num.replace(/'/g, '')}')">
      <span class="gp-recent-dot" style="background:${col}">${badge.slice(0, 2)}</span>
      <span>${item.num}</span>
    </button>`;
  }).join('');
}

function pickRecentNumber(num) {
  const inp = document.getElementById('custTarget');
  if (inp) {
    inp.value = num;
    updateOperatorBadge();
    updateSummary();
  }
}

function updateOperatorBadge() {
  const inp = document.getElementById('custTarget');
  const badge = document.getElementById('gpOpBadge');
  const lbl = document.getElementById('gpProviderName');
  if (!inp || !badge) return;
  const op = detectOperator(inp.value);
  if (op) {
    badge.style.display = 'flex';
    badge.textContent = op.badge;
    badge.style.color = op.color;
    if (lbl) lbl.textContent = op.name;
  } else {
    badge.style.display = 'none';
    if (lbl) lbl.textContent = 'Nomor Tujuan';
  }
}

function openConfirmForProduct(code, displayVal, displayDays) {
  const prod = (CATALOG || []).find(p => p.code === code);
  if (!prod) return;
  selectedProduct = prod;
  confirmMeta = { label: displayVal || prod.name, validity: displayDays || '' };
  const target = (document.getElementById('custTarget')?.value || '').trim();
  if (!target) {
    alert('Silakan isi nomor tujuan terlebih dahulu.');
    document.getElementById('custTarget')?.focus();
    return;
  }
  // Default ke Tripay (IDR) bila tersedia untuk halaman pulsa agar cocok dengan tampilan Rp
  const cfg = window.STORE_CFG || {};
  if (cfg.tripayEnabled && selectedPayment === 'COD') {
    setPaymentMethod('TRIPAY_IDR');
  } else {
    updateConfirmModal();
  }
  openConfirmModal();
}

function openConfirmModal() {
  const modal = document.getElementById('confirmPayModal');
  if (!modal) return;
  updateConfirmModal();
  modal.classList.add('open');
}

function closeConfirmModal() {
  const modal = document.getElementById('confirmPayModal');
  if (modal) modal.classList.remove('open');
}

function updateConfirmModal() {
  if (!selectedProduct) return;
  const target = (document.getElementById('custTarget')?.value || '').trim();
  const isPhys = Number(selectedProduct.is_physical) === 1;
  const op = isPhys ? null : detectOperator(target);
  const ship = calcShipping(selectedProduct);
  const codFee = getCodFee(selectedProduct, selectedPayment);
  const baseIdr = Number(selectedProduct.price_idr) || 0;
  const baseUsd = Number(selectedProduct.price_usd) || 0;
  const totalIdr = baseIdr + ship.idr + codFee.idr;
  const totalUsd = baseUsd + ship.usd + codFee.usd;

  const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
  set('cfmTarget', isPhys ? (target || '-') : formatPhonePlus62(target));
  set('cfmProvider', isPhys ? 'Produk Fisik' : (op ? op.name : 'Operator'));
  set('cfmProdLabel', isPhys ? 'Produk' : 'Jumlah pulsa / paket');
  set('cfmProd', confirmMeta.label || selectedProduct.name);
  set('cfmValidity', isPhys ? `${Number(selectedProduct.weight_gram) || 0} gram` : (confirmMeta.validity || 'Instan'));

  const courierRow = document.getElementById('cfmCourierRow');
  if (courierRow) {
    courierRow.style.display = isPhys ? 'flex' : 'none';
    if (isPhys && ship.courier) set('cfmCourier', ship.courier.name);
  }

  const shipRow = document.getElementById('cfmShipRow');
  if (shipRow) {
    shipRow.style.display = isPhys ? 'flex' : 'none';
    set('cfmShip', ship.free ? 'Gratis Ongkir' : `Rp${ship.idr.toLocaleString('id-ID')} ($${ship.usd.toFixed(2)})`);
  }

  const codRow = document.getElementById('cfmCodFeeRow');
  if (codRow) {
    const showCod = codFee.idr > 0 || codFee.usd > 0;
    codRow.style.display = showCod ? 'flex' : 'none';
    if (showCod) set('cfmCodFee', `Rp${codFee.idr.toLocaleString('id-ID')} ($${codFee.usd.toFixed(2)})`);
  }

  const cfmCodBtn = document.getElementById('cfmCodBtn');
  if (cfmCodBtn) {
    cfmCodBtn.style.display = (isPhys && window.STORE_CFG && window.STORE_CFG.codEnabled) ? 'inline-flex' : 'none';
  }

  const isUsd = selectedPayment === 'PAYPAL_USD';
  set('cfmBasePrice', isUsd ? `$${baseUsd.toFixed(2)} USD` : `Rp${baseIdr.toLocaleString('id-ID')}`);
  const totStr = isUsd ? `$${totalUsd.toFixed(2)} USD` : `Rp${totalIdr.toLocaleString('id-ID')}`;
  set('cfmTotal', totStr);
  const btnTot = document.getElementById('cfmBtnTotal');
  if (btnTot) btnTot.innerHTML = `${totStr} &#10148;`;

  document.querySelectorAll('.cfm-pay-opt').forEach(b => {
    b.classList.toggle('active', b.dataset.method === selectedPayment);
  });
}

async function confirmAndSubmitOrder() {
  const target = (document.getElementById('custTarget')?.value || '').trim();
  const address = (document.getElementById('shippingAddress')?.value || '').trim();
  const courier = (document.getElementById('shippingCourier')?.value || 'REG').trim();
  const cfg = window.STORE_CFG || {};
  const apiUrl = (cfg.apiBaseUrl ? cfg.apiBaseUrl.replace(/\/+$/, '') + '/' : '') + 'api/index.php';

  if (!selectedProduct) return alert('Silakan pilih produk terlebih dahulu.');
  if (!target) {
    alert('Silakan isi nomor HP / ID tujuan / nama penerima.');
    document.getElementById('custTarget')?.focus();
    return;
  }
  if (Number(selectedProduct.is_physical) === 1 && !address) {
    closeConfirmModal();
    alert('Alamat pengiriman wajib diisi untuk produk fisik.');
    document.getElementById('shippingAddress')?.focus();
    return;
  }

  const btn = document.getElementById('btnConfirmPay');
  if (btn) btn.disabled = true;

  try {
    const res = await fetch(apiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        product_code: selectedProduct.code,
        target_number: target,
        shipping_address: address,
        shipping_courier: courier,
        payment_method: selectedPayment
      })
    });
    const data = await res.json();
    if (!data.ok) {
      alert(data.error || 'Gagal membuat pesanan.');
      return;
    }
    if (Number(selectedProduct.is_physical) !== 1) {
      const op = detectOperator(target);
      saveRecentNumber(target, op ? op.name : '');
    }
    closeConfirmModal();
    if (data.payment_method === 'COD') {
      const feeTxt = Number(data.cod_fee_idr) > 0 ? ` | Biaya COD: Rp ${Number(data.cod_fee_idr).toLocaleString('id-ID')}` : '';
      alert('Pesanan COD tercatat! Ref: ' + data.ref_id + ' | Kurir: ' + (data.shipping_courier || '-') + ' | Ongkir: Rp ' + Number(data.shipping_fee_idr).toLocaleString('id-ID') + feeTxt + ' | Total: Rp ' + Number(data.amount_idr).toLocaleString('id-ID'));
      return;
    }
    if (data.checkout_url) {
      window.location.href = data.checkout_url;
    } else {
      alert('Pesanan tercatat: ' + data.ref_id + ' (' + (data.payment_method === 'TRIPAY_IDR' ? 'Rp ' + Number(data.amount_idr).toLocaleString('id-ID') : '$' + data.amount_usd + ' USD') + '). ' + (data.gateway_info || 'Lengkapi kredensial di config.php atau Admin > Pengaturan.'));
    }
  } catch (e) {
    alert('Kesalahan jaringan saat memproses order.');
  } finally {
    if (btn) btn.disabled = false;
  }
}
