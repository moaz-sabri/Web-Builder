# P-001 — Site Template (قالب موقع قابل للتخصيص)

## ما هو
نظام مواقع هبوط (معرض أعمال / متجر بسيط / مواعيد / موقع تعريفي). **حساب مدير واحد فقط، لا حسابات زبائن.** المدير يخصّص كل شيء من `/admin` (الأقسام، الألوان، اللغة، الوضع الداكن، SEO).

## النوع
`full-stack` — راجع `foundation.json` (Redis مفعّل في Docker).

## المجالات
| المجال | الملفات |
|---|---|
| أنواع المواقع | `app/Config/site-types.php` (التسميات، نموذج التواصل، الأقسام الابتدائية) |
| الأقسام | `app/Config/sections.php` (المخطط يولّد نماذج التحرير) + `templates/sections/<type>.twig` |
| الإعدادات | `app/Config/settings.php` + `SettingsService` (كل مفتاح يُتحقق منه) |
| الكتالوج والطلبات | `ItemService`, `InquiryService` + مستودعاتها |
| SEO | `SeoService` (JSON-LD, sitemap, robots) — راجع قسم SEO في `docs/ARCHITECTURE.md` |
| التثبيت والعرض التجريبي | `InstallService`, `DemoSeeder` (`php bin/console seed-demo`) |
| النشر بدون Docker | `npm run package` → `release/*.zip` |

## خاص بهذا المشروع
- أي POST من المدير يبطل الكاش كله (`AdminOnly` → `Cache::flush()`).
- الصور تمر دائماً من `Uploader` (إعادة ترميز WebP)؛ أخطاؤه مفاتيح `upload.*` تُترجم في `BaseController::back()`.
- `data` في الأقسام نص JSON في القاعدة؛ `SectionService::hydrate()` يفكه ويكمل الحقول الناقصة.
- الإنتاج قد يعمل بدون Docker على استضافة PHP: لا تعتمد على Redis (fallback ملفات).
- اختبار شامل قبل الإصدار: `tests/e2e.sh` على تثبيت جديد.
