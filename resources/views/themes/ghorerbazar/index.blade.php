@extends('themes.ghorerbazar.layout')

@section('content')
@php
  $s        = $s ?? store_settings();
  $currency = $s->currency_code ?? '৳';
  $byPos    = collect($banners ?? [])->groupBy('position');
  $cats     = collect($categories ?? [])->take(8);

  // Gather featured / top selling products from blocks or query fallback
  $allBlockProducts = collect($blocks ?? [])->flatMap(fn($b) => $b['products'] ?? collect())->unique('id');
  if ($allBlockProducts->isEmpty()) {
      $allBlockProducts = \App\Models\Product::query()
          ->with(['images' => fn($q) => $q->orderBy('sort_order')->orderBy('id'), 'variants'])
          ->whereNull('deleted_at')
          ->where('is_active', 1)
          ->where('hide_from_online_store', 0)
          ->orderByDesc('is_featured')
          ->orderByDesc('id')
          ->take(10)
          ->get();
  }
  $topSelling = $allBlockProducts->take(4);
@endphp

<div class="max-w-[1320px] mx-auto px-4 py-5 space-y-10">

  {{-- 1. Hero Split Banner --}}
  @php
    $heroBlock = collect($blocks ?? [])->firstWhere('type', 'hero');
    $heroImg   = $heroBlock['image'] ?? $s->hero_image_path;
    $heroUrl   = asset('images/store/demo/hero-main.svg');
    if (!empty($heroImg) && is_string($heroImg) && !\Illuminate\Support\Str::startsWith($heroImg, ['http://', 'https://']) && file_exists(public_path($heroImg))) {
        $heroUrl = asset($heroImg);
    } elseif (file_exists(public_path('store_files/hero_image.jpg'))) {
        $heroUrl = asset('store_files/hero_image.jpg');
    }
    $rightBanner = ($byPos['top_right'] ?? collect())->first();
    $rightImg = $rightBanner ? ($rightBanner->image_url ?? ($rightBanner->image ? asset($rightBanner->image) : asset('images/store/demo/hero-side.svg'))) : asset('images/store/demo/hero-side.svg');
  @endphp

  <section class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <div class="lg:col-span-8 relative rounded-xl overflow-hidden bg-white border border-gray-200 shadow-sm aspect-[16/7] lg:aspect-auto lg:h-[340px]">
      <img src="{{ $heroUrl }}" alt="{{ $s->store_name ?? 'Hero' }}" class="w-full h-full object-cover">
      <div class="absolute inset-0 bg-gradient-to-r from-black/55 via-black/25 to-transparent flex items-center p-6 sm:p-10">
        <div class="max-w-md text-white space-y-3">
          <h1 class="text-2xl sm:text-4xl font-extrabold leading-tight">
            {{ $heroBlock['title'] ?? ($s->hero_title ?: 'Pure & Natural Essentials') }}
          </h1>
          <p class="text-xs sm:text-sm text-gray-100">
            {{ $heroBlock['subtitle'] ?? ($s->hero_subtitle ?: 'Fresh, authentic products delivered directly to your doorstep.') }}
          </p>
          <a href="{{ store_route('store.shop') }}"
             class="inline-flex items-center gap-2 px-5 py-2.5 rounded-md gb-bg-orange text-white text-xs sm:text-sm font-bold shadow">
            Shop Now &rarr;
          </a>
        </div>
      </div>
    </div>

    <a href="{{ $rightBanner->link ?? store_route('store.shop', ['deals' => 1]) }}"
       class="lg:col-span-4 relative rounded-xl overflow-hidden bg-white border border-gray-200 shadow-sm h-[200px] lg:h-[340px] block group">
      <img src="{{ $rightImg }}" alt="Promo" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
      <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent flex items-end p-5">
        <div class="text-white">
          <span class="px-2 py-0.5 rounded text-[10px] font-bold gb-bg-orange uppercase">Special Offer</span>
          <div class="font-bold text-lg mt-1">Exclusive Combo &amp; Deals</div>
        </div>
      </div>
    </a>
  </section>

  {{-- 2. Featured Categories --}}
  @if($cats->count())
    <section>
      <h2 class="text-center text-lg sm:text-xl font-bold text-gray-900 mb-5">Featured Categories</h2>
      <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 gap-3">
        @foreach($cats as $cat)
          <a href="{{ store_route('store.shop', ['category' => $cat->id]) }}"
             class="bg-white rounded-xl border border-gray-200 p-3 flex flex-col items-center text-center hover:border-[#F27B21] hover:shadow-sm transition">
            <div class="w-12 h-12 rounded-lg bg-orange-50 text-[#F27B21] flex items-center justify-center font-bold text-lg mb-2">
              @if(!empty($cat->image))
                <img src="{{ asset('images/categories/' . $cat->image) }}" alt="{{ $cat->name }}" class="w-full h-full object-contain rounded">
              @else
                {{ strtoupper(substr($cat->name, 0, 1)) }}
              @endif
            </div>
            <span class="text-xs font-medium text-gray-700 line-clamp-1">{{ $cat->name }}</span>
          </a>
        @endforeach
      </div>
    </section>
  @endif

  {{-- 3. Top Selling Products (2x2 Horizontal Cards) --}}
  @if($topSelling->count())
    <section>
      <h2 class="text-center text-lg sm:text-xl font-bold text-gray-900 mb-5">Top Selling Products</h2>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($topSelling as $p)
          @php
            $fn = method_exists($p, 'primaryProductImageFilename') ? $p->primaryProductImageFilename() : ($p->image ?? null);
            $imgUrl = $fn ? asset('images/products/' . $fn) : asset('images/products/no-image.png');
            $pd = method_exists($p, 'computeFinalPrice') ? $p->computeFinalPrice() : ['final' => (float)($p->price ?? 0), 'base' => (float)($p->price ?? 0)];
            $final = (float) ($pd['final'] ?? $p->price ?? 0);
            $base  = (float) ($pd['base'] ?? $p->price ?? $final);
            $hasDisc = $base > $final && $final > 0;
            $savePct = $hasDisc ? round((($base - $final) / $base) * 100) : 0;
            $saveAmt = $hasDisc ? round($base - $final) : 0;
            $payload = ['id' => (string)$p->id, 'product_id' => $p->id, 'name' => $p->name, 'price' => $final, 'image' => $imgUrl, 'stock' => $p->stock ?? null, 'currency' => $currency];
          @endphp
          <div class="bg-white rounded-xl border border-gray-200 p-4 flex items-center gap-4 hover:shadow-md transition relative">
            <span class="absolute top-3 right-3 px-2 py-0.5 rounded text-[10px] font-bold text-white bg-red-600">Best Selling</span>
            <a href="{{ store_route('store.product.show', ['id' => $p->id]) }}" class="relative w-28 h-28 sm:w-36 sm:h-36 shrink-0 bg-white rounded flex items-center justify-center">
              @if($hasDisc && $saveAmt >= 1)
                <span class="absolute -top-1 -right-1 w-11 h-11 rounded-full bg-red-600 text-white flex flex-col items-center justify-center text-center leading-none shadow">
                  <span class="text-[10px] font-extrabold">{{ $saveAmt }}{{ $currency }}</span>
                  <span class="text-[7px] uppercase font-bold">Discount</span>
                </span>
              @endif
              <img src="{{ $imgUrl }}" alt="{{ $p->name }}" class="max-h-full max-w-full object-contain">
            </a>
            <div class="flex-1 min-w-0">
              <a href="{{ store_route('store.product.show', ['id' => $p->id]) }}" class="font-semibold text-sm sm:text-base text-gray-900 hover:text-[#F27B21] line-clamp-2">
                {{ $p->name }}
              </a>
              <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-base font-bold gb-orange">{{ $currency }}{{ number_format($final, 0) }}</span>
                @if($hasDisc)
                  <span class="text-xs text-gray-400 line-through">{{ $currency }}{{ number_format($base, 0) }}</span>
                @endif
              </div>
              @if($hasDisc && $savePct > 0)
                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold text-white bg-green-600">Save {{ $savePct }}%</span>
              @endif
              <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" onclick='window.gbAddToCart(@json($payload), 1)'
                        class="px-3 py-1.5 rounded text-xs font-semibold gb-btn-outline">
                  Add To Cart
                </button>
                <button type="button"
                        onclick='window.gbAddToCart(@json($payload), 1); window.location.href=@json(store_route("checkout"));'
                        class="px-4 py-1.5 rounded text-xs font-semibold text-white gb-bg-orange">
                  Buy Now
                </button>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </section>
  @endif

  {{-- 4. Collection Sections (5-col Grids + Exclusive Combo Warm Box) --}}
  @foreach($blocks ?? [] as $block)
    @if(($block['type'] ?? '') === 'collection' && !empty($block['collection']))
      @php
        $col      = $block['collection'];
        $products = $block['products'] ?? collect();
        $limit    = (int) ($block['limit'] ?? 5);
        $isCombo  = \Illuminate\Support\Str::contains(strtolower($col->title . ' ' . $col->slug), ['combo', 'deal', 'offer']);
      @endphp
      @if($products->count())
        <section class="{{ $isCombo ? 'bg-[#FFF5EB] border border-orange-200 rounded-xl p-5' : '' }}">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-base sm:text-lg font-bold text-gray-900 flex items-center gap-2">
              @if($isCombo)
                <span class="w-6 h-6 rounded gb-bg-orange text-white inline-flex items-center justify-center text-xs">&#9733;</span>
              @endif
              <span>{{ $block['title'] ?? $col->title }}</span>
            </h2>
            <a href="{{ store_route('store.shop', ['collection' => $col->slug]) }}"
               class="text-xs font-bold uppercase tracking-wide {{ $isCombo ? 'px-3 py-1.5 rounded gb-bg-orange text-white' : 'gb-orange hover:underline' }}">
              {{ $isCombo ? 'View All Offers' : 'View All' }} &rarr;
            </a>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3.5">
            @foreach($products->take($limit) as $p)
              @include('themes.ghorerbazar.partials.product-card', ['p' => $p, 'currency' => $currency, 'solidBtn' => $isCombo])
            @endforeach
          </div>
        </section>
      @endif
    @endif
  @endforeach

  {{-- 5. Mid-Page Promo Banner --}}
  @if(($byPos['center'] ?? collect())->count())
    @php $mid = ($byPos['center'] ?? collect())->first(); @endphp
    <section>
      <a href="{{ $mid->link ?? store_route('store.shop') }}" class="block rounded-xl overflow-hidden border border-gray-200 shadow-sm">
        <img src="{{ $mid->image_url ?? ($mid->image ? asset($mid->image) : '') }}" alt="{{ $mid->title ?? 'Promo' }}" class="w-full h-auto max-h-[280px] object-cover">
      </a>
    </section>
  @endif

  {{-- 6. Just For You (10-item 5-col grid) --}}
  @if($allBlockProducts->count())
    <section>
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-base sm:text-lg font-bold text-gray-900">Just For You</h2>
        <a href="{{ store_route('store.shop') }}" class="text-xs font-bold gb-orange hover:underline uppercase">View All Products &rarr;</a>
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3.5">
        @foreach($allBlockProducts->take(10) as $p)
          @include('themes.ghorerbazar.partials.product-card', ['p' => $p, 'currency' => $currency])
        @endforeach
      </div>
      <div class="text-center mt-6">
        <a href="{{ store_route('store.shop') }}"
           class="inline-block px-8 py-2 rounded-full border border-gray-300 bg-white text-xs font-bold text-gray-700 hover:border-[#F27B21] hover:text-[#F27B21] transition">
          LOAD MORE
        </a>
      </div>
    </section>
  @endif

  {{-- 7. Customer Testimonials --}}
  <section class="pt-4">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      @foreach([
        ['quote' => 'Top quality organic products! Fast delivery and authentic taste every time.', 'name' => 'Verified Customer', 'role' => 'Dhaka'],
        ['quote' => 'Very clean packaging and genuine quality. Highly recommended for daily essentials.', 'name' => 'Regular Buyer', 'role' => 'Chattogram'],
        ['quote' => 'Cash on delivery and quick support made shopping super convenient for our family.', 'name' => 'Happy Customer', 'role' => 'Sylhet'],
      ] as $t)
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
          <p class="text-xs text-gray-600 leading-relaxed">"{{ $t['quote'] }}"</p>
          <div class="text-amber-400 text-sm mt-3">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
          <div class="mt-3 flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-full bg-orange-100 text-[#F27B21] font-bold text-xs flex items-center justify-center">
              {{ substr($t['name'], 0, 1) }}
            </span>
            <div>
              <div class="text-xs font-bold text-gray-900">{{ $t['name'] }}</div>
              <div class="text-[11px] text-gray-400">{{ $t['role'] }}</div>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  </section>

</div>
@endsection
