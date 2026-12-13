@php
  $currency   = $currency ?? ($s->currency_code ?? '৳');
  $fn         = method_exists($p, 'primaryProductImageFilename') ? $p->primaryProductImageFilename() : ($p->image ?? null);
  $imgUrl     = $fn ? asset('images/products/' . $fn) : asset('images/products/no-image.png');
  $priceData  = method_exists($p, 'computeFinalPrice') ? $p->computeFinalPrice() : ['final' => (float) ($p->price ?? 0), 'base' => (float) ($p->price ?? 0)];
  $finalPrice = (float) ($priceData['final'] ?? $p->price ?? 0);
  $basePrice  = (float) ($priceData['base'] ?? $p->price ?? $finalPrice);
  $hasDisc    = $basePrice > $finalPrice && $finalPrice > 0;
  $saveAmt    = $hasDisc ? round($basePrice - $finalPrice) : 0;
  $savePct    = $hasDisc ? round((($basePrice - $finalPrice) / $basePrice) * 100) : 0;
  $productUrl = store_route('store.product.show', ['id' => $p->id]);
  $solidBtn   = $solidBtn ?? false;
  $flagLabel  = $flagLabel ?? (!empty($p->is_featured) ? 'Best Selling' : null);

  $cartPayload = [
    'id' => (string) $p->id,
    'product_id' => $p->id,
    'name' => $p->name,
    'price' => $finalPrice,
    'image' => $imgUrl,
    'stock' => $p->stock ?? null,
    'currency' => $currency,
  ];
@endphp

<div class="bg-white rounded-lg border border-gray-200 hover:shadow-md transition-shadow flex flex-col overflow-hidden group">
  <a href="{{ $productUrl }}" class="relative block aspect-square bg-white p-3 overflow-hidden">
    @if($flagLabel)
      <span class="absolute top-2 left-2 z-10 px-2 py-0.5 rounded text-[10px] font-bold text-white gb-bg-orange">
        {{ $flagLabel }}
      </span>
    @endif

    @if($hasDisc && $savePct > 0)
      <span class="absolute top-2 right-2 z-10 px-2 py-0.5 rounded text-[10px] font-bold text-white bg-green-600">
        Save {{ $savePct }}%
      </span>
    @endif

    @if($hasDisc && $saveAmt >= 1)
      <span class="absolute top-9 right-2 z-10 w-12 h-12 rounded-full bg-red-600 text-white flex flex-col items-center justify-center text-center leading-tight shadow">
        <span class="text-[11px] font-extrabold">{{ $saveAmt }}{{ $currency }}</span>
        <span class="text-[8px] font-bold uppercase">Discount</span>
      </span>
    @endif

    <img src="{{ $imgUrl }}" alt="{{ $p->name }}"
         class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300" loading="lazy">
  </a>

  <div class="p-3 pt-1 flex-1 flex flex-col">
    <a href="{{ $productUrl }}"
       class="text-[13px] font-medium text-gray-800 hover:text-[#F27B21] line-clamp-2 min-h-[38px] leading-snug">
      {{ $p->name }}
    </a>

    <div class="mt-2 flex items-baseline gap-2">
      <span class="text-sm font-bold gb-orange">
        {{ $currency }}{{ number_format($finalPrice, 0) }}
      </span>
      @if($hasDisc)
        <span class="text-xs text-gray-400 line-through">
          {{ $currency }}{{ number_format($basePrice, 0) }}
        </span>
      @endif
    </div>

    <div class="mt-3 pt-1">
      <button type="button"
              onclick='window.gbAddToCart(@json($cartPayload), 1)'
              class="w-full py-2 px-3 rounded text-xs font-semibold flex items-center justify-center gap-1.5 {{ $solidBtn ? 'gb-bg-orange text-white' : 'gb-btn-outline' }}">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
        </svg>
        <span>Add To Cart</span>
      </button>
    </div>
  </div>
</div>
