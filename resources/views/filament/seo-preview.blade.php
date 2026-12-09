{{-- SEO box previews: Google result + WhatsApp card ($l, $title, $desc, $ogTitle, $ogDesc, $url, $host, $image, $noindex) --}}
@php $ar = $l === 'ar'; @endphp
<div dir="{{ $ar ? 'rtl' : 'ltr' }}" style="display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));margin-top:4px">
  <div style="border:1px solid rgba(127,127,127,.25);border-radius:12px;padding:14px 16px;background:#fff;color:#202124;font-family:Arial,sans-serif">
    <div style="font-size:11px;font-weight:600;color:#70757a;margin-bottom:8px;letter-spacing:.04em">{{ __('admin.seo_box.google_preview') }}</div>
    @if ($noindex)<div style="font-size:12px;color:#b3261e;margin-bottom:6px">{{ __('admin.seo_box.noindex_note') }}</div>@endif
    <div style="font-size:12px;color:#4d5156;direction:ltr;text-align:{{ $ar ? 'right' : 'left' }};overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $url }}</div>
    <div style="font-size:18px;line-height:1.3;color:#1a0dab;margin:4px 0 3px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ \Illuminate\Support\Str::limit($title ?: '—', 62) }}</div>
    <div style="font-size:13px;line-height:1.55;color:#4d5156">{{ \Illuminate\Support\Str::limit($desc, 160) }}</div>
  </div>
  <div style="border-radius:12px;padding:12px;background:#e7ddd3;font-family:Arial,sans-serif">
    <div style="font-size:11px;font-weight:600;color:#54656f;margin-bottom:8px;letter-spacing:.04em">{{ __('admin.seo_box.whatsapp_preview') }}</div>
    <div style="background:#d9fdd3;border-radius:10px;padding:4px;max-width:330px;margin-inline-start:auto;box-shadow:0 1px .5px rgba(0,0,0,.13)">
      <div style="background:#f0f2f5;border-radius:7px;overflow:hidden">
        <img src="{{ $image }}" alt="" style="display:block;width:100%;aspect-ratio:1.91/1;object-fit:cover">
        <div style="padding:8px 10px">
          <div style="font-size:14px;font-weight:600;color:#111b21;line-height:1.35;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical">{{ $ogTitle ?: '—' }}</div>
          <div style="font-size:12.5px;color:#667781;line-height:1.4;margin-top:2px;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical">{{ $ogDesc }}</div>
          <div style="font-size:11.5px;color:#8696a0;margin-top:4px;direction:ltr;text-align:{{ $ar ? 'right' : 'left' }}">{{ $host }}</div>
        </div>
      </div>
      <div style="font-size:13px;color:#027eb5;padding:6px 8px 4px;direction:ltr;text-align:{{ $ar ? 'right' : 'left' }};overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $url }}</div>
    </div>
  </div>
</div>
<p style="font-size:12px;opacity:.65;margin-top:6px">{{ __('admin.seo_box.preview_note') }}</p>
