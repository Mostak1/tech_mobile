@php
  $storeSettings = $s ?? store_settings();
  $metaPixelId = preg_replace('/[^0-9]/', '', (string) ($storeSettings->meta_pixel_id ?? ''));
  $gtmId       = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($storeSettings->gtm_id ?? ''));
  $ga4Id       = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($storeSettings->ga4_id ?? ''));
@endphp

@if($gtmId !== '')
  {{-- Google Tag Manager --}}
  <script>
    window.dataLayer = window.dataLayer || [];
    (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer',@json($gtmId));
  </script>
@endif

@if($ga4Id !== '')
  {{-- Google Analytics 4 --}}
  <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($ga4Id) }}"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', @json($ga4Id));
  </script>
@endif

@if($metaPixelId !== '')
  {{-- Meta Pixel --}}
  <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', @json($metaPixelId));
    fbq('track', 'PageView');
  </script>
  <noscript>
    <img height="1" width="1" style="display:none"
         src="https://www.facebook.com/tr?id={{ urlencode($metaPixelId) }}&ev=PageView&noscript=1" alt="" />
  </noscript>
@endif

<script>
  window.storeTrack = function (eventName, payload) {
    payload = payload || {};
    try {
      if (typeof window.fbq === 'function') {
        window.fbq('track', eventName, payload);
      }
      if (Array.isArray(window.dataLayer)) {
        window.dataLayer.push(Object.assign({ event: eventName }, payload));
      }
      if (typeof window.gtag === 'function') {
        window.gtag('event', eventName, payload);
      }
    } catch (e) {}
  };

  window.addEventListener('cart:add-item', function (e) {
    if (e && e.detail && e.detail.tracked) return;
    window.storeTrack('AddToCart', { content_type: 'product' });
  });
</script>
