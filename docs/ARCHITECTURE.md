# البنية — Site Template

## الطبقات

`Route → Middleware → Controller → Service → Repository → Model` في الخادم، و`ui → services → repositories`، و`domain` نقي بلا I/O.

| الطبقة | الملفات | الدور |
|---|---|---|
| Controllers | `app/Controllers/SiteController.php`، `Admin/{Auth,Admin,Page,Form,Archive}Controller.php` | HTTP فقط |
| Services | `app/Services/{Settings,Page,Block,Form,Item,Inquiry,Qr,Auth,SetupToken,Archive,Install,Seo}Service.php`، `ArchiveRows.php`، `DemoSeeder.php` | التحقق ومنطق العمل |
| Repositories | `app/Repositories/*Repository.php` | الاستعلامات الوحيدة (Eloquent query builder) |
| Models | `app/Models/{Item,Category,Page,Block,Form,FormEntry,Inquiry,User}.php` | Eloquent بدون timestamps |
| Middleware | `app/Middleware/{RequireSetup,AdminOnly}.php` | الإعداد الأول، الحماية + CSRF + إبطال الكاش |
| ui | `templates/` (Twig) + `src/js/main.js` + `src/sass/{app,admin}.scss` | الموقع العام ولوحة التحكم |

## البيانات

MySQL 8 (أو SQLite بـ `DB_DRIVER=sqlite`). المخطط كله في ملف واحد `database/schema.sql`؛ `db:upgrade` (عند النشر وتشغيل Docker) يضيف الناقص ولا يحذف: `settings` (k/v)، `users` (مدير واحد)، `forms` و`form_entries`، `pages` و`blocks` (`data` نص JSON)، `categories`، `items`، `inquiries`. الكاش `Cache::remember` (Redis أو ملفات) ويُبطل كله بعد أي POST من المدير.

## الإضافات

- **Backend** على Core المشترك .
- **Redis** اختياري: كاش وجلسات وحدود المحاولات.
- **هوية العميل**: الموقع العام يضع ألوان العميل وخطّه فوق التصميم المشترك (`src/sass/_theme.scss` + متغيرات من الإعدادات). لوحة التحكم بالتصميم المشترك كما هو.

## تفاصيل

### Architecture — Site Template (P-001)

`full-stack` PHP 8.2 Native + Twig + Eloquent، MySQL 8 أو SQLite.

#### دورة الطلب
```
public/index.php → app/bootstrap.php → App::run(app/routes.php)
  → InstallService::ensureSchema()      (يبني القاعدة الفارغة)
  → Router → RequireSetup → [AdminOnly] → Controller → Service → Repository → Model (Eloquent)
  → Response (+ ترويسات الأمان و CSP من app/Config/app.php)
```
- **Controller**: يقرأ الطلب، يستدعي Service، يعيد `Response::view()` أو `redirect()`.
- **Service**: التحقق ومنطق العمل (`BlockService` يفك `data` JSON ويتحقق من الحقول).
- **نقل الموقع**: `ArchiveService` يكتب/يقرأ zip فيه `site.json` وصور `uploads/` (عبر `PharData`)؛ الملف المستورد يُعاد التحقق من كل قيمة فيه (`ArchiveRows`).
- **Repository**: الوحيد الذي يستعلم — Eloquent query builder. لا SQL في الخدمات.
- **الكاش**: `Cache::remember()` (JSON) مع إبطال شامل بعد أي POST من المدير (`AdminOnly`).

#### البيانات
| الجدول | المحتوى |
|---|---|
| `settings` | `k`/`v` — إعدادات الموقع |
| `users` | حساب المدير الوحيد؛ الإعداد الأول يطلب رمز `setup-token` |
| `pages` / `blocks` | الصفحات وبلوكاتها (`data` JSON، العرض `full`/`half`/`third`) |
| `categories` / `items` | الكتالوج (`items.category_id` اختياري) |
| `forms` / `form_entries` | فورمات المالك وردودها |
| `inquiries` | رسائل / طلبات / حجوزات الزوار؛ `code` رمز التتبع، `note` ملاحظة يراها الزبون |

#### الواجهة
- Twig في `templates/` مع دوال المشروع في `app/bootstrap.php`.
- `src/js/main.js` (Bootstrap Collapse + theme, pwa) و`src/sass/{app,admin}.scss` → `public/assets/`.
- الـ Service Worker لا يلمس `/admin` و`/inquire` (`build.swBypass`).
- الترجمة: `src/i18n/{ar,en}.json` لواجهة الموقع (`t()` في Twig و`Lang::t()` في PHP).

### محركات البحث (SEO) والنتائج المعزّزة

#### ما الذي يضيفه القالب تلقائيًا
- `canonical` و`robots` و Open Graph وTwitter Card لكل صفحة.
- بيانات schema.org بصيغة JSON-LD:
  - **الرئيسية:** `LocalBusiness`/`Organization` (الشركة) + `WebSite` (بحث الموقع) + `ItemList` + `FAQPage` من بلوك الأسئلة الشائعة.
  - **قائمة العناصر:** `BreadcrumbList` + `ItemList`.
  - **صفحة العنصر:** `Product` (متجر) أو `Service` (حجوزات/تعريفي) أو `CreativeWork` (معرض أعمال) مع الصور والعلامة التجارية وSKU والمواصفات (`additionalProperty`) و`Offer` (السعر والعملة والتوفر) والشركة البائعة.
- `/sitemap.xml` (مع صور المنتجات) و`/robots.txt` (يمنع `/admin` والبحث الداخلي).
- صفحات الإدارة والـ 404 ونتائج `?q=` تحمل `noindex`.

#### الإعداد
1. في `.env`: `APP_URL=https://دومينك` (بدون `/` في النهاية).
2. لوحة التحكم ← الإعدادات ← «محركات البحث»: الاسم الرسمي، المدينة، رمز الدولة (`SA`)، رمز العملة (`SAR`).
3. لكل منتج: العلامة التجارية، SKU، التوفر، المواصفات (سطر لكل مواصفة: `الاسم | القيمة`)، وصورة (يفضّل 1200×900 فأكثر).
4. أرسل `https://دومينك/sitemap.xml` في Google Search Console.

#### الاختبار
```bash
php bin/console seed-demo      # شركة ومنتجات وهمية كاملة (admin / demo12345)
```
ثم افحص صفحة منتج في [Rich Results Test](https://search.google.com/test/rich-results) و[Schema Validator](https://validator.schema.org/).

#### ملاحظات
- لا تضف تقييمات (`aggregateRating`) أو مراجعات غير حقيقية: تخالف سياسات Google.
- ظهور السعر والصورة والتوفر في النتائج قرار Google ولا يُضمن؛ المطلوب بيانات صحيحة تطابق ما يراه الزائر.
- `FAQPage` صالح تقنيًا، لكن Google يعرضه كنتيجة معزّزة لمواقع محدودة فقط.
