@php
  use Illuminate\Support\Str;

  $s          = $s ?? store_settings();
  $categories = $categories ?? \App\Models\Category::whereNull('parent_id')->orderBy('name')->take(12)->get();
  $currency   = $s->currency_code ?? '৳';
  $title      = $s->seo_meta_title ?? ($s->store_name ?? 'Store');
  $desc       = $s->seo_meta_description ?? '';
  $client     = Auth::guard('store')->user();
  $hidePrices = !$client && ($s->hide_prices_for_guests ?? false);

  $assetPath = function ($p) {
      if (!$p) return '';
      return Str::startsWith($p, ['/','http://','https://']) ? $p : asset($p);
  };

  $cssStore = asset('css/storefront.css') . '?v=' . @filemtime(public_path('css/storefront.css'));
  $jsStore  = asset('js/storefront.min.js') . '?v=' . @filemtime(public_path('js/storefront.min.js'));
@endphp
<!doctype html>
<html lang="{{ str_replace('_','-', app()->getLocale() ?? 'en') }}">
<head>
  <meta charset="utf-8" />
  <title>{{ $title }}</title>
  <meta name="description" content="{{ $desc }}" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="currency" content="{{ $currency }}">

  <script>
    window.__LOGGED_IN__ = @json(Auth::guard('store')->check());
    window.__ALLOW_OVERSELLING__ = @json($s->allow_overselling ?? true);
    window.__HIDE_PRICES__ = @json($hidePrices);
    window.__SHOW_STOCK__ = @json($s->show_stock ?? true);
    window.__MSG_ONLY_X_STOCK__ = @json(__('messages.Only_x_available_in_stock'));
    window.__MSG_MAX_ADDED__    = @json(__('messages.Max_stock_added_to_cart'));
    window.__MSG_ALREADY_MAX__  = @json(__('messages.Already_max_in_cart'));
    window.__MSG_ADDED__        = @json(__('messages.Added'));
  </script>

  @if(!empty($s->favicon_path))
    <link rel="icon" href="{{ $assetPath($s->favicon_path) }}" />
  @endif

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="{{ $cssStore }}">

  <style>
    :root {
      --gb-orange: {{ $s->primary_color ?: '#F27B21' }};
      --gb-orange-hover: #d96612;
      --gb-dark: {{ $s->secondary_color ?: '#0D2B30' }};
      --gb-bg: #F7F7F7;
    }
    [x-cloak] { display: none !important; }
    body {
      background-color: var(--gb-bg) !important;
      color: #1F2937 !important;
      font-family: 'Inter', sans-serif;
    }
    .gb-orange { color: var(--gb-orange); }
    .gb-bg-orange { background-color: var(--gb-orange); }
    .gb-bg-orange:hover { background-color: var(--gb-orange-hover); }
    .gb-border-orange { border-color: var(--gb-orange); }
    .gb-bg-dark { background-color: var(--gb-dark); }
    .gb-btn-outline {
      border: 1px solid var(--gb-orange);
      color: var(--gb-orange);
      background: #fff;
      transition: all .15s ease;
    }
    .gb-btn-outline:hover {
      background: var(--gb-orange);
      color: #fff;
    }
    {!! $s->custom_css ?? '' !!}
  </style>

  @include('store.partials.tracking-head')
</head>
<body x-data="gbCartShell()" class="min-h-screen flex flex-col bg-[#F7F7F7] text-gray-800 antialiased">
  @include('store.partials.tracking-body')

  {{-- Top Header --}}
  <header class="sticky top-0 z-40 bg-white border-b border-gray-200 shadow-sm">
    <div class="max-w-[1320px] mx-auto px-4">
      <div class="flex items-center justify-between gap-4 h-16">
        {{-- Logo --}}
        <a href="{{ store_route('store.index') }}" class="flex items-center gap-2.5 shrink-0">
          @if(!empty($s->logo_path))
            <img src="{{ $assetPath($s->logo_path) }}" alt="{{ $s->store_name ?? 'Store' }}" class="h-10 w-auto object-contain">
          @else
            <span class="w-9 h-9 rounded-lg gb-bg-orange text-white font-bold flex items-center justify-center text-lg">
              {{ strtoupper(substr($s->store_name ?? 'S', 0, 1)) }}
            </span>
          @endif
          <span class="font-extrabold text-lg tracking-tight text-gray-900 hidden sm:inline">
            {{ $s->store_name ?? 'Store' }}
          </span>
        </a>

        {{-- Pill Search --}}
        <div class="flex-1 max-w-xl hidden md:block">
          <form action="{{ store_route('store.shop') }}" method="GET" class="relative">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Search in..."
                   class="w-full h-10 pl-4 pr-10 rounded-full bg-gray-100 border border-gray-200 text-sm text-gray-800 focus:outline-none focus:border-[#F27B21] focus:bg-white transition">
            <button type="submit" aria-label="Search"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-[#F27B21]">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
              </svg>
            </button>
          </form>
        </div>

        {{-- Right Actions --}}
        <div class="flex items-center gap-4 sm:gap-6 text-xs font-medium text-gray-700 shrink-0">
          <a href="{{ store_route('account.orders') }}" class="hidden sm:flex flex-col items-center gap-0.5 hover:text-[#F27B21]">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path d="M9 17a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm10 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z"/><path d="M13 16V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h1m8-1a1 1 0 0 1-1 1H9m4-1V8a1 1 0 0 1 1-1h2.586a1 1 0 0 1 .707.293l3.414 3.414a1 1 0 0 1 .293.707V16a1 1 0 0 1-1 1h-1m-6-1a1 1 0 0 0 1 1h1"/>
            </svg>
            <span>Track Order</span>
          </a>

          @if($client)
            <a href="{{ store_route('account') }}" class="flex flex-col items-center gap-0.5 hover:text-[#F27B21]">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
              </svg>
              <span>Account</span>
            </a>
          @else
            <a href="{{ store_route('store.login.show') }}" class="flex flex-col items-center gap-0.5 hover:text-[#F27B21]">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
              </svg>
              <span>Sign In</span>
            </a>
          @endif

          <button type="button" @click="cartOpen = true" class="relative flex flex-col items-center gap-0.5 hover:text-[#F27B21]">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
            </svg>
            <span>Cart</span>
            <span x-show="count > 0" x-text="count"
                  class="absolute -top-1.5 -right-2 min-w-[18px] h-[18px] px-1 rounded-full gb-bg-orange text-white text-[10px] font-bold flex items-center justify-center"></span>
          </button>
        </div>
      </div>

      {{-- Mobile Search --}}
      <div class="pb-3 md:hidden">
        <form action="{{ store_route('store.shop') }}" method="GET" class="relative">
          <input type="text" name="q" value="{{ request('q') }}" placeholder="Search in..."
                 class="w-full h-9 pl-4 pr-9 rounded-full bg-gray-100 border border-gray-200 text-sm focus:outline-none focus:border-[#F27B21]">
          <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            </svg>
          </button>
        </form>
      </div>
    </div>

    {{-- Dark Category Bar --}}
    <nav class="gb-bg-dark text-white text-[13px]">
      <div class="max-w-[1320px] mx-auto px-4 flex items-center gap-6 h-10 overflow-x-auto whitespace-nowrap no-scrollbar">
        <a href="{{ store_route('store.shop', ['deals' => 1]) }}" class="font-semibold gb-orange hover:underline shrink-0">
          Offer Zone
        </a>
        <a href="{{ store_route('store.shop') }}" class="hover:text-[#F27B21] transition shrink-0">
          All Products
        </a>
        @foreach($categories as $cat)
          <a href="{{ store_route('store.shop', ['category' => $cat->id]) }}" class="hover:text-[#F27B21] transition shrink-0">
            {{ $cat->name }}
          </a>
        @endforeach
        <a href="{{ store_route('store.contact') }}" class="hover:text-[#F27B21] transition shrink-0 ml-auto">
          Contact Us
        </a>
      </div>
    </nav>
  </header>

  {{-- Main Content --}}
  <main class="flex-1">
    @yield('content')
  </main>

  {{-- Floating Right-Edge Cart Tab --}}
  <button type="button" @click="cartOpen = true"
          class="hidden sm:flex fixed right-0 top-1/2 -translate-y-1/2 z-30 flex-col items-center justify-center gb-bg-orange text-white px-2.5 py-3 rounded-l-lg shadow-lg hover:pr-3 transition-all">
    <svg class="w-5 h-5 mb-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>
    </svg>
    <span class="text-[11px] font-bold leading-tight"><span x-text="count">0</span> Items</span>
    <span class="text-[11px] font-semibold mt-0.5 bg-white/20 px-1.5 py-0.5 rounded" x-text="formatMoney(subtotal)"></span>
  </button>

  {{-- Slide-Over Shopping Cart Drawer --}}
  <div x-show="cartOpen" x-cloak class="fixed inset-0 z-50 flex justify-end">
    <div @click="cartOpen = false" class="fixed inset-0 bg-black/50 transition-opacity"></div>
    <aside class="relative w-full max-w-md bg-white h-full shadow-2xl flex flex-col z-10">
      <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200">
        <h3 class="font-bold text-sm tracking-wide text-gray-900 uppercase">SHOPPING CART</h3>
        <button type="button" @click="cartOpen = false" class="text-xs font-semibold text-gray-500 hover:text-gray-900 flex items-center gap-1">
          Close &rarr;
        </button>
      </div>

      <div class="flex-1 overflow-y-auto p-5 space-y-4">
        <template x-if="items.length === 0">
          <div class="text-center py-12 text-gray-500 text-sm">
            Your shopping cart is empty.
          </div>
        </template>

        <template x-for="item in items" :key="item.id">
          <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
            <img :src="item.image || '{{ asset('images/products/no-image.png') }}'" :alt="item.name"
                 class="w-14 h-14 object-cover rounded border border-gray-200 shrink-0">
            <div class="flex-1 min-w-0">
              <div class="text-sm font-semibold text-gray-900 truncate" x-text="item.name"></div>
              <div class="flex items-center gap-2 mt-2">
                <div class="inline-flex items-center border border-gray-300 rounded">
                  <button type="button" @click="dec(item)" class="px-2 py-0.5 text-xs font-bold hover:bg-gray-100">-</button>
                  <span class="px-2.5 text-xs font-semibold" x-text="item.qty"></span>
                  <button type="button" @click="inc(item)" class="px-2 py-0.5 text-xs font-bold hover:bg-gray-100">+</button>
                </div>
                <span class="text-xs font-bold gb-orange" x-text="formatMoney(item.price * item.qty)"></span>
              </div>
            </div>
            <button type="button" @click="remove(item.id)" class="text-gray-400 hover:text-red-500 p-1 text-lg leading-none">&times;</button>
          </div>
        </template>
      </div>

      <div class="p-5 border-t border-gray-200 bg-gray-50">
        <div class="flex items-center justify-between text-sm font-bold text-gray-900 mb-4">
          <span>Total:</span>
          <span x-text="formatMoney(subtotal)"></span>
        </div>
        <a href="{{ store_route('checkout') }}"
           class="block w-full text-center py-3 rounded font-bold text-sm text-white gb-bg-orange shadow transition">
          CHECKOUT
        </a>
      </div>
    </aside>
  </div>

  {{-- Footer --}}
  <footer class="bg-white border-t border-gray-200 mt-12 text-sm text-gray-600">
    <div class="max-w-[1320px] mx-auto px-4 py-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8">
      <div class="lg:col-span-1 space-y-3">
        <div class="flex items-center gap-2">
          @if(!empty($s->logo_path))
            <img src="{{ $assetPath($s->logo_path) }}" alt="{{ $s->store_name ?? 'Store' }}" class="h-9 w-auto object-contain">
          @endif
          <span class="font-bold text-base text-gray-900">{{ $s->store_name ?? 'Store' }}</span>
        </div>
        <p class="text-xs leading-relaxed text-gray-500">
          {{ $s->footer_text ?? ($s->seo_meta_description ?: 'Dedicated to providing safe, reliable products directly to your home.') }}
        </p>
        @if(!empty($s->contact_address))
          <div class="text-xs text-gray-600">&#128205; {{ $s->contact_address }}</div>
        @endif
        @if(!empty($s->contact_phone))
          <div class="text-xs text-gray-600">&#128222; {{ $s->contact_phone }}</div>
        @endif
        @if(!empty($s->contact_email))
          <div class="text-xs text-gray-600">&#9993; {{ $s->contact_email }}</div>
        @endif
      </div>

      <div>
        <h4 class="font-bold text-gray-900 mb-3">Information</h4>
        <ul class="space-y-2 text-xs">
          <li><a href="{{ store_route('store.index') }}" class="hover:text-[#F27B21]">Home</a></li>
          <li><a href="{{ store_route('store.contact') }}" class="hover:text-[#F27B21]">Contact Us</a></li>
          <li><a href="{{ store_route('store.shop') }}" class="hover:text-[#F27B21]">All Products</a></li>
        </ul>
      </div>

      <div>
        <h4 class="font-bold text-gray-900 mb-3">Shop By</h4>
        <ul class="space-y-2 text-xs">
          @foreach($categories->take(6) as $cat)
            <li><a href="{{ store_route('store.shop', ['category' => $cat->id]) }}" class="hover:text-[#F27B21]">{{ $cat->name }}</a></li>
          @endforeach
        </ul>
      </div>

      <div>
        <h4 class="font-bold text-gray-900 mb-3">Support</h4>
        <ul class="space-y-2 text-xs">
          <li><a href="{{ store_route('account.orders') }}" class="hover:text-[#F27B21]">Order Tracking</a></li>
          <li><a href="{{ store_route('account') }}" class="hover:text-[#F27B21]">My Account</a></li>
          <li><a href="{{ store_route('store.contact') }}" class="hover:text-[#F27B21]">Support Center</a></li>
        </ul>
      </div>

      <div>
        <h4 class="font-bold text-gray-900 mb-3">Consumer Policy</h4>
        <ul class="space-y-2 text-xs">
          <li><a href="{{ store_route('store.shop', ['deals' => 1]) }}" class="hover:text-[#F27B21]">Offer Zone</a></li>
          <li><a href="{{ store_route('checkout') }}" class="hover:text-[#F27B21]">Fast Checkout</a></li>
        </ul>
      </div>
    </div>

    <div class="border-t border-gray-200 py-4 px-4">
      <div class="max-w-[1320px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-gray-500">
        <div>Copyright &copy; {{ date('Y') }} {{ $s->store_name ?? 'Store' }}. All rights reserved.</div>
        <button type="button" onclick="window.scrollTo({top:0,behavior:'smooth'})"
                class="w-8 h-8 rounded-full gb-bg-orange text-white flex items-center justify-center shadow"
                aria-label="Back to top">&uarr;</button>
      </div>
    </div>
  </footer>

  {{-- Stock toast --}}
  <div id="store-stock-toast"
       class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-[9999] max-w-[90%] bg-amber-50 border border-amber-300 text-amber-800 px-4 py-2.5 rounded shadow text-xs font-medium pointer-events-none"
       role="alert"></div>

  <script>
    function gbCartShell() {
      return {
        cartOpen: false,
        items: [],
        subtotal: 0,
        count: 0,
        currency: @json($currency),
        init() {
          this.sync();
          window.addEventListener('cart:add-item', () => { this.sync(); this.cartOpen = true; });
          window.addEventListener('storage', () => this.sync());
        },
        sync() {
          try {
            const raw = window.CartLS ? window.CartLS.get() : JSON.parse(localStorage.getItem('shop.cart.v1') || '{}');
            this.items = Array.isArray(raw.items) ? raw.items : [];
            this.subtotal = this.items.reduce((a, i) => a + (Number(i.price) || 0) * (Number(i.qty) || 0), 0);
            this.count = this.items.reduce((a, i) => a + (Number(i.qty) || 0), 0);
          } catch (e) {
            this.items = []; this.subtotal = 0; this.count = 0;
          }
        },
        inc(item) {
          if (window.CartLS && window.CartLS.setQty) {
            window.CartLS.setQty(item.id, (Number(item.qty) || 1) + 1);
            this.sync();
          }
        },
        dec(item) {
          if (window.CartLS && window.CartLS.setQty) {
            const next = Math.max(1, (Number(item.qty) || 1) - 1);
            window.CartLS.setQty(item.id, next);
            this.sync();
          }
        },
        remove(id) {
          if (window.CartLS && window.CartLS.remove) {
            window.CartLS.remove(id);
            this.sync();
          }
        },
        formatMoney(v) {
          return this.currency + Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
      };
    }

    window.gbAddToCart = function(payload, qty) {
      qty = qty || 1;
      if (window.CartLS && typeof window.CartLS.add === 'function') {
        window.CartLS.add(payload, qty);
      } else {
        try {
          const raw = JSON.parse(localStorage.getItem('shop.cart.v1') || '{"items":[]}');
          raw.items = Array.isArray(raw.items) ? raw.items : [];
          const idx = raw.items.findIndex(x => String(x.id) === String(payload.id));
          if (idx > -1) raw.items[idx].qty += qty;
          else raw.items.push(Object.assign({}, payload, { qty }));
          localStorage.setItem('shop.cart.v1', JSON.stringify(raw));
          window.dispatchEvent(new CustomEvent('cart:add-item', { detail: { item: payload, qty } }));
        } catch (e) {}
      }
    };
  </script>

  <script src="{{ $jsStore }}" defer></script>
  {!! $s->custom_js ?? '' !!}
</body>
</html>
