@extends('themes.ghorerbazar.layout')

@section('content')
@php
  $s        = $s ?? store_settings();
  $client   = Auth::guard('store')->user();
  $currency = $s->currency_code ?? '৳';
@endphp

<div class="max-w-[1200px] mx-auto px-4 py-8">
  <div class="text-center mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Checkout</h1>
    <div class="text-xs text-gray-500 mt-1">
      <a href="{{ store_route('store.index') }}" class="hover:text-[#F27B21]">Home</a>
      <span class="mx-1">&gt;</span>
      <span class="gb-orange font-medium">Checkout</span>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6" id="gb-checkout-app">
    {{-- Left Column: Order Review + Shipping Address --}}
    <div class="lg:col-span-7 space-y-5">
      {{-- Order Review --}}
      <div class="bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="text-sm font-bold text-gray-900 border-l-4 border-[#F27B21] pl-2.5 mb-4">Order review</h2>
        <div id="gb-co-list" class="space-y-3"></div>
        <div id="gb-co-empty" class="hidden text-center py-6 text-xs text-gray-500">
          Your cart is empty. <a href="{{ store_route('store.shop') }}" class="gb-orange font-semibold underline">Go to Shop</a>
        </div>
      </div>

      {{-- Shipping Address --}}
      <div class="bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="text-sm font-bold text-gray-900 border-l-4 border-[#F27B21] pl-2.5 mb-4">Shipping Address</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
          <div>
            <label class="block text-gray-600 mb-1">Full Name *</label>
            <input type="text" id="gb-co-name" value="{{ $client->name ?? '' }}" placeholder="Your Full Name *"
                   class="w-full h-10 px-3 rounded border border-gray-300 focus:outline-none focus:border-[#F27B21]">
          </div>
          <div>
            <label class="block text-gray-600 mb-1">Phone *</label>
            <input type="text" id="gb-co-phone" value="{{ $client->phone ?? '' }}" placeholder="017********"
                   class="w-full h-10 px-3 rounded border border-gray-300 focus:outline-none focus:border-[#F27B21]">
          </div>
          <div class="sm:col-span-2">
            <label class="block text-gray-600 mb-1">Email (Optional)</label>
            <input type="email" id="gb-co-email" value="{{ $client->email ?? '' }}" placeholder="example@gmail.com (Optional)"
                   class="w-full h-10 px-3 rounded border border-gray-300 focus:outline-none focus:border-[#F27B21]">
          </div>
          <div class="sm:col-span-2">
            <label class="block text-gray-600 mb-1">Full Address *</label>
            <input type="text" id="gb-co-address" value="{{ $client->adresse ?? '' }}" placeholder="House no. / building / street / area"
                   class="w-full h-10 px-3 rounded border border-gray-300 focus:outline-none focus:border-[#F27B21]">
          </div>
        </div>
      </div>
    </div>

    {{-- Right Column: Payment Method + Totals + Place Order --}}
    <div class="lg:col-span-5 space-y-5">
      <div class="bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="text-sm font-bold text-gray-900 border-l-4 border-[#F27B21] pl-2.5 mb-4">Payment method</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
          <label class="flex items-center gap-2.5 p-3 rounded-lg border-2 border-[#F27B21] bg-orange-50/40 cursor-pointer font-semibold">
            <input type="radio" name="gb_pay" value="cash_on_delivery" checked class="accent-[#F27B21]">
            <span>Cash On Delivery</span>
          </label>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-2.5 text-sm">
        <div class="flex justify-between text-gray-600">
          <span>Sub total</span>
          <span class="font-semibold text-gray-900" id="gb-co-sub">{{ $currency }}0.00</span>
        </div>
        <div class="flex justify-between text-gray-600">
          <span>Delivery cost</span>
          <span class="font-semibold text-gray-900">{{ $currency }}0.00</span>
        </div>
        <div class="border-t border-gray-200 pt-2.5 flex justify-between font-bold text-base text-gray-900">
          <span>Total</span>
          <span class="gb-orange" id="gb-co-grand">{{ $currency }}0.00</span>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
        <div>
          <h2 class="text-sm font-bold text-gray-900 border-l-4 border-[#F27B21] pl-2.5 mb-2">Special notes <span class="text-xs font-normal text-gray-400">(Optional)</span></h2>
          <textarea id="gb-co-notes" rows="2" placeholder="Delivery instructions..."
                    class="w-full p-2.5 rounded border border-gray-300 text-xs focus:outline-none focus:border-[#F27B21]"></textarea>
        </div>

        <label class="flex items-start gap-2 text-xs text-gray-600 cursor-pointer">
          <input type="checkbox" id="gb-co-terms" checked class="mt-0.5 accent-[#F27B21]">
          <span>I have read and agree to the Terms and Conditions, Privacy Policy &amp; Refund Policy.</span>
        </label>

        <button type="button" id="gb-place-order"
                class="w-full py-3.5 rounded-md font-bold text-sm text-white gb-bg-orange shadow transition">
          PLACE ORDER
        </button>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const CURRENCY = @json($currency);
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const CREATE_URL = @json(store_route('store.orders.store'));
  const THANKYOU_URL = @json(store_url('thank-you'));
  const NOIMG = @json(asset('images/products/no-image.png'));

  const listEl = document.getElementById('gb-co-list');
  const emptyEl = document.getElementById('gb-co-empty');
  const subEl = document.getElementById('gb-co-sub');
  const grandEl = document.getElementById('gb-co-grand');
  const btn = document.getElementById('gb-place-order');

  function fmt(v){ return CURRENCY + Number(v||0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function esc(s){ return String(s||'').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
  function getCart(){
    if (window.CartLS && typeof window.CartLS.get === 'function') return window.CartLS.get();
    try {
      const r = JSON.parse(localStorage.getItem('shop.cart.v1') || '{"items":[]}');
      r.items = Array.isArray(r.items) ? r.items : [];
      r.subtotal = r.items.reduce((a,i) => a + (Number(i.price)||0)*(Number(i.qty)||0), 0);
      return r;
    } catch(e){ return { items: [], subtotal: 0 }; }
  }

  function render(){
    const cart = getCart();
    if (!cart.items.length){
      listEl.innerHTML = '';
      emptyEl.classList.remove('hidden');
      subEl.textContent = fmt(0);
      grandEl.textContent = fmt(0);
      btn.disabled = true;
      btn.classList.add('opacity-50');
      return;
    }
    emptyEl.classList.add('hidden');
    btn.disabled = false;
    btn.classList.remove('opacity-50');

    let sub = 0;
    listEl.innerHTML = cart.items.map(it => {
      const line = (Number(it.price)||0) * (Number(it.qty)||0);
      sub += line;
      return `
        <div class="flex items-center gap-3 pb-3 border-b border-gray-100 last:border-b-0" data-id="${esc(it.id)}">
          <img src="${esc(it.image || NOIMG)}" class="w-14 h-14 object-cover rounded border border-gray-200 shrink-0" alt="">
          <div class="flex-1 min-w-0">
            <div class="text-xs font-semibold text-gray-900 truncate">${esc(it.name)}</div>
            <div class="text-xs text-gray-500 mt-1">Qty: ${Number(it.qty||1)} &times; ${fmt(it.price)}</div>
          </div>
          <div class="text-xs font-bold gb-orange">${fmt(line)}</div>
        </div>
      `;
    }).join('');

    subEl.textContent = fmt(sub);
    grandEl.textContent = fmt(sub);
  }

  btn.addEventListener('click', function(){
    if (!document.getElementById('gb-co-terms').checked) {
      alert('Please agree to the Terms and Conditions.');
      return;
    }
    const cart = getCart();
    if (!cart.items.length) return;

    const items = cart.items.map(it => ({
      product_id: Number(it.product_id || String(it.id).split(':')[0] || 0),
      product_variant_id: it.product_variant_id ? Number(it.product_variant_id) : null,
      qty: Number(it.qty || 1)
    }));

    btn.disabled = true;
    btn.textContent = 'PLACING ORDER...';

    fetch(CREATE_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({
        items: items,
        payment_method: 'cash_on_delivery',
        notes: document.getElementById('gb-co-notes')?.value || ''
      })
    })
    .then(r => { if (!r.ok) return r.json().then(e => { throw e; }); return r.json(); })
    .then(order => {
      const sub = cart.items.reduce((a,i) => a + (Number(i.price)||0)*(Number(i.qty)||0), 0);
      try {
        localStorage.setItem('shop.last_order', JSON.stringify({
          order_id: order.id,
          order_no: order.ref || order.code || ('#' + order.id),
          placed_at: new Date().toISOString(),
          currency: CURRENCY,
          items: cart.items,
          payment_method: 'cash_on_delivery',
          payment_status: order.payment_status || 'pending',
          totals: { subtotal: sub.toFixed(2), grand: Number(order.total || sub).toFixed(2) }
        }));
      } catch(e){}
      try { if (window.CartLS && CartLS.clear) CartLS.clear(); else localStorage.removeItem('shop.cart.v1'); } catch(e){}
      window.location.href = THANKYOU_URL;
    })
    .catch(err => {
      alert((err && (err.message || err.error)) || 'Could not place order.');
      btn.disabled = false;
      btn.textContent = 'PLACE ORDER';
    });
  });

  render();

  if (typeof window.storeTrack === 'function') {
    const c = getCart();
    if (c.items && c.items.length) {
      window.storeTrack('InitiateCheckout', {
        value: Number(c.subtotal || 0),
        currency: @json($s->currency_code ?? 'USD'),
        content_type: 'product',
        num_items: c.items.reduce((a, it) => a + Number(it.qty || 1), 0),
        content_ids: c.items.map(it => String(it.product_id || it.id || ''))
      });
    }
  }
})();
</script>
@endsection
