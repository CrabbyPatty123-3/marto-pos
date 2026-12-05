'use strict';
const $ = selector => document.querySelector(selector);
const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const peso = cents => new Intl.NumberFormat('en-PH', {style:'currency',currency:'PHP'}).format(Number(cents)/100);
const svg = (path) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${path}"/></svg>`;
const closeIcon = svg('m6 6 12 12 M6 18 18 6');
const downloadIcon = svg('M12 3v12 m-5-5 5 5 5-5 M4 16v5h16v-5');
let state = null, busy = false, category = '', search = '', paymentMethod = 'Cash';
let cash = '', discount = '0', reference = '', confirmed = false, provider = 'GCash';
let currentReceipt = null, returnFocus = null, toastTimer, pendingCheckout = null;

function toast(message) {
  $('#toast').textContent = message;
  $('#toast').classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => $('#toast').classList.remove('show'), 5500);
}

function parseAmount(value) {
  if (!/^\d{1,8}(\.\d{1,2})?$/.test(value.trim())) return null;
  const [whole, fraction=''] = value.trim().split('.');
  const amount = Number(whole)*100 + Number(fraction.padEnd(2,'0'));
  return amount <= 1000000000 ? amount : null;
}

async function request(url, data) {
  const response = await fetch(url, data ? {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(data)} : {});
  let result;
  try { result = await response.json(); } catch { throw new Error('The local service did not respond. Check that PHP and MySQL are running.'); }
  if (!result.ok) throw new Error(result.error || 'The request could not be completed.');
  return result;
}

function art(p) {
  return Number(p.has_photo) ? `<img class="product-photo" src="product-photo.php?id=${Number(p.id)}" alt="" loading="lazy">` : '';
}

// If a saved photo becomes unavailable, keep the same blank area without a broken-image icon.
document.addEventListener('error',event=>{
  if(event.target instanceof HTMLImageElement && event.target.classList.contains('product-photo')) event.target.hidden=true;
},true);

const photoInput=$('#product-photo-input'), photoPreview=$('#product-photo-preview'), removePhoto=$('#remove-product-photo');
if(photoInput && photoPreview) {
  const savedPhoto=photoPreview.innerHTML;
  let previewUrl=null;
  const preview=()=>{
    if(previewUrl) { URL.revokeObjectURL(previewUrl);previewUrl=null; }
    photoInput.setCustomValidity('');
    if(removePhoto?.checked) { photoInput.value='';photoPreview.replaceChildren();return; }
    const file=photoInput.files[0];
    if(!file) { photoPreview.innerHTML=savedPhoto;return; }
    if(!['image/jpeg','image/png'].includes(file.type) || file.size>2*1024*1024) {
      photoInput.setCustomValidity('Choose a JPG or PNG photo up to 2 MB.');
      photoInput.reportValidity();photoPreview.innerHTML=savedPhoto;return;
    }
    const img=document.createElement('img');img.alt='Selected product photo';
    previewUrl=URL.createObjectURL(file);img.src=previewUrl;photoPreview.replaceChildren(img);
  };
  photoInput.addEventListener('change',()=>{ if(removePhoto)removePhoto.checked=false;preview(); });
  removePhoto?.addEventListener('change',preview);
  if(removePhoto?.checked)preview();
}

function filteredProducts() {
  return state.products.filter(p=>(!category || p.category===category) && `${p.name} ${p.sku} ${p.unit_label}`.toLowerCase().includes(search.toLowerCase()));
}

function focusKey() {
  const element=document.activeElement;
  if (element?.id) return '#'+CSS.escape(element.id);
  if (element?.dataset.add) return `[data-add="${element.dataset.add}"]`;
  if (element?.dataset.product && element?.dataset.operation) return `[data-product="${element.dataset.product}"][data-operation="${element.dataset.operation}"]`;
  return null;
}

function renderProducts() {
  const focused=focusKey(), products=filteredProducts();
  $('#products').classList.toggle('catalog-locked',!state.shift);
  $('#search').disabled=!state.shift;
  $('#categories').hidden=!state.shift;
  if(!state.shift) {
    $('#results-count').textContent='Shift closed';
    $('#products').innerHTML='<div class="shift-gate"><span class="eyebrow">READY WHEN YOU ARE</span><h2>Open your shift to begin.</h2><p>Your products will appear here once your opening cash is recorded.</p><a class="primary" href="index.php?page=shifts">Open shift</a></div>';
    return;
  }
  $('#results-count').textContent=`${products.length} ${products.length===1?'product':'products'}${search?' found':' in the catalog'}`;
  $('#products').innerHTML=products.length?products.map(p=>{
    const quantity=state.basket.items.find(i=>i.id===Number(p.id))?.qty || 0;
    return `<button type="button" class="product" data-add="${p.id}" ${!Number(p.stock_qty)||busy?'disabled':''} aria-label="Add ${esc(p.name)}, ${peso(p.price_cents)}, ${p.stock_qty} available"><span class="product-art">${art(p)}${Number(p.stock_qty)<=Number(p.low_stock)?`<span class="stock-warning">${Number(p.stock_qty)===0?'Sold out':'Low stock'}</span>`:''}${quantity?`<span class="in-cart">${quantity}</span>`:''}</span><span class="product-info"><span class="product-name">${esc(p.name)}</span><span class="product-size">${esc(p.unit_label)}</span><span class="product-bottom"><span class="price">${peso(p.price_cents)}</span><span class="stock-count" aria-label="${Number(p.stock_qty)} units in stock" title="Units in stock">${Number(p.stock_qty)}</span></span></span></button>`;
  }).join(''):(state.products.length?'<div class="empty full-grid">No matching products.<br>Try another name or SKU.</div>':`<div class="empty full-grid">Your catalog is empty.<br>${state.user.role==='admin'?'<a href="index.php?page=product_edit">Add your first product</a>':'Ask the administrator to add products.'}</div>`);
  if(focused)$(focused)?.focus({preventScroll:true});
}

function totals() {
  const subtotal=state.basket.items.reduce((sum,i)=>sum+i.qty*i.price,0);
  const reduction=parseAmount(discount);
  return {subtotal,discount:reduction,total:subtotal-(reduction??0)};
}

function renderPayment() {
  const t=totals();
  $('#payment').innerHTML=`<div class="summary-row"><span>Subtotal</span><span class="mono">${peso(t.subtotal)}</span></div>${state.user.role==='admin'?`<label class="discount-field">Admin discount (₱)<input id="discount" inputmode="decimal" value="${esc(discount)}" aria-label="Admin discount in pesos"></label>`:''}<div class="total-row"><span>Total due</span><span class="mono" id="total-value">${peso(t.total)}</span></div><div class="payment-tabs" role="group" aria-label="Payment method"><button type="button" data-method="Cash" class="${paymentMethod==='Cash'?'active':''}" aria-pressed="${paymentMethod==='Cash'}">${svg('M2 5h20v14H2z M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8')}Cash</button><button type="button" data-method="Online" class="${paymentMethod==='Online'?'active':''}" aria-pressed="${paymentMethod==='Online'}">${svg('M7 2h10v20H7z M10 18h4')}Online</button></div>${paymentMethod==='Cash'?`<label class="field-label" for="cash">Cash received</label><div class="cash-input"><span>₱</span><input id="cash" inputmode="decimal" value="${esc(cash)}" autocomplete="off" aria-describedby="change"></div><div class="cash-presets"><button type="button" data-cash="exact">Exact</button>${[100,200,500,1000].map(n=>`<button type="button" data-cash="${n}">₱${n.toLocaleString()}</button>`).join('')}</div><div id="change" class="change-row" aria-live="polite"></div>`:`<div class="online-form"><label><span class="field-label">Payment service</span><select id="provider"><option ${provider==='GCash'?'selected':''}>GCash</option><option ${provider==='Maya'?'selected':''}>Maya</option></select></label><label><span class="field-label">Reference number</span><input id="reference" type="text" maxlength="60" value="${esc(reference)}" placeholder="Enter payment reference"></label><label class="check-label"><input id="confirmed" type="checkbox" ${confirmed?'checked':''}> I checked the payment externally</label><p class="online-note">Recording only. This app does not process or verify a transfer.</p></div>`}<div class="checkout-actions"><button type="button" class="secondary" id="hold-sale" ${!state.basket.items.length||busy?'disabled':''}>Ⅱ Hold</button><button type="button" class="primary" id="complete-sale">Complete sale ${svg('m5 12 4 4L19 6')}</button></div><div class="checkout-foot"><kbd>Enter</kbd> Review payment &nbsp; <button class="text-btn" type="button" data-help>Shortcuts</button></div>`;
  updatePayment();
}

function updatePayment() {
  if(!state)return;
  const t=totals(), amount=parseAmount(cash), hasItems=state.basket.items.length>0;
  const invalidItems=state.basket.items.some(i=>!i.available||i.qty>i.stock||i.price!==i.quoted_price);
  $('#total-value').textContent=peso(t.total);
  if($('#change'))$('#change').innerHTML=amount===null?'<span>Enter cash to calculate change</span>':`<span>${amount<t.total?'Amount remaining':'Change to return'}</span><strong>${peso(Math.abs(amount-t.total))}</strong>`;
  const paymentValid=paymentMethod==='Cash'?amount!==null&&amount>=t.total:reference.trim().length>0&&confirmed;
  $('#complete-sale').disabled=busy||!hasItems||!state.shift||invalidItems||!paymentValid||t.discount===null||t.discount>=t.subtotal||t.total<=0;
}

function render() {
  const focused=focusKey();
  const categories=[...new Set(state.products.map(p=>p.category))];
  if(category&&!categories.includes(category))category='';
  $('#categories').innerHTML=['',...categories].map(c=>`<button type="button" class="chip ${category===c?'active':''}" data-category="${esc(c)}" aria-pressed="${category===c}">${esc(c||'All products')}</button>`).join('');
  renderProducts();
  $('#cart-count').textContent=`${state.basket.items.reduce((n,i)=>n+i.qty,0)} ITEMS`;
  $('#shift-status').innerHTML=state.shift?'<span class="shift-caption">Shift open · Basket saved automatically</span>':'<a class="shift-callout" href="index.php?page=shifts">Open your shift to complete sales</a>';
  const changed=state.basket.items.some(i=>i.price!==i.quoted_price);
  $('#cart').innerHTML=(changed?'<div class="alert compact">Prices changed. <button type="button" class="text-btn" data-review-prices>Use displayed prices</button></div>':'')+(state.basket.items.length?state.basket.items.map(i=>`<div class="cart-item"><div><div class="cart-item-name">${esc(i.name)}</div><div class="cart-item-size">${esc(i.unit)} · ${peso(i.price)}</div>${!i.available||i.qty>i.stock?'<small class="error-text">Unavailable quantity — adjust this item</small>':''}<div class="quantity"><button type="button" data-product="${i.id}" data-operation="decrease" aria-label="Decrease ${esc(i.name)}" ${busy?'disabled':''}>−</button><span>${i.qty}</span><button type="button" data-product="${i.id}" data-operation="add" aria-label="Increase ${esc(i.name)}" ${busy?'disabled':''}>+</button></div></div><div class="cart-item-right"><span class="mono">${peso(i.price*i.qty)}</span><button type="button" class="remove" data-product="${i.id}" data-operation="remove" aria-label="Remove ${esc(i.name)}" ${busy?'disabled':''}>${closeIcon}</button></div></div>`).join(''):'<div class="empty">Ready for the next customer.<br>Add a product to start.</div>');
  renderPayment();
  if(focused)$(focused)?.focus({preventScroll:true});
}

async function loadState() {
  try {state=await request('api.php');render();} catch(error){$('#cart').innerHTML=`<div class="empty">${esc(error.message)}<br><button type="button" class="secondary" data-reload>Reload saved basket</button></div>`;toast(error.message);}
}

async function mutate(action, extra={}) {
  if(busy||!state)return;
  busy=true;render();
  try {
    const result=await request('api.php',{action,csrf:state.csrf,basket_id:state.basket.id,version:state.basket.version,token:state.basket.token,...extra});
    state=result;
    if(action==='checkout'||action==='hold'){cash='';reference='';confirmed=false;discount='0';}
    if(action==='hold')toast('Sale held. Ready for the next customer.');
    if(result.receipt)showReceipt(result.receipt,true);
  } catch(error) {toast(error.message);}
  finally {busy=false;render();}
}

function showModal(title,content,tools='') {
  returnFocus=document.activeElement;
  $('#modal').innerHTML=`<div class="modal-head"><h2 id="modal-title">${esc(title)}</h2><div class="modal-tools">${tools}<button type="button" class="icon-button" data-close aria-label="Close dialog">${closeIcon}</button></div></div>${content}`;
  if(!$('#modal').open)$('#modal').showModal();
}

function closeModal() {pendingCheckout=null;$('#modal').close();if(returnFocus?.isConnected)returnFocus.focus();}

function confirmCheckout() {
  if(busy||!state||$('#modal').open)return;
  updatePayment();
  if($('#complete-sale').disabled) {toast('Open a shift, review your basket and enter a valid payment first.');return;}
  pendingCheckout={method:paymentMethod==='Cash'?'Cash':provider,cash,discount,reference,confirmed};
  const total=totals().total;
  showModal('Complete this sale?',`<p class="modal-copy">Review the payment before saving the sale.</p><div class="confirm-totals"><div class="list-row"><span>Total due</span><strong>${peso(total)}</strong></div><div class="list-row"><span>Payment</span><strong>${esc(pendingCheckout.method)}</strong></div>${paymentMethod==='Cash'?`<div class="list-row"><span>Cash received</span><strong>${peso(parseAmount(cash))}</strong></div><div class="list-row"><span>Change to return</span><strong>${peso(parseAmount(cash)-total)}</strong></div>`:`<div class="list-row"><span>Reference</span><strong>${esc(reference)}</strong></div>`}</div><div class="modal-actions"><button type="button" class="secondary" data-close>Keep editing</button><button type="button" class="primary" data-confirm-sale>Confirm sale</button></div><p class="notice">Press Enter to confirm, or Esc to keep editing.</p>`);
  $('[data-confirm-sale]').focus();
}

function receiptMarkup(s) {
  return `<article class="receipt"><div class="receipt-brand">${esc(s.store_snapshot)}</div><div class="receipt-center">${esc(s.address_snapshot)}<br>DEMO SALES RECORD · NOT AN OFFICIAL INVOICE</div><div class="receipt-rule"></div><div>${esc(s.number)} · ${esc(s.local_date)}<br>Cashier: ${esc(s.cashier_snapshot)}</div><div class="receipt-rule"></div>${s.items.map(i=>`<div class="receipt-line"><span>${esc(i.name_snapshot)}<br><small>${i.quantity} × ${peso(i.unit_price_cents)}${Number(i.discount_cents)?`<br>Discount ${peso(i.discount_cents)}`:''}</small></span><span>${peso(i.line_total_cents)}</span></div>`).join('')}<div class="receipt-rule"></div><div class="receipt-line"><span>Subtotal</span><span>${peso(s.subtotal_cents)}</span></div>${Number(s.discount_cents)?`<div class="receipt-line"><span>Discount</span><span>−${peso(s.discount_cents)}</span></div>`:''}<div class="receipt-line receipt-total"><span>TOTAL</span><span>${peso(s.total_cents)}</span></div><div class="receipt-line"><span>${esc(s.method)}</span><span>${peso(s.tendered_cents)}</span></div>${s.method==='Cash'?`<div class="receipt-line"><span>Change</span><span>${peso(s.change_cents)}</span></div>`:`<p>Reference: ${esc(s.reference)}</p>`}${s.returns.length?`<div class="receipt-rule"></div><strong>Recorded refunds</strong>${s.returns.map(r=>`<div class="receipt-line"><span>${r.quantity} × ${esc(r.name_snapshot)}<br><small>${esc(r.item_condition)}</small></span><span>${peso(r.refund_cents)}</span></div>`).join('')}`:''}<div class="receipt-rule"></div><div class="receipt-center">Good things, every day.<br>Thank you for dropping by.</div></article>`;
}

function showReceipt(receipt,completed=false) {
  currentReceipt=receipt;
  showModal(completed?'Sale complete':'Receipt preview',receiptMarkup(receipt)+`<p class="notice">Saved in transaction history. <a href="index.php?page=receipt&id=${receipt.id}">Open receipt details</a></p>`,`<button type="button" class="icon-button" data-print aria-label="Print receipt">${svg('M6 9V3h12v6 M6 18H3V9h18v9h-3 M6 14h12v7H6z')}</button><button type="button" class="icon-button" data-download="${receipt.id}" aria-label="Download receipt as image">${downloadIcon}</button>`);
}

async function openReceipt(id) {try{const r=await request(`api.php?receipt=${encodeURIComponent(id)}`);showReceipt(r.receipt);}catch(error){toast(error.message);}}

function downloadReceipt(id) {
  // A regular authenticated response also works in browsers that block blob downloads.
  const link=document.createElement('a');
  link.href='receipt-image.php?id='+encodeURIComponent(id);
  link.download='receipt.png';
  document.body.append(link);link.click();link.remove();
}

// Reveal controls only when the script can make them work; passwords start masked.
document.querySelectorAll('[data-password-toggle]').forEach(button=>{button.hidden=false;});
document.addEventListener('click',event=>{
  const toggle=event.target.closest('[data-password-toggle]');
  if(toggle) {
    const input=document.getElementById(toggle.dataset.passwordToggle);
    const reveal=input.type==='password';
    input.type=reveal?'text':'password';
    toggle.setAttribute('aria-pressed',String(reveal));
    toggle.setAttribute('aria-label',`${reveal?'Hide':'Show'} ${toggle.dataset.label}`);
    return;
  }
  const receiptLink=event.target.closest('[data-receipt]');if(receiptLink){event.preventDefault();openReceipt(receiptLink.dataset.receipt);return;}
  const button=event.target.closest('button');if(!button||button.disabled)return;
  if(button.hasAttribute('data-close'))return closeModal();
  if(button.hasAttribute('data-print'))return window.print();
  if(button.dataset.download)return downloadReceipt(button.dataset.download);
  if(button.hasAttribute('data-reload'))return loadState();
  if(button.hasAttribute('data-help'))return showModal('Keyboard shortcuts','<div class="shortcut-list"><span>Search products</span><kbd>/</kbd><span>Add first available result</span><kbd>Enter in search</kbd><span>Review cash payment</span><kbd>Enter in cash</kbd><span>Confirm reviewed payment</span><kbd>Enter</kbd><span>Close dialog</span><kbd>Esc</kbd></div>');
  if(button.dataset.restock) {
    showModal('Add stock',`<p class="modal-copy">${esc(button.dataset.name)}</p><form method="post" action="index.php?page=inventory"><input type="hidden" name="action" value="stock"><input type="hidden" name="csrf" value="${esc(document.body.dataset.csrf)}"><input type="hidden" name="product_id" value="${Number(button.dataset.restock)}"><input type="hidden" name="direction" value="add"><label class="form-field">Quantity<input name="quantity" type="number" min="1" max="1000000" required></label><label class="form-field">Reason<input name="reason" maxlength="180" placeholder="e.g. Delivery" required></label><div class="modal-actions"><button type="button" class="secondary" data-close>Cancel</button><button class="primary" type="submit">Add stock</button></div></form>`);
    $('#modal [name="quantity"]').focus();return;
  }
  if(button.dataset.deleteStaff) {
    showModal('Delete staff account?',`<p class="modal-copy">Delete access for <strong>${esc(button.dataset.name)}</strong>? This removes the account from Team. Existing sales, shift records and saved baskets remain in history. An open shift must be closed first.</p><form method="post" action="index.php?page=users"><input type="hidden" name="action" value="delete_staff"><input type="hidden" name="id" value="${Number(button.dataset.deleteStaff)}"><input type="hidden" name="csrf" value="${esc(document.body.dataset.csrf)}"><input type="hidden" name="confirm" value="yes"><div class="modal-actions"><button type="button" class="secondary" data-close>Keep account</button><button class="danger" type="submit">Delete staff account</button></div></form>`);return;
  }
  if(button.hasAttribute('data-confirm-sale') && pendingCheckout) {const payment=pendingCheckout;closeModal();return mutate('checkout',payment);}
  if(!state)return;
  if(button.hasAttribute('data-category')){category=button.dataset.category;render();return;}
  if(button.dataset.add)return mutate('basket',{operation:'add',product_id:Number(button.dataset.add)});
  if(button.dataset.product)return mutate('basket',{operation:button.dataset.operation,product_id:Number(button.dataset.product)});
  if(button.hasAttribute('data-review-prices'))return mutate('basket',{operation:'review_prices'});
  if(button.dataset.method){paymentMethod=button.dataset.method;renderPayment();$(`[data-method="${paymentMethod}"]`).focus();return;}
  if(button.dataset.cash){cash=button.dataset.cash==='exact'?(Math.max(0,totals().total)/100).toFixed(2):button.dataset.cash;$('#cash').value=cash;updatePayment();return;}
  if(button.id==='hold-sale')return mutate('hold');
  if(button.id==='complete-sale')return confirmCheckout();
  if(button.id==='clear-cart'&&state.basket.items.length)return showModal('Clear this basket?','<p class="modal-copy">Remove the items in your current basket? Completed and held sales remain saved.</p><div class="modal-actions"><button type="button" class="secondary" data-close>Keep working</button><button type="button" class="primary" data-confirm-clear>Clear basket</button></div>');
  if(button.hasAttribute('data-confirm-clear')){closeModal();return mutate('basket',{operation:'clear'});}
});

document.addEventListener('input',event=>{
  if(event.target.id==='search'){search=event.target.value;renderProducts();}
  if(event.target.id==='cash'){cash=event.target.value;updatePayment();}
  if(event.target.id==='discount'){discount=event.target.value;updatePayment();}
  if(event.target.id==='reference'){reference=event.target.value;updatePayment();}
});
document.addEventListener('change',event=>{
  if(event.target.id==='confirmed'){confirmed=event.target.checked;updatePayment();}
  if(event.target.id==='provider'){provider=event.target.value;updatePayment();}
});
document.addEventListener('keydown',event=>{
  // Holding Enter must never turn one key press into both review and confirmation.
  if(event.key==='Enter' && event.repeat) {event.preventDefault();return;}
  if(!state||$('#modal').open||event.metaKey||event.ctrlKey||event.altKey)return;
  const typing=['INPUT','SELECT','TEXTAREA'].includes(event.target.tagName);
  if(event.key==='/'&&!typing){event.preventDefault();$('#search').focus();$('#search').select();}
  else if(event.key==='Enter'&&event.target.id==='search'){event.preventDefault();const p=filteredProducts().find(p=>Number(p.stock_qty)>0);if(p)mutate('basket',{operation:'add',product_id:Number(p.id)});}
  else if(event.key==='Enter'&&event.target.id==='cash'){event.preventDefault();confirmCheckout();}
});
$('#modal')?.addEventListener('cancel',event=>{event.preventDefault();closeModal();});
// Heartbeats report presence, but do not renew the server's idle authentication timeout.
let heartbeatBusy=false;
async function heartbeat() {
  if(heartbeatBusy)return;
  heartbeatBusy=true;
  try {
    const result=await request('api.php?heartbeat=1',{action:'heartbeat',csrf:document.body.dataset.csrf,team:document.body.dataset.page==='users'});
    if(result.team) {
      document.querySelectorAll('[data-team-user]').forEach(row=>{
        const staff=result.team.find(u=>Number(u.id)===Number(row.dataset.teamUser));
        if(!staff) {row.remove();return;}
        const presence=row.querySelector('[data-presence]');
        presence.textContent=Number(staff.online)?'Online':'Offline';
        presence.classList.toggle('muted',!Number(staff.online));
        row.querySelector('[data-drawer]').textContent=staff.drawer;
      });
      $('#team-freshness').textContent='Updated just now · Checks every 30 seconds. Online requires a heartbeat within the last 90 seconds. Drawer amounts are expected cash.';
    }
  } catch(error) {
    if($('#team-freshness')) {
      $('#team-freshness').textContent='Status could not be refreshed. '+error.message;
      document.querySelectorAll('[data-presence]').forEach(el=>{el.textContent='Unknown';el.classList.add('muted');});
      document.querySelectorAll('[data-drawer]').forEach(el=>el.textContent='Unavailable');
    }
  } finally {heartbeatBusy=false;}
}
if(document.body.dataset.csrf) {setInterval(heartbeat,30000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)heartbeat();});}
$('#modal')?.addEventListener('click',event=>{if(event.target===$('#modal')){const r=$('#modal').getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)closeModal();}});
if(document.body.dataset.page==='pos')loadState();
