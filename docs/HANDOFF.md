# تذكير: فين وقفنا وإيه الناقص

> آخر تحديث: 9 ديسمبر 2026، بعد المرحلة 6 (commit `3940c44`).
> المشروع: تحويل الموقع الثابت `hulul-v2` لـ Laravel في `hulul-laravel` حسب `docs/LARAVEL-SPEC.md`.
> الملف ده علشان تكمل على جهاز تاني. اقراه الأول قبل أي حاجة.

---

## 1. الحالة

| # | المرحلة | الحالة |
|---|---|---|
| 1 | الأساس | ✅ (ناقص بس ربطه بـ GitHub، شوف القسم 2) |
| 2 | الواجهة في Blade | ✅ |
| 3 | المحتوى | ✅ `7447bc1` |
| 4 | الأعمال والميديا | ✅ `206ab64` |
| 5 | المدونة | ✅ `0f0027f` |
| 6 | الـ SEO | ✅ `3940c44` (الاختبارات الخارجية مستنية الرفع، شوف القسم 5) |
| 7 | الرسائل والإشعارات | ⏳ **الجاية** |
| 8 | التسويق | ⏳ |
| 9 | التشغيل | ⏳ |
| 10 | الإطلاق | ⏳ |

تفاصيل اللي اتعمل في كل مرحلة في `README.md` (جدول "What is done").

---

## 2. قبل ما ترفع على GitHub (على الجهاز ده)

- [ ] **`hulul-laravel` مالوش remote لسه.** اعمل repo جديد على GitHub (يفضّل Private) وبعدين:
  ```
  git remote add origin https://github.com/islamosman2541998/hulul-laravel.git
  git push -u origin master
  ```
  (الفرع اسمه `master` مش `main`.)
- [ ] `hulul-v2` (الموقع الثابت) ليه remote بالفعل (`islamosman2541998/hulul-v2`). فيه فولدر `.claude/` مش متضاف، وده مش مهم. نسخة من الـ spec موجودة كمان في `hulul-laravel/docs/LARAVEL-SPEC.md`.

### حاجات **مش** هتتنقل مع Git، خد بالك منها

| الحاجة | فين | تعمل إيه |
|---|---|---|
| `.env` (فيه باسورد الأدمن وبيانات الداتابيز) | `hulul-laravel/.env` | انقله يدوي (فلاشة أو مدير باسوردات). **ماترفعوش على GitHub** |
| فولدر الأعمال القديمة (11 صورة وفيديو وPDF، حوالي 10MB) | `C:\laragon\www\Hulul-eg\public\attachments\portfolio` | انسخه على الجهاز التاني **جنب** `hulul-laravel` بنفس المسار (`../Hulul-eg/public/attachments/portfolio`) أو حط مساره في `.env` كـ `OLD_PORTFOLIO_PATH=...`. **من غيره الـ seeder مش هيستورد أي عمل** |
| الصور اللي اترفعت والمقاسات اللي اتعملت (حوالي 48MB) | `storage/app/public` و `storage/media-library` | مش لازم. الـ seeder بيعملها تاني (بيحمّل صور Pexels من النت). انقلها بس لو عدّلت حاجة بإيدك من الداشبورد وعايز تحتفظ بيها |
| الداتابيز `hulul_laravel` | MySQL | مش لازم (الـ seeder بيبنيها). لو عايز نفس الحالة بالظبط: `mysqldump -u root hulul_laravel > hulul.sql` وانقل الملف ومعاه `storage/app/public` |

---

## 3. التشغيل على الجهاز الجديد

**المتطلبات:** PHP 8.3 بالإضافات `gd intl zip exif fileinfo pdo_mysql mbstring bcmath`، وMySQL 8، وComposer 2، وNode 22 (للسكريبت `tools/cdp-shot.mjs` بس، مفيش build). Laragon بيكفي.

```
git clone https://github.com/islamosman2541998/hulul-laravel.git
cd hulul-laravel
composer install
copy .env.example .env      (أو انسخ الـ .env القديم وخلاص)
php artisan key:generate    (لو عملت .env جديد بس)
```

في `.env` (لو جديد) ظبّط:
- `APP_URL=http://localhost:8010` (لازم يطابق البورت، وإلا لينكات الصور هتبوظ)
- `DB_CONNECTION=mysql` و `DB_DATABASE=hulul_laravel` و `DB_USERNAME` و `DB_PASSWORD` (الـ `.env.example` فيه sqlite، غيّره)
- `QUEUE_CONNECTION=database` و `CACHE_STORE=database`
- `ADMIN_EMAIL` و `ADMIN_PASSWORD` (الأدمن المحلي بيتعمل منهم في الـ seeder)
- `OLD_PORTFOLIO_PATH` لو فولدر الأعمال القديمة في مكان تاني

وبعدين:
```
(اعمل داتابيز فاضية اسمها hulul_laravel)
php artisan storage:link
php artisan migrate:fresh --seed --force     (حوالي 3 دقايق، محتاج نت)
php artisan queue:work --stop-when-empty     (بيعمل مقاسات الصور وصور المشاركة)
php artisan serve --port=8010
```
- الموقع: `http://localhost:8010` (إنجليزي) و `/ar` (عربي)
- الداشبورد: `http://localhost:8010/admin`
- لو بتستورد dump بدل الـ seed: `mysql -u root hulul_laravel < hulul.sql`، وانسخ `storage/app/public`، وبعدين `php artisan storage:link`.

---

## 4. المراحل الجاية (من الـ spec، القسم 10)

### المرحلة 7: الرسائل والإشعارات ⏳ (الجاية)
- [ ] تسجيل كل الفورمز (التواصل، ابدأ مشروعك…) في الداشبورد
- [ ] إيميلات على SMTP من cPanel، ورد تلقائي للزائر
- [ ] الجرس والـ Toast والـ Badge في الداشبورد، وWidgets، وتفضيلات الإشعار لكل مستخدم
- [ ] منع السبام، وCheckbox الموافقة في الفورمز، ولو الإيميل فشل الرسالة تتخزن وزرار "إعادة إرسال" يشتغل

### المرحلة 8: التسويق
- [ ] منصات الإعلانات والأحداث والسكريبتات الأربعة وبانر الكوكيز
- [ ] اختبار بـ Tag Assistant و Meta Pixel Helper، ومن غير تكرار للأحداث

### المرحلة 9: التشغيل
- [ ] Staging بباسورد و noindex والتتبع مقفول
- [ ] خطوات رفع ثابتة (VPS و cPanel)، واختبارات Pest (8.4)، وأدوات الموقع (7.11)، والمراقبة (8.6)، ودليل الاستخدام (7.12) في الداشبورد ونسخة PDF
- [ ] وضع الصيانة يرجّع 503 بصفحة حلول
- [ ] الصلاحيات: الأدوار موجودة (`super_admin`, `editor`, `seo`) بس لسه مفيش policies بتقفل الشاشات حسب الدور
- [ ] **كاش الصفحات الكاملة (6.6)** اتأجل من المرحلة 6، يتعمل هنا

### المرحلة 10: الإطلاق
- [ ] سحب روابط `hululeg.com` الحالية وتحويلها 301 (الـ spec بيقول `docs/legacy-urls.csv`، **الملف ده مش موجود لسه**)
- [ ] تحويل `hololnet.com` و `www` لـ `https://hululeg.com`
- [ ] تحديث صفحة الخصوصية (9.1)، وLighthouse Mobile فوق 90، وصفر أخطاء Console
- [ ] تقديم السايت ماب لـ Search Console و Bing، وبعدين شغل القسم 11
- [ ] مراجعة الـ Checklist كلها اللي تحت القسم 10 في الـ spec

---

## 5. حاجات محتاجة مراجعة أو قرار (من المراحل اللي خلصت)

### محتوى
- [ ] الأعمال المستوردة كلها عليها "محتاج مراجعة" (العناوين اتكتبت من الصور، لأن عناوين الداتابيز القديمة كانت بيانات تجربة)
- [ ] عمل موقع "Dalia El-Haggar" مسودة لحد ما يترفعله Screenshot صفحة كاملة
- [ ] المقالات وإجابات الأسئلة الشائعة محتاجة مراجعة من فريق حلول
- [ ] آراء العملاء مخفية لحد ما يتحط نص حقيقي بموافقة العميل

### SEO (المرحلة 6)
- [ ] ارفع أيقونة PNG مربعة 512px أو أكبر من **SEO ← الهوية والأيقونات** (الحالية معمولة من صورة 64px فطالعة ناعمة)
- [ ] راجع بيانات الشركة في **SEO ← إعدادات SEO**: الاسم بالعربي "حلول"، وبالإنجليزي "Hulul Media Agency"، والاسم البديل "Hulul EG"، والوصف الافتراضي الإنجليزي (أنا اللي كاتبه)
- [ ] الفروع مافيهاش لينك خريطة ولا مواعيد عمل، فبيانات LocalBusiness ناقصة. اكتبهم في **الإعدادات ← الفروع**
- [ ] صفحات الخدمات مفيهاش FAQPage لأنها مش بتعرض أسئلة. لو عايزينها لازم الأسئلة تظهر على الصفحة الأول
- [ ] بعد الرفع على رابط عام: Rich Results Test و Facebook Sharing Debugger ومعاينة واتساب (شرط قفل المرحلة 6 في الـ spec)
- [ ] أكواد Search Console و Bing، وتشغيل IndexNow (مقفول دلوقتي) بعد الإطلاق

### السيرفر (لما نرفع)
- [ ] `php artisan queue:work` لازم يفضل شغال (Supervisor أو cron على cPanel)، وإلا مقاسات الصور وصور المشاركة مش هتتعمل
- [ ] cron كل دقيقة: `php artisan schedule:run` (بينشر المجدول، وبيعيد بناء السايت ماب كل ليلة)
- [ ] `php artisan storage:link`
- [ ] مفيش ffmpeg، فصورة غلاف الفيديو بتترفع يدوي (أو تتعمل بـ `tools/cdp-shot.mjs poster`)

---

## 6. ملاحظات للشغل مع Claude على الجهاز الجديد

ذاكرة المحادثة **مش هتتنقل**، فقول له يقرا الملف ده و `README.md` و `docs/LARAVEL-SPEC.md` الأول. وفكّره بالقواعد دي:
- التقارير بالعامية المصرية. أما نصوص الموقع العربي فبالفصحى زي الموقع الثابت
- في آخر كل مرحلة تقرير فيه: اللي اتعمل واتجرّب، والأخطاء اللي اتصلحت، والتغييرات المقصودة في الواجهة، والحاجات المحتاجة مراجعة، وفي الآخر سؤال عن المرحلة الجاية
- الـ commit بيخلص بسطر `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`
- **باسورد الأدمن مايتكتبش في الشات أبدًا**، هو في `.env` بس
- `tools/cdp-shot.mjs`: سكرين شوت صفحة كاملة أو صورة من فيديو عن طريق Edge (مسار Edge مكتوب جوه الملف، غيّره لو مختلف):
  `node tools/cdp-shot.mjs page <url> out.png 1440` أو `node tools/cdp-shot.mjs poster <videoUrl> out.jpg 1`
- إعادة البناء من الصفر: `php artisan optimize:clear && php artisan migrate:fresh --seed --force` وبعدين `php artisan queue:work --stop-when-empty`، وبعدها تسجل دخول الداشبورد تاني
