@php($s = \App\Models\Service::find($c['service_id'] ?? null))
<div style="border:1px dashed #F2BF04;border-radius:8px;padding:12px 14px">
  <strong>{{ $s?->name ?? '—' }}</strong>
  <p style="margin:4px 0 0;font-size:.85rem;opacity:.75">{{ $c['text'] ?? __('front.V.blog.svcBox') }}</p>
</div>
