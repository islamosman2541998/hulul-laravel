<div style="border-radius:8px;padding:12px 14px;background:#0B0340;color:#F8FAFC;display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap">
  <span>{{ $c['heading'] ?: __('admin.posts.blocks_f.cta_default_heading') }}</span>
  <span style="background:#F2BF04;color:#0B0340;border-radius:99px;padding:4px 14px;font-weight:700">{{ $c['button'] ?: __('admin.posts.blocks_f.'.(($c['kind'] ?? 'consult') === 'whatsapp' ? 'cta_whatsapp' : 'cta_consult')) }}</span>
</div>
