@extends('themes.ghorerbazar.layout')

@section('content')
@php
  $s        = $s ?? store_settings();
  $currency = $s->currency_code ?? '৳';
  $fn       = method_exists($product, 'primaryProductImageFilename') ? $product->primaryProductImageFilename() : ($product->image ?? null);
  $imgUrl   = $fn ? asset('images/products/' . $fn) : asset('images/products/no-image.png');
  $pd       = method_exists($product, 'computeFinalPrice') ? $product->computeFinalPrice() : ['final' => (float)($product->price ?? 0), 'base' => (float)($product->price ?? 0)];
  $final    = (float) ($pd['final'] ?? $product->price ?? 0);
  $base     = (float) ($pd['base'] ?? $product->price ?? $final);
  $hasDisc  = $base > $final && $final > 0;
  $saveAmt  = $hasDisc ? round($base - $final) : 0;
  $savePct  = $hasDisc ? round((($base - $final) / $base) * 100) : 0;
  $phoneRaw = preg_replace('/[^0-9]/', '', (string) ($s->contact_phone ?? ''));
  $waText   = urlencode("Hello, I want to order: {$product->name} ({$currency}{$final})");

  $cartPayload = [
    'id' => (string) $product->id,
    'product_id' => $product->id,
    'name' => $product->name,
    'price' => $final,
    'image' => $imgUrl,
    'stock' => $product->stock ?? null,
    'currency' => $currency,
  ];
@endphp

<div class="max-w-[1320px] mx-auto px-4 py-6 space-y-8" x-data="{ qty: 1, tab: 'desc' }">
  {{-- Breadcrumb --}}
  <div class="text-xs text-gray-500">
    <a href="{{ store_route('store.index') }}" class="hover:text-[#F27B21]">Home</a>
    <span class="mx-1">/</span>
    <a href="{{ store_route('store.shop') }}" class="hover:text-[#F27B21]">Products</a>
    <span class="mx-1">/</span>
    <span class="text-gray-800 font-medium">{{ $product->name }}</span>
  </div>

  {{-- Main Product Card --}}
  <div class="bg-white rounded-xl border border-gray-200 p-5 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
    {{-- Left: Image Gallery --}}
    <div class="lg:col-span-5">
      <div class="relative aspect-square rounded-lg border border-gray-200 bg-white p-4 flex items-center justify-center overflow-hidden">
        @if($hasDisc && $saveAmt >= 1)
          <span class="absolute top-4 right-4 z-10 w-16 h-16 rounded-full bg-red-600 text-white flex flex-col items-center justify-center text-center leading-tight shadow-md">
            <span class="text-sm font-extrabold">{{ $saveAmt }}{{ $currency }}</span>
            <span class="text-[9px] font-bold uppercase">Discount</span>
          </span>
        @endif
        <img id="gb-main-img" src="{{ $imgUrl }}" alt="{{ $product->name }}" class="max-h-full max-w-full object-contain">
      </div>

      @if($product->images && $product->images->count() > 1)
        <div class="flex gap-2 mt-3 overflow-x-auto">
          @foreach($product->images as $img)
            @php $thumb = asset('images/products/' . ltrim((string) ($img->image_path ?? $img->image ?? ''), '/')); @endphp
            <button type="button" onclick="document.getElementById('gb-main-img').src='{{ $thumb }}'"
                    class="w-16 h-16 rounded border border-gray-200 p-1 bg-white hover:border-[#F27B21] shrink-0">
              <img src="{{ $thumb }}" alt="" class="w-full h-full object-contain">
            </button>
          @endforeach
        </div>
      @endif
    </div>

    {{-- Right: Details & 4 Action Buttons --}}
    <div class="lg:col-span-7 space-y-5">
      <h1 class="text-xl sm:text-2xl font-bold text-gray-900">{{ $product->name }}</h1>

      <div class="flex items-center gap-3 flex-wrap">
        <span class="text-2xl font-extrabold gb-orange">{{ $currency }}{{ number_format($final, 2) }}</span>
        @if($hasDisc)
          <span class="text-base text-gray-400 line-through">{{ $currency }}{{ number_format($base, 2) }}</span>
          <span class="px-2.5 py-0.5 rounded text-xs font-bold text-white bg-green-600">Save {{ $savePct }}%</span>
        @endif
      </div>

      <div class="flex items-center gap-3">
        <span class="text-sm font-medium text-gray-700">Quantity:</span>
        <div class="inline-flex items-center border border-gray-300 rounded-md bg-white">
          <button type="button" @click="qty = Math.max(1, qty - 1)" class="px-3 py-1.5 text-sm font-bold hover:bg-gray-100">-</button>
          <span class="px-4 py-1.5 text-sm font-semibold" x-text="qty">1</span>
          <button type="button" @click="qty++" class="px-3 py-1.5 text-sm font-bold hover:bg-gray-100">+</button>
        </div>
      </div>

      {{-- 4 Action Buttons matching Ghorer Bazar --}}
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
        <button type="button"
                @click='window.gbAddToCart(@json($cartPayload), qty)'
                class="py-3 px-4 rounded-md text-sm font-bold text-white gb-bg-orange shadow-sm flex items-center justify-center gap-2">
          <span>ADD TO CART</span>
        </button>

        <button type="button"
                @click='window.gbAddToCart(@json($cartPayload), qty); window.location.href=@json(store_route("checkout"))'
                class="py-3 px-4 rounded-md text-sm font-bold text-white gb-bg-dark hover:opacity-95 shadow-sm flex items-center justify-center gap-2">
          <span>BUY NOW</span>
        </button>

        @if($phoneRaw !== '')
          <a href="https://wa.me/{{ $phoneRaw }}?text={{ $waText }}" target="_blank" rel="noopener"
             class="py-2.5 px-4 rounded-md text-xs font-bold text-white bg-green-600 hover:bg-green-700 flex items-center justify-center gap-2">
            <span>Order On WhatsApp</span>
          </a>

          <a href="tel:{{ $s->contact_phone }}"
             class="py-2.5 px-4 rounded-md text-xs font-bold text-white bg-blue-900 hover:bg-blue-950 flex items-center justify-center gap-2">
            <span>Call For Order: {{ $s->contact_phone }}</span>
          </a>
        @endif
      </div>

      @if($product->brand)
        <div class="pt-3 border-t border-gray-100 text-xs text-gray-600">
          Brand: <span class="font-bold text-gray-900">{{ $product->brand->name }}</span>
        </div>
      @endif
    </div>
  </div>

  {{-- Description Tab --}}
  <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <div class="border-b border-gray-200 px-6 flex gap-6 text-sm font-semibold">
      <button type="button" @click="tab = 'desc'"
              :class="tab === 'desc' ? 'border-b-2 border-[#F27B21] text-[#F27B21]' : 'text-gray-500'"
              class="py-3.5">
        Description
      </button>
    </div>
    <div class="p-6 text-sm text-gray-700 leading-relaxed">
      {!! $product->note ? nl2br(e($product->note)) : '<p class="text-gray-500">High quality product curated for you.</p>' !!}
    </div>
  </div>

  {{-- Related Products --}}
  @if(($related ?? collect())->count())
    <section>
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold text-gray-900">Related Products</h2>
        <a href="{{ store_route('store.shop') }}" class="text-xs font-bold gb-orange hover:underline">More Products &rarr;</a>
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3.5">
        @foreach($related as $rp)
          @include('themes.ghorerbazar.partials.product-card', ['p' => $rp, 'currency' => $currency])
        @endforeach
      </div>
    </section>
  @endif
</div>

<script>
  if (typeof window.storeTrack === 'function') {
    window.storeTrack('ViewContent', {
      content_ids: [@json((string) $product->id)],
      content_name: @json($product->name),
      content_type: 'product',
      value: @json($final),
      currency: @json($s->currency_code ?? 'USD')
    });
  }
</script>
@endsection
