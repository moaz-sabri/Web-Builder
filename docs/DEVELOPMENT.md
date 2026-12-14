# التطوير — Site Template

## الأوامر
```bash
npm install
npm run dev        # بناء + مراقبة
npm run check      # معيار Foundation + الترجمات
npm test           # eslint + node --test
npm run build      # → public/assets/
```
Docker: `docker compose up -d` → http://127.0.0.1:8001 · `docker compose exec app-001 composer test`

## أين أضيف

| الشيء | المكان |
|---|---|
| نوع موقع | `app/Config/site-types.php` |
| نوع قسم | `app/Config/sections.php` + `templates/sections/<type>.twig` |
| إعداد | `app/Config/settings.php` + التحقق في `SettingsService::save()` |
| عمود في قاعدة البيانات | `database/schema.sql` ثم `php bin/console db:install --fresh` |
| صفحة | مسار في `app/routes.php` + Controller + `templates/pages/` |
| أمر طرفية | `app/Config/commands.php` |
| نص واجهة | `src/i18n/*.json` (كل اللغات) ثم `t("key")` |
| أنماط | `src/sass/app.scss` بعد `@import "foundation/index"` — بالمتغيرات فقط |
| مكوّن واجهة عام | `src/js/foundation/ui/` في Foundation (ليس هنا) |

## تفاصيل

### دليل المطوّر

مرجع لفهم المشروع وتشغيله وتطويره. للوصفات الجاهزة (إضافة نوع موقع، قسم، حقل…) انظر قسم «دليل التوسعة» أدناه، وللنشر [DEPLOYMENT.md](DEPLOYMENT.md).

#### 1. الفلسفة
- **قالب لا منصة:** نسخة مستقلة لكل عميل، بلا تعدد مستأجرين وبلا حسابات زبائن. حساب واحد: المدير.
- **التخصيص ببيانات لا بكود:** نوع الموقع والأقسام والمظهر تُدار من اللوحة؛ المطوّر يوسّع عبر ملفات `app/Config/` وقوالب Twig.
- **أقل تعقيد ممكن:** تبعيتا PHP فقط (Twig و Eloquent)، بلا إطار كامل — Foundation Standard v2. كل طبقة صغيرة وقابلة للقراءة في جلسة واحدة.
- **الأمان افتراضي:** CSRF، استعلامات مُجهَّزة، تهريب تلقائي، فحص رفع الصور، حدود معدّل.

#### 2. التشغيل المحلي
```bash
cp .env.example .env
docker compose up -d                  # app-001 + web-001(:8001) + mysql-001 + phpmyadmin-001(:9001) + redis-001 + node-001
# أو محلياً للأصول: npm install && npm run dev
```
بدون Docker (أسرع للتجارب):
```bash
composer install
printf 'APP_DEBUG=true\nDB_DRIVER=sqlite\nDB_PATH=storage/db/dev.sqlite\n' > .env
php -S 127.0.0.1:8001 -t public public/index.php
```
أول زيارة تفتح شاشة الإعداد (نوع الموقع + حساب المدير). من الطرفية: `php bin/console install --type=shop --name="…" --user=admin --pass=…`.

`APP_DEBUG=true` يفعّل `strict_variables` في Twig (أي مفتاح ناقص يرمي خطأً) ويعطّل كاش القوالب، ويُظهر الأخطاء. **لا تستخدمه في الإنتاج.**

#### 3. بنية المجلدات
```
public/            جذر الويب: index.php (مُدار) + assets/ (ناتج البناء) + fonts/ + uploads/
app/
  bootstrap.php    البيئة + Eloquent + دوال Twig الخاصة بالمشروع (money, json_ld, icon, ago …)
  routes.php       كل المسارات (Router من Foundation)
  helpers.php      money()   — والمشتركة في app/Core/helpers.php: e() env() url() asset() t() base_path()
  Core/            مُدار من Foundation: App, Router, Request, Response, View(Twig), Database(Eloquent),
                   Schema, Cache(Redis/ملف), Session, Lang, Uploader, Logger, Console
  Controllers/     HTTP فقط: SiteController (عام), Admin/AuthController, Admin/AdminController
  Services/        منطق العمل: Settings, Section, Item, Inquiry, Auth, Install, Seo, Build, DemoSeeder
  Repositories/    الاستعلامات فقط (Eloquent): Settings, Section, Category, Item, Inquiry
  Models/          Item, Category, Section, Inquiry (Eloquent، بلا timestamps)
  Middleware/      RequireSetup, AdminOnly (جلسة + CSRF + إبطال الكاش)
  Config/          app.php (CSP) · commands.php · site-types.php · sections.php · settings.php
database/schema.sql  القاعدة كاملة في ملف واحد (portable بين MySQL/SQLite، بلا ترحيل)
templates/         layouts/ pages/ sections/ partials/ admin/   (Twig، أسماء kebab-case)
src/               sass/ js/ i18n/  → تُبنى إلى public/assets (scripts/build.mjs من Foundation)
bin/console        db:install [--fresh] | db:status | install | types | build | seed-demo
tests/             php/*Test.php (composer test) · *.test.mjs (npm test) · e2e.sh
docker/            مُدار من Foundation: nginx/, php/, mysql/
```

#### 4. دورة الطلب
`public/index.php`:
1. تحميل `.env`، ضبط المنطقة الزمنية وترويسات الأمان (CSP…).
2. `Session::start()` (Redis إن وُجد).
3. `InstallService::ensureSchema()` — ينشئ الجداول ويطبّق الهجرات إن لزم (استعلام واحد لكل طلب).
4. إن لم يُنشأ المدير بعد → تحويل إلى `/admin/setup`.
5. تسجيل المسارات في `Router` ثم `dispatch()`.
6. المسار → (Middleware) → Controller → Service → Repository → `View::render()` (Twig) → `Response::send()`.
7. أي استثناء غير ممسوك: يُسجَّل في `storage/logs/app-YYYY-MM-DD.log` وتُعرض صفحة 500 (والتفاصيل فقط عند `APP_DEBUG=true`).

##### الطبقات وقواعدها
| الطبقة | تفعل | لا تفعل |
|---|---|---|
| Controller | تقرأ `Request`، تستدعي Service/Repository، تعيد `Response` | SQL، منطق عمل |
| Service | التحقق، القواعد، رفع الملفات، التنسيق بين المستودعات | HTML، قراءة `$_POST` مباشرة (تأخذ `Request`) |
| Repository | SQL فقط، تُرجع مصفوفات | قواعد عمل |
| Template | عرض فقط | استعلامات، منطق ثقيل |

**الأخطاء المتوقعة** (إدخال المستخدم) تُرمى كـ `\RuntimeException` برسالة عربية جاهزة للعرض، ويلتقطها المتحكم ويعرضها بـ `back($to, $msg, 'danger')`. أي استثناء آخر = خطأ برمجي → 500 + سجل.

#### 5. التوجيه (`public/index.php`)
```php
$router->get('/items/{id}', [$site, 'item']);                 // معاملات المسار تُمرَّر كنصوص
$router->post('/admin/items', [$adm, 'itemSave'], $guard);   // $guard = [new AdminOnly()]
```
- المعالج: `callable(Request $r, string ...$params): Response`.
- الـ Middleware: `callable(Request $r, callable $next): Response`.
- المسار الأكثر تحديدًا يُسجَّل **قبل** العام (`/admin/items/new` قبل `/admin/items/{id}`، وهو يُعالَج داخل نفس المعالج هنا).
- `APP_BASE_PATH` لتثبيت داخل مجلد فرعي؛ استعمل دائمًا `url()` و`asset()` في القوالب والتحويلات.

#### 6. نموذج البيانات
| الجدول | الأعمدة الأساسية |
|---|---|
| `settings` | `k` (PK), `v` — إعدادات الموقع. المفاتيح التي تبدأ بـ `_` داخلية ولا تُعرض: `_admin_user`, `_admin_hash` |
| `sections` | `id, type, title, data(JSON), position, enabled` — أقسام الصفحة الرئيسية |
| `categories` | `id, name, position` |
| `items` | `id, category_id, title, description, price, image, link, featured, active, position, created_at` |
| `inquiries` | `id, kind(message/order/booking), item_id, name, phone, email, message, date_wanted, time_wanted, quantity, status(new/done/cancelled), ip_hash, created_at` |

- مفتاحان أجنبيان `ON DELETE SET NULL`: `items.category_id` و`inquiries.item_id` (المستودعات تفرّغهما أيضاً قبل الحذف).
- **المخطط:** ملف واحد `database/schema.sql` يبنيه `App\Core\Schema` في قاعدة فارغة (أول طلب، أو `php bin/console db:install`). لا ترحيل: أي تغيير يُكتب في الملف ثم `db:install --fresh`.
- الكتابة المتوافقة بين المحركين: استعمل `{ID}` و`{INT}` و`{TEXT}`، وتجنّب صيغ خاصة بمحرك واحد.

#### 7. ملفات الإعداد (قلب القالب)
| الملف | يحدد |
|---|---|
| `app/Config/site-types.php` | أنواع المواقع: التسميات، نوع النموذج (`message/order/booking`)، إظهار الأسعار، نص الزر، الأقسام الابتدائية |
| `app/Config/sections.php` | أنواع أقسام الصفحة: الحقول (تُولَّد منها نماذج الإدارة)، القيم الافتراضية |
| `app/Config/settings.php` | مفاتيح الإعدادات المسموحة وقيمها الافتراضية |

`SectionService::hydrate()` يضمن وجود كل حقل معرَّف في المخطط دائمًا (فارغ/`[]`)، فلا تحتاج القوالب إلى فحص وجود المفاتيح.

#### 8. القوالب (Twig)
- المتغيرات العامة تُحقن في كل عرض عبر `View::render()`: `s` (الإعدادات)، `type` (نوع الموقع الحالي)، `flash`، `csrf`.
- الدوال المتاحة: `url() asset() money() csrf_field() hex_rgb() lines_text() digits() today() year()`، ومرشّح `nl2br` المدمج.
- **التهريب تلقائي** (`autoescape: html`). لا تستعمل `|raw` إلا لمخرجات موثوقة تمامًا (مثل `csrf_field()` الذي يهرّب بنفسه).
- كل نموذج POST يحتاج `{{ csrf_field() }}`.
- الأقسام: `templates/sections/<type>.twig` وتستقبل `sec` (الصف) و`d` (بياناته).
- التخطيطات: `layouts/site.twig` (العام)، `layouts/admin.twig`، `layouts/bare.twig` (الدخول والإعداد).

#### 9. الواجهة الأمامية
- **Sass + Bootstrap 5.3** في `src/sass/`: `_bootstrap.scss` يستورد الأجزاء المستعملة فقط، `_theme.scss` متغيرات وأزرار، `_site.scss` مكوّنات العام، `_admin-ui.scss` للوحة.
- **المظهر وقت التشغيل:** `layouts/site.twig` يحقن `--bs-primary` و`--accent` و`--site-radius` من الإعدادات. استعمل هذه المتغيرات لا ألوانًا ثابتة.
- **RTL:** يُولَّد `app.rtl.css` من `app.css` عبر rtlcss؛ يُحمَّل تلقائيًا عند `lang=ar`. استعمل خصائص منطقية (`margin-inline-start`) في SCSS الخاص بك.
- **JS:** `src/js/main.js` (ES6) يُجمَّع بـ esbuild إلى `public/assets/app.js` ويتضمن Collapse من Bootstrap فقط. CSP يمنع السكربتات المضمّنة (`script-src 'self'`) — لا تكتب `<script>` داخل القوالب.
- الأوامر: `npm run build` · `npm run dev` (مراقبة). **ملفات البناء لا تُرفع إلى المستودع** (`public/assets/` في .gitignore) ليعمل الإنتاج دون Node؛ CI يتحقق أنها محدّثة (`git diff --exit-code`).

#### 10. الكاش وRedis
`app/Core/Cache.php`:
```php
$data = Cache::remember('home', 600, fn () => /* استعلام ثقيل */);
Cache::flush();                       // يُبطل كل المفاتيح (ترقيم نسخة)
Cache::hit('login:1.2.3.4', 900);     // عدّاد نافذة ثابتة (Redis فقط، وإلا null)
```
- بدون `REDIS_HOST` يعمل كاش ملفات في `storage/cache` والجلسات الافتراضية لـ PHP.
- `AdminOnly` يستدعي `Cache::flush()` بعد **أي** POST من المدير، فلا تحتاج لإبطال يدوي في الخدمات الجديدة.
- القيم المخزّنة تُسلسَل (`allowed_classes=false`) — خزّن مصفوفات وأنواعًا بسيطة فقط.
- مفاتيح Redis مسبوقة بـ `REDIS_PREFIX` (الجلسات: `<prefix>sess:`).

#### 11. الأمان
| الخطر | المعالجة | المكان |
|---|---|---|
| CSRF | رمز لكل جلسة، يُفحص في كل POST (`AdminOnly` + `SiteController::inquire` + الدخول/الإعداد) | `Session::csrfValid` |
| حقن SQL | استعلامات مُجهَّزة فقط | `Database` |
| XSS | تهريب Twig تلقائي + CSP + تعقيم الروابط (`http(s)/mailto/tel/#//`) | القوالب، `SectionService::safeUrl`, `SettingsService::save` |
| رفع الملفات | `is_uploaded_file`، MIME حقيقي، حدّ الأبعاد، إعادة ترميز WebP (يزيل أي حمولة)، اسم عشوائي، منع تنفيذ PHP في `uploads/` | `Uploader`, `.htaccess`, `nginx.conf` |
| تخمين كلمة المرور | قفل جلسة بعد 5 محاولات + حدّ لكل IP (Redis) + تأخير | `AuthService::attempt` |
| إغراق النماذج | honeypot + 5 طلبات/ساعة لكل IP (مُجزَّأ ومملّح بـ `APP_KEY`) | `InquiryService` |
| تثبيت الجلسة | `session_regenerate_id` عند الدخول، كوكي `HttpOnly + SameSite=Lax (+Secure عند HTTPS)` | `AuthService`, `Session` |
| تعديل مفاتيح داخلية | `SettingsService::save` يقبل المفاتيح المعرّفة في `app/Config/settings.php` فقط، والتي تبدأ بـ `_` لا تُقبل | `SettingsService` |

**قواعد عند الإضافة:** لا تثق بأي مدخل (حتى من المدير)؛ تحقق في Service؛ أي رابط يُخزَّن يُفحص مخططه؛ أي POST جديد ضمن `$guard` أو يفحص CSRF يدويًا.

#### 12. السجلات والأخطاء
`Logger::error()` يكتب في `storage/logs/app-YYYY-MM-DD.log`. لا توجد أخطاء صامتة عن قصد: كل فشل غير متوقع إما يُرمى (→ 500 + سجل) أو يُسجَّل ثم يُتابع بسلوك بديل موثّق (مثل سقوط Redis إلى كاش الملفات).

#### 13. الاختبار
```bash
printf 'APP_DEBUG=true\nDB_DRIVER=sqlite\nDB_PATH=storage/db/test.sqlite\n' > .env   # يكتب فوق .env
php -S 127.0.0.1:8001 -t public public/index.php &
tests/e2e.sh http://127.0.0.1:8001
```
- يعمل على **قاعدة فارغة** (يختبر الإعداد الأول)، وينتهي بتغيير كلمة المرور؛ أعد إنشاء القاعدة (`rm storage/db/test.sqlite`) قبل كل تشغيل.
- شغّله بـ `APP_DEBUG=true` (صارم) وبـ `false` (كاش القوالب)، ومع Redis ومن دونه.
- أضف فحصًا لكل ميزة: الدالتان `ok "وصف" $(has "$html" "نص")` و`$(hasnt …)` و`$(code …)`.
- في CI (`.github/workflows/ci.yml`): فحص صيغة PHP، بناء الأصول والتأكد من تطابقها، ثم e2e على PHP 8.2 و8.3.

#### 14. أسلوب الكود
- `declare(strict_types=1);` في كل ملف، PSR-12، PSR-4 (`App\` ↔ `app/`).
- Services/Repositories بلا حالة؛ التبعيات عبر الباني بقيم افتراضية (`new Repo()`).
- أسماء الجداول والأعمدة بأحرف صغيرة؛ تجنّب كلمات محجوزة في أي من المحركين.
- الرسائل الموجّهة للمستخدم بالعربية؛ الأسماء البرمجية والتعليقات بالإنجليزية أو العربية الواضحة.

#### 15. استكشاف الأخطاء
| العَرَض | السبب والحل |
|---|---|
| `Twig غير مثبّت` | شغّل `composer install` |
| صفحة 500 بلا تفاصيل | افتح `storage/logs/app-*.log` أو فعّل `APP_DEBUG=true` محليًا |
| `Key "x" … does not exist` (debug) | حقل ناقص في بيانات القالب؛ أضفه للمخطط أو استعمل `x ?? ''` |
| الصور لا تُرفع | صلاحيات `public/uploads`، أو `gd` بلا WebP، أو الملف >6MB / >8000px |
| تعديلات لا تظهر | الكاش: تعديلات المدير تُبطله تلقائيًا؛ إن عدّلت DB يدويًا استدعِ `Cache::flush()` أو امسح `storage/cache` ومفاتيح Redis |
| `docker compose up` يفشل عند MySQL | انتظر اختبار الصحة (healthcheck) أو افحص `docker compose logs db` |
| الدخول يعمل ثم يعود لصفحة الدخول | الكوكي `Secure` خلف وكيل HTTPS غير مضبوط؛ مرّر `HTTPS`/`X-Forwarded-Proto` لـ PHP |

### التوسعة والتطوير — وصفات جاهزة

كل وصفة تذكر الملفات التي تُعدَّل بالترتيب. بعد أي تغيير: شغّل `tests/e2e.sh` (قسم الاختبار أعلاه) وأضف فحصًا لميزتك.

| أريد أن… | الوصفة |
|---|---|
| نوع موقع جديد (مطعم، عيادة…) | [1](#1-نوع-موقع-جديد) |
| قسم جديد للصفحة الرئيسية | [2](#2-قسم-جديد-للصفحة-الرئيسية) |
| حقل جديد في مخطط الأقسام | [3](#3-نوع-حقل-جديد-في-محرّر-الأقسام) |
| إعداد جديد للموقع | [4](#4-إعداد-جديد) |
| عمود جديد في العناصر (هجرة) | [5](#5-حقل-جديد-في-العناصر-مع-هجرة) |
| صفحة عامة جديدة | [6](#6-صفحة-عامة-جديدة) |
| شاشة جديدة في اللوحة | [7](#7-شاشة-إدارة-جديدة) |
| نوع طلب جديد | [8](#8-نوع-طلبنموذج-جديد) |
| إشعار عند ورود طلب (بريد/Webhook) | [9](#9-إشعار-عند-ورود-طلب) |
| تغيير التصميم أو اللغة | [10](#10-التصميم-واللغة) |
| تسليم القالب لعدة عملاء | [11](#11-سير-العمل-مع-عدة-عملاء) |

---

#### 1. نوع موقع جديد
**الملف الوحيد:** `app/Config/site-types.php`
```php
'clinic' => [
    'label'   => 'عيادة',            // يظهر في شاشة الإعداد والإعدادات
    'item'    => 'خدمة', 'items' => 'الخدمات',
    'inquiry' => 'booking',          // message | order | booking
    'prices'  => true,               // إظهار الأسعار
    'cta'     => 'احجز موعدك',       // نص زر النموذج
    'sections'=> ['hero', 'about', 'items', 'hours', 'faq', 'contact'],  // الأقسام الابتدائية بالترتيب
],
```
لا شيء آخر مطلوب: يظهر تلقائيًا في شاشة الإعداد وصفحة الإعدادات ودليل المدير. الأقسام الابتدائية تُنشأ عند التثبيت فقط؛ تغيير النوع لاحقًا لا يلمس الأقسام الموجودة.

#### 2. قسم جديد للصفحة الرئيسية
مثال: قسم فيديو.

**أ) المخطط — `app/Config/sections.php`:**
```php
'video' => [
    'label'  => 'فيديو',
    'fields' => [
        'url'     => ['url', 'رابط الفيديو (MP4)'],
        'caption' => ['textarea', 'وصف'],
        'poster'  => ['image', 'صورة الغلاف'],
    ],
    'defaults' => ['caption' => ''],
],
```
**ب) القالب — `templates/sections/video.twig`** (يستقبل `sec` و`d` وكل الحقول موجودة دائمًا):
```twig
{% if d.url %}
<section class="section"><div class="container text-center">
  <h2>{{ sec.title }}</h2>
  <video class="w-100 rounded" controls {% if d.poster %}poster="{{ url(d.poster) }}"{% endif %} src="{{ d.url }}"></video>
  <p class="text-secondary mt-2">{{ d.caption }}</p>
</div></section>
{% endif %}
```
**ج)** يظهر في قائمة «+ إضافة قسم» ونموذج تحريره يُولَّد تلقائيًا. (إن أردت وصفه في دليل المدير أضف سطرًا في خريطة الأوصاف داخل `templates/admin/help.twig`.)

> ملاحظة CSP: `frame-src` يسمح بـ Google Maps فقط. لتضمين YouTube/Vimeo أضف النطاق في ترويسة CSP داخل `public/index.php`.

**أنواع الحقول المتاحة** (`['kind', 'تسمية', extra]`):

| kind | الإدخال | القيمة المخزّنة | extra |
|---|---|---|---|
| `text` | سطر | string | — |
| `textarea` | نص طويل | string | — |
| `url` | رابط | string (يُقبل `http(s)`, `/`, `#`, `mailto:`, `tel:` فقط) | — |
| `image` | رفع صورة | مسار `uploads/…` | — |
| `images` | رفع عدة صور | مصفوفة مسارات | — |
| `select` | قائمة | مفتاح الخيار | `[key => label]` |
| `number` | رقم 1–60 | int | — |
| `lines` | سطر لكل عنصر، أعمدة بـ `|` | مصفوفة مصفوفات | أسماء الأعمدة `['العنوان','الوصف']` |

القوالب تقرأ `lines` كـ `for r in d.list` ثم `r[0] r[1] …`.

**قسم يحتاج بيانات من القاعدة** (مثل `items`): أضف جلبها في `SiteController::home()` داخل `Cache::remember('home', …)` كما يفعل نوع `items`.

#### 3. نوع حقل جديد في محرّر الأقسام
مثال: `color`.
1. `SectionService::updateFromRequest()` — أضف `case 'color':` يتحقق من الصيغة ويحفظها.
2. `SectionService::hydrate()` — أضف القيمة الفارغة في `match`.
3. `templates/admin/section_edit.twig` — أضف فرع `elseif kind == 'color'` يرسم الإدخال بالاسم `f[{{ name }}]`.
4. استعمله في `app/Config/sections.php`.

#### 4. إعداد جديد
مثال: `google_analytics_id`.
1. `app/Config/settings.php`: `'ga_id' => '',` (بدونه يُرفض المفتاح).
2. تحقق خاص إن لزم: أضف فرعًا في `match` داخل `SettingsService::save()`؛ الافتراضي يقصّ إلى 300 حرفًا فقط.
3. `templates/admin/settings.twig`: أضف حقل `s[ga_id]` (أو أضفه إلى مصفوفة حقول التواصل).
4. استعمله في القالب: `{{ s.ga_id }}`.
الحفظ يُبطل الكاش تلقائيًا.

> الإعدادات النصّية البسيطة تُحفظ كنصوص؛ للقيم البنيوية (قوائم) استعمل أقسامًا لا إعدادات.

#### 5. حقل جديد في العناصر
مثال: `sku`.
1. **المخطط** — أضف العمود إلى `items` في `database/schema.sql`:
   ```sql
   sku VARCHAR(60) NULL,
   ```
   ثم أعد البناء: `php bin/console db:install --fresh` (يحذف كل الجداول). استعمل `{INT}` و`{TEXT}` و`{ID}` لأنواع متوافقة بين MySQL وSQLite.
2. `ItemService::save()` — أضف `'sku' => $r->str('sku', 60),` إلى مصفوفة `$data` (المستودع يحفظ أي مفتاح تمرّره).
3. `templates/admin/item-form.twig` — حقل `name="sku"` بقيمة `item.sku ?? ''`.
4. `templates/pages/item.twig` — اعرضه.
تلميح: لا حاجة لتعديل `ItemRepository` لأن `save()` عام؛ أضف عمودًا إلى `list()` فقط إن احتجت البحث به.

#### 6. صفحة عامة جديدة
مثال: `/about-us`.
1. `SiteController`:
   ```php
   public function about(Request $r): Response
   {
       return $this->render('pages/about', ['title' => 'من نحن']);
   }
   ```
2. `templates/pages/about.twig`:
   ```twig
   {% extends 'layouts/site.twig' %}
   {% block title %}من نحن | {{ s.name }}{% endblock %}
   {% block content %}<section class="section"><div class="container">…</div></section>{% endblock %}
   ```
3. المسار في `public/index.php`: `$router->get('/about-us', [$site, 'about']);`
4. رابط في `layouts/site.twig` (داخل `navbar-nav`).
للمحتوى الثقيل خزّنه بـ `Cache::remember()`؛ سيُبطل مع أي تعديل إداري.

#### 7. شاشة إدارة جديدة
مثال: «الأخبار».
1. المستودع (SQL) + الخدمة (التحقق) — انسخ نمط `CategoryRepository`/`ItemService`.
2. دوال في `AdminController` (`page()` يلفّ العرض بتخطيط اللوحة): `news()`, `newsSave()`, `newsDelete()`.
3. المسارات **مع `$guard`**:
   ```php
   $router->get('/admin/news', [$adm, 'news'], $guard);
   $router->post('/admin/news', [$adm, 'newsSave'], $guard);
   ```
   `AdminOnly` يفحص الدخول وCSRF ويُبطل الكاش بعد كل POST.
4. القوالب: `templates/admin/news.twig` تمدّد `layouts/admin.twig` وتستعمل `{{ csrf_field() }}` في كل نموذج.
5. رابط في الشريط الجانبي `layouts/admin.twig`.
إن كبر `AdminController` فافصل متحكمًا جديدًا في `app/Controllers/Admin/` (يرث `BaseController`).

#### 8. نوع طلب/نموذج جديد
مثال: `quote` (طلب عرض سعر).
1. `app/Config/site-types.php`: `'inquiry' => 'quote'`.
2. `templates/partials/inquiry_form.twig`: أضف فرع `elseif kind == 'quote'` بحقوله، ونص الزر.
3. `InquiryService::submit()`: تحقق من حقول النوع الجديد وخزّنها (أعمدة جديدة ← وصفة 5 على جدول `inquiries`).
4. تسمية الشاشة: خريطة `{'booking':…}` في `layouts/admin.twig` و`admin/help.twig`، ورسالة النجاح في `SiteController::inquire()`.

#### 9. إشعار عند ورود طلب
أنسب مكان: نهاية `InquiryService::submit()` بعد `$this->repo->create(...)`.
```php
// بريد (يتطلب إعداد mail/SMTP في الاستضافة)
if ($to = (new SettingsService())->get('email')) {
    @mail($to, 'طلب جديد', "من: $name\nهاتف: $phone", 'Content-Type: text/plain; charset=UTF-8');
}
// Webhook (مثلاً n8n)
$ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 3, 'header' => 'Content-Type: application/json',
    'content' => json_encode(['name' => $name, 'phone' => $phone, 'kind' => $kind])]]);
@file_get_contents((string) env('WEBHOOK_URL'), false, $ctx);
```
احرص أن **لا يفشل الطلب** إن فشل الإشعار: سجّل الخطأ بـ `Logger::error()` ولا ترمِ استثناءً. وللأحمال الأكبر استعمل طابورًا (Redis list) ومعالجًا منفصلًا.

#### 10. التصميم واللغة
- **الألوان والحواف والوضع:** من لوحة الإعدادات (لا كود).
- **تصميم أعمق:** `src/sass/_theme.scss` (متغيرات وأزرار) و`_site.scss` (مكوّنات)، ثم `npm run build` وارفع الناتج. لتغيير متغيرات Bootstrap نفسها عرّفها قبل `@import "bootstrap"` في `app.scss`.
- **قالب قسم بديل:** عدّل `templates/sections/<type>.twig` مباشرة؛ أو أنشئ نوعًا جديدًا (وصفة 2) بدل كسر القديم.
- **لغة جديدة:** انسخ `src/i18n/en.json` إلى `src/i18n/{code}.json` وترجم القيم، وأضف الرمز إلى `languages` في `foundation.json` (`npm run check` يتحقق من اكتمال المفاتيح).

#### 11. سير العمل مع عدة عملاء
القالب نسخة مستقلة لكل عميل:
1. اعمل **fork** أو انسخ المستودع باسم العميل.
2. ثبّته على استضافته (انظر [DEPLOYMENT.md](DEPLOYMENT.md))، واختر النوع وأنشئ حساب المدير، وسلّمه دليل `/admin/help`.
3. أي تخصيص خاص بالعميل ضعه في فرع العميل: `app/Config/*` والقوالب والـ SCSS.
4. لسحب تحسينات القالب الأم: أضفه كـ `upstream` ثم `git merge upstream/main`. الهجرات مرقّمة لذلك تُطبَّق تلقائيًا على قاعدة العميل عند أول طلب بعد التحديث.
5. لا تضع بيانات العميل (`.env`, `storage/`, `public/uploads/`) في Git؛ هي في `.gitignore`.
