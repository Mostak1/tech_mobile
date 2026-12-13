@php
  $storeSettings = $s ?? store_settings();
  $gtmId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($storeSettings->gtm_id ?? ''));
@endphp

@if($gtmId !== '')
  {{-- Google Tag Manager (noscript) --}}
  <noscript>
    <iframe src="https://www.googletagmanager.com/ns.html?id={{ urlencode($gtmId) }}"
            height="0" width="0" style="display:none;visibility:hidden"></iframe>
  </noscript>
@endif
