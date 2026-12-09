// One-time export of the static site content (hulul-v2/tools) to content.json.
// Phase 2 renders the Blade pages from it; phase 3 seeds the database from it.
// Run from the Laravel root: node database/data/export-static.mjs ../hulul-v2
import { readFileSync, writeFileSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

const src = resolve(process.argv[2] ?? '../hulul-v2');
const load = (f) => import(pathToFileURL(join(src, 'tools', f)).href);
const AR = await load('data.mjs');
const { ui: uiAr } = await load('ui.ar.mjs');
const EN = await load('data.en.mjs');
const { posts } = await load('blog.mjs');
const { faq } = await load('faq.mjs');

// the "v2" strings live inside build.mjs: read that object literal as code
const build = readFileSync(join(src, 'tools', 'build.mjs'), 'utf8');
const start = build.indexOf('const v2 = {');
const end = start + build.slice(start).search(/\r?\n\};\r?\n/);
const v2 = new Function(`return ${build.slice(start + 'const v2 = '.length, end)}\n}`)();

// functions -> strings with :p1, :p2 placeholders (Laravel side: App\Support\Content::fmt)
const plain = (v) => {
  if (typeof v === 'function') return v(...Array.from({ length: Math.max(v.length, 1) }, (_, i) => `:p${i + 1}`));
  if (Array.isArray(v)) return v.map(plain);
  if (v && typeof v === 'object') return Object.fromEntries(Object.entries(v).map(([k, x]) => [k, plain(x)]));
  return v;
};

const mapTesti = (lang) => AR.testimonials.map((t) => ({
  ...t, name: typeof t.name === 'string' ? t.name : t.name[lang], quote: t.quote[lang], work: t.work[lang],
}));
const mapPosts = (lang) => [...posts].sort((a, b) => b.date.localeCompare(a.date)).map((p) => ({
  ...p, title: p.title[lang], excerpt: p.excerpt[lang], body: p.body[lang],
}));
const { svcCategory } = AR;

const out = {
  site: AR.site,
  heroMedia: AR.heroMedia,
  pageImages: AR.pageImages,
  partners: AR.partners,
  faq,
  ar: plain({
    T: uiAr, V: v2.ar,
    nav: AR.nav,
    services: AR.services.map((s) => ({ ...s, name: s.ar })),
    cats: AR.workCategories,
    work: AR.work.map((w) => ({ ...w, cat: svcCategory[w.svc], title: w.ar })),
    numbers: AR.numbers, method: AR.method, why: AR.why, testimonials: mapTesti('ar'),
    posts: mapPosts('ar'),
  }),
  en: plain({
    T: EN.ui, V: v2.en,
    nav: AR.nav.map((n, i) => ({ ...n, label: EN.nav[i] })),
    services: AR.services.map((s) => ({ ...s, ...EN.services[s.slug] })),
    cats: AR.workCategories.map((c) => ({ key: c.key, label: EN.workCategories[c.key] })),
    work: AR.work.map((w) => ({ ...w, cat: svcCategory[w.svc], title: w.en })),
    numbers: AR.numbers.map((n, i) => ({ ...n, label: EN.numbers[i] })),
    method: EN.method, why: EN.why, testimonials: mapTesti('en'),
    posts: mapPosts('en'),
  }),
};

writeFileSync(new URL('./content.json', import.meta.url), JSON.stringify(out, null, 2), 'utf8');
console.log('content.json written:', Object.keys(out.ar).join(', '));
