@extends('themes.ghorerbazar.layout')

@section('content')
@php
  $s        = $s ?? store_settings();
  $currency = $s->currency_code ?? '৳';
  $pageTitle = !empty($collection) ? $collection->title : (request('deals') ? 'Offer Zone' : 'Shop');
@endphp

<div class="max-w-[1320px] mx-auto px-4 py-6">
  {{-- Top Header + Breadcrumb --}}
  <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
    <h1 class="text-xl font-bold text-gray-900">{{ $pageTitle }}</h1>
    <div class="text-xs text-gray-500">
      <a href="{{ store_route('store.index') }}" class="hover:text-[#F27B21]">Home</a>
      <span class="mx-1">&gt;</span>
      <span class="text-gray-800 font-medium">{{ $pageTitle }}</span>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Left Sidebar Filters --}}
    <aside class="lg:col-span-3 space-y-4">
      <form method="GET" action="{{ store_route('store.shop') }}" class="space-y-4">
        @if(!empty($q))
          <input type="hidden" name="q" value="{{ $q }}">
        @endif

        {{-- Price Range --}}
        <div class="bg-white rounded-lg border border-gray-200 p-4">
          <h3 class="text-xs font-bold uppercase tracking-wider text-gray-800 mb-3">Price Range</h3>
          <div class="grid grid-cols-2 gap-2">
            <input type="number" name="min" value="{{ $min ?? '' }}" placeholder="Min {{ $currency }}"
                   class="w-full h-9 px-2.5 rounded border border-gray-300 text-xs focus:outline-none focus:border-[#F27B21]">
            <input type="number" name="max" value="{{ $max ?? '' }}" placeholder="Max {{ $currency }}"
                   class="w-full h-9 px-2.5 rounded border border-gray-300 text-xs focus:outline-none focus:border-[#F27B21]">
          </div>
          <button type="submit" class="mt-3 w-full py-1.5 rounded text-xs font-semibold text-white gb-bg-orange">
            Apply Filter
          </button>
        </div>

        {{-- Categories --}}
        @if(($categories ?? collect())->count())
          <div class="bg-white rounded-lg border border-gray-200 p-4">
            <div class="flex items-center justify-between mb-3">
              <h3 class="text-xs font-bold uppercase tracking-wider text-gray-800">Categories</h3>
              @if(!empty($cat))
                <a href="{{ store_route('store.shop') }}" class="text-[11px] gb-orange hover:underline">Reset</a>
              @endif
            </div>
            <ul class="space-y-2 text-xs max-h-64 overflow-y-auto">
              @foreach($categories as $c)
                <li>
                  <a href="{{ store_route('store.shop', array_merge(request()->except('page'), ['category' => $c->id])) }}"
                     class="flex items-center justify-between py-0.5 {{ (string)($cat ?? '') === (string)$c->id ? 'font-bold gb-orange' : 'text-gray-700 hover:text-[#F27B21]' }}">
                    <span>{{ $c->name }}</span>
                  </a>
                </li>
              @endforeach
            </ul>
          </div>
        @endif

        {{-- Collections --}}
        @if(($collections ?? collect())->count())
          <div class="bg-white rounded-lg border border-gray-200 p-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-800 mb-3">Collections</h3>
            <ul class="space-y-2 text-xs">
              @foreach($collections as $col)
                <li>
                  <a href="{{ store_route('store.shop', ['collection' => $col->slug]) }}"
                     class="block py-0.5 {{ optional($collection)->id === $col->id ? 'font-bold gb-orange' : 'text-gray-700 hover:text-[#F27B21]' }}">
                    {{ $col->title }}
                  </a>
                </li>
              @endforeach
            </ul>
          </div>
        @endif
      </form>
    </aside>

    {{-- Right Product Grid --}}
    <div class="lg:col-span-9 space-y-4">
      {{-- Sort Bar --}}
      <div class="bg-white rounded-lg border border-gray-200 px-4 py-2.5 flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs text-gray-500">
          Showing {{ $products->firstItem() ?? 0 }} - {{ $products->lastItem() ?? 0 }} of {{ $products->total() }} results
        </div>
        <form method="GET" action="{{ store_route('store.shop') }}" class="flex items-center gap-2 text-xs">
          @foreach(request()->except(['sort', 'page']) as $k => $v)
            @if(is_scalar($v))
              <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endif
          @endforeach
          <span class="text-gray-500">Sort By:</span>
          <select name="sort" onchange="this.form.submit()"
                  class="h-8 px-2.5 rounded border border-gray-300 text-xs bg-white focus:outline-none focus:border-[#F27B21]">
            <option value="">Default Sorting</option>
            <option value="price_asc" {{ ($sort ?? '') === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
            <option value="price_desc" {{ ($sort ?? '') === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
            <option value="newest" {{ ($sort ?? '') === 'newest' ? 'selected' : '' }}>Newest First</option>
          </select>
        </form>
      </div>

      {{-- 4-Column Product Grid --}}
      @if($products->count())
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5">
          @foreach($products as $p)
            @include('themes.ghorerbazar.partials.product-card', ['p' => $p, 'currency' => $currency])
          @endforeach
        </div>

        <div class="pt-4">
          {{ $products->withQueryString()->links() }}
        </div>
      @else
        <div class="bg-white rounded-lg border border-gray-200 p-12 text-center">
          <div class="text-sm font-semibold text-gray-700">No products found matching your criteria.</div>
          <a href="{{ store_route('store.shop') }}" class="inline-block mt-4 px-5 py-2 rounded text-xs font-semibold text-white gb-bg-orange">
            Clear Filters
          </a>
        </div>
      @endif
    </div>
  </div>
</div>
@endsection
