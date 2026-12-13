@extends('layouts.store')

@section('content')
@php
  /** @var \App\Models\StoreSetting $s */
  $currency = $s->currency_code ?? '$';
  $byPos = collect($banners ?? [])->groupBy('position');
@endphp

@forelse($blocks ?? [] as $block)
  @switch($block['type'])

    @case('hero')
      @php
        $heroImg = $block['image'] ?? $s->hero_image_path;
        $heroUrl = 'https://picsum.photos/seed/hero-modern/1200/600';
        if (!empty($heroImg) && is_string($heroImg) && !\Illuminate\Support\Str::startsWith($heroImg, ['http://', 'https://']) && file_exists(public_path($heroImg))) {
            $heroUrl = asset($heroImg);
        } elseif (file_exists(public_path('store_files/hero_image.jpg'))) {
            $heroUrl = asset('store_files/hero_image.jpg');
        }
      @endphp
      <section class="relative overflow-hidden border-b border-line-subtle bg-bg-elevated">
        <div class="container py-12 lg:py-20">
          <div class="max-w-3xl mx-auto text-center">
            <span class="chip chip-info mb-4">{{ $s->store_name ?? __('messages.Store') }}</span>
            <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-fg-primary">
              {{ $block['title'] ?: ($s->hero_title ?? __('messages.DiscoverQuality')) }}
            </h1>
            <p class="mt-4 text-base sm:text-lg text-fg-secondary">
              {{ $block['subtitle'] ?: ($s->hero_subtitle ?? __('messages.ShopCurated')) }}
            </p>
            <div class="mt-7 flex items-center justify-center gap-3">
              <a href="{{ route('store.shop') }}" class="btn btn-primary btn-lg">
                <x-store.icon name="bag" class="w-5 h-5" />
                <span>{{ __('messages.ShopNow') }}</span>
              </a>
              <a href="{{ route('store.contact') }}" class="btn btn-outline btn-lg">
                {{ __('messages.ContactUs') }}
              </a>
            </div>
          </div>
          <div class="mt-10 rounded-2xl overflow-hidden border border-line-subtle shadow-lg max-h-[460px]">
            <img src="{{ $heroUrl }}" alt="{{ $s->store_name ?? __('messages.Store') }}" class="w-full h-full object-cover">
          </div>
        </div>
      </section>
      @break

    @case('collection')
      @php
        $col      = $block['collection'] ?? null;
        $products = $block['products'] ?? collect();
        $limit    = (int) ($block['limit'] ?? 8);
      @endphp
      @if($col)
        <section class="py-10">
          <div class="container">
            <div class="flex items-end justify-between mb-6 border-b border-line-subtle pb-3">
              <div>
                <h2 class="text-2xl font-bold text-fg-primary">{{ $block['title'] ?? $col->title }}</h2>
              </div>
              <a href="{{ route('store.shop', ['collection' => $col->slug]) }}" class="text-sm font-medium text-accent-500 hover:underline">
                {{ __('messages.ViewAll') }} &rarr;
              </a>
            </div>
            @if($products->count())
              <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
                @foreach($products->take($limit) as $p)
                  @include('store.partials.product-card', ['p' => $p, 'currency' => $currency])
                @endforeach
              </div>
            @endif
          </div>
        </section>
      @endif
      @break

    @case('newsletter')
      <section class="py-12 bg-bg-elevated border-y border-line-subtle">
        <div class="container max-w-2xl text-center">
          <h3 class="text-2xl font-bold text-fg-primary">{{ __('messages.SubscribeToNewsletter') }}</h3>
          <p class="mt-2 text-sm text-fg-muted">{{ __('messages.NewsletterSubtitle') }}</p>
          <form id="newsletterForm" class="mt-5 flex flex-col sm:flex-row gap-2 justify-center" onsubmit="return false;">
            @csrf
            <input type="email" name="email" required placeholder="{{ __('messages.EnterYourEmail') }}"
                   class="input flex-1 max-w-sm">
            <button type="submit" class="btn btn-primary">{{ __('messages.Subscribe') }}</button>
          </form>
        </div>
      </section>
      @break

  @endswitch
@empty
  <section class="py-16">
    <div class="container text-center">
      <h1 class="text-3xl font-bold text-fg-primary">{{ $s->store_name ?? __('messages.Store') }}</h1>
      <p class="mt-2 text-fg-muted">{{ $s->hero_subtitle ?? __('messages.ShopCurated') }}</p>
      <a href="{{ route('store.shop') }}" class="btn btn-primary mt-6">{{ __('messages.ShopNow') }}</a>
    </div>
  </section>
@endforelse

@include('store.partials.home-modals-scripts')
@endsection
